<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\UserFriendlyException\UserFriendlyExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

use function error_log;

/**
 * Logs what went wrong before letting it through. The framework answers an
 * unexpected failure with a generic error and keeps the cause to itself, so
 * without this a database outage would leave nothing in Cloud Logging. A
 * malformed request is the caller's mistake, already in the answer, and is
 * not logged.
 */
final class ErrorLoggingDataProvider implements DataProviderInterface
{
    private DataProviderInterface $dataProvider;

    public function __construct(DataProviderInterface $dataProvider)
    {
        $this->dataProvider = $dataProvider;
    }

    /**
     * @return mixed[]
     */
    public function getData(ServerRequestInterface $request): array
    {
        try {
            return $this->dataProvider->getData($request);
        } catch (UserFriendlyExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            error_log((string) $exception);

            throw $exception;
        }
    }
}
