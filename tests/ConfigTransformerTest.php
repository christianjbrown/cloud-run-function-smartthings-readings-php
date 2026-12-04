<?php

declare(strict_types=1);

namespace ChristianBrown\SmartThingsReadings\Tests;

use ChristianBrown\CloudRunFunction\FunctionConfigInterface;
use ChristianBrown\CloudRunFunction\FunctionConfigTransformerInterface;
use ChristianBrown\SmartThingsReadings\Config;
use ChristianBrown\SmartThingsReadings\ConfigTransformer;
use ChristianBrown\SmartThingsReadings\ConfigTransformerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(Config::class)]
#[CoversClass(ConfigTransformer::class)]
final class ConfigTransformerTest extends TestCase
{
    public function testTransform(): void
    {
        $env = [
            ConfigTransformerInterface::ENV_DATABASE_DSN => 'test-database-dsn',
            ConfigTransformerInterface::ENV_STALE_AFTER_SECONDS => '3600',
        ];
        $functionConfig = self::createStub(FunctionConfigInterface::class);
        $functionConfigTransformer = self::createMock(FunctionConfigTransformerInterface::class);
        $functionConfigTransformer->expects(self::once())
            ->method('transform')
            ->with($env)
            ->willReturn($functionConfig);

        $actual = (new ConfigTransformer($functionConfigTransformer))->transform($env);

        self::assertSame('test-database-dsn', $actual->getDatabaseDsn());
        self::assertSame($functionConfig, $actual->getFunctionConfig());
        self::assertSame(3600, $actual->getStaleAfterSeconds());
    }

    #[DataProvider('provideTransformRefusesAMissingDsnCases')]
    public function testTransformRefusesAMissingDsn(mixed $dsn): void
    {
        $transformer = new ConfigTransformer(self::createStub(FunctionConfigTransformerInterface::class));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('SMARTTHINGS_DATABASE_DSN not set or not a string');

        $transformer->transform([ConfigTransformerInterface::ENV_DATABASE_DSN => $dsn]);
    }

    /**
     * @return iterable<string, array{0: mixed}>
     */
    public static function provideTransformRefusesAMissingDsnCases(): iterable
    {
        yield 'missing' => [null];
        yield 'not a string' => [42];
    }

    #[DataProvider('provideTransformRefusesStaleAfterSecondsThatAreNotWholeSecondsCases')]
    public function testTransformRefusesStaleAfterSecondsThatAreNotWholeSeconds(mixed $seconds): void
    {
        $transformer = new ConfigTransformer(self::createStub(FunctionConfigTransformerInterface::class));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('STALE_AFTER_SECONDS is not a whole number of seconds');

        $transformer->transform([
            ConfigTransformerInterface::ENV_DATABASE_DSN => 'test-database-dsn',
            ConfigTransformerInterface::ENV_STALE_AFTER_SECONDS => $seconds,
        ]);
    }

    /**
     * @return iterable<string, array{0: mixed}>
     */
    public static function provideTransformRefusesStaleAfterSecondsThatAreNotWholeSecondsCases(): iterable
    {
        yield 'not a string' => [42];
        yield 'not a whole number' => ['1.5'];
    }

    public function testTransformUsesTheDefaultStaleAfterSecondsWhenUnset(): void
    {
        $actual = (new ConfigTransformer(self::createStub(FunctionConfigTransformerInterface::class)))
            ->transform([ConfigTransformerInterface::ENV_DATABASE_DSN => 'test-database-dsn']);

        self::assertSame(ConfigTransformerInterface::DEFAULT_STALE_AFTER_SECONDS, $actual->getStaleAfterSeconds());
    }
}
