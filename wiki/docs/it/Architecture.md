[🇷🇺 Русский](../ru/Architecture.md) · [🇬🇧 English](../en/Architecture.md) · [🇩🇪 Deutsch](../de/Architecture.md) · [🇫🇷 Français](../fr/Architecture.md) · [🇪🇸 Español](../es/Architecture.md) · **🇮🇹 Italiano**

# Architettura

Il pacchetto è suddiviso in livelli: builder fluente della richiesta → client con pipeline
di middleware → handler dello scambio → cURL. Ogni livello è sostituibile.

## Ciclo di vita della richiesta

```mermaid
flowchart TD
    A[PendingRequest: costruzione] --> B[Request: descrizione immutabile]
    B --> C[Client.send]
    C --> D[MiddlewareStack]
    D --> E[RetryMiddleware]
    E --> F[RedirectMiddleware]
    F --> G[SsrfMiddleware: verifica a ogni hop]
    G --> H[HandlerInterface]
    H --> I{Trasporto}
    I -->|produzione| J[CurlHandler → cURL]
    I -->|test| K[MockHandler]
    J --> L[ResponseAccumulator: ricezione in streaming]
    L --> M[HeaderParser + Timing]
    M --> N[Response]
    K --> N
    N --> F
    F --> E
    E --> C
    C --> A
```

## Pipeline dei middleware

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
    S->>H: next(request) (dopo la verifica SSRF)
    H-->>S: Response
    S-->>D: Response
    D-->>R: Response (con 3xx — nuovo hop tramite next)
    R-->>U: Response (in caso di errore — ripetizione con backoff)
```

## Livelli (deptrac)

```mermaid
flowchart LR
    Package[Package: src/*] --> Vendor[Vendor: PSR, \\Curl*, SPL]
```

- **Contract** — interfacce (`HandlerInterface`, `MiddlewareInterface`,
  `CurlExceptionInterface`).
- **Core** — value object e logica (`Client`, `Request`, `Response`, `Pool`, …).
- **Exception** — gerarchia delle eccezioni del pacchetto.
- Non ci sono dipendenze inverse; verificato da Deptrac (0 violazioni).

---

[🇷🇺 Русский](../ru/Architecture.md) · [🇬🇧 English](../en/Architecture.md) · [🇩🇪 Deutsch](../de/Architecture.md) · [🇫🇷 Français](../fr/Architecture.md) · [🇪🇸 Español](../es/Architecture.md) · **🇮🇹 Italiano**
