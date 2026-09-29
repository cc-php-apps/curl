[🇷🇺 Русский](../ru/Feature-Security.md) · [🇬🇧 English](../en/Feature-Security.md) · [🇩🇪 Deutsch](../de/Feature-Security.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Security.md) · [🇮🇹 Italiano](../it/Feature-Security.md)

# Sécurité

Outre la [protection contre les SSRF](Feature-Ssrf.md), le paquet couvre plusieurs
autres risques typiques d’un client HTTP.

## Masquage des secrets

Lors de l’export d’une requête sous forme de commande `curl` et dans les messages
d’erreur, les données sensibles (`Authorization`, jetons, mots de passe dans l’URL,
cookies) sont remplacées par `***` — elles peuvent être écrites dans les journaux
en toute sécurité.

```php
use CloudCastle\Curl\Curl;

echo Curl::request('https://api.example.com')
    ->withBearerToken('jeton-très-secret')
    ->toCurlCommand();   // Authorization est masqué
```

## mTLS et épinglage de certificat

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

## Limite de taille de la réponse

La réponse est plafonnée dès la réception — une protection contre la saturation
de la mémoire par un serveur non fiable. En cas de dépassement, une
`ResponseSizeException` est levée.

```php
Curl::request($url)->withMaxResponseSize(5 * 1024 * 1024)->get(); // 5 Mo
```

## TLS sécurisé par défaut

La vérification du certificat et de l’hôte est activée par défaut ; sa
désactivation (`withoutTlsVerification()`) est réservée au débogage.

## Cycle de vie (masquage)

```mermaid
flowchart LR
    A[requête contenant des secrets] --> B{export ou erreur ?}
    B -->|toCurlCommand| C[Redactor : remplacer les secrets par ***]
    B -->|exception| C
    C --> D[chaîne sûre pour les journaux]
    A -->|échange réel| E[les secrets ne partent que vers l’hôte cible]
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| mTLS (client certificate) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 4 |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | égalité : 2 |
| Minimum TLS version | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 3 |
| Server certificate chain | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| **Total** | **7/7** | 2/7 | 5/7 | 0/7 | 0/7 | 1/7 | 1/7 | 5/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Security.md) · [🇬🇧 English](../en/Feature-Security.md) · [🇩🇪 Deutsch](../de/Feature-Security.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Security.md) · [🇮🇹 Italiano](../it/Feature-Security.md)
