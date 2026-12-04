<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\Database\Entity\SmartThingsSensorInterface;

interface SensorUpdaterInterface
{
    /**
     * @param list<ReadingInterface> $readings
     *
     * @return list<SmartThingsSensorInterface> each sensor the readings touched, once
     */
    public function update(array $readings): array;
}
