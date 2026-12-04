<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\CloudRunFunction\DataProviderInterface as BaseDataProviderInterface;

interface DataProviderInterface extends BaseDataProviderInterface
{
    public const string KEY_READINGS = 'readings';
    public const string KEY_SENSORS = 'sensors';
}
