[🇷🇺 Русский](../ru/Feature-Fluent-API.md) · [🇬🇧 English](../en/Feature-Fluent-API.md) · [🇩🇪 Deutsch](../de/Feature-Fluent-API.md) · [🇫🇷 Français](../fr/Feature-Fluent-API.md) · [🇪🇸 Español](../es/Feature-Fluent-API.md) · **🇮🇹 Italiano**

# API fluente della richiesta

`PendingRequest` è un builder immutabile: ogni chiamata `with*`
restituisce una nuova istanza senza modificare quella originale. Ciò rende il modello di richiesta
sicuro da riutilizzare e thread-safe per valore.

```php
use CloudCastle\Curl\Curl;

$base = Curl::request('https://api.example.com')
    ->withBearerToken('token')
    ->withHeader('Accept', 'application/json')
    ->withTimeout(10.0);

// Diramazione senza effetti su $base.
$users  = $base->withQuery(['page' => 1])->get();
$create = $base->withJson(['name' => 'Ada'])->post();
```

I metodi terminali sono `get`, `post`, `put`, `patch`, `delete`, `head`,
`options`, `send` (eseguono lo scambio) e `build` (restituisce una `Request`
immutabile per il pool). A parte, `toCurlCommand()` stampa il comando
`curl` equivalente (per impostazione predefinita con mascheramento dei segreti).

## Ciclo di vita

```mermaid
flowchart LR
    A[Curl::request URL] --> B[PendingRequest]
    B -->|withHeader/withJson/…| B
    B -->|build| C[Request: immutabile]
    B -->|get/post/…/send| D[Client.send]
    B -->|toCurlCommand| E[stringa curl]
    C --> F[Pool]
    D --> G[Response]
```

## Perché l'immutabilità

- Il modello condiviso (`$base`) non può essere rovinato per errore in un ramo del codice.
- Ogni `with*` documenta esattamente una modifica.
- Il valore è facile da mettere in cache e riutilizzare tra le richieste.

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Fluent request builder | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | pari: 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | pari: 4 |
| Exceptions on 4xx/5xx | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | pari: 4 |
| Raw cURL options | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | pari: 7 |
| Delay before sending | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| **Totale** | **7/7** | 5/7 | 5/7 | 1/7 | 1/7 | 1/7 | 4/7 | 1/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Fluent-API.md) · [🇬🇧 English](../en/Feature-Fluent-API.md) · [🇩🇪 Deutsch](../de/Feature-Fluent-API.md) · [🇫🇷 Français](../fr/Feature-Fluent-API.md) · [🇪🇸 Español](../es/Feature-Fluent-API.md) · **🇮🇹 Italiano**
