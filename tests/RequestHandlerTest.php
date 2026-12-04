<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings\Tests;

use ChristianBrown\CloudRunFunction\CloudRunFunctionInterface;
use ChristianBrown\CloudRunFunction\FunctionConfigInterface;
use ChristianBrown\CloudRunFunction\JsonErrorResponseInterface;
use ChristianBrown\CloudRunFunction\JsonResponseFactoryInterface;
use ChristianBrown\CloudRunFunction\ResponseInterface as FunctionResponseInterface;
use ChristianBrown\SmartThingsReadings\CloudRunFunctionFactoryInterface;
use ChristianBrown\SmartThingsReadings\RequestHandler;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;

use function ini_set;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

#[CoversClass(RequestHandler::class)]
final class RequestHandlerTest extends TestCase
{
    /**
     * @throws Exception
     */
    public function testReturnsTheCloudRunFunctionResponseOnSuccess(): void
    {
        $request = self::createStub(ServerRequestInterface::class);
        $expectedResponse = self::createStub(FunctionResponseInterface::class);

        $cloudFunction = $this->createMock(CloudRunFunctionInterface::class);
        $cloudFunction->expects(self::once())
            ->method('run')
            ->with($request)
            ->willReturn($expectedResponse);

        $cloudFunctionFactory = $this->createMock(CloudRunFunctionFactoryInterface::class);
        $cloudFunctionFactory->expects(self::once())
            ->method('create')
            ->willReturn($cloudFunction);

        $functionConfig = self::createStub(FunctionConfigInterface::class);

        $requestHandler = new RequestHandler($cloudFunctionFactory, $functionConfig, self::createStub(JsonResponseFactoryInterface::class));

        self::assertSame($expectedResponse, $requestHandler->handle($request));
    }

    /**
     * @throws Exception
     */
    public function testReturnsTheJsonErrorEnvelopeWhenTheFactoryThrows(): void
    {
        $request = self::createStub(ServerRequestInterface::class);

        // A failure while the factory builds the function, before the CloudRunFunction
        // exists, still has to come back as the framework's JSON error envelope.
        $cloudFunctionFactory = self::createStub(CloudRunFunctionFactoryInterface::class);
        $cloudFunctionFactory->method('create')
            ->willThrowException(new RuntimeException('database unreachable'));

        $functionConfig = self::createStub(FunctionConfigInterface::class);

        $errorResponse = self::createStub(FunctionResponseInterface::class);
        $responseFactory = self::createMock(JsonResponseFactoryInterface::class);
        $responseFactory->expects(self::once())
            ->method('error')
            ->with($functionConfig, CloudRunFunctionInterface::ERROR_UNHANDLED, JsonErrorResponseInterface::DEFAULT_ERROR_STATUS_CODE, '')
            ->willReturn($errorResponse);

        $requestHandler = new RequestHandler($cloudFunctionFactory, $functionConfig, $responseFactory);

        // The handler logs the cause via error_log() for Cloud Logging; divert it to a
        // temp file so the strict-output check does not see it as unexpected output.
        $errorLog = (string) tempnam(sys_get_temp_dir(), 'request-handler-test');
        $previousErrorLog = (string) ini_set('error_log', $errorLog);

        try {
            $response = $requestHandler->handle($request);
        } finally {
            ini_set('error_log', $previousErrorLog);
            unlink($errorLog);
        }

        self::assertSame($errorResponse, $response);
    }
}
