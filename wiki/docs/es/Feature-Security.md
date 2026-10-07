[🇷🇺 Русский](../ru/Feature-Security.md) · [🇬🇧 English](../en/Feature-Security.md) · [🇩🇪 Deutsch](../de/Feature-Security.md) · [🇫🇷 Français](../fr/Feature-Security.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Security.md)

# Seguridad

Además de la [protección contra SSRF](Feature-Ssrf.md), el paquete cubre otros
riesgos típicos de un cliente HTTP.

## Enmascaramiento de secretos

Al exportar una petición a un comando `curl` y en los mensajes de error, los datos
sensibles (`Authorization`, tokens, contraseñas en la URL, cookies) se sustituyen
por `***`, de modo que pueden escribirse en los logs con seguridad.

```php
use CloudCastle\Curl\Curl;

echo Curl::request('https://api.example.com')
    ->withBearerToken('token-muy-secreto')
    ->toCurlCommand();   // Authorization enmascarado
```

## mTLS y fijación de certificado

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

## Límite de tamaño de la respuesta

La respuesta se limita ya durante la recepción: es una protección contra el
desbordamiento de memoria provocado por un servidor no confiable. Si se supera el
límite, se lanza `ResponseSizeException`.

```php
Curl::request($url)->withMaxResponseSize(5 * 1024 * 1024)->get(); // 5 MB
```

## TLS seguro por defecto

La verificación del certificado y del host está activada por defecto; su
desactivación (`withoutTlsVerification()`) es solo para depuración.

## Ciclo de vida (enmascaramiento)

```mermaid
flowchart LR
    A[petición con secretos] --> B{¿exportación o error?}
    B -->|toCurlCommand| C[Redactor: sustituir los secretos por ***]
    B -->|excepción| C
    C --> D[cadena segura para los logs]
    A -->|intercambio real| E[los secretos solo se envían al host de destino]
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| mTLS (client certificate) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 4 |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | empate: 2 |
| Minimum TLS version | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 3 |
| Server certificate chain | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| **Total** | **7/7** | 2/7 | 5/7 | 0/7 | 0/7 | 1/7 | 1/7 | 5/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Security.md) · [🇬🇧 English](../en/Feature-Security.md) · [🇩🇪 Deutsch](../de/Feature-Security.md) · [🇫🇷 Français](../fr/Feature-Security.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Security.md)
