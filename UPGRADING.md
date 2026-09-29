**🇷🇺 Русский** · [🇬🇧 English](docs/en/UPGRADING.md) · [🇩🇪 Deutsch](docs/de/UPGRADING.md) · [🇫🇷 Français](docs/fr/UPGRADING.md) · [🇪🇸 Español](docs/es/UPGRADING.md) · [🇮🇹 Italiano](docs/it/UPGRADING.md)

# Руководство по переходу

Пакет следует [SemVer](https://semver.org/lang/ru/): в пределах мажорной версии
изменения обратно совместимы; аддитивные возможности выходят в minor-релизах без
слома API.

## На 1.3

Релиз аддитивный, изменений в коде приложения не требуется:

```bash
composer update cloud-castle/curl
```

- Добавлены зависимости-интерфейсы PSR (`psr/http-client`, `psr/http-factory`,
  `psr/http-message`, `psr/log`, `psr/simple-cache`) — только контракты, без
  реализаций.
- `Pool` получил неблокирующий режим (`tick()`/`isIdle()`). Пока он идёт,
  блокирующие `send()`/`stream()` того же пула бросают `LogicException` —
  используйте один режим на прогон.
- Стандартный клиент (`Client::create`) теперь разделяет и кэш соединений.
  Если нужен прежний режим, передайте свой `ShareHandle` в `RequestOptions`.
- Потоковая загрузка в файл выставляет `CURLOPT_BUFFERSIZE` = 256 КиБ; своё
  значение по-прежнему задаётся через проброс опций cURL.

## На 1.0

Первый стабильный релиз. Публичный API зафиксирован:

- `CloudCastle\Curl\Curl` — статический фасад (`to`, `pool`, `client`, `use`, `reset`).
- `CloudCastle\Curl\Client` — настраиваемый клиент (`create`, `request`, `send`,
  `pool`, `with*`).
- `CloudCastle\Curl\PendingRequest` — текучий конструктор запроса (`with*`,
  `get`/`post`/`put`/`patch`/`delete`/`head`/`options`, `send`, `build`,
  `toCurlCommand`).
- `CloudCastle\Curl\Response`, `Request`, `Body`, `Headers`, `Uri`, `RequestOptions`,
  `Timing`, `Pool`, `PoolResult`, `ShareHandle`, `Proxy`, `Tls`, `Auth`,
  `HttpMethod`, `HttpVersion`, `CurlCommandExporter`.
- Подсистемы `Cookie\*`, `Middleware\*`, `Retry\*`, `Security\*`, `Handler\*`,
  `Exception\*`, `Contract\*`.

Обновление в пределах 1.x безопасно:

```bash
composer update cloud-castle/curl
```

Метод `Handler\MockHandler` и `Handler\CurlHandler` реализуют
`Contract\HandlerInterface` — подменяйте транспорт через `Client::withHandler()`.

---

**🇷🇺 Русский** · [🇬🇧 English](docs/en/UPGRADING.md) · [🇩🇪 Deutsch](docs/de/UPGRADING.md) · [🇫🇷 Français](docs/fr/UPGRADING.md) · [🇪🇸 Español](docs/es/UPGRADING.md) · [🇮🇹 Italiano](docs/it/UPGRADING.md)
