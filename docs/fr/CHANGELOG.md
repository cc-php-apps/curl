[🇷🇺 Русский](../../CHANGELOG.md) · [🇬🇧 English](../en/CHANGELOG.md) · [🇩🇪 Deutsch](../de/CHANGELOG.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/CHANGELOG.md) · [🇮🇹 Italiano](../it/CHANGELOG.md)

<p align="center">
  <img src="../../assets/banner.svg" alt="CloudCastle Curl" width="100%">
</p>

# Journal des modifications

Format — [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/),
gestion des versions — [SemVer](https://semver.org/lang/fr/).

## [Unreleased]

## [1.3.0] - 2026-09-29

### Ajouté

- PSR-18 : `Psr18\Psr18Client` (avec découverte automatique des fabriques PSR-17) et exceptions
  `Psr18\NetworkError`/`RequestError`.
- Asynchronisme : `Promise` (`then`, `wait`, `all`, `settle`, `any`) et
  `Client::sendAsync()`.
- Intégration à une boucle d'événements : `Pool::tick()` exécute une étape non bloquante et
  renvoie les résultats prêts, `Pool::isIdle()` signale la fin du traitement.
- HTTP/2 server push : `Pool::acceptServerPush()` avec filtre et vérification de
  l'origine ; les ressources acceptées sont fournies comme résultats avec la clé `push:<URL>`.
- URI de base (`Client::withBaseUri()`), gabarits d'URI RFC 6570 (`UriTemplate`,
  variables dans `Client::request()`), domaines IDN (`Idn`, punycode).
- Middleware : `LogMiddleware` (PSR-3), `HistoryMiddleware`, `HookMiddleware`,
  `CacheMiddleware` (RFC 9111 au-dessus de PSR-16), `RateLimitMiddleware`,
  `ProxyRotationMiddleware`, `ScopingMiddleware` (options par motif d'URL),
  `WsseAuthMiddleware`, `HttpErrorMiddleware` (`HttpStatusException` sur 4xx/5xx).
- Server-Sent Events (`EventSource\EventSource`), export et rejeu HAR
  (`Har\HarExporter`, `Har\HarHandler`), transport sans `ext-curl`
  (`Stream\StreamHandler`), téléchargement parallèle segmenté (`SegmentedDownload`).
- Options : liaison à une interface réseau, délai d'inactivité, contrôle de `Expect`,
  journal verbose, chaîne de certificats, version minimale de TLS, limitation
  de débit, délai avant l'envoi, inspection des en-têtes avant la réception du corps et
  interruption anticipée.
- Tableaux de comparaison automatiques avec six alternatives (`composer docs:build`)
  et tests de fuites de mémoire sur un réseau réel.

### Modifié

- Le téléchargement en flux vers un fichier est écrit par cURL lui-même (`CURLOPT_FILE`) avec un tampon
  de réception de 256 Kio — sans copier les fragments dans des chaînes PHP : plus rapide et avec
  une mémoire constante ; la limite de taille du corps est vérifiée à l'aide du compteur de progression.
- Les classes nécessaires uniquement pour les erreurs et les domaines IDN (`Security\Redactor`, `Idn`)
  ne sont plus chargées sur le chemin nominal des requêtes ASCII.
- `Client::create()` partage par défaut le cache de connexions entre les échanges et les pools
  (`ShareHandle(shareConnections: true)`) : les lots répétés de
  requêtes parallèles vers les mêmes hôtes ne rouvrent pas les connexions.
- L'analyse des en-têtes de réponse construit l'ensemble en une seule passe (`Headers::fromGroups`)
  au lieu de copier un ensemble immuable à chaque ligne.
- L'assemblage du résultat d'un échange du pool a été déplacé dans la classe interne `Handler\ExchangeOutcome`.

## [1.2.1] - 2026-09-03

### Modifié

- Performances : la partie constante des options cURL (TLS, délais d'expiration, version du
  protocole, proxy) ne dépend que de `RequestOptions` et ne change pas pendant la durée de vie du
  client ; elle est donc calculée une seule fois puis réutilisée — à
  chaque requête, seule la partie variable est reconstruite (adresse, méthode, en-têtes,
  corps). La construction du jeu d'options est environ deux fois plus rapide.

## [1.2.0] - 2026-09-03

### Modifié

- Performances : le descripteur cURL est réutilisé entre les échanges (keep-alive
  des connexions) avec `CURLOPT_TCP_KEEPALIVE` — les requêtes répétées vers le même hôte
  n'effectuent pas de nouvelle poignée de main TCP/TLS. Les options de sécurité sont redéfinies
  à chaque échange, la protection n'est donc pas affaiblie.
- La protection contre la SSRF résout le nom une seule fois et fixe l'adresse IP vérifiée dans
  la connexion (`CURLOPT_RESOLVE`) : la double résolution DNS côté cURL est supprimée et
  la fenêtre d'usurpation DNS entre la vérification et la connexion (DNS rebinding) est fermée.
- Le client standard (`Client::create`) utilise par défaut un cache partagé de DNS et
  de sessions TLS (`ShareHandle`).
- Optimisations CPU internes : le pipeline de middleware est assemblé une seule fois par client ;
  le mode du récepteur de corps dans l'accumulateur de réponse est calculé à l'avance.

### Ajouté

- `Uri::effectivePort()` — port effectif de la requête (défini explicitement ou port par défaut du
  schéma : `443` pour `https`, sinon `80`).

## [1.1.0] - 2026-09-03

### Ajouté

- Envoi de fichiers via `UploadFile` : fichier depuis le disque (`fromPath`) ou depuis la mémoire
  (`fromString`), définition du type MIME de la partie et du nom de fichier envoyé.
- `Body::multipart()` et `PendingRequest::withMultipart()` acceptent un chemin,
  un `UploadFile` ou une liste de valeurs ; plusieurs fichiers dans un même champ
  sont développés en `nom[0]`, `nom[1]`, … Prise en charge de `CURLStringFile` dans
  l'aperçu du corps et l'export en commande `curl`.
- Analyse du corps de la réponse : `Response::xml()`, `Response::yaml()`, `Response::neon()`
  et `Response::parsed()` avec détection automatique du format d'après `Content-Type` et
  le contenu. Énumération `BodyFormat` et exception `ResponseFormatException`
  (y compris en cas de contradiction entre l'en-tête et le contenu).
- `Response` implémente `Stringable` : la conversion en chaîne renvoie le corps de la réponse.

### Modifié

- `Response::json()` repose désormais sur `cloud-castle/parser-json` (comportement
  conservé, pile d'analyse des formats unifiée).
- Ajout des dépendances `cloud-castle/parser-json`, `cloud-castle/parser-xml`,
  `cloud-castle/parser-yaml`, `cloud-castle/parser-neon` pour l'analyse du corps de la
  réponse ; la couche réseau ne requiert toujours que `ext-curl`.

## [1.0.0] - 2026-09-02

### Ajouté

- Constructeur de requête fluide `PendingRequest` et client `Client` avec un
  pipeline de middleware standard (nouvelles tentatives → redirections → protection contre la SSRF).
- Façade statique `Curl` pour les requêtes ponctuelles.
- Pool parallèle `Pool` basé sur `curl_multi` avec fenêtre de concurrence et
  résultats indépendants `PoolResult`.
- Pool partagé `ShareHandle` (`curl_share`) : DNS, sessions TLS, cookies, connexions.
- Cookies (RFC 6265) : `Cookie`, `CookieJar` (enregistrement dans un fichier), `CookieMiddleware`.
- Corps de requête `Body` : brut, JSON, formulaire, multipart avec fichiers, envoi
  de fichier en flux.
- Téléchargement de la réponse en flux vers un fichier ou un gestionnaire de fragments, reprise (`Range`),
  callback de progression.
- Nouvelles tentatives `RetryMiddleware` avec `Backoff` (backoff exponentiel + jitter),
  prise en compte de `Retry-After`, répétition selon les codes et en cas d'échecs réseau/délais dépassés.
- Redirections `RedirectMiddleware` : 301/302/303 → GET, suppression des identifiants
  lors d'un changement d'hôte, nouvelle vérification SSRF à chaque saut.
- Sécurité : protection contre la SSRF (`SsrfGuard`), masquage des secrets (`Redactor`),
  TLS sûr par défaut, mTLS et épinglage de certificat (`Tls`), limite de taille de
  réponse.
- Diagnostic : mesures de temps (`Timing`), export de la requête en commande `curl`
  (`CurlCommandExporter`), gestionnaire simulé (`MockHandler`).
- Proxy (`Proxy`) : HTTP/SOCKS5, authentification, tunnel.
- Pile qualité complète : PHPStan max, Psalm errorLevel 1, PHPMD, Deptrac, Rector,
  PHP CS Fixer, PHPCS ; 100 % de couverture des lignes, MSI 100 %.

## [0.1.0] - 2026-07-23

### Ajouté

- Squelette initial du paquet : structure des répertoires, pile qualité, CI/CD GitVerse.

---

[🇷🇺 Русский](../../CHANGELOG.md) · [🇬🇧 English](../en/CHANGELOG.md) · [🇩🇪 Deutsch](../de/CHANGELOG.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/CHANGELOG.md) · [🇮🇹 Italiano](../it/CHANGELOG.md)
