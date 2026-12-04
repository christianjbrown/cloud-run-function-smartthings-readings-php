<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\Database\ClimateMeasurementRecorderInterface;
use ChristianBrown\Database\Entity\SmartThingsClimate;
use ChristianBrown\Database\SmartThingsSensorListerInterface;
use Psr\Clock\ClockInterface;

/**
 * Adds a row to the house's climate history: the average temperature and
 * humidity across every sensor's latest reading, as of now. Nothing is written
 * when no sensor has a recent value.
 */
final class HouseClimateRecorder implements HouseClimateRecorderInterface
{
    private SensorAverageCalculatorInterface $averageCalculator;
    private ClimateMeasurementRecorderInterface $climateMeasurementRecorder;
    private ClockInterface $clock;
    private SmartThingsSensorListerInterface $sensorLister;

    public function __construct(
        SmartThingsSensorListerInterface $sensorLister,
        SensorAverageCalculatorInterface $averageCalculator,
        ClimateMeasurementRecorderInterface $climateMeasurementRecorder,
        ClockInterface $clock
    ) {
        $this->sensorLister = $sensorLister;
        $this->averageCalculator = $averageCalculator;
        $this->climateMeasurementRecorder = $climateMeasurementRecorder;
        $this->clock = $clock;
    }

    public function record(): void
    {
        $now = $this->clock->now();
        $sensors = $this->sensorLister->listAll();
        $temperature = $this->averageCalculator->averageTemperature($sensors, $now);
        $humidity = $this->averageCalculator->averageHumidity($sensors, $now);

        if ([null, null] === [$temperature, $humidity]) {
            return;
        }

        $this->climateMeasurementRecorder->record(
            (new SmartThingsClimate())
                ->setRecordedAt($now)
                ->setTemperature($temperature)
                ->setHumidity($humidity)
        );
    }
}
