<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings;

use ChristianBrown\CloudRunFunction\CloudRunFunctionInterface;
use ChristianBrown\CloudRunFunction\FunctionConfigInterface;
use ChristianBrown\CloudRunFunction\JsonErrorResponseInterface;
use ChristianBrown\CloudRunFunction\JsonResponseFactoryInterface;
use ChristianBrown\CloudRunFunction\ResponseInterface as FunctionResponseInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

use function error_log;

final class RequestHandler implements RequestHandlerInterface
{
    private CloudRunFunctionFactoryInterface $cloudFunctionFactory;
    private FunctionConfigInterface $functionConfig;
    private JsonResponseFactoryInterface $responseFactory;

    public function __construct(CloudRunFunctionFactoryInterface $cloudFunctionFactory, FunctionConfigInterface $functionConfig, JsonResponseFactoryInterface $responseFactory)
    {
        $this->cloudFunctionFactory = $cloudFunctionFactory;
        $this->functionConfig = $functionConfig;
        $this->responseFactory = $responseFactory;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $cloudFunction = $this->cloudFunctionFactory->create();

            return $cloudFunction->run($request);
        } catch (Throwable $exception) {
            // Building the database connection happens in the factory, outside
            // CloudRunFunction::run(), so a failure there would otherwise escape as a
            // bare 500. Log the cause for Cloud Logging and answer with the
            // framework's JSON error envelope instead.
            error_log((string) $exception);
            $requestOrigin = $request->getHeaderLine(FunctionResponseInterface::HEADER_KEY_ORIGIN);

            return $this->responseFactory->error($this->functionConfig, CloudRunFunctionInterface::ERROR_UNHANDLED, JsonErrorResponseInterface::DEFAULT_ERROR_STATUS_CODE, $requestOrigin);
        }
    }
}
