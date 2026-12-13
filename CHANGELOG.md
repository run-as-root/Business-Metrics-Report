# Changelog

## 1.1.0 - 2026-12-13

### Added

- Choose a website or store view and the order states to include in reports. The defaults remain all stores and positive totals for orders currently in `processing`.
- Preview daily or weekly reports with `bin/magento metrics:preview --date=YYYY-MM-DD`. The output includes the time windows, alert decision, email content and Slack messages. No notifications are sent.
- Custom collectors can implement `ScopedMetricCollectorInterface` to receive the report scope and base currency.

### Fixed

- Revenue, order counts and decline alerts now compare each base currency separately. Both email and Slack identify the selected scope and currency.
- Daily and weekly comparisons now cover complete local calendar periods, including 23-hour and 25-hour days.

## 1.0.1 - 2026-11-30

### Changed

- The admin configuration tab and the email footer now use the company name `run_as_root GmbH`
- README shows real report screenshots

## 1.0.0 - 2026-09-15

Initial release.

### Added

- Daily and weekly cron jobs reporting revenue and order count metrics, with independently configurable schedules
- Historical comparisons for every metric against week-ago, month-ago, and year-ago values, using store timezone date ranges
- Slack notification channel: a Block Kit summary message followed by the full detailed report as a thread reply
- Email notification channel: an HTML report sent to any number of recipients via Magento's `TransportBuilder`
- Fluctuation-only mode to skip all notification channels for a run unless a metric's week-over-week decline crosses a configurable threshold
- Fluctuation warning banner in the Slack summary message when a metric's week-over-week decline crosses the configured threshold
- Admin configuration under **Stores → Configuration → Run as Root → Business Metrics Report** for enabling reports, cron schedules, Slack credentials, email recipients, and fluctuation thresholds
- Extension points for custom metric collectors (`MetricCollectorInterface`), notification channels (`NotificationChannelInterface`), Slack report formatters (`SlackReportFormatterInterface`), email report formatters (`EmailReportFormatterInterface`), and the metrics collection strategy (`MetricsCollectionStrategyInterface`)
- Built-in revenue and order count collectors, aggregating `processing` orders with a non-zero grand total across the entire installation
