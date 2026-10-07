[🇷🇺 Русский](../ru/Feature-Testing-tools.md) · [🇬🇧 English](../en/Feature-Testing-tools.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Testing-tools.md) · [🇪🇸 Español](../es/Feature-Testing-tools.md) · [🇮🇹 Italiano](../it/Feature-Testing-tools.md)

# Testwerkzeuge

## Mock-Handler

`MockHandler` ersetzt den Transport: Er liefert vorab festgelegte Antworten (oder
wirft Ausnahmen), ohne auf das Netzwerk zuzugreifen. Die Reihenfolge der
Ergebnisse bleibt erhalten, und die empfangenen Anfragen lassen sich überprüfen.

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

// Zusicherungen zur gesendeten Anfrage
$sent = $mock->lastRequest();
echo $sent?->method();          // GET
echo $mock->remaining();        // 1 (eine vorbereitete Antwort ist übrig)
```

Ein Ergebnis kann auch ein Callback `callable(Request): Response` sein — für
dynamische Antworten, die von der Anfrage abhängen.

## Export als `curl`-Befehl

`toCurlCommand()` gibt den äquivalenten `curl`-Befehl aus — praktisch für die
Fehlersuche und das Reproduzieren eines Fehlers im Terminal. Geheimnisse werden
standardmäßig maskiert.

```php
echo Curl::request('https://api.example.com/orders')
    ->withBearerToken('geheimnis')
    ->withJson(['status' => 'paid'])
    ->toCurlCommand();
// curl -X POST -H 'Authorization: Bearer ***' -H 'Content-Type: application/json' -d '…' 'https://…'
```

## Lebenszyklus

```mermaid
flowchart TD
    A[MockHandler.append Antworten/Ausnahmen] --> B[Client.withHandler]
    B --> C[request → send]
    C --> D[MockHandler.handle: nächstes Ergebnis zurückgeben]
    D --> E[Anfrage in received erfasst]
    E --> F[Prüfungen: lastRequest / received / remaining]
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Mock handler for tests | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 3 |
| HAR replay | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| HAR export | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Request history | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 4 |
| Export as a curl command | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| Verbose exchange log | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 3 |
| **Gesamt** | **6/6** | 3/6 | 4/6 | 1/6 | 0/6 | 1/6 | 0/6 | 1/6 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Testing-tools.md) · [🇬🇧 English](../en/Feature-Testing-tools.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Testing-tools.md) · [🇪🇸 Español](../es/Feature-Testing-tools.md) · [🇮🇹 Italiano](../it/Feature-Testing-tools.md)
