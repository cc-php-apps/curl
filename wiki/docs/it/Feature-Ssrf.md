[🇷🇺 Русский](../ru/Feature-Ssrf.md) · [🇬🇧 English](../en/Feature-Ssrf.md) · [🇩🇪 Deutsch](../de/Feature-Ssrf.md) · [🇫🇷 Français](../fr/Feature-Ssrf.md) · [🇪🇸 Español](../es/Feature-Ssrf.md) · **🇮🇹 Italiano**

# Protezione SSRF

SSRF (Server-Side Request Forgery) è una classe di attacchi in cui un aggressore
costringe il server a contattare un indirizzo interno (metadati del cloud, database,
pannelli di amministrazione). La protezione è attiva **per impostazione predefinita**:
l'indirizzo di ogni richiesta e di ogni [reindirizzamento](Feature-Redirects.md) viene
verificato prima di accedere alla rete.

Vengono bloccati:

- gli schemi non sicuri (sono ammessi solo `http`/`https`);
- gli intervalli IP privati e di servizio (loopback, RFC 1918, link-local,
  `169.254.0.0/16`, IPv6 ULA ecc.).

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Exception\SsrfException;

try {
    Curl::request('http://169.254.169.254/latest/meta-data/')->get();
} catch (SsrfException $e) {
    // richiesta bloccata prima dell'invio
}
```

Se l'accesso alla rete privata è davvero necessario (servizio interno), consentirlo
esplicitamente per la singola richiesta:

```php
Curl::request('http://10.0.0.5/health')
    ->withPrivateNetwork()   // eccezione consapevole
    ->get();
```

Per rimuovere completamente la protezione (sconsigliato): `withoutSsrfProtection()`.

## Ciclo di vita del controllo

```mermaid
flowchart TD
    A[indirizzo della richiesta o del redirect] --> B{schema http/https?}
    B -->|no| X[SsrfException]
    B -->|sì| C[risoluzione del nome in IP]
    C --> D{IP in un intervallo privato?}
    D -->|sì| E{withPrivateNetwork?}
    E -->|no| X
    E -->|sì| F[consentire]
    D -->|no| F
    F --> G[eseguire lo scambio]
```

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| DNS pinning (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| **Totale** | **2/2** | 0/2 | **2/2** | 0/2 | 0/2 | 0/2 | 0/2 | 1/2 | pari: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Ssrf.md) · [🇬🇧 English](../en/Feature-Ssrf.md) · [🇩🇪 Deutsch](../de/Feature-Ssrf.md) · [🇫🇷 Français](../fr/Feature-Ssrf.md) · [🇪🇸 Español](../es/Feature-Ssrf.md) · **🇮🇹 Italiano**
