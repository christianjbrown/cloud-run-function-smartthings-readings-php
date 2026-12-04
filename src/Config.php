<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\CloudRunFunction\FunctionConfigInterface;

final class Config implements ConfigInterface
{
    private string $databaseDsn;
    private FunctionConfigInterface $functionConfig;
    private int $staleAfterSeconds;

    public function __construct(FunctionConfigInterface $functionConfig, string $databaseDsn, int $staleAfterSeconds)
    {
        $this->functionConfig = $functionConfig;
        $this->databaseDsn = $databaseDsn;
        $this->staleAfterSeconds = $staleAfterSeconds;
    }

    public function getDatabaseDsn(): string
    {
        return $this->databaseDsn;
    }

    public function getFunctionConfig(): FunctionConfigInterface
    {
        return $this->functionConfig;
    }

    public function getStaleAfterSeconds(): int
    {
        return $this->staleAfterSeconds;
    }
}
