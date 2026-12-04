<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\CloudRunFunction\FunctionConfigTransformerInterface;
use RuntimeException;

use function ctype_digit;
use function is_string;
use function sprintf;

final class ConfigTransformer implements ConfigTransformerInterface
{
    private FunctionConfigTransformerInterface $functionConfigTransformer;

    public function __construct(FunctionConfigTransformerInterface $functionConfigTransformer)
    {
        $this->functionConfigTransformer = $functionConfigTransformer;
    }

    /**
     * @param mixed[] $env
     */
    public function transform(array $env): ConfigInterface
    {
        $databaseDsn = self::extractRequiredString($env, self::ENV_DATABASE_DSN);
        $staleAfterSeconds = self::extractOptionalSeconds($env, self::ENV_STALE_AFTER_SECONDS, self::DEFAULT_STALE_AFTER_SECONDS);
        $functionConfig = $this->functionConfigTransformer->transform($env);

        return new Config($functionConfig, $databaseDsn, $staleAfterSeconds);
    }

    /**
     * @param mixed[] $env
     */
    private static function extractOptionalSeconds(array $env, string $key, int $default): int
    {
        if (empty($env[$key])) {
            return $default;
        }

        // Sequential guards rather than one `||`, so each failure path is
        // reachable on its own for path coverage.
        if (!is_string($env[$key])) {
            throw new RuntimeException(sprintf('%s is not a whole number of seconds', $key));
        }

        if (!ctype_digit($env[$key])) {
            throw new RuntimeException(sprintf('%s is not a whole number of seconds', $key));
        }

        return (int) $env[$key];
    }

    /**
     * @param mixed[] $env
     */
    private static function extractRequiredString(array $env, string $key): string
    {
        if (empty($env[$key])) {
            throw new RuntimeException(sprintf('%s not set or not a string', $key));
        }

        if (!is_string($env[$key])) {
            throw new RuntimeException(sprintf('%s not set or not a string', $key));
        }

        return $env[$key];
    }
}
