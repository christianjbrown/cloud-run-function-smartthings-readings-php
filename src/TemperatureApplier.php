<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\Database\Entity\SmartThingsSensorInterface;

final class TemperatureApplier implements MeasurementApplierInterface
{
    public function apply(SmartThingsSensorInterface $sensor, ReadingInterface $reading): void
    {
        $storedAt = $sensor->getTemperatureAt();

        // Nested rather than one `&&`, so every path is reachable for path coverage.
        if (null !== $storedAt) {
            if ($storedAt > $reading->getAt()) {
                return;
            }
        }

        $sensor->setTemperature($reading->getValue())->setTemperatureAt($reading->getAt());
    }
}
