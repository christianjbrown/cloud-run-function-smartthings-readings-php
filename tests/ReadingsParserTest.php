<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings\Tests;

use ChristianBrown\SmartThingsReadings\ReadingInterface;
use ChristianBrown\SmartThingsReadings\ReadingsParser;
use ChristianBrown\SmartThingsReadings\ReadingTransformerInterface;
use ChristianBrown\UserFriendlyException\UserFriendlyException;
use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ReadingsParser::class)]
final class ReadingsParserTest extends TestCase
{
    public function testParseReadsAnEmptyBodyAsNoReadings(): void
    {
        $readingTransformer = self::createMock(ReadingTransformerInterface::class);
        $readingTransformer->expects(self::never())->method('transform');

        self::assertSame([], (new ReadingsParser($readingTransformer))->parse(new ServerRequest('GET', '/')));
    }

    #[DataProvider('provideParseRefusesAMalformedBodyCases')]
    public function testParseRefusesAMalformedBody(string $body, string $message): void
    {
        $parser = new ReadingsParser(self::createStub(ReadingTransformerInterface::class));

        $this->expectException(UserFriendlyException::class);
        $this->expectExceptionMessage($message);

        $parser->parse(new ServerRequest('POST', '/', [], $body));
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function provideParseRefusesAMalformedBodyCases(): iterable
    {
        yield 'not JSON' => ['{', 'The body is not valid JSON'];
        yield 'not an object' => ['7', 'The body must be an object with a readings list'];
        yield 'no readings' => ['{}', 'The body must be an object with a readings list'];
        yield 'readings not a list' => ['{"readings": {"a": 1}}', 'The body must be an object with a readings list'];
    }

    public function testParseTransformsEachReading(): void
    {
        $first = self::createStub(ReadingInterface::class);
        $second = self::createStub(ReadingInterface::class);
        $readingTransformer = self::createMock(ReadingTransformerInterface::class);
        $readingTransformer->expects(self::exactly(2))
            ->method('transform')
            ->willReturnMap([[['n' => 1], $first], [['n' => 2], $second]]);

        $readings = (new ReadingsParser($readingTransformer))
            ->parse(new ServerRequest('POST', '/', [], '{"readings": [{"n": 1}, {"n": 2}]}'));

        self::assertSame([$first, $second], $readings);
    }
}
