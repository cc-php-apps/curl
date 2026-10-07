[🇷🇺 Русский](../ru/Architecture.md) · [🇬🇧 English](../en/Architecture.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Architecture.md) · [🇪🇸 Español](../es/Architecture.md) · [🇮🇹 Italiano](../it/Architecture.md)

# Architektur

Das Paket ist in Schichten aufgeteilt: Fluent Request Builder → Client mit
Middleware-Pipeline → Übertragungs-Handler → cURL. Jede Schicht ist austauschbar.

## Lebenszyklus einer Anfrage

```mermaid
flowchart TD
    A[PendingRequest: Aufbau] --> B[Request: unveränderliche Beschreibung]
    B --> C[Client.send]
    C --> D[MiddlewareStack]
    D --> E[RetryMiddleware]
    E --> F[RedirectMiddleware]
    F --> G[SsrfMiddleware: Prüfung bei jedem Hop]
    G --> H[HandlerInterface]
    H --> I{Transport}
    I -->|Produktion| J[CurlHandler → cURL]
    I -->|Tests| K[MockHandler]
    J --> L[ResponseAccumulator: Streaming-Empfang]
    L --> M[HeaderParser + Timing]
    M --> N[Response]
    K --> N
    N --> F
    F --> E
    E --> C
    C --> A
```

## Middleware-Pipeline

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
    S->>H: next(request) (nach der SSRF-Prüfung)
    H-->>S: Response
    S-->>D: Response
    D-->>R: Response (bei 3xx — neuer Hop über next)
    R-->>U: Response (bei Fehler — Wiederholung mit Backoff)
```

## Schichten (deptrac)

```mermaid
flowchart LR
    Package[Package: src/*] --> Vendor[Vendor: PSR, \\Curl*, SPL]
```

- **Contract** — Schnittstellen (`HandlerInterface`, `MiddlewareInterface`,
  `CurlExceptionInterface`).
- **Core** — Value Objects und Logik (`Client`, `Request`, `Response`, `Pool`, …).
- **Exception** — Exception-Hierarchie des Pakets.
- Es gibt keine umgekehrten Abhängigkeiten; geprüft durch Deptrac (0 Verstöße).

---

[🇷🇺 Русский](../ru/Architecture.md) · [🇬🇧 English](../en/Architecture.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Architecture.md) · [🇪🇸 Español](../es/Architecture.md) · [🇮🇹 Italiano](../it/Architecture.md)
