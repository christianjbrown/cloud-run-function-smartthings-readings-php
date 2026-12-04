<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings\Tests;

use ChristianBrown\SmartThingsReadings\Reading;
use ChristianBrown\SmartThingsReadings\ReadingTransformer;
use ChristianBrown\UserFriendlyException\UserFriendlyException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function array_merge;
use function str_repeat;

#[CoversClass(Reading::class)]
#[CoversClass(ReadingTransformer::class)]
final class ReadingTransformerTest extends TestCase
{
    public function testTransformReadsEveryField(): void
    {
        $reading = (new ReadingTransformer())->transform(self::entry([]));

        self::assertSame('sensor-1', $reading->getDeviceId());
        self::assertSame('Sample sensor', $reading->getLabel());
        self::assertSame('Sample room', $reading->getRoom());
        self::assertSame('temperature', $reading->getMeasurement());
        self::assertSame(21.5, $reading->getValue());
        self::assertSame('2026-07-22 13:00:00 UTC', $reading->getAt()->format('Y-m-d H:i:s T'));
    }

    #[DataProvider('provideTransformRefusesAMalformedEntryCases')]
    public function testTransformRefusesAMalformedEntry(mixed $entry, string $message): void
    {
        $this->expectException(UserFriendlyException::class);
        $this->expectExceptionMessage($message);

        (new ReadingTransformer())->transform($entry);
    }

    /**
     * @return iterable<string, array{0: mixed, 1: string}>
     */
    public static function provideTransformRefusesAMalformedEntryCases(): iterable
    {
        yield 'not an object' => ['reading', 'Each reading must be an object'];
        yield 'no device id' => [self::entry(['deviceId' => null]), 'deviceId must be a string'];
        yield 'empty device id' => [self::entry(['deviceId' => '']), 'deviceId must not be empty'];
        yield 'device id too long' => [self::entry(['deviceId' => str_repeat('a', 65)]), 'deviceId must be at most 64 characters'];
        yield 'label not a string' => [self::entry(['label' => 7]), 'label must be a string'];
        yield 'room too long' => [self::entry(['room' => str_repeat('a', 256)]), 'room must be at most 255 characters'];
        yield 'no measurement' => [self::entry(['measurement' => null]), 'measurement must be a string'];
        yield 'value not a number' => [self::entry(['value' => '21.5']), 'value must be a number'];
        yield 'no time' => [self::entry(['at' => null]), 'at must be an ISO 8601 time'];
        yield 'time not ISO 8601' => [self::entry(['at' => 'yesterday']), 'at must be an ISO 8601 time'];
    }

    public function testTransformTakesAWholeNumberAndLeavesOutAnAbsentLabelAndRoom(): void
    {
        $reading = (new ReadingTransformer())->transform(self::entry(['label' => null, 'room' => null, 'value' => 21]));

        self::assertNull($reading->getLabel());
        self::assertNull($reading->getRoom());
        self::assertSame(21.0, $reading->getValue());
    }

    /**
     * @param mixed[] $overrides
     *
     * @return mixed[]
     */
    private static function entry(array $overrides): array
    {
        return array_merge([
            'deviceId' => 'sensor-1',
            'label' => 'Sample sensor',
            'room' => 'Sample room',
            'measurement' => 'temperature',
            'value' => 21.5,
            'at' => '2026-07-22T14:00:00+01:00',
        ], $overrides);
    }
}
