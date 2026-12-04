<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\UserFriendlyException\UserFriendlyException;
use JsonException;
use Psr\Http\Message\ServerRequestInterface;

use function array_is_list;
use function array_map;
use function is_array;
use function json_decode;
use function sprintf;

use const JSON_THROW_ON_ERROR;

/**
 * Reads the request body: a JSON object whose `readings` list holds one entry
 * per measurement. An empty body is no readings at all, which is what the
 * deploy's smoke test sends.
 */
final class ReadingsParser implements ReadingsParserInterface
{
    private const int JSON_DEPTH = 8;
    private ReadingTransformerInterface $readingTransformer;

    public function __construct(ReadingTransformerInterface $readingTransformer)
    {
        $this->readingTransformer = $readingTransformer;
    }

    /**
     * @return list<ReadingInterface>
     */
    public function parse(ServerRequestInterface $request): array
    {
        $body = (string) $request->getBody();

        if ('' === $body) {
            return [];
        }

        return array_map($this->readingTransformer->transform(...), self::readingsList($body));
    }

    /**
     * @return list<mixed>
     */
    private static function readingsList(string $body): array
    {
        try {
            $decoded = json_decode($body, true, self::JSON_DEPTH, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new UserFriendlyException('The body is not valid JSON');
        }

        if (!is_array($decoded)) {
            throw new UserFriendlyException(sprintf('The body must be an object with a %s list', self::KEY_READINGS));
        }

        $readings = $decoded[self::KEY_READINGS] ?? null;

        if (!is_array($readings)) {
            throw new UserFriendlyException(sprintf('The body must be an object with a %s list', self::KEY_READINGS));
        }

        if (!array_is_list($readings)) {
            throw new UserFriendlyException(sprintf('The body must be an object with a %s list', self::KEY_READINGS));
        }

        return $readings;
    }
}
