[🇷🇺 Русский](../ru/Architecture.md) · [🇬🇧 English](../en/Architecture.md) · [🇩🇪 Deutsch](../de/Architecture.md) · [🇫🇷 Français](../fr/Architecture.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Architecture.md)

# Arquitectura

El paquete se divide en capas: constructor fluido de peticiones → cliente con pipeline
de middleware → manejador del intercambio → cURL. Cada capa es reemplazable.

## Ciclo de vida de una petición

```mermaid
flowchart TD
    A[PendingRequest: construcción] --> B[Request: descripción inmutable]
    B --> C[Client.send]
    C --> D[MiddlewareStack]
    D --> E[RetryMiddleware]
    E --> F[RedirectMiddleware]
    F --> G[SsrfMiddleware: verificación en cada salto]
    G --> H[HandlerInterface]
    H --> I{Transporte}
    I -->|producción| J[CurlHandler → cURL]
    I -->|pruebas| K[MockHandler]
    J --> L[ResponseAccumulator: recepción en streaming]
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
    participant U as Cliente
    participant R as Retry
    participant D as Redirect
    participant S as SSRF
    participant H as Handler
    U->>R: process(request)
    R->>D: next(request)
    D->>S: next(request)
    S->>H: next(request) (tras la verificación SSRF)
    H-->>S: Response
    S-->>D: Response
    D-->>R: Response (con 3xx — nuevo salto mediante next)
    R-->>U: Response (en caso de fallo — reintento con backoff)
```

## Capas (deptrac)

```mermaid
flowchart LR
    Package[Package: src/*] --> Vendor[Vendor: PSR, \\Curl*, SPL]
```

- **Contract**: interfaces (`HandlerInterface`, `MiddlewareInterface`,
  `CurlExceptionInterface`).
- **Core**: objetos de valor y lógica (`Client`, `Request`, `Response`, `Pool`, …).
- **Exception**: jerarquía de excepciones del paquete.
- No hay dependencias inversas; lo verifica Deptrac (0 violaciones).

---

[🇷🇺 Русский](../ru/Architecture.md) · [🇬🇧 English](../en/Architecture.md) · [🇩🇪 Deutsch](../de/Architecture.md) · [🇫🇷 Français](../fr/Architecture.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Architecture.md)
