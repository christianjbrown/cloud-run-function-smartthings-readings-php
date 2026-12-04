# CLAUDE.md

Guidance for working in this repository. Match the existing conventions exactly: the codebase is small,
uniform and opinionated, and new code should be indistinguishable from what is here.

## What this is

A deployable Google Cloud Run function (PHP 8.5+, `php85` runtime) that stores SmartThings sensor
readings forwarded from the hub by way of a receiver on the home network. It writes each sensor's latest
reading to `smartthings_sensors` and a house-average row to `smartthings_climate`, through the shared
`christianjbrown/christianbrown-database-orm` package. It never reads the SmartThings cloud API.

`index.php` is the composition root: it builds the config, then inside an anonymous
`CloudRunFunctionFactoryInterface` builds the entity manager and the object graph, so `RequestHandler`
can turn a failure there into the framework's JSON error envelope.

The request flow is `ErrorLoggingDataProvider` (logs unexpected failures, which the framework would
otherwise swallow) around `DataProvider`: `ReadingsParser` and `ReadingTransformer` turn the body into
`Reading`s, `SensorUpdater` applies them to stored sensors through a `MeasurementApplierInterface` per
measurement (`TemperatureApplier`, `HumidityApplier`), `SmartThingsSensorRecorder` saves them, and
`HouseClimateRecorder` writes the average from `SensorAverageCalculator`. A new measurement is a new
applier registered by name in `index.php`.

Database failures are deliberately not caught: the caller gets a 500 and sends the batch again.

## Commands

Binaries install into `bin/`. This app commits `composer.lock`.

| Task | Command |
| --- | --- |
| Every CI check (style, PHPStan, tests, 100% coverage) | `composer ci` |
| Run tests + coverage (opens HTML report) | `composer test` |
| Static analysis | `composer stan` |
| Check / fix code style | `composer check-style` / `composer fix-style` |
| Run locally (Functions Framework) | `composer start` |

Run `composer fix-style`, then `composer ci`, before finishing. The pre-push hook runs `composer ci`.

## Conventions (follow all of these)

- `declare(strict_types=1);` on every file.
- Every concrete class is `final` and implements a matching interface. Public constants live on the
  interface (`ENV_*`, `KEY_*`, `MEASUREMENT_*`); private ones on the class. No magic literals.
- No constructor property promotion. Members ordered alphabetically.
- A method that does not use `$this` is `static`.
- Import functions explicitly (`use function sprintf;`).
- Settings come from the environment through `ConfigTransformer`; services never read the environment.
- Caller mistakes throw `UserFriendlyException`, whose message the framework returns.

## Testing

- Keep line, branch, method, class and path coverage at 100%. Split compound conditions into
  sequential or nested `if`s, and prefer `array_map`/`array_reduce` with a closure to `foreach`, where
  Xdebug reports paths no input can take.
- Every test class needs `#[CoversClass]`. Double collaborators through their interfaces.
- `EntryPointTest` boots `index.php` against a database that refuses connections, so a wiring mistake
  fails here rather than after a deploy.
