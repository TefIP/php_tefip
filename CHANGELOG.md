# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and versions follow
[Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-12-07

### Added

- `TefIP` client with every endpoint of the terminal API: transactions and reversals, order queue (`/card`), sale
  screen (items, payments, discounts, additions, finalize, cancel), questions, display, printing, logs (list, ZIP,
  stream), status, info, restart and notifications.
- Charges and reversals are sent exactly once, ignore the global timeout and report `outcomeUnknown` whenever the
  result cannot be known.
- Amount validation (positive BRL with at most 2 decimals) before sending, without rounding.
- `CurlTransport` behind the `Transport` interface: no retries, no redirects, a new connection per request.
- Typed models and enums for every request and response; dates as `DateTimeImmutable`.

[1.0.0]: https://github.com/TefIP/php_tefip/releases/tag/v1.0.0
