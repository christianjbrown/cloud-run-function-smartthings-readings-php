<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use DateTimeImmutable;

final class Reading implements ReadingInterface
{
    private DateTimeImmutable $at;
    private string $deviceId;
    private ?string $label;
    private string $measurement;
    private ?string $room;
    private float $value;

    public function __construct(string $deviceId, ?string $label, ?string $room, string $measurement, float $value, DateTimeImmutable $at)
    {
        $this->deviceId = $deviceId;
        $this->label = $label;
        $this->room = $room;
        $this->measurement = $measurement;
        $this->value = $value;
        $this->at = $at;
    }

    public function getAt(): DateTimeImmutable
    {
        return $this->at;
    }

    public function getDeviceId(): string
    {
        return $this->deviceId;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function getMeasurement(): string
    {
        return $this->measurement;
    }

    public function getRoom(): ?string
    {
        return $this->room;
    }

    public function getValue(): float
    {
        return $this->value;
    }
}
