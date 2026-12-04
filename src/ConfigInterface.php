<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\CloudRunFunction\FunctionConfigInterface;

interface ConfigInterface
{
    public function getDatabaseDsn(): string;

    public function getFunctionConfig(): FunctionConfigInterface;

    public function getStaleAfterSeconds(): int;
}
