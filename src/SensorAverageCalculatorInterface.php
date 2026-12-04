<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\Database\Entity\SmartThingsSensorInterface;
use DateTimeImmutable;

interface SensorAverageCalculatorInterface
{
    /**
     * @param list<SmartThingsSensorInterface> $sensors
     */
    public function averageHumidity(array $sensors, DateTimeImmutable $now): ?float;

    /**
     * @param list<SmartThingsSensorInterface> $sensors
     */
    public function averageTemperature(array $sensors, DateTimeImmutable $now): ?float;
}
