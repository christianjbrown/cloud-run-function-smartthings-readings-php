<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings\Tests;

use ChristianBrown\Database\Entity\SmartThingsSensor;
use ChristianBrown\SmartThingsReadings\SensorAverageCalculator;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SensorAverageCalculator::class)]
final class SensorAverageCalculatorTest extends TestCase
{
    private const int STALE_AFTER_SECONDS = 3600;

    public function testAveragesOnlyRecentValues(): void
    {
        $now = new DateTimeImmutable('2026-07-22 14:00:00');
        $sensors = [
            (new SmartThingsSensor())
                ->setTemperature(20.0)->setTemperatureAt(new DateTimeImmutable('2026-07-22 13:30:00'))
                ->setHumidity(40.0)->setHumidityAt(new DateTimeImmutable('2026-07-22 13:00:00')),
            (new SmartThingsSensor())
                ->setTemperature(22.0)->setTemperatureAt(new DateTimeImmutable('2026-07-22 13:00:00'))
                ->setHumidity(90.0)->setHumidityAt(new DateTimeImmutable('2026-07-22 12:59:59')),
            (new SmartThingsSensor())
                ->setTemperature(30.0)->setTemperatureAt(new DateTimeImmutable('2026-07-22 12:00:00')),
        ];
        $calculator = new SensorAverageCalculator(self::STALE_AFTER_SECONDS);

        self::assertSame(21.0, $calculator->averageTemperature($sensors, $now));
        self::assertSame(40.0, $calculator->averageHumidity($sensors, $now));
    }

    public function testHasNoAverageWithoutRecentValues(): void
    {
        $now = new DateTimeImmutable('2026-07-22 14:00:00');
        $sensors = [
            (new SmartThingsSensor())->setTemperature(30.0)->setTemperatureAt(new DateTimeImmutable('2026-07-22 12:00:00')),
        ];
        $calculator = new SensorAverageCalculator(self::STALE_AFTER_SECONDS);

        self::assertNull($calculator->averageTemperature($sensors, $now));
        self::assertNull($calculator->averageHumidity($sensors, $now));
        self::assertNull($calculator->averageTemperature([], $now));
    }
}
