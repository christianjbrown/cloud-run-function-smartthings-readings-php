<?php

declare(strict_types=1);

date_default_timezone_set('UTC');

use ChristianBrown\CloudRunFunction\AllowOriginResolver;
use ChristianBrown\CloudRunFunction\CacheHeaderBuilder;
use ChristianBrown\CloudRunFunction\CloudRunFunctionFactory;
use ChristianBrown\CloudRunFunction\CloudRunFunctionFactoryInterface as LibraryCloudRunFunctionFactoryInterface;
use ChristianBrown\CloudRunFunction\CloudRunFunctionInterface;
use ChristianBrown\CloudRunFunction\CorsHeaderBuilder;
use ChristianBrown\CloudRunFunction\JsonResponseFactory;
use ChristianBrown\CloudRunFunction\ResponseBodyBuilder;
use ChristianBrown\Database\ClimateMeasurementRecorder;
use ChristianBrown\Database\EntityManagerFactory;
use ChristianBrown\Database\SmartThingsSensorReader;
use ChristianBrown\Database\SmartThingsSensorRecorder;
use ChristianBrown\SmartThingsReadings\CloudRunFunctionFactoryInterface;
use ChristianBrown\SmartThingsReadings\ConfigInterface;
use ChristianBrown\SmartThingsReadings\ConfigTransformer;
use ChristianBrown\SmartThingsReadings\DataProvider;
use ChristianBrown\SmartThingsReadings\ErrorLoggingDataProvider;
use ChristianBrown\SmartThingsReadings\HouseClimateRecorder;
use ChristianBrown\SmartThingsReadings\HumidityApplier;
use ChristianBrown\SmartThingsReadings\MeasurementApplierInterface;
use ChristianBrown\SmartThingsReadings\ReadingsParser;
use ChristianBrown\SmartThingsReadings\ReadingTransformer;
use ChristianBrown\SmartThingsReadings\RequestHandler;
use ChristianBrown\SmartThingsReadings\SensorAverageCalculator;
use ChristianBrown\SmartThingsReadings\SensorUpdater;
use ChristianBrown\SmartThingsReadings\TemperatureApplier;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\Clock\NativeClock;

function run(ServerRequestInterface $request): ResponseInterface
{
    $libraryFactory = new CloudRunFunctionFactory();
    $config = (new ConfigTransformer($libraryFactory->createConfigTransformer()))->transform(getenv());

    // The object graph is built inside the factory, so that RequestHandler::handle()
    // wraps it in the same try/catch as CloudRunFunction::run() and a failure there
    // returns the framework's JSON error envelope rather than a bare 500.
    $cloudFunctionFactory = new class ($config, $libraryFactory) implements CloudRunFunctionFactoryInterface {
        private ConfigInterface $config;
        private LibraryCloudRunFunctionFactoryInterface $libraryFactory;

        public function __construct(ConfigInterface $config, LibraryCloudRunFunctionFactoryInterface $libraryFactory)
        {
            $this->config = $config;
            $this->libraryFactory = $libraryFactory;
        }

        public function create(): CloudRunFunctionInterface
        {
            $entityManager = (new EntityManagerFactory($this->config->getDatabaseDsn()))->getEntityManager();
            $sensorReader = new SmartThingsSensorReader($entityManager);

            $dataProvider = new ErrorLoggingDataProvider(new DataProvider(
                new ReadingsParser(new ReadingTransformer()),
                new SensorUpdater([
                    MeasurementApplierInterface::MEASUREMENT_HUMIDITY => new HumidityApplier(),
                    MeasurementApplierInterface::MEASUREMENT_TEMPERATURE => new TemperatureApplier(),
                ], $sensorReader),
                new SmartThingsSensorRecorder($entityManager),
                new HouseClimateRecorder(
                    $sensorReader,
                    new SensorAverageCalculator($this->config->getStaleAfterSeconds()),
                    new ClimateMeasurementRecorder($entityManager),
                    new NativeClock()
                ),
            ));

            return $this->libraryFactory->create($dataProvider, $this->config->getFunctionConfig());
        }
    };

    $requestHandler = new RequestHandler(
        $cloudFunctionFactory,
        $config->getFunctionConfig(),
        new JsonResponseFactory(new ResponseBodyBuilder(), new CorsHeaderBuilder(new AllowOriginResolver()), new CacheHeaderBuilder(), new NativeClock())
    );

    return $requestHandler->handle($request);
}
