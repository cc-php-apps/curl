[🇷🇺 Русский](../ru/Feature-Cookies.md) · [🇬🇧 English](../en/Feature-Cookies.md) · [🇩🇪 Deutsch](../de/Feature-Cookies.md) · [🇫🇷 Français](../fr/Feature-Cookies.md) · [🇪🇸 Español](../es/Feature-Cookies.md) · **🇮🇹 Italiano**

# Cookie (RFC 6265)

`CookieJar` analizza gli header `Set-Cookie`, memorizza i cookie tenendo conto di dominio,
percorso, durata e flag `Secure`/`HttpOnly`, e inserisce automaticamente
i cookie pertinenti nelle richieste in uscita. Si collega al client come middleware.

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Cookie\CookieJar;

$jar = new CookieJar();
$client = Client::create()->withCookieJar($jar);

// Dopo il login il server imposterà i cookie — verranno salvati in $jar…
$client->request('https://example.com/login')
    ->withForm(['user' => 'ада', 'pass' => '…'])
    ->post();

// …e verranno inviati automaticamente con la richiesta successiva allo stesso dominio.
$client->request('https://example.com/account')->get();
```

## Persistenza

```php
$jar->saveTo('/var/data/cookies.json');   // salvare tra un'esecuzione e l'altra
$jar->loadFrom('/var/data/cookies.json'); // ripristinare

$jar->clearSession();  // eliminare solo i cookie di sessione
$jar->clear();         // svuotare l'archivio
```

## Ciclo di vita

```mermaid
flowchart TD
    A[risposta con Set-Cookie] --> B[CookieJar: analisi e validazione]
    B --> C{dominio/percorso/scadenza corretti?}
    C -->|no| D[scartare il cookie]
    C -->|sì| E[salvare nell'archivio]
    E --> F[richiesta successiva]
    F --> G[selezionare i cookie per dominio/percorso/Secure]
    G --> H[aggiungere l'header Cookie]
    H --> I[invio]
```

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Cookie jar (RFC 6265) | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ✅ | ✅ | pari: 5 |
| Persisting cookies to a file | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 3 |
| cookies.txt (Netscape) format | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 2 |
| **Totale** | **3/3** | 2/3 | 0/3 | 1/3 | 0/3 | **3/3** | 1/3 | 3/3 | pari: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Cookies.md) · [🇬🇧 English](../en/Feature-Cookies.md) · [🇩🇪 Deutsch](../de/Feature-Cookies.md) · [🇫🇷 Français](../fr/Feature-Cookies.md) · [🇪🇸 Español](../es/Feature-Cookies.md) · **🇮🇹 Italiano**
