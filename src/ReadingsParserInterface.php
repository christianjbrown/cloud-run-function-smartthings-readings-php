<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use Psr\Http\Message\ServerRequestInterface;

interface ReadingsParserInterface
{
    public const string KEY_READINGS = 'readings';

    /**
     * @return list<ReadingInterface>
     */
    public function parse(ServerRequestInterface $request): array;
}
