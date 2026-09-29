[🇷🇺 Русский](../ru/Features.md) · [🇬🇧 English](../en/Features.md) · [🇩🇪 Deutsch](../de/Features.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Features.md) · [🇮🇹 Italiano](../it/Features.md)

# Fonctionnalités

Chaque fonctionnalité dispose de sa propre page avec un exemple et un diagramme mermaid
du cycle de vie.

| Fonctionnalité | Page | En bref |
|---|---|---|
| API de requête fluide | [Fluent-API](Feature-Fluent-API.md) | constructeur de requête immuable |
| Pool parallèle | [Pool](Feature-Pool.md) | `curl_multi` avec fenêtre de concurrence |
| Descripteur partagé | [Share](Feature-Share.md) | cache partagé DNS/TLS/cookies |
| Cookies (RFC 6265) | [Cookies](Feature-Cookies.md) | analyse, stockage, envoi |
| Transfert en flux | [Streaming](Feature-Streaming.md) | téléchargement/envoi sans tampon, reprise, progression |
| Envoi de fichiers | [Envoi de fichiers](Feature-Uploads.md) | multipart, plusieurs fichiers, MIME/nom, depuis la mémoire |
| Analyse de la réponse | [Analyse de la réponse](Feature-Parsing.md) | JSON/XML/YAML/NEON, détection automatique du format |
| Performances | [Performances](Feature-Performance.md) | keep-alive, cache DNS/TLS partagé, résolution SSRF unique |
| Nouvelles tentatives | [Nouvelles tentatives](Feature-Retries.md) | backoff exponentiel + `Retry-After` |
| Redirections | [Redirections](Feature-Redirects.md) | sauts manuels avec nouvelle vérification SSRF |
| Protection contre la SSRF | [SSRF](Feature-Ssrf.md) | blocage des réseaux privés à chaque saut |
| Sécurité | [Sécurité](Feature-Security.md) | masquage des secrets, mTLS, épinglage, limite de réponse |
| Outils de test | [Tests](Feature-Testing-tools.md) | gestionnaire simulé, export en commande `curl` |
| Client PSR-18 | [Psr18](Feature-Psr18.md) | adaptateur PSR-18 au-dessus de tout le pipeline |
| Promesses et asynchronisme | [Promises](Feature-Promises.md) | `sendAsync`, `then`, `all`/`settle`/`any` |
| URI de base, gabarits RFC 6570 et IDN | [Uri](Feature-Uri.md) | base, gabarits RFC 6570, punycode |
| Middleware, hooks et historique | [Middleware](Feature-Middleware.md) | hooks, historique, exceptions 4xx/5xx |
| Journalisation PSR-3 | [Logging](Feature-Logging.md) | PSR-3 avec masquage des secrets |
| Cache HTTP (RFC 9111) | [Cache](Feature-Cache.md) | PSR-16, `Cache-Control`, `ETag`/`304` |
| Proxy et rotation | [Proxy](Feature-Proxy.md) | HTTP/SOCKS5, `no_proxy`, rotation avec basculement |
| Limitation du débit de requêtes | [Rate-limit](Feature-Rate-limit.md) | fenêtre glissante, globale ou par hôte |
| Authentification | [Auth](Feature-Auth.md) | Basic, Bearer, Digest, NTLM, WSSE |
| Options par motif d'URL | [Scoping](Feature-Scoping.md) | options selon une expression régulière sur l'URL |
| Server-Sent Events | [Sse](Feature-Sse.md) | flux d'événements avec reconnexion |
| HAR : export et rejeu | [Har](Feature-Har.md) | export HAR 1.2 et rejeu |
| Transport sans ext-curl | [Stream-transport](Feature-Stream-transport.md) | les mêmes requêtes sans l'extension cURL |
| Téléchargement parallèle segmenté | [Segmented-download](Feature-Segmented-download.md) | segments `Range` parallèles |
| HTTP/2 server push | [Server-push](Feature-Server-push.md) | réception des push avec contrôle de l'origine |

## Comparaison des fonctionnalités avec les alternatives

Voir la page dédiée [Comparaison avec les alternatives](Comparison.md) — tableaux
des fonctionnalités, des performances, de la mémoire, de la sécurité et de la qualité du code avec la colonne
🏆 Gagnant pour sept solutions populaires et l'ext-curl natif.

---

[🇷🇺 Русский](../ru/Features.md) · [🇬🇧 English](../en/Features.md) · [🇩🇪 Deutsch](../de/Features.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Features.md) · [🇮🇹 Italiano](../it/Features.md)
