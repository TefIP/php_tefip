# php_tefip

PHP SDK (`tefip/sdk` on Packagist) for communicating with TEF IP payment terminals over HTTP.

## Code style
- Functions: 4-20 lines. Split if longer.
- Files: under 500 lines. Split by responsibility.
- One thing per function, one responsibility per class (SRP).
- Names: specific and unique. Avoid `data`, `handler`, `Manager`.
- Types: explicit everywhere. `declare(strict_types=1)` in every file, typed properties, parameters and returns.
  PHPDoc only to state types PHP cannot express (`list<X>`, `array<string, mixed>`, generics).
- Fixed values are backed enums. Value objects are `final readonly` classes.
- No code duplication. Extract shared logic into a class or method.
- Early returns over nested ifs. Max 2 levels of indentation.
- Exception messages name the field and the expected shape, never the received value.
- PSR-4 autoload (`TefIP\` => `src/`), PER coding style through PHP-CS-Fixer.

## Comments
- No narrative comments in code. Name things instead. PHPDoc carries types only.

## Tests
- TDD: Red, Green, Refactor. No production code without a failing test first; a bug fix starts with a regression test.
- Every public method gets a test. Test names are English sentences in camelCase (`sendsTheChargeOnce`).
- Mock data and fakes never live inside a test file: fixtures in `testing/Fixture/`, fakes in `testing/Fake/`.
- External I/O is faked through `TefIP\Testing\Fake\FakeTransport`; `CurlTransport` is tested against the PHP
  built-in server (`testing/Server/`), one server per test.
- Tests must be F.I.R.S.T: fast, independent, repeatable, self-validating, timely. PHPUnit runs in random order.

## Dependencies
- Production: only `ext-curl` and `ext-json`. Never add a runtime package.
- Inject dependencies through the constructor. HTTP goes through `TefIP\Transport\Transport`.

## Structure
```
src/
├── TefIP.php        # client: one public readonly property per endpoint
├── Money.php        # amount validation (toChargeAmount)
├── Enum/            # backed enums of the API
├── Exception/       # TefIPException, ValidationException, RequestException, UnexpectedResponseException
├── Internal/        # Requester, Call, JsonCodec, JsonObject, PathSegment, CurlExchange... (not public API)
├── Model/           # request and response value objects, by area
├── Resource/        # one class per endpoint family
└── Transport/       # Transport interface, CurlTransport, request/response
testing/             # fakes, fixtures, local server, contract helpers (dev only)
tests/               # unit, contract (tests/Contract) and end-to-end (tests/EndToEnd) suites
example/checkout.php
```

## Logging
- The SDK does not log. Never put the password, the `Authorization` header or charge data in an exception message,
  `__debugInfo` or anything a caller may log.

## Project Overview

- **Package**: `tefip/sdk`, namespace `TefIP\`, PHP >= 8.3, MIT, DJSYSTEM.
- **Server**: the TEF IP app, sibling repo `../tefip`. Its contract is `specs/openapi.bundle.yaml`, copied to
  `tests/Contract/openapi.bundle.yaml` by `composer spec:sync`. When the spec and the server code disagree, the
  server code (`lib/src/api/`) wins.
- **Version**: comes from the git tag (`v1.0.0`); `composer.json` has no `version` field.

## Commands

```bash
composer install
composer check        # validate --strict, cs (check), analyse (PHPStan max), test (unit suite)
composer cs:fix
composer spec:sync
vendor/bin/phpunit --testsuite end-to-end   # needs TEFIP_E2E_URL, never port 9050
```

## Architecture

`TefIP` builds one `Internal\Requester` (base URL, headers, global timeout, transport) and hands it to every resource.
A resource builds an `Internal\Call` (method, path, query, headers, body, content type, `movesMoney`,
`waitsForPerson`) and asks the requester for `json`, `bytes` or `lines`.

- Status 2xx is success. Anything else becomes `RequestException` through `Internal\StatusError`.
- Response JSON is read through `Internal\JsonObject`; a missing field, a wrong type or an unknown enum value becomes
  `UnexpectedResponseException`.
- A transport failure becomes `RequestException` with `statusCode = -1`; a foreign exception's message is not copied.

## Money rules (do not weaken)

- Charge (`POST /transaction`) and reversal (`POST /transaction/{referenceId}/reversal`) are `movesMoney`: sent once,
  no retry, no redirect, no connection reuse (`FORBID_REUSE`, `FRESH_CONNECT`).
- `outcomeUnknown = true` on transport failure, timeout, unreadable 2xx, HTTP 408 and 5xx. The only known 503 is the
  terminal's busy body `{"code":503,"message":...}` with an integer `code`; a proxy or relay 503 is unknown.
- Charge, reversal, ask and askForm ignore the global timeout; only a timeout passed in the call applies.
- Amounts: positive BRL, at most 2 decimals, refused before sending, never rounded (`Money::toChargeAmount`).
  JSON is encoded with `serialize_precision = -1` and `JSON_PRESERVE_ZERO_FRACTION`.
- `/transaction` `referenceId` is a plain path segment (no space, accent, `/ ? # %`); `/card` `referenceId` is
  percent-encoded. `callerName` (`X-Caller-Name`) is 1-64 of `A-Za-z0-9 ._-`. A sale entry id cannot be `clear`.

## Endpoints

| Property | Methods | Route |
|----------|---------|-------|
| `transaction` | `post`, `get`, `getAll` | `/transaction` |
| `reversal` | `post` | `/transaction/{referenceId}/reversal` |
| `card` | `post`, `get`, `delete`, `complete` | `/card` |
| `sale` | `get`, `post`, `patch`, `clear` | `/sale` |
| `saleItem` | `post`, `patch`, `delete`, `cancel`, `clear` | `/sale/item` |
| `salePayment`, `saleDiscount`, `saleAddition` | `post`, `patch`, `delete`, `clear` | `/sale/payment`, `/sale/discount`, `/sale/addition` |
| `saleFinalize`, `saleCancel` | `post` | `/sale/finalize`, `/sale/cancel` |
| `ask`, `askForm`, `askCancel` | `post` | `/ask`, `/ask/form`, `/ask/cancel` |
| `displayImage` | `post` (bytes), `postSource` (URL or base64) | `/display/image` |
| `displayText`, `displayCarousel`, `displayClear`, `displayPop` | `post` | `/display/*` |
| `printImage`, `printText`, `printXml`, `printAcbr` | `post` | `/print/*` |
| `log` | `getAll`, `downloadZip`, `stream` | `/logs`, `/logs/zip/download`, `/logs/stream` |
| `status`, `info` | `get` | `/status`, `/info` |
| `restart`, `notification` | `post` | `/restart`, `/notification` |

Content types: JSON by default; `/print/xml` `application/text`; `/print/acbr` `text/plain`; images
`application/octet-stream`. Dates arrive as Unix seconds and become `DateTimeImmutable`.

## Adding an endpoint

1. Run `composer spec:sync`; read the operation in the spec and in the server resource.
2. Fixture in `testing/Fixture/`, failing test in `tests/Resource/`.
3. Model in `src/Model/<Area>/` (`fromJson(JsonObject)` / `jsonSerialize()` without nulls), resource in
   `src/Resource/`, property in `TefIP`.
4. Add the call to `testing/Contract/ContractCalls.php`; `OpenApiContractTest` fails while an operation of the spec
   has no call.
5. `composer check`.

## End-to-end test

`tests/EndToEnd/RealServerTest.php` runs only when `TEFIP_E2E_URL` is set and refuses port 9050. Point it at a TEF IP
server started for the test (loopback, in-memory database, simulated acquirer), never at a terminal in use, never
with real charges.

## Git

- Commit only when asked. One title line, `:emoji: type: summary` in English (`:sparkles: add: log stream`), no
  body, no co-author.
- Never rewrite history or force-push without being asked.
- SemVer. Release: update `CHANGELOG.md`, `composer check`, then tag `vX.Y.Z` and push the tag (only when asked);
  Packagist reads the version from the tag.
