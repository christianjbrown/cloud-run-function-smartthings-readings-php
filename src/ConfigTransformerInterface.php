<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

interface ConfigTransformerInterface
{
    /**
     * How old a sensor's reading may be and still count towards the house
     * average, when STALE_AFTER_SECONDS is not set: a day, the same as the
     * climate function marks a reading stale.
     */
    public const int DEFAULT_STALE_AFTER_SECONDS = 86400;
    public const string ENV_DATABASE_DSN = 'SMARTTHINGS_DATABASE_DSN';
    public const string ENV_STALE_AFTER_SECONDS = 'STALE_AFTER_SECONDS';

    /**
     * @param mixed[] $env
     */
    public function transform(array $env): ConfigInterface;
}
