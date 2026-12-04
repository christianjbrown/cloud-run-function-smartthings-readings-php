<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings\Tests;

use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

use function array_intersect_key;
use function dirname;
use function ini_set;
use function json_decode;
use function putenv;
use function run;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

/**
 * Boots the real entry point, index.php, the way Cloud Run does, against a database that refuses
 * connections. index.php wires the whole object graph by hand and no other test loads it, so a broken
 * constructor call or a missing import there would otherwise only show up after a deploy.
 */
#[CoversNothing]
final class EntryPointTest extends TestCase
{
    private const string AUTH_HEADER = 'X-Request-Auth';
    private const string AUTH_VALUE = 'entry-point-test-secret';
    private const string READINGS_BODY = '{"readings": [{"deviceId": "sensor-1", "measurement": "temperature", "value": 21.5, "at": "2026-07-22T14:00:00+00:00"}]}';

    #[RunInSeparateProcess]
    public function testAnEmptyBatchIsAcceptedWithoutTouchingTheDatabase(): void
    {
        self::configure();

        $response = run(new ServerRequest('POST', 'https://example.com/', [self::AUTH_HEADER => self::AUTH_VALUE]));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            ['data' => ['readings' => 0, 'sensors' => 0], 'success' => true],
            array_intersect_key((array) json_decode((string) $response->getBody(), true), ['data' => true, 'success' => true])
        );
    }

    #[RunInSeparateProcess]
    public function testAReadingAnswersWithTheErrorEnvelopeWhenTheDatabaseIsUnreachable(): void
    {
        self::configure();
        // The function logs the failure with error_log(); keep it out of the test's output and check it.
        $errorLog = (string) tempnam(sys_get_temp_dir(), 'entry-point-test');
        ini_set('error_log', $errorLog);

        $response = run(new ServerRequest('POST', 'https://example.com/', [self::AUTH_HEADER => self::AUTH_VALUE], self::READINGS_BODY));

        self::assertSame(500, $response->getStatusCode());
        self::assertSame(
            ['error' => 'An unhandled error occurred', 'success' => false, 'version' => 'entry-point-test'],
            array_intersect_key((array) json_decode((string) $response->getBody(), true), ['error' => true, 'success' => true, 'version' => true])
        );
        self::assertStringContainsString('Connection refused', (string) file_get_contents($errorLog));
        unlink($errorLog);
    }

    private static function configure(): void
    {
        // Port 1 on loopback refuses at once, so the test never waits on a network timeout.
        putenv('SMARTTHINGS_DATABASE_DSN=mysql://user:password@127.0.0.1:1/schema?driver=pdo_mysql');
        putenv('K_REVISION=entry-point-test');
        putenv('REQUIRED_HEADER_KEY='.self::AUTH_HEADER);
        putenv('REQUIRED_HEADER_VALUE='.self::AUTH_VALUE);

        include_once dirname(__DIR__).'/index.php';
    }
}
