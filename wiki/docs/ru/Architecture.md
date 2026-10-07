**🇷🇺 Русский** · [🇬🇧 English](../en/Architecture.md) · [🇩🇪 Deutsch](../de/Architecture.md) · [🇫🇷 Français](../fr/Architecture.md) · [🇪🇸 Español](../es/Architecture.md) · [🇮🇹 Italiano](../it/Architecture.md)

# Архитектура

Пакет разделён на слои: текучий конструктор запроса → клиент с конвейером
middleware → обработчик обмена → cURL. Каждый слой заменяем.

## Жизненный цикл запроса

```mermaid
flowchart TD
    A[PendingRequest: сборка] --> B[Request: неизменяемое описание]
    B --> C[Client.send]
    C --> D[MiddlewareStack]
    D --> E[RetryMiddleware]
    E --> F[RedirectMiddleware]
    F --> G[SsrfMiddleware: проверка на каждом хопе]
    G --> H[HandlerInterface]
    H --> I{Транспорт}
    I -->|прод| J[CurlHandler → cURL]
    I -->|тесты| K[MockHandler]
    J --> L[ResponseAccumulator: потоковый приём]
    L --> M[HeaderParser + Timing]
    M --> N[Response]
    K --> N
    N --> F
    F --> E
    E --> C
    C --> A
```

## Конвейер middleware

```mermaid
sequenceDiagram
    participant U as Клиент
    participant R as Retry
    participant D as Redirect
    participant S as SSRF
    participant H as Handler
    U->>R: process(request)
    R->>D: next(request)
    D->>S: next(request)
    S->>H: next(request) (после проверки SSRF)
    H-->>S: Response
    S-->>D: Response
    D-->>R: Response (при 3xx — новый хоп через next)
    R-->>U: Response (при сбое — повтор с backoff)
```

## Слои (deptrac)

```mermaid
flowchart LR
    Package[Package: src/*] --> Vendor[Vendor: PSR, \\Curl*, SPL]
```

- **Contract** — интерфейсы (`HandlerInterface`, `MiddlewareInterface`,
  `CurlExceptionInterface`).
- **Core** — value-объекты и логика (`Client`, `Request`, `Response`, `Pool`, …).
- **Exception** — иерархия исключений пакета.
- Обратных зависимостей нет; проверяется Deptrac (0 нарушений).

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Architecture.md) · [🇩🇪 Deutsch](../de/Architecture.md) · [🇫🇷 Français](../fr/Architecture.md) · [🇪🇸 Español](../es/Architecture.md) · [🇮🇹 Italiano](../it/Architecture.md)
