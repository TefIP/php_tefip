# Changelog

## 1.0.0

First release.

### Added
- `transaction` (charge, query, history) and `reversal`, with `callerName`
- `card` order queue and `CardRequest` factories
- `sale`, `saleItem`, `salePayment`, `saleDiscount`, `saleAddition`, `saleFinalize`, `saleCancel`
- `ask`, `askForm`, `askCancel`, `display*`, `print*`, `notification`
- `status`, `info`, `restart`, `log` (list, ZIP download, live stream)
- Exceptions `ValidationException`, `RequestException` and `UnexpectedResponseException`, with `outcomeUnknown`
- `Money::toChargeAmount`: positive BRL amounts with at most 2 decimals, refused before sending, never rounded
- Charges and reversals sent once, without retry or redirect, ignoring the global timeout
- `CurlTransport` behind the `Transport` interface
