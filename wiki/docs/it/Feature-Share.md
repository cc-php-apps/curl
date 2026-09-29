[🇷🇺 Русский](../ru/Feature-Share.md) · [🇬🇧 English](../en/Feature-Share.md) · [🇩🇪 Deutsch](../de/Feature-Share.md) · [🇫🇷 Français](../fr/Feature-Share.md) · [🇪🇸 Español](../es/Feature-Share.md) · **🇮🇹 Italiano**

# Handle condiviso (`curl_share`)

`ShareHandle` incapsula `curl_share_init` e consente a più richieste di riutilizzare
una cache comune: risoluzione DNS, sessioni TLS, cookie e (dove supportato) il pool
di connessioni. Ciò accelera sensibilmente le serie di richieste verso uno stesso host:
non è necessario risolvere di nuovo il nome né ristabilire il TLS.

Il client predefinito (`Client::create()`) condivide già DNS, sessioni TLS e
connessioni, anche tra i lotti del pool parallelo: un lotto successivo verso gli
stessi host non riapre le connessioni. Un `ShareHandle` personalizzato serve per
modificare l'insieme dei dati condivisi o per condividerli tra client diversi.

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\ShareHandle;

$share = new ShareHandle(
    shareDns: true,
    shareSsl: true,
    shareCookies: false,
    shareConnections: true,
);

foreach ($paths as $path) {
    Curl::request('https://api.example.com' . $path)
        ->withShare($share)
        ->get();
}

$share->close();  // liberare la risorsa al termine della serie
```

## Ciclo di vita

```mermaid
flowchart TD
    A[new ShareHandle: scegliere cosa condividere] --> B[withShare su ogni richiesta]
    B --> C[richiesta 1: risoluzione DNS + handshake TLS]
    C --> D[cache DNS/TLS salvata nello share]
    D --> E[richieste 2..N: riutilizzano la cache]
    E --> F[close: liberare curl_share]
```

## Quando utilizzarlo

- Molte richieste verso uno o più host fissi.
- Serve un contesto di cookie comune tra le richieste (`shareCookies: true`).
- È importante ridurre al minimo la latenza degli handshake TLS ripetuti.

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| curl_share: shared DNS/TLS/connections | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| DNS pinning (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| IPv4/IPv6 selection | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| Network interface binding | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| **Totale** | **4/4** | 1/4 | 3/4 | 0/4 | 0/4 | 0/4 | 0/4 | 4/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Share.md) · [🇬🇧 English](../en/Feature-Share.md) · [🇩🇪 Deutsch](../de/Feature-Share.md) · [🇫🇷 Français](../fr/Feature-Share.md) · [🇪🇸 Español](../es/Feature-Share.md) · **🇮🇹 Italiano**
