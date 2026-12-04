<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\Database\Entity\SmartThingsSensorInterface;
use DateTimeImmutable;

use function array_filter;
use function array_map;
use function array_sum;
use function count;
use function sprintf;

/**
 * Averages the sensors' latest values, leaving out any sensor that has never
 * reported that measurement or last reported it too long ago.
 */
final class SensorAverageCalculator implements SensorAverageCalculatorInterface
{
    private const string MODIFY_SECONDS_AGO_SPRINTF = '-%d seconds';
    private int $staleAfterSeconds;

    public function __construct(int $staleAfterSeconds)
    {
        $this->staleAfterSeconds = $staleAfterSeconds;
    }

    /**
     * @param list<SmartThingsSensorInterface> $sensors
     */
    public function averageHumidity(array $sensors, DateTimeImmutable $now): ?float
    {
        return $this->average(array_map(
            static fn (SmartThingsSensorInterface $sensor): array => [$sensor->getHumidity(), $sensor->getHumidityAt()],
            $sensors
        ), $now);
    }

    /**
     * @param list<SmartThingsSensorInterface> $sensors
     */
    public function averageTemperature(array $sensors, DateTimeImmutable $now): ?float
    {
        return $this->average(array_map(
            static fn (SmartThingsSensorInterface $sensor): array => [$sensor->getTemperature(), $sensor->getTemperatureAt()],
            $sensors
        ), $now);
    }

    /**
     * @param list<array{0: ?float, 1: ?DateTimeImmutable}> $measurements value and when it was reported
     */
    private function average(array $measurements, DateTimeImmutable $now): ?float
    {
        $oldest = $now->modify(sprintf(self::MODIFY_SECONDS_AGO_SPRINTF, $this->staleAfterSeconds));
        $values = array_filter(array_map(
            static fn (array $measurement): ?float => self::liveValue($measurement[0], $measurement[1], $oldest),
            $measurements
        ), static fn (?float $value): bool => null !== $value);

        if ([] === $values) {
            return null;
        }

        return array_sum($values) / count($values);
    }

    private static function liveValue(?float $value, ?DateTimeImmutable $at, DateTimeImmutable $oldest): ?float
    {
        if (null === $at) {
            return null;
        }

        if ($at < $oldest) {
            return null;
        }

        return $value;
    }
}
