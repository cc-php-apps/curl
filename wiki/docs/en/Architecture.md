[🇷🇺 Русский](../ru/Architecture.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Architecture.md) · [🇫🇷 Français](../fr/Architecture.md) · [🇪🇸 Español](../es/Architecture.md) · [🇮🇹 Italiano](../it/Architecture.md)

# Architecture

The package is split into layers: fluent request builder → client with a middleware
pipeline → exchange handler → cURL. Every layer is replaceable.

## Request lifecycle

```mermaid
flowchart TD
    A[PendingRequest: building] --> B[Request: immutable description]
    B --> C[Client.send]
    C --> D[MiddlewareStack]
    D --> E[RetryMiddleware]
    E --> F[RedirectMiddleware]
    F --> G[SsrfMiddleware: check on every hop]
    G --> H[HandlerInterface]
    H --> I{Transport}
    I -->|production| J[CurlHandler → cURL]
    I -->|tests| K[MockHandler]
    J --> L[ResponseAccumulator: streaming receive]
    L --> M[HeaderParser + Timing]
    M --> N[Response]
    K --> N
    N --> F
    F --> E
    E --> C
    C --> A
```

## Middleware pipeline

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
    S->>H: next(request) (after the SSRF check)
    H-->>S: Response
    S-->>D: Response
    D-->>R: Response (on 3xx — a new hop via next)
    R-->>U: Response (on failure — retry with backoff)
```

## Layers (deptrac)

```mermaid
flowchart LR
    Package[Package: src/*] --> Vendor[Vendor: PSR, \\Curl*, SPL]
```

- **Contract** — interfaces (`HandlerInterface`, `MiddlewareInterface`,
  `CurlExceptionInterface`).
- **Core** — value objects and logic (`Client`, `Request`, `Response`, `Pool`, …).
- **Exception** — the package's exception hierarchy.
- There are no reverse dependencies; verified by Deptrac (0 violations).

---

[🇷🇺 Русский](../ru/Architecture.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Architecture.md) · [🇫🇷 Français](../fr/Architecture.md) · [🇪🇸 Español](../es/Architecture.md) · [🇮🇹 Italiano](../it/Architecture.md)
