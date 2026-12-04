<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\Database\Entity\SmartThingsSensorInterface;

final class HumidityApplier implements MeasurementApplierInterface
{
    public function apply(SmartThingsSensorInterface $sensor, ReadingInterface $reading): void
    {
        $storedAt = $sensor->getHumidityAt();

        // Nested rather than one `&&`, so every path is reachable for path coverage.
        if (null !== $storedAt) {
            if ($storedAt > $reading->getAt()) {
                return;
            }
        }

        $sensor->setHumidity($reading->getValue())->setHumidityAt($reading->getAt());
    }
}
