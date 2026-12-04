<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use DateTimeImmutable;

/**
 * One measurement one sensor reported: which sensor, what it measured, the
 * value and when. The label and room are what the hub and the Pi know the
 * sensor as, when they say.
 */
interface ReadingInterface
{
    public function getAt(): DateTimeImmutable;

    public function getDeviceId(): string;

    public function getLabel(): ?string;

    public function getMeasurement(): string;

    public function getRoom(): ?string;

    public function getValue(): float;
}
