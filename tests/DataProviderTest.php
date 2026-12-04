<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings\Tests;

use ChristianBrown\Database\Entity\SmartThingsSensor;
use ChristianBrown\Database\SmartThingsSensorRecorderInterface;
use ChristianBrown\SmartThingsReadings\DataProvider;
use ChristianBrown\SmartThingsReadings\HouseClimateRecorderInterface;
use ChristianBrown\SmartThingsReadings\ReadingInterface;
use ChristianBrown\SmartThingsReadings\ReadingsParserInterface;
use ChristianBrown\SmartThingsReadings\SensorUpdaterInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;

#[CoversClass(DataProvider::class)]
final class DataProviderTest extends TestCase
{
    public function testGetDataOfNoReadingsWritesNothing(): void
    {
        $readingsParser = self::createStub(ReadingsParserInterface::class);
        $readingsParser->method('parse')->willReturn([]);
        $sensorUpdater = self::createMock(SensorUpdaterInterface::class);
        $sensorUpdater->expects(self::never())->method('update');
        $sensorRecorder = self::createMock(SmartThingsSensorRecorderInterface::class);
        $sensorRecorder->expects(self::never())->method('record');
        $houseClimateRecorder = self::createMock(HouseClimateRecorderInterface::class);
        $houseClimateRecorder->expects(self::never())->method('record');

        $data = (new DataProvider($readingsParser, $sensorUpdater, $sensorRecorder, $houseClimateRecorder))
            ->getData(self::createStub(ServerRequestInterface::class));

        self::assertSame(['readings' => 0, 'sensors' => 0], $data);
    }

    public function testGetDataStoresTheReadingsThenTheHouseAverage(): void
    {
        $request = self::createStub(ServerRequestInterface::class);
        $readings = [self::createStub(ReadingInterface::class), self::createStub(ReadingInterface::class)];
        $sensors = [new SmartThingsSensor()];
        $readingsParser = self::createMock(ReadingsParserInterface::class);
        $readingsParser->expects(self::once())->method('parse')->with($request)->willReturn($readings);
        $sensorUpdater = self::createMock(SensorUpdaterInterface::class);
        $sensorUpdater->expects(self::once())->method('update')->with($readings)->willReturn($sensors);
        $sensorRecorder = self::createMock(SmartThingsSensorRecorderInterface::class);
        $sensorRecorder->expects(self::once())->method('record')->with($sensors);
        $houseClimateRecorder = self::createMock(HouseClimateRecorderInterface::class);
        $houseClimateRecorder->expects(self::once())->method('record');

        $data = (new DataProvider($readingsParser, $sensorUpdater, $sensorRecorder, $houseClimateRecorder))->getData($request);

        self::assertSame(['readings' => 2, 'sensors' => 1], $data);
    }
}
