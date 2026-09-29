[🇷🇺 Русский](../ru/Feature-Performance.md) · [🇬🇧 English](../en/Feature-Performance.md) · [🇩🇪 Deutsch](../de/Feature-Performance.md) · [🇫🇷 Français](../fr/Feature-Performance.md) · [🇪🇸 Español](../es/Feature-Performance.md) · **🇮🇹 Italiano**

# Prestazioni

Il client predefinito è ottimizzato per prestazioni elevate fin da subito e non
sacrifica la sicurezza: la verifica TLS, la protezione da SSRF e il mascheramento
dei segreti restano attivi. I percorsi veloci sono abilitati per impostazione
predefinita — non è necessaria una configurazione separata.

## Riutilizzo delle connessioni (keep-alive)

Il gestore mantiene un unico handle cURL e lo riutilizza tra gli scambi: tra le
richieste viene chiamato `curl_reset` (le opzioni vengono azzerate), ma il pool di
connessioni TCP/TLS viene conservato. Perciò le richieste ripetute verso lo stesso
host **non eseguono una nuova connessione TCP né un nuovo handshake TLS** — la parte
più costosa in termini di tempo di una richiesta HTTP. Inoltre è abilitato
`CURLOPT_TCP_KEEPALIVE` affinché la connessione non venga interrotta da un timeout
di NAT/firewall.

La sicurezza non ne risente: le opzioni TLS (verifica del certificato, pinning,
ecc.) vengono impostate di nuovo a ogni scambio, e keep-alive non riutilizza una
connessione tra parametri TLS diversi.

```php
use CloudCastle\Curl\Curl;

// Le richieste ripetute verso lo stesso host riutilizzano la connessione automaticamente.
$a = Curl::request('https://api.example.com/1')->get();
$b = Curl::request('https://api.example.com/2')->get(); // senza un nuovo handshake
```

## Cache DNS e TLS condivisa

Per impostazione predefinita il client standard utilizza un pool
[`ShareHandle`](Feature-Share.md) condiviso con una cache di sessioni DNS e TLS. Ciò
accelera sia il [pool](Feature-Pool.md) parallelo sia i casi in cui l'handle viene
comunque ricreato: la risoluzione dei nomi e le sessioni TLS vengono riutilizzate
tra le richieste.

## Risoluzione DNS unica nella protezione da SSRF

La protezione da SSRF risolve il nome host per verificare se il suo IP appartiene a
intervalli interni. Prima cURL risolveva di nuovo lo stesso nome durante la
connessione — una doppia risoluzione DNS a ogni richiesta. Ora l'indirizzo IP
verificato viene fissato sulla connessione (`CURLOPT_RESOLVE`), quindi cURL **non
risolve il nome una seconda volta** e si connette esattamente all'indirizzo
verificato.

Questo non è solo più veloce, ma anche **più sicuro**: chiude la finestra di
spoofing DNS tra la verifica e la connessione (DNS-rebinding) — cURL non può passare
a un indirizzo diverso da quello verificato. Vedi anche
[Protezione da SSRF](Feature-Ssrf.md).

## Basso overhead della CPU

- La pipeline di middleware viene costruita una sola volta per client, non a ogni
  richiesta.
- La modalità del ricevitore del corpo (memoria / file / gestore di chunk)
  nell'accumulatore di risposta viene calcolata in anticipo — non vengono spese
  verifiche di tipo su ogni frammento del corpo.
- Il corpo non viene bufferizzato per intero durante un
  [download](Feature-Streaming.md) in streaming.

## Parallelismo

Per le richieste di massa utilizza il [pool](Feature-Pool.md) basato su `curl_multi`
con una finestra di concorrenza — esegue le richieste in parallelo e condivide la
cache DNS/TLS.

## Ciclo di vita di uno scambio

```mermaid
flowchart TD
    A[Richiesta] --> B{handle presente?}
    B -->|no| C[curl_init: creare]
    B -->|sì| D[curl_reset: azzerare le opzioni, mantenere le connessioni]
    C --> E[impostare le opzioni e le opzioni di sicurezza]
    D --> E
    E --> F{host già nel pool di connessioni?}
    F -->|sì| G[riutilizzare TCP/TLS]
    F -->|no| H[nuova connessione e handshake]
    G --> I[scambio]
    H --> I
```

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP/2 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | pari: 6 |
| HTTP/3 | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| curl_share: shared DNS/TLS/connections | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| Timings (DNS/TLS/TTFB) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 4 |
| Concurrency window | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | pari: 4 |
| Transfer speed limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| Idle (read) timeout | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 3 |
| **Totale** | **7/7** | 4/7 | 5/7 | 1/7 | 1/7 | 3/7 | 0/7 | 5/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Performance.md) · [🇬🇧 English](../en/Feature-Performance.md) · [🇩🇪 Deutsch](../de/Feature-Performance.md) · [🇫🇷 Français](../fr/Feature-Performance.md) · [🇪🇸 Español](../es/Feature-Performance.md) · **🇮🇹 Italiano**
