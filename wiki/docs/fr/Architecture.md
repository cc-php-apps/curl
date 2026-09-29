[🇷🇺 Русский](../ru/Architecture.md) · [🇬🇧 English](../en/Architecture.md) · [🇩🇪 Deutsch](../de/Architecture.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Architecture.md) · [🇮🇹 Italiano](../it/Architecture.md)

# Architecture

Le paquet est organisé en couches : constructeur de requête fluide → client avec pipeline de
middleware → gestionnaire d'échange → cURL. Chaque couche est remplaçable.

## Cycle de vie d'une requête

```mermaid
flowchart TD
    A[PendingRequest : construction] --> B[Request : description immuable]
    B --> C[Client.send]
    C --> D[MiddlewareStack]
    D --> E[RetryMiddleware]
    E --> F[RedirectMiddleware]
    F --> G[SsrfMiddleware : vérification à chaque saut]
    G --> H[HandlerInterface]
    H --> I{Transport}
    I -->|production| J[CurlHandler → cURL]
    I -->|tests| K[MockHandler]
    J --> L[ResponseAccumulator : réception en flux]
    L --> M[HeaderParser + Timing]
    M --> N[Response]
    K --> N
    N --> F
    F --> E
    E --> C
    C --> A
```

## Pipeline de middleware

```mermaid
sequenceDiagram
    participant U as Client
    participant R as Retry
    participant D as Redirect
    participant S as SSRF
    participant H as Handler
    U->>R: process(request)
    R->>D: next(request)
    D->>S: next(request)
    S->>H: next(request) (après la vérification SSRF)
    H-->>S: Response
    S-->>D: Response
    D-->>R: Response (sur 3xx — nouveau saut via next)
    R-->>U: Response (en cas d'échec — nouvelle tentative avec backoff)
```

## Couches (deptrac)

```mermaid
flowchart LR
    Package[Package: src/*] --> Vendor[Vendor: PSR, \\Curl*, SPL]
```

- **Contract** — interfaces (`HandlerInterface`, `MiddlewareInterface`,
  `CurlExceptionInterface`).
- **Core** — objets-valeurs et logique (`Client`, `Request`, `Response`, `Pool`, …).
- **Exception** — hiérarchie des exceptions du paquet.
- Aucune dépendance inverse ; vérifié par Deptrac (0 violation).

---

[🇷🇺 Русский](../ru/Architecture.md) · [🇬🇧 English](../en/Architecture.md) · [🇩🇪 Deutsch](../de/Architecture.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Architecture.md) · [🇮🇹 Italiano](../it/Architecture.md)
