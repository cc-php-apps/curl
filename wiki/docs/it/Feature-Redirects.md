[🇷🇺 Русский](../ru/Feature-Redirects.md) · [🇬🇧 English](../en/Feature-Redirects.md) · [🇩🇪 Deutsch](../de/Feature-Redirects.md) · [🇫🇷 Français](../fr/Feature-Redirects.md) · [🇪🇸 Español](../es/Feature-Redirects.md) · **🇮🇹 Italiano**

# Reindirizzamenti

I reindirizzamenti sono gestiti manualmente, un hop alla volta, invece di usare
`CURLOPT_FOLLOWLOCATION`. Ciò garantisce controllo e sicurezza: **prima di ogni**
salto viene ripetuto il [controllo SSRF](Feature-Ssrf.md) e, al cambio di host,
vengono rimossi gli header sensibili (`Authorization`, cookie), affinché le
credenziali non trapelino verso un dominio estraneo.

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://example.com/legacy')
    ->withRedirects(5)   // massimo 5 hop
    ->get();

echo $response->effectiveUrl();   // indirizzo finale dopo i reindirizzamenti
```

Per disattivare completamente i reindirizzamenti: `withoutRedirects()`.

## Ciclo di vita

```mermaid
flowchart TD
    A[richiesta] --> B[eseguire lo scambio]
    B --> C{risposta 3xx con Location?}
    C -->|no| D[restituire Response]
    C -->|sì| E{limite di hop non esaurito?}
    E -->|no| D
    E -->|sì| F[costruire l'indirizzo di destinazione]
    F --> G[nuovo controllo SSRF]
    G --> H{cambio di host?}
    H -->|sì| I[rimuovere Authorization e cookie]
    H -->|no| J[mantenere gli header]
    I --> B
    J --> B
```

## Perché non CURLOPT_FOLLOWLOCATION

Il reindirizzamento integrato di cURL non ricontrolla la destinazione rispetto
all'SSRF e può inviare gli header di autorizzazione al nuovo host. Gli hop manuali
eliminano entrambi i rischi.

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Redirects | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | pari: 6 |
| Redirect history | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | pari: 3 |
| **Totale** | **2/2** | **2/2** | 1/2 | 1/2 | 0/2 | 1/2 | **2/2** | 1/2 | pari: 3 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Redirects.md) · [🇬🇧 English](../en/Feature-Redirects.md) · [🇩🇪 Deutsch](../de/Feature-Redirects.md) · [🇫🇷 Français](../fr/Feature-Redirects.md) · [🇪🇸 Español](../es/Feature-Redirects.md) · **🇮🇹 Italiano**
