<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\UserFriendlyException\UserFriendlyException;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

use function is_array;
use function is_float;
use function is_int;
use function is_string;
use function mb_strlen;
use function sprintf;

/**
 * Turns one entry of the request's readings into a Reading, refusing anything
 * malformed with a message the caller sees.
 */
final class ReadingTransformer implements ReadingTransformerInterface
{
    private const string TIMEZONE_UTC = 'UTC';

    public function transform(mixed $entry): ReadingInterface
    {
        if (!is_array($entry)) {
            throw new UserFriendlyException('Each reading must be an object');
        }

        return new Reading(
            self::requiredString($entry, self::KEY_DEVICE_ID, self::MAX_DEVICE_ID_LENGTH),
            self::optionalString($entry, self::KEY_LABEL, self::MAX_NAME_LENGTH),
            self::optionalString($entry, self::KEY_ROOM, self::MAX_NAME_LENGTH),
            self::requiredString($entry, self::KEY_MEASUREMENT, self::MAX_NAME_LENGTH),
            self::number($entry, self::KEY_VALUE),
            self::time($entry, self::KEY_AT),
        );
    }

    /**
     * @param mixed[] $entry
     */
    private static function number(array $entry, string $key): float
    {
        $value = $entry[$key] ?? null;

        if (is_int($value)) {
            return (float) $value;
        }

        if (is_float($value)) {
            return $value;
        }

        throw new UserFriendlyException(sprintf('%s must be a number', $key));
    }

    /**
     * @param mixed[] $entry
     */
    private static function optionalString(array $entry, string $key, int $maxLength): ?string
    {
        if (!isset($entry[$key])) {
            return null;
        }

        return self::requiredString($entry, $key, $maxLength);
    }

    /**
     * @param mixed[] $entry
     */
    private static function requiredString(array $entry, string $key, int $maxLength): string
    {
        $value = $entry[$key] ?? null;

        if (!is_string($value)) {
            throw new UserFriendlyException(sprintf('%s must be a string', $key));
        }

        if ('' === $value) {
            throw new UserFriendlyException(sprintf('%s must not be empty', $key));
        }

        if (mb_strlen($value) > $maxLength) {
            throw new UserFriendlyException(sprintf('%s must be at most %d characters', $key, $maxLength));
        }

        return $value;
    }

    /**
     * @param mixed[] $entry
     */
    private static function time(array $entry, string $key): DateTimeImmutable
    {
        $value = $entry[$key] ?? null;

        if (!is_string($value)) {
            throw new UserFriendlyException(sprintf('%s must be an ISO 8601 time', $key));
        }

        $time = DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $value);

        if (!$time instanceof DateTimeImmutable) {
            throw new UserFriendlyException(sprintf('%s must be an ISO 8601 time', $key));
        }

        return $time->setTimezone(new DateTimeZone(self::TIMEZONE_UTC));
    }
}
