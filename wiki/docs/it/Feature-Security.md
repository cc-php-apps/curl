[🇷🇺 Русский](../ru/Feature-Security.md) · [🇬🇧 English](../en/Feature-Security.md) · [🇩🇪 Deutsch](../de/Feature-Security.md) · [🇫🇷 Français](../fr/Feature-Security.md) · [🇪🇸 Español](../es/Feature-Security.md) · **🇮🇹 Italiano**

# Sicurezza

Oltre alla [protezione SSRF](Feature-Ssrf.md), il pacchetto copre diversi altri rischi
tipici di un client HTTP.

## Mascheramento dei segreti

Nell'esportazione della richiesta come comando `curl` e nei messaggi di errore, i dati
sensibili (`Authorization`, token, password negli URL, cookie) vengono sostituiti con `***`:
possono quindi essere scritti nei log in sicurezza.

```php
use CloudCastle\Curl\Curl;

echo Curl::request('https://api.example.com')
    ->withBearerToken('token-molto-segreto')
    ->toCurlCommand();   // Authorization mascherato
```

## mTLS e pinning del certificato

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Tls;

$tls = new Tls(
    clientCert: '/path/client.pem',
    clientKey: '/path/client.key',
    pinnedPublicKey: 'sha256//BASE64…',
);

Curl::request('https://secure.example.com')->withTls($tls)->get();
```

## Limite di dimensione della risposta

La risposta viene limitata già durante la ricezione: protezione contro l'esaurimento
della memoria causato da un server non affidabile. In caso di superamento viene
lanciata `ResponseSizeException`.

```php
Curl::request($url)->withMaxResponseSize(5 * 1024 * 1024)->get(); // 5 MB
```

## TLS sicuro per impostazione predefinita

La verifica del certificato e dell'host è abilitata per impostazione predefinita; la
disattivazione (`withoutTlsVerification()`) è ammessa solo per il debug.

## Ciclo di vita (mascheramento)

```mermaid
flowchart LR
    A[richiesta con segreti] --> B{esportazione o errore?}
    B -->|toCurlCommand| C[Redactor: sostituire i segreti con ***]
    B -->|eccezione| C
    C --> D[stringa sicura per i log]
    A -->|scambio reale| E[i segreti vanno solo all'host di destinazione]
```

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| mTLS (client certificate) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 4 |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | pari: 2 |
| Minimum TLS version | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 3 |
| Server certificate chain | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| **Totale** | **7/7** | 2/7 | 5/7 | 0/7 | 0/7 | 1/7 | 1/7 | 5/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Security.md) · [🇬🇧 English](../en/Feature-Security.md) · [🇩🇪 Deutsch](../de/Feature-Security.md) · [🇫🇷 Français](../fr/Feature-Security.md) · [🇪🇸 Español](../es/Feature-Security.md) · **🇮🇹 Italiano**
