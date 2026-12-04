# SmartThings Readings 🌡️

A tiny Google Cloud Run function that catches temperature and humidity readings from your SmartThings
sensors and files them away in MySQL. No SmartThings cloud API, no polling, no monthly bill.

Here's the trick: custom Edge drivers on the SmartThings hub
([smartthings-edge-climate-drivers](https://github.com/christianjbrown/smartthings-edge-climate-drivers))
send every reading to a little receiver on your home network
([smartthings-relay](https://github.com/christianjbrown/smartthings-relay), on a Raspberry Pi, say). Every few minutes the receiver bundles up whatever's new and
POSTs it here. This function then:

- keeps each sensor's **latest** temperature and humidity, with when it was reported, in
  `smartthings_sensors` (one row per sensor), and
- adds a row to the house's climate history in `smartthings_climate`: the average across every sensor
  that has reported recently.

Something else (like [the function behind a smart home page](https://github.com/christianjbrown/cloud-run-function-smart-home-go)) reads those tables. This one only writes. ✍️

## What it expects 📬

`POST` with the shared secret in `X-Request-Auth` and a JSON body like this:

```json
{
  "readings": [
    {
      "deviceId": "00000000-0000-0000-0000-000000000000",
      "label": "Sample sensor",
      "room": "Sample room",
      "measurement": "temperature",
      "value": 21.5,
      "at": "2026-07-22T14:00:00+00:00"
    }
  ]
}
```

- `measurement` is `temperature` or `humidity`. One entry per measurement.
- `label` and `room` are optional, and a missing one leaves the stored name alone.
- `at` is when the sensor reported it, ISO 8601 with an offset. A reading older than the one already
  stored is ignored, so a late retry can't wind the clock back.

It answers with the usual JSON envelope, `data` holding how many readings and sensors it stored. A
malformed batch gets a 500 with a message saying what was wrong. A database hiccup gets a 500 too, so
the sender just tries again later. An empty body stores nothing and says so, which makes a handy smoke
test. 🔥

## Settings ⚙️

| Variable | What it is |
| --- | --- |
| `SMARTTHINGS_DATABASE_DSN` | Doctrine DSN for the database (required) |
| `STALE_AFTER_SECONDS` | How old a reading can be and still count towards the house average. Default `86400`, a day |
| `REQUIRED_HEADER_KEY` / `REQUIRED_HEADER_VALUE` | The secret header callers must send |
| `K_REVISION` | Set by Cloud Run, echoed back as `version` |

## Running the checks 🧪

```bash
composer install
```

```bash
composer ci
```

That's code style, PHPStan at max, and PHPUnit with a 100% floor on lines, branches and paths. The
pre-push hook runs the same thing, and so does CI.

## Deploying 🚀

Merging to `main` deploys through `.github/workflows/deploy.yml` once CI passes, using Workload Identity
Federation. The repo needs the Actions variables `GCP_PROJECT_ID`, `GCP_WIF_POOL`, `GCP_WIF_PROVIDER`,
`GCP_SERVICE_ACCOUNT` and `GCP_CLOUD_FUNCTION_ENDPOINT`, plus the `SMARTTHINGS_READINGS_AUTH` secret
for the smoke test. Secret Manager needs `SMARTTHINGS_DATABASE_DSN` and `SMARTTHINGS_READINGS_AUTH`.
Without `GCP_PROJECT_ID` the deploy skips itself, so a fork's CI stays green.

The deploy action leaves the Cloud SQL attachment alone, so after the very first deploy, attach your
instance once by hand and every later revision keeps it:

```bash
gcloud run services update <function-name> --region=<region> --set-cloudsql-instances=<project:region:instance>
```

## License

MIT. Go wild. 🎉
