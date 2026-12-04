<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings\Tests;

use ChristianBrown\Database\Entity\SmartThingsSensor;
use ChristianBrown\SmartThingsReadings\HumidityApplier;
use ChristianBrown\SmartThingsReadings\Reading;
use ChristianBrown\SmartThingsReadings\TemperatureApplier;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HumidityApplier::class)]
#[CoversClass(TemperatureApplier::class)]
#[UsesClass(Reading::class)]
final class MeasurementApplierTest extends TestCase
{
    #[DataProvider('provideStoredTimes')]
    public function testHumidityKeepsTheNewerReading(?string $storedAt, bool $replaced): void
    {
        $stored = null === $storedAt ? null : new DateTimeImmutable($storedAt);
        $sensor = (new SmartThingsSensor())->setHumidity(40.0)->setHumidityAt($stored);
        $reading = self::reading('humidity');

        (new HumidityApplier())->apply($sensor, $reading);

        self::assertSame($replaced ? 55.5 : 40.0, $sensor->getHumidity());
        self::assertSame($replaced ? $reading->getAt() : $stored, $sensor->getHumidityAt());
        self::assertNull($sensor->getTemperature());
    }

    #[DataProvider('provideStoredTimes')]
    public function testTemperatureKeepsTheNewerReading(?string $storedAt, bool $replaced): void
    {
        $stored = null === $storedAt ? null : new DateTimeImmutable($storedAt);
        $sensor = (new SmartThingsSensor())->setTemperature(18.0)->setTemperatureAt($stored);
        $reading = self::reading('temperature');

        (new TemperatureApplier())->apply($sensor, $reading);

        self::assertSame($replaced ? 55.5 : 18.0, $sensor->getTemperature());
        self::assertSame($replaced ? $reading->getAt() : $stored, $sensor->getTemperatureAt());
        self::assertNull($sensor->getHumidity());
    }

    /**
     * @return iterable<string, array{0: ?string, 1: bool}>
     */
    public static function provideStoredTimes(): iterable
    {
        yield 'nothing stored yet' => [null, true];
        yield 'stored reading is older' => ['2026-07-22 13:00:00', true];
        yield 'stored reading is the same time' => ['2026-07-22 14:00:00', true];
        yield 'stored reading is newer' => ['2026-07-22 15:00:00', false];
    }

    private static function reading(string $measurement): Reading
    {
        return new Reading('sensor-1', null, null, $measurement, 55.5, new DateTimeImmutable('2026-07-22 14:00:00'));
    }
}
