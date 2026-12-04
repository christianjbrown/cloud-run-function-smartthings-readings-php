<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\Database\SmartThingsSensorRecorderInterface;
use Psr\Http\Message\ServerRequestInterface;

use function count;

/**
 * Stores a batch of readings forwarded from the hub: updates each sensor's
 * latest reading, then adds a row to the house's climate history. A database
 * failure is not caught, so the caller gets an error and sends the batch again.
 */
final class DataProvider implements DataProviderInterface
{
    private HouseClimateRecorderInterface $houseClimateRecorder;
    private ReadingsParserInterface $readingsParser;
    private SmartThingsSensorRecorderInterface $sensorRecorder;
    private SensorUpdaterInterface $sensorUpdater;

    public function __construct(
        ReadingsParserInterface $readingsParser,
        SensorUpdaterInterface $sensorUpdater,
        SmartThingsSensorRecorderInterface $sensorRecorder,
        HouseClimateRecorderInterface $houseClimateRecorder
    ) {
        $this->readingsParser = $readingsParser;
        $this->sensorUpdater = $sensorUpdater;
        $this->sensorRecorder = $sensorRecorder;
        $this->houseClimateRecorder = $houseClimateRecorder;
    }

    /**
     * @return array{readings: int, sensors: int}
     */
    public function getData(ServerRequestInterface $request): array
    {
        $readings = $this->readingsParser->parse($request);

        if ([] === $readings) {
            return [self::KEY_READINGS => 0, self::KEY_SENSORS => 0];
        }

        $sensors = $this->sensorUpdater->update($readings);
        $this->sensorRecorder->record($sensors);
        $this->houseClimateRecorder->record();

        return [self::KEY_READINGS => count($readings), self::KEY_SENSORS => count($sensors)];
    }
}
