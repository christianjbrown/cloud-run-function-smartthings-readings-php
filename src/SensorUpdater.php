<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\Database\Entity\SmartThingsSensor;
use ChristianBrown\Database\Entity\SmartThingsSensorInterface;
use ChristianBrown\Database\SmartThingsSensorFinderInterface;
use ChristianBrown\UserFriendlyException\UserFriendlyException;

use function array_reduce;
use function array_values;
use function sprintf;

/**
 * Applies a batch of readings to the stored sensors: loads each sensor once,
 * starts a new one for a device it has not seen, keeps the label and room up
 * to date, and hands each measurement to the applier registered for it.
 */
final class SensorUpdater implements SensorUpdaterInterface
{
    /**
     * @var array<string, MeasurementApplierInterface> keyed by measurement name
     */
    private array $appliers;
    private SmartThingsSensorFinderInterface $sensorFinder;

    /**
     * @param array<string, MeasurementApplierInterface> $appliers keyed by measurement name
     */
    public function __construct(array $appliers, SmartThingsSensorFinderInterface $sensorFinder)
    {
        $this->sensorFinder = $sensorFinder;
        $this->appliers = $appliers;
    }

    /**
     * @param list<ReadingInterface> $readings
     *
     * @return list<SmartThingsSensorInterface>
     */
    public function update(array $readings): array
    {
        return array_values(array_reduce(
            $readings,
            fn (array $sensors, ReadingInterface $reading): array => $this->applyReading($sensors, $reading),
            []
        ));
    }

    private function applierFor(ReadingInterface $reading): MeasurementApplierInterface
    {
        $applier = $this->appliers[$reading->getMeasurement()] ?? null;

        if (null === $applier) {
            throw new UserFriendlyException(sprintf('Unknown measurement: %s', $reading->getMeasurement()));
        }

        return $applier;
    }

    /**
     * @param array<string, SmartThingsSensorInterface> $sensors the sensors touched so far, by device id
     *
     * @return array<string, SmartThingsSensorInterface>
     */
    private function applyReading(array $sensors, ReadingInterface $reading): array
    {
        $applier = $this->applierFor($reading);
        $deviceId = $reading->getDeviceId();
        $sensors[$deviceId] ??= $this->load($deviceId);
        self::rename($sensors[$deviceId], $reading);
        $applier->apply($sensors[$deviceId], $reading);

        return $sensors;
    }

    private function load(string $deviceId): SmartThingsSensorInterface
    {
        return $this->sensorFinder->find($deviceId) ?? (new SmartThingsSensor())->setDeviceId($deviceId);
    }

    private static function rename(SmartThingsSensorInterface $sensor, ReadingInterface $reading): void
    {
        $sensor->setLabel($reading->getLabel() ?? $sensor->getLabel());
        $sensor->setRoom($reading->getRoom() ?? $sensor->getRoom());
    }
}
