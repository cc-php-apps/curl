[🇷🇺 Русский](../../UPGRADING.md) · [🇬🇧 English](../en/UPGRADING.md) · [🇩🇪 Deutsch](../de/UPGRADING.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/UPGRADING.md) · [🇮🇹 Italiano](../it/UPGRADING.md)

# Guide de mise à niveau

Le paquet suit [SemVer](https://semver.org/lang/fr/) : au sein d'une version majeure,
les modifications sont rétrocompatibles ; les fonctionnalités additives sont publiées dans des versions mineures sans
casser l'API.

## Vers 1.3

Version additive, aucune modification du code de l'application n'est nécessaire :

```bash
composer update cloud-castle/curl
```

- Ajout des dépendances d'interfaces PSR (`psr/http-client`, `psr/http-factory`,
  `psr/http-message`, `psr/log`, `psr/simple-cache`) — uniquement des contrats, sans
  implémentations.
- `Pool` dispose d'un mode non bloquant (`tick()`/`isIdle()`). Tant qu'il est en cours,
  les méthodes bloquantes `send()`/`stream()` du même pool lèvent une `LogicException` —
  utilisez un seul mode par exécution.
- Le client standard (`Client::create`) partage désormais aussi le cache de connexions.
  Si vous avez besoin de l'ancien comportement, passez votre propre `ShareHandle` dans `RequestOptions`.
- Le téléchargement en flux vers un fichier définit `CURLOPT_BUFFERSIZE` = 256 Kio ; votre propre
  valeur se définit toujours via le passage direct d'options cURL.

## Vers 1.0

Première version stable. L'API publique est figée :

- `CloudCastle\Curl\Curl` — façade statique (`to`, `pool`, `client`, `use`, `reset`).
- `CloudCastle\Curl\Client` — client configurable (`create`, `request`, `send`,
  `pool`, `with*`).
- `CloudCastle\Curl\PendingRequest` — constructeur de requête fluide (`with*`,
  `get`/`post`/`put`/`patch`/`delete`/`head`/`options`, `send`, `build`,
  `toCurlCommand`).
- `CloudCastle\Curl\Response`, `Request`, `Body`, `Headers`, `Uri`, `RequestOptions`,
  `Timing`, `Pool`, `PoolResult`, `ShareHandle`, `Proxy`, `Tls`, `Auth`,
  `HttpMethod`, `HttpVersion`, `CurlCommandExporter`.
- Sous-systèmes `Cookie\*`, `Middleware\*`, `Retry\*`, `Security\*`, `Handler\*`,
  `Exception\*`, `Contract\*`.

La mise à jour au sein de la branche 1.x est sans risque :

```bash
composer update cloud-castle/curl
```

`Handler\MockHandler` et `Handler\CurlHandler` implémentent
`Contract\HandlerInterface` — remplacez le transport via `Client::withHandler()`.

---

[🇷🇺 Русский](../../UPGRADING.md) · [🇬🇧 English](../en/UPGRADING.md) · [🇩🇪 Deutsch](../de/UPGRADING.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/UPGRADING.md) · [🇮🇹 Italiano](../it/UPGRADING.md)
