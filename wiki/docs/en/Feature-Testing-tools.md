[🇷🇺 Русский](../ru/Feature-Testing-tools.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Testing-tools.md) · [🇫🇷 Français](../fr/Feature-Testing-tools.md) · [🇪🇸 Español](../es/Feature-Testing-tools.md) · [🇮🇹 Italiano](../it/Feature-Testing-tools.md)

# Testing tools

## Mock handler

`MockHandler` replaces the transport: it returns predefined responses (or throws
exceptions) without touching the network. The order of outcomes is preserved,
and the received requests can be inspected.

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Handler\MockHandler;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Headers;

$mock = (new MockHandler())->append(
    new Response(200, 'OK', new Headers(), '{"ok":true}'),
    new Response(500, 'Server Error', new Headers(), ''),
);

$client = Client::create()->withHandler($mock);

$first = $client->request('https://api.example.com/ping')->get();

// Assertions on the sent request
$sent = $mock->lastRequest();
echo $sent?->method();          // GET
echo $mock->remaining();        // 1 (one queued response left)
```

An outcome can also be a `callable(Request): Response` — for dynamic responses
that depend on the request.

## Export as a `curl` command

`toCurlCommand()` prints the equivalent `curl` command — handy for debugging and
reproducing a bug in the terminal. Secrets are masked by default.

```php
echo Curl::request('https://api.example.com/orders')
    ->withBearerToken('secret')
    ->withJson(['status' => 'paid'])
    ->toCurlCommand();
// curl -X POST -H 'Authorization: Bearer ***' -H 'Content-Type: application/json' -d '…' 'https://…'
```

## Lifecycle

```mermaid
flowchart TD
    A[MockHandler.append responses/exceptions] --> B[Client.withHandler]
    B --> C[request → send]
    C --> D[MockHandler.handle: return the next outcome]
    D --> E[request recorded in received]
    E --> F[assertions: lastRequest / received / remaining]
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Mock handler for tests | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 3 |
| HAR replay | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| HAR export | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Request history | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | tie: 4 |
| Export as a curl command | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| Verbose exchange log | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 3 |
| **Total** | **6/6** | 3/6 | 4/6 | 1/6 | 0/6 | 1/6 | 0/6 | 1/6 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Testing-tools.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Testing-tools.md) · [🇫🇷 Français](../fr/Feature-Testing-tools.md) · [🇪🇸 Español](../es/Feature-Testing-tools.md) · [🇮🇹 Italiano](../it/Feature-Testing-tools.md)
