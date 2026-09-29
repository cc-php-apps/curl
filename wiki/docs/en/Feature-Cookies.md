[🇷🇺 Русский](../ru/Feature-Cookies.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Cookies.md) · [🇫🇷 Français](../fr/Feature-Cookies.md) · [🇪🇸 Español](../es/Feature-Cookies.md) · [🇮🇹 Italiano](../it/Feature-Cookies.md)

# Cookies (RFC 6265)

`CookieJar` parses `Set-Cookie` headers, stores cookies with respect to domain,
path, lifetime and the `Secure`/`HttpOnly` flags, and automatically adds the
matching cookies to outgoing requests. It is attached to the client as middleware.

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Cookie\CookieJar;

$jar = new CookieJar();
$client = Client::create()->withCookieJar($jar);

// After login the server sets cookies — they are stored in $jar…
$client->request('https://example.com/login')
    ->withForm(['user' => 'ada', 'pass' => '…'])
    ->post();

// …and automatically sent with the next request to the same domain.
$client->request('https://example.com/account')->get();
```

## Persistence

```php
$jar->saveTo('/var/data/cookies.json');   // persist between runs
$jar->loadFrom('/var/data/cookies.json'); // restore

$jar->clearSession();  // remove only session cookies
$jar->clear();         // clear the jar
```

## Lifecycle

```mermaid
flowchart TD
    A[response with Set-Cookie] --> B[CookieJar: parsing and validation]
    B --> C{domain/path/expiry valid?}
    C -->|no| D[discard the cookie]
    C -->|yes| E[store in the jar]
    E --> F[next request]
    F --> G[match cookies by domain/path/Secure]
    G --> H[add the Cookie header]
    H --> I[send]
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Cookie jar (RFC 6265) | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ✅ | ✅ | tie: 5 |
| Persisting cookies to a file | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 3 |
| cookies.txt (Netscape) format | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 2 |
| **Total** | **3/3** | 2/3 | 0/3 | 1/3 | 0/3 | **3/3** | 1/3 | 3/3 | tie: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Cookies.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Cookies.md) · [🇫🇷 Français](../fr/Feature-Cookies.md) · [🇪🇸 Español](../es/Feature-Cookies.md) · [🇮🇹 Italiano](../it/Feature-Cookies.md)
