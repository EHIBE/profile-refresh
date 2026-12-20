# FansAPI Observability

- Purpose: log schema, redaction, tracing one profile and the M- metric definitions.
- Read before: RefreshLogContext, config/logging.php, WorkloadReportCommand, any alert or metric.
- Owner ticket: PRF-10 (logging). PRF-11 implements the metrics in the report.

## Log channel

| Key       | Value                                                  |
| --------- | ------------------------------------------------------ |
| Channel   | refresh in config/logging.php                          |
| Driver    | single                                                 |
| Path      | storage/logs/refresh.log                               |
| Formatter | Monolog\Formatter\JsonFormatter, one JSON object per line |
| Level     | info                                                   |
| Processor | App\Shared\Logging\RedactSecretsProcessor (planned, PRF-10) |

- Context is set once per job by the RefreshLogContext job middleware with Log::withContext (search-docs: Logging, Contextual Information, which points to job middleware for queued jobs).
- Wiring the processor through the channel processors key is UNVERIFIED. The fallback is a tap class that pushes the processor, per search-docs: Logging, Customizing Monolog for Channels.
- In Docker the project folder is bind mounted, so the host sees the same storage/logs/refresh.log.
