<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\Database\Entity\SmartThingsSensorInterface;

/**
 * Writes one kind of measurement onto a sensor's stored reading. Supporting a
 * new kind is a new applier, registered by name in index.php.
 */
interface MeasurementApplierInterface
{
    public const string MEASUREMENT_HUMIDITY = 'humidity';
    public const string MEASUREMENT_TEMPERATURE = 'temperature';

    /**
     * Keeps whichever is newer: a reading older than the one already stored
     * (a retry arriving late) leaves the sensor as it is.
     */
    public function apply(SmartThingsSensorInterface $sensor, ReadingInterface $reading): void;
}
