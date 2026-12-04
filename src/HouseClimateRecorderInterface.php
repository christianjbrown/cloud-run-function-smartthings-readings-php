<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

interface HouseClimateRecorderInterface
{
    public function record(): void;
}
