[🇷🇺 Русский](../ru/Feature-Streaming.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Streaming.md) · [🇫🇷 Français](../fr/Feature-Streaming.md) · [🇪🇸 Español](../es/Feature-Streaming.md) · [🇮🇹 Italiano](../it/Feature-Streaming.md)

# Streaming

## Unbuffered download to a file

`withSink()` sends the response body straight to a file or a callback — the body
is never buffered in memory as a whole. Downloading a multi-gigabyte file thus
takes constant memory.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->get();

// or process the body chunk by chunk
Curl::request('https://example.com/events')
    ->withSink(function (string $chunk): void {
        // handle the next chunk
    })
    ->get();
```

## Resumable download

`withResumeFrom()` continues the download from the given offset (`Range`
header), appending to the existing sink file.

```php
$offset = is_file('/tmp/big.iso') ? filesize('/tmp/big.iso') : 0;

Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->withResumeFrom((int) $offset)
    ->get();
```

## Progress

```php
Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->withProgress(function (int $downloadTotal, int $downloadedNow): void {
        // progress indicator
    })
    ->get();
```

## Unbuffered file upload

A file body is streamed via `withFile()` (`Body::fromFile()`) without being read
into memory. This is typically a `PUT`; resuming and progress are supported.

```php
Curl::request('https://storage.example.com/o/big.iso')
    ->withFile('/tmp/big.iso', 'application/octet-stream')
    ->put();
```

For uploading files through a form (`multipart/form-data`), multiple files, and
sending from memory, see [File uploads](Feature-Uploads.md).

## Lifecycle

```mermaid
flowchart TD
    A[withSink: file or callback] --> B[withResumeFrom?]
    B -->|yes| C[Range header + append]
    B -->|no| D[write from start / truncate]
    C --> E[receive body in chunks]
    D --> E
    E --> F[withProgress: callback on every step]
    F --> G{size limit exceeded?}
    G -->|yes| H[ResponseSizeException]
    G -->|no| I[Response: sinkPath or body]
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Streaming download to a file | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | tie: 5 |
| Body chunk callback | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | tie: 4 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 2 |
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 2 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | tie: 5 |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | tie: 2 |
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| Header inspection before the body | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 3 |
| Early transfer abort | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 3 |
| **Total** | **9/9** | 5/9 | 6/9 | 0/9 | 0/9 | 4/9 | 4/9 | 5/9 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Streaming.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Streaming.md) · [🇫🇷 Français](../fr/Feature-Streaming.md) · [🇪🇸 Español](../es/Feature-Streaming.md) · [🇮🇹 Italiano](../it/Feature-Streaming.md)
