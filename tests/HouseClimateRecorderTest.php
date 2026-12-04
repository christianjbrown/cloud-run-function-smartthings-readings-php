<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings\Tests;

use ChristianBrown\Database\ClimateMeasurementRecorderInterface;
use ChristianBrown\Database\Entity\ClimateReadingInterface;
use ChristianBrown\Database\Entity\SmartThingsClimate;
use ChristianBrown\Database\Entity\SmartThingsSensor;
use ChristianBrown\Database\SmartThingsSensorListerInterface;
use ChristianBrown\SmartThingsReadings\HouseClimateRecorder;
use ChristianBrown\SmartThingsReadings\SensorAverageCalculatorInterface;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

#[CoversClass(HouseClimateRecorder::class)]
final class HouseClimateRecorderTest extends TestCase
{
    public function testRecordWritesNothingWithoutAnAverage(): void
    {
        $sensorLister = self::createStub(SmartThingsSensorListerInterface::class);
        $sensorLister->method('listAll')->willReturn([]);
        $averageCalculator = self::createStub(SensorAverageCalculatorInterface::class);
        $averageCalculator->method('averageTemperature')->willReturn(null);
        $averageCalculator->method('averageHumidity')->willReturn(null);
        $climateRecorder = self::createMock(ClimateMeasurementRecorderInterface::class);
        $climateRecorder->expects(self::never())->method('record');

        (new HouseClimateRecorder($sensorLister, $averageCalculator, $climateRecorder, new MockClock()))->record();
    }

    #[DataProvider('provideRecordWritesTheAveragesCases')]
    public function testRecordWritesTheAverages(?float $temperature, ?float $humidity): void
    {
        $now = new DateTimeImmutable('2026-07-22 14:00:00');
        $sensors = [new SmartThingsSensor()];
        $sensorLister = self::createStub(SmartThingsSensorListerInterface::class);
        $sensorLister->method('listAll')->willReturn($sensors);
        $averageCalculator = self::createMock(SensorAverageCalculatorInterface::class);
        $averageCalculator->expects(self::once())->method('averageTemperature')->with($sensors, self::equalTo($now))->willReturn($temperature);
        $averageCalculator->expects(self::once())->method('averageHumidity')->with($sensors, self::equalTo($now))->willReturn($humidity);
        $recorded = null;
        $climateRecorder = self::createMock(ClimateMeasurementRecorderInterface::class);
        $climateRecorder->expects(self::once())
            ->method('record')
            ->willReturnCallback(static function (ClimateReadingInterface $reading) use (&$recorded): void {
                $recorded = $reading;
            });

        (new HouseClimateRecorder($sensorLister, $averageCalculator, $climateRecorder, new MockClock($now)))->record();

        self::assertInstanceOf(SmartThingsClimate::class, $recorded);
        self::assertSame('2026-07-22 14:00:00', $recorded->getRecordedAt()?->format('Y-m-d H:i:s'));
        self::assertSame($temperature, $recorded->getTemperature());
        self::assertSame($humidity, $recorded->getHumidity());
    }

    /**
     * @return iterable<string, array{0: ?float, 1: ?float}>
     */
    public static function provideRecordWritesTheAveragesCases(): iterable
    {
        yield 'both' => [21.5, 48.0];
        yield 'temperature only' => [21.5, null];
        yield 'humidity only' => [null, 48.0];
    }
}
