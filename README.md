<a name="readme-top"></a>

<h1 align="center">PHP_TEFIP</h1>

<br />

<p align="center">
  PHP SDK for communicating with TEF IP terminals, enabling transactions, printing, and display management.
  <br />
  <a href="https://github.com/TefIP/php_tefip#how-to-use"><strong>Explore the docs »</strong></a>
  <br />
  <br />
  <a href="https://github.com/TefIP/php_tefip/issues">Report Bug</a>
  ·
  <a href="https://github.com/TefIP/php_tefip/pulls">Request Feature</a>
</p>

<br>

<div align='center'>

[![Packagist](https://img.shields.io/packagist/v/tefip/sdk.svg?style=plastic)](https://packagist.org/packages/tefip/sdk)
[![Version](https://img.shields.io/github/v/release/TefIP/php_tefip?style=plastic)](https://github.com/TefIP/php_tefip/releases)
[![CI](https://img.shields.io/github/actions/workflow/status/TefIP/php_tefip/ci.yml?branch=main&label=CI&style=plastic)](https://github.com/TefIP/php_tefip/actions)
[![PHP](https://img.shields.io/badge/php-%3E%3D8.3-777bb4?style=plastic)](https://www.php.net/)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)

</div>

<br>

---

<details>
  <summary>Table of Contents</summary>
  <ol>
    <li><a href="#about-the-project">About The Project</a></li>
    <li><a href="#platform-support">Platform Support</a></li>
    <li><a href="#getting-started">Getting Started</a></li>
    <li><a href="#how-to-use">How to Use</a></li>
    <li><a href="#features">Features</a></li>
    <li><a href="#contributing">Contributing</a></li>
    <li><a href="#contact">Contact</a></li>
  </ol>
</details>

---

## About The Project

`tefip/sdk` is a PHP SDK for interacting with [TEF IP](https://www.tefip.com.br) payment terminals. It provides a structured way to:

* Perform transactions (PIX, credit, debit, money, and food, meal and fuel vouchers) and reversals
* Query transaction status and terminal info
* Queue orders for the operator to run on the terminal
* Manage the sale screen: items, payments, discounts, additions, finalization, and cancellation
* Display text, images, and carousels on the terminal
* Print text, images, XML, or ACBr content
* Ask user input through terminal questions
* Read, download and stream logs, and send local notifications to the terminal

It has no production dependencies besides `ext-curl` and `ext-json`, is fully typed (readonly classes and enums), and never retries a request on its own.

<i>This project is distributed under the MIT License. See `LICENSE` for more information.</i>

<p align="right">(<a href="#readme-top">back to top</a>)</p>

---

## Platform Support

| PHP 8.3 | PHP 8.4 | PHP 8.5 |
|:-------:|:-------:|:-------:|
| ✅ | ✅ | ✅ |

Requires the `curl` and `json` extensions. The HTTP layer sits behind the `TefIP\Transport\Transport` interface, so it can be replaced (for example in tests) without touching the rest of the SDK.

### Where your PHP runs

The terminal serves its API on the local network. A PHP application on the same network (a PDV on the shop's computer) calls it directly, for example `http://127.0.0.1:9050` when the terminal runs on the same machine.

A PHP application hosted in the cloud cannot reach a terminal inside the shop's network. Use the TEF IP command relay instead: enable **Comunicação remota** on the terminal and pass the relay address shown there as the base URL. The path is kept:

```php
$tefip = new TefIP(baseUrl: 'https://relay.example.com/t/<terminal-code>', username: 'pdv', password: 'senha-do-pdv');
```

### PHP time limits

A charge waits for the customer at the terminal, which can take minutes. PHP and the web server in front of it may stop the script before the terminal answers:

| Limit | Where | What to do |
|-------|-------|------------|
| `max_execution_time` | `php.ini` / `set_time_limit()` | Raise it for the checkout script, or run the charge from the CLI or a queue worker (no limit by default) |
| `request_terminate_timeout` | PHP-FPM pool | Set it above the longest charge you accept |
| `fastcgi_read_timeout` / `proxy_read_timeout` | nginx | Same |
| `Timeout` / `ProxyTimeout` | Apache | Same |

If one of these limits kills the script while it waits, **the charge may still be approved on the terminal**. Never charge again after a killed request: read the transaction back by its `referenceId` first (see [Money safety](#money-safety--read-before-charging)). Calling `ignore_user_abort(true)` keeps a browser that closes the page from stopping the script.

<p align="right">(<a href="#readme-top">back to top</a>)</p>

---

## Getting Started

```bash
composer require tefip/sdk
```

```php
use TefIP\TefIP;

$tefip = new TefIP(
    baseUrl: 'http://127.0.0.1:9050',
    username: 'pdv',
    password: 'senha-do-pdv',
    timeout: 10,
);

$status = $tefip->status->get();
```

| Option | Default | Notes |
|--------|---------|-------|
| `baseUrl` | `http://127.0.0.1:9050` | `http` or `https`; a path is kept; credentials, query and fragment are refused |
| `username`, `password` | none | Basic Auth, sent only when both are set |
| `headers` | `[]` | Extra headers for every request |
| `timeout` | none | Seconds; applies to every call except charge, reversal and questions |
| `transport` | `CurlTransport` | Any `TefIP\Transport\Transport` |

`new CurlTransport(caFile: '/path/ca.pem')` trusts a private certificate authority for an HTTPS terminal.

<p align="right">(<a href="#readme-top">back to top</a>)</p>

---

## How to Use

Every endpoint is a property of `TefIP` with methods named after the HTTP verb: `$tefip->transaction->post(...)`. Every method takes an optional `timeout` in seconds as its last argument. A full flow is in [`example/checkout.php`](example/checkout.php).

### Money safety — read before charging

* A charge (`transaction->post`) and a reversal (`reversal->post`) are sent **exactly once**: no retry, no redirect is followed and a new connection is opened every time.
* They ignore the global `timeout` and wait as long as the terminal takes. Pass `timeout:` in the call only if you really want to give up earlier, and know that giving up does not cancel the charge on the terminal.
* When the result is not known, the exception has `outcomeUnknown === true`: network failure, timeout, unreadable success response, HTTP 408 and 5xx (a 503 from a proxy or relay included). The only 503 treated as known is the terminal's own busy answer, `{"code":503,"message":...}`. **When the outcome is unknown, never charge again**: read `transaction->get($referenceId)` and decide from the stored row.
* Always send your own `referenceId`, so a charge can be looked up and the terminal refuses a second charge with the same one.
* Amounts are BRL as `float`, positive, with at most 2 decimals. Anything else is refused before sending; the SDK never rounds a value on its own.
* The password and the `Authorization` header never appear in exception messages, and `var_dump()` / `print_r()` of the client show header names only. The terminal's own error text is kept in the exception (`getMessage()`, `rawBody`): review it before writing it to a log.

### Error Handling

All exceptions implement `TefIP\Exception\TefIPException`.

| Exception | When | Fields |
|-----------|------|--------|
| `ValidationException` | The request was refused before sending (field and expected shape in the message) | none |
| `RequestException` | The terminal answered with an error, or could not be reached | `statusCode` (`-1` when unreachable), `rawBody`, `outcomeUnknown` |
| `UnexpectedResponseException` | The answer could not be read (not JSON, missing field, unknown enum value) | `outcomeUnknown` |

```php
try {
    $tefip->transaction->post($request);
} catch (RequestException|UnexpectedResponseException $exception) {
    if ($exception->outcomeUnknown) {
        // do not charge again: check transaction->get($referenceId)
    }
}
```

A `401` comes as plain text and the payment `403` has no `code`, so the HTTP status is always in `statusCode`.

### Transactions

```php
use TefIP\Enum\InstallmentType;
use TefIP\Enum\TransactionType;
use TefIP\Model\Transaction\TransactionRequest;

$response = $tefip->transaction->post(
    new TransactionRequest(
        tPag: TransactionType::Credit,
        amount: 150.90,
        referenceId: 'PEDIDO-1001',
        installments: 3,
        installmentType: InstallmentType::Seller,
    ),
    callerName: 'Caixa 1',
);

$transaction = $tefip->transaction->get('PEDIDO-1001');
$history = $tefip->transaction->getAll();
$tefip->reversal->post('PEDIDO-1001', callerName: 'Gerente');
```

* `referenceId` must be non-empty, without spaces, accents, `/ ? # %`.
* `callerName` (sent as `X-Caller-Name`) is 1 to 64 characters of letters, digits, space, `.`, `_` and `-`.
* Dates (`createdAt`, `updatedAt`, `cancelledAt`) are `DateTimeImmutable` in UTC.

### Order Queue (Card)

Orders wait on the terminal until the operator runs them. Their `referenceId` may hold any text; the SDK percent-encodes it in the path.

```php
use TefIP\Model\Card\CardRequest;

$card = $tefip->card->post(CardRequest::payment(referenceId: 'Mesa 12/A', amount: 89.9, description: 'Mesa 12'));
$card = $tefip->card->get('Mesa 12/A');
$tefip->card->delete('Mesa 12/A');
$tefip->card->complete('Mesa 12/A');
```

Factories: `payment`, `reversalByCard`, `reversalByTransaction`, `printText`, `printImage`, `printXml`, `printAcbr`, `ask`, `askForm`, `notification`, `displayText`, `displayImage`. A payment with installments needs `tPag`. Posting the same order again returns the stored card.

### Sale

```php
use TefIP\Model\Sale\SaleAdjustment;
use TefIP\Model\Sale\SaleClosingOptions;
use TefIP\Model\Sale\SaleData;
use TefIP\Model\Sale\SaleItem;

$tefip->sale->post(new SaleData(customerName: 'Maria'));
$tefip->saleItem->post(new SaleItem(id: 'ITEM-1', code: '789', description: 'Café', quantity: 2, unitPrice: 7.5, total: 15));
$tefip->saleDiscount->post(new SaleAdjustment(id: 'DESC-1', value: 1));
$coupon = $tefip->sale->get();
$tefip->saleFinalize->post(new SaleClosingOptions(message: 'Obrigado!'));
```

`saleItem`, `salePayment`, `saleDiscount` and `saleAddition` have `post`, `patch`, `delete` and `clear`; `saleItem` also has `cancel`. Adding or changing an entry returns the stored entry; removing returns the whole coupon. An entry id cannot be `clear`, because that path removes every entry.

### Printing and display

```php
use TefIP\Model\Display\DisplayCarouselRequest;
use TefIP\Model\Display\DisplayImageRequest;
use TefIP\Model\Display\DisplayTextRequest;

$tefip->printText->post([['line' => ['content' => 'TEF IP', 'customization' => ['alignment' => 1]]]]);
$tefip->printImage->post($logoPng);
$tefip->printXml->post($danfeXml);
$tefip->printAcbr->post($acbrText);

$tefip->displayText->post(new DisplayTextRequest([['line' => ['content' => 'Bem-vindo']]]));
$tefip->displayImage->post($bannerPng, showCloseButton: false);
$tefip->displayImage->postSource(new DisplayImageRequest('https://example.com/banner.png'));
$tefip->displayCarousel->post(new DisplayCarouselRequest(['https://example.com/1.png'], intervalMs: 3000));
$tefip->displayPop->post();
$tefip->displayClear->post();
```

### Ask

```php
use TefIP\Enum\QuestionType;
use TefIP\Model\Ask\AskQuestion;
use TefIP\Model\Ask\AskRequest;

$answer = $tefip->ask->post(new AskRequest(new AskQuestion(question: 'CPF na nota?', type: QuestionType::Cpf)));
echo $answer->displayValue;
```

Questions wait for the operator, so like charges they ignore the global `timeout`. `askForm` asks several questions at once and `askCancel` closes the open question.

### Terminal, logs and notifications

```php
use TefIP\Enum\LogLevel;
use TefIP\Model\Display\NotificationRequest;
use TefIP\Model\Log\LogFilter;

$status = $tefip->status->get();
$info = $tefip->info->get();
$tefip->restart->post();
$tefip->notification->post(new NotificationRequest('Pedido', 'Novo pedido na mesa 12'));

$logs = $tefip->log->getAll(new LogFilter(level: LogLevel::Error, limit: 50), search: 'transaction');
$zip = $tefip->log->downloadZip(new LogFilter(dateFrom: new DateTimeImmutable('-1 day')));
foreach ($tefip->log->stream(timeout: 10) as $entry) {
    echo $entry->message, PHP_EOL;
}
```

The stream timeout covers only the start of the response; the stream itself runs until you `break`.

### Known terminal behaviors

* `/logs/stream` may hold a single event until the next one arrives.
* A discount or addition sent without `value` is stored as 0 (this SDK always sends `value`), and adding an entry with an id that already exists but different content is not refused.

<p align="right">(<a href="#readme-top">back to top</a>)</p>

---

## Features

| Area | Methods |
|------|---------|
| Transactions | `transaction->post`, `transaction->get`, `transaction->getAll`, `reversal->post` |
| Order queue | `card->post`, `card->get`, `card->delete`, `card->complete` |
| Sale | `sale`, `saleItem`, `salePayment`, `saleDiscount`, `saleAddition`, `saleFinalize`, `saleCancel` |
| Questions | `ask`, `askForm`, `askCancel` |
| Display | `displayImage`, `displayText`, `displayCarousel`, `displayClear`, `displayPop` |
| Printing | `printImage`, `printText`, `printXml`, `printAcbr` |
| Logs | `log->getAll`, `log->downloadZip`, `log->stream` |
| Terminal | `status`, `info`, `restart`, `notification` |

<p align="right">(<a href="#readme-top">back to top</a>)</p>

---

## Contributing

Contributions are welcome. Fork the repo, create a branch, commit, and submit a pull request. Commit titles use [gitmoji](https://gitmoji.dev/) and versions follow [Semantic Versioning](https://semver.org/).

```bash
composer install
composer check       # composer validate, PHP-CS-Fixer, PHPStan (max level), PHPUnit
composer spec:sync   # refresh the API spec from the sibling ../tefip repository
```

<p align="right">(<a href="#readme-top">back to top</a>)</p>

---

## Contact

* GitHub: [TEF IP](https://github.com/TefIP)
* Website: https://www.djsystem.com.br

<p align="right">(<a href="#readme-top">back to top</a>)</p>

---


## Maintained by

<p align="center">
  <a href="https://www.djsystem.com.br/">
    <img src="https://avatars.githubusercontent.com/u/85188542?s=200&v=4" />
    <p align="center">Built and maintained by DJSYSTEM.</p>
  </a>
</p>

<p align="right">(<a href="#readme-top">back to top</a>)</p>
