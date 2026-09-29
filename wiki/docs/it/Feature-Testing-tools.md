[🇷🇺 Русский](../ru/Feature-Testing-tools.md) · [🇬🇧 English](../en/Feature-Testing-tools.md) · [🇩🇪 Deutsch](../de/Feature-Testing-tools.md) · [🇫🇷 Français](../fr/Feature-Testing-tools.md) · [🇪🇸 Español](../es/Feature-Testing-tools.md) · **🇮🇹 Italiano**

# Strumenti di test

## Handler mock

`MockHandler` sostituisce il trasporto: restituisce risposte predefinite (o lancia
eccezioni) senza accedere alla rete. L'ordine degli esiti viene rispettato e le
richieste ricevute possono essere verificate.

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

// Asserzioni sulla richiesta inviata
$sent = $mock->lastRequest();
echo $sent?->method();          // GET
echo $mock->remaining();        // 1 (resta una risposta predefinita)
```

L'esito può essere anche una callback `callable(Request): Response`, per risposte
dinamiche che dipendono dalla richiesta.

## Esportazione come comando `curl`

`toCurlCommand()` stampa il comando `curl` equivalente: utile per il debug e per
riprodurre un bug nel terminale. I segreti vengono mascherati per impostazione predefinita.

```php
echo Curl::request('https://api.example.com/orders')
    ->withBearerToken('segreto')
    ->withJson(['status' => 'paid'])
    ->toCurlCommand();
// curl -X POST -H 'Authorization: Bearer ***' -H 'Content-Type: application/json' -d '…' 'https://…'
```

## Ciclo di vita

```mermaid
flowchart TD
    A[MockHandler.append risposte/eccezioni] --> B[Client.withHandler]
    B --> C[request → send]
    C --> D[MockHandler.handle: restituire l'esito successivo]
    D --> E[richiesta registrata in received]
    E --> F[verifiche: lastRequest / received / remaining]
```

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Mock handler for tests | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 3 |
| HAR replay | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| HAR export | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Request history | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | pari: 4 |
| Export as a curl command | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| Verbose exchange log | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 3 |
| **Totale** | **6/6** | 3/6 | 4/6 | 1/6 | 0/6 | 1/6 | 0/6 | 1/6 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Testing-tools.md) · [🇬🇧 English](../en/Feature-Testing-tools.md) · [🇩🇪 Deutsch](../de/Feature-Testing-tools.md) · [🇫🇷 Français](../fr/Feature-Testing-tools.md) · [🇪🇸 Español](../es/Feature-Testing-tools.md) · **🇮🇹 Italiano**
