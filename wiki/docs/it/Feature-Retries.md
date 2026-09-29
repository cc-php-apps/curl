[🇷🇺 Русский](../ru/Feature-Retries.md) · [🇬🇧 English](../en/Feature-Retries.md) · [🇩🇪 Deutsch](../de/Feature-Retries.md) · [🇫🇷 Français](../fr/Feature-Retries.md) · [🇪🇸 Español](../es/Feature-Retries.md) · **🇮🇹 Italiano**

# Retry con backoff esponenziale

Il nuovo tentativo viene eseguito in caso di errore di rete e di risposte che il
server considera temporanee (per impostazione predefinita `429`, `500`, `502`, `503`, `504`).
Il ritardo cresce in modo esponenziale con jitter e, in presenza dell'header
`Retry-After`, viene rispettato il tempo di attesa indicato dal server.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://api.example.com/orders')
    ->withRetries(3)   // fino a 3 nuovi tentativi
    ->post();
```

La regolazione fine dei ritardi avviene tramite `Backoff`, mentre la politica (quali
risposte ripetere) tramite `RetryPolicy`:

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Retry\Backoff;

Curl::request($url)
    ->withRetries(5, new Backoff(baseDelay: 0.2, multiplier: 2.0, maxDelay: 10.0))
    ->get();
```

## Ciclo di vita

```mermaid
flowchart TD
    A[richiesta] --> B[eseguire lo scambio]
    B --> C{successo o risposta non ripetibile?}
    C -->|sì| D[restituire Response]
    C -->|no| E{restano tentativi?}
    E -->|no| F[restituire l'ultima risposta / lanciare un'eccezione]
    E -->|sì| G{c'è Retry-After?}
    G -->|sì| H[attendere il tempo indicato dal server]
    G -->|no| I[attendere base × multiplier^tentativo + jitter]
    H --> B
    I --> B
```

## Retry-After

Sono supportati entrambi i formati dell'header: numero di secondi e data HTTP. Il
ritardo indicato dal server ha la priorità su quello calcolato: ciò riduce il
rischio di aggravare il sovraccarico del servizio.

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Request retries | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | pari: 4 |
| Exponential backoff with jitter | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| **Totale** | **3/3** | 1/3 | **3/3** | 0/3 | 0/3 | 1/3 | 0/3 | 0/3 | pari: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Retries.md) · [🇬🇧 English](../en/Feature-Retries.md) · [🇩🇪 Deutsch](../de/Feature-Retries.md) · [🇫🇷 Français](../fr/Feature-Retries.md) · [🇪🇸 Español](../es/Feature-Retries.md) · **🇮🇹 Italiano**
