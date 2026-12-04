<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings\Tests;

use ChristianBrown\Database\Entity\SmartThingsSensor;
use ChristianBrown\Database\SmartThingsSensorFinderInterface;
use ChristianBrown\SmartThingsReadings\MeasurementApplierInterface;
use ChristianBrown\SmartThingsReadings\Reading;
use ChristianBrown\SmartThingsReadings\SensorUpdater;
use ChristianBrown\UserFriendlyException\UserFriendlyException;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_map;

#[CoversClass(SensorUpdater::class)]
#[UsesClass(Reading::class)]
final class SensorUpdaterTest extends TestCase
{
    public function testUpdateLoadsEachSensorOnceAndAppliesEveryReading(): void
    {
        $stored = (new SmartThingsSensor())->setDeviceId('sensor-1')->setLabel('Old label')->setRoom('Sample room');
        $sensorFinder = self::createMock(SmartThingsSensorFinderInterface::class);
        $sensorFinder->expects(self::exactly(2))
            ->method('find')
            ->willReturnMap([['sensor-1', $stored], ['sensor-2', null]]);
        $applied = [];
        $applier = self::createStub(MeasurementApplierInterface::class);
        $applier->method('apply')->willReturnCallback(static function (SmartThingsSensor $sensor, Reading $reading) use (&$applied): void {
            $applied[] = [$sensor->getDeviceId(), $reading->getMeasurement()];
        });
        $readings = [
            self::reading('sensor-1', 'New label', null, 'temperature'),
            self::reading('sensor-1', null, 'New room', 'humidity'),
            self::reading('sensor-2', 'Second sensor', 'Second room', 'temperature'),
        ];

        $sensors = (new SensorUpdater(['temperature' => $applier, 'humidity' => $applier], $sensorFinder))->update($readings);

        self::assertCount(2, $sensors);
        self::assertSame($stored, $sensors[0]);
        self::assertSame('New label', $stored->getLabel());
        self::assertSame('New room', $stored->getRoom());
        self::assertSame('sensor-2', $sensors[1]->getDeviceId());
        self::assertSame('Second sensor', $sensors[1]->getLabel());
        self::assertSame('Second room', $sensors[1]->getRoom());
        self::assertSame([['sensor-1', 'temperature'], ['sensor-1', 'humidity'], ['sensor-2', 'temperature']], $applied);
    }

    public function testUpdateOfNoReadingsTouchesNothing(): void
    {
        $sensorFinder = self::createMock(SmartThingsSensorFinderInterface::class);
        $sensorFinder->expects(self::never())->method('find');

        self::assertSame([], (new SensorUpdater([], $sensorFinder))->update([]));
    }

    /**
     * @param list<string> $measurements
     */
    #[DataProvider('provideUpdateRefusesAnUnknownMeasurementCases')]
    public function testUpdateRefusesAnUnknownMeasurement(array $measurements): void
    {
        $applier = self::createStub(MeasurementApplierInterface::class);
        $updater = new SensorUpdater(['temperature' => $applier], self::createStub(SmartThingsSensorFinderInterface::class));

        $this->expectException(UserFriendlyException::class);
        $this->expectExceptionMessage('Unknown measurement: pressure');

        $updater->update(array_map(static fn (string $measurement): Reading => self::reading('sensor-1', null, null, $measurement), $measurements));
    }

    /**
     * @return iterable<string, array{0: list<string>}>
     */
    public static function provideUpdateRefusesAnUnknownMeasurementCases(): iterable
    {
        yield 'first reading' => [['pressure']];
        yield 'after a known one' => [['temperature', 'pressure']];
    }

    public function testUpdateStartsANewSensorForADeviceItHasNotSeen(): void
    {
        $sensorFinder = self::createStub(SmartThingsSensorFinderInterface::class);
        $sensorFinder->method('find')->willReturn(null);
        $applier = self::createMock(MeasurementApplierInterface::class);
        $applier->expects(self::once())->method('apply');

        $sensors = (new SensorUpdater(['temperature' => $applier], $sensorFinder))
            ->update([self::reading('sensor-3', null, null, 'temperature')]);

        self::assertCount(1, $sensors);
        self::assertSame('sensor-3', $sensors[0]->getDeviceId());
        self::assertNull($sensors[0]->getLabel());
    }

    private static function reading(string $deviceId, ?string $label, ?string $room, string $measurement): Reading
    {
        return new Reading($deviceId, $label, $room, $measurement, 20.0, new DateTimeImmutable('2026-07-22 14:00:00'));
    }
}
