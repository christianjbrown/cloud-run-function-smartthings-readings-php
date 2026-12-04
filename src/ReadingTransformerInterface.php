<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

interface ReadingTransformerInterface
{
    public const string KEY_AT = 'at';
    public const string KEY_DEVICE_ID = 'deviceId';
    public const string KEY_LABEL = 'label';
    public const string KEY_MEASUREMENT = 'measurement';
    public const string KEY_ROOM = 'room';
    public const string KEY_VALUE = 'value';

    /**
     * The longest device id the smartthings_sensors table holds.
     */
    public const int MAX_DEVICE_ID_LENGTH = 64;

    /**
     * The longest label or room the smartthings_sensors table holds.
     */
    public const int MAX_NAME_LENGTH = 255;

    public function transform(mixed $entry): ReadingInterface;
}
