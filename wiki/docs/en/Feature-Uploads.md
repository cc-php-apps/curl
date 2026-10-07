[🇷🇺 Русский](../ru/Feature-Uploads.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Uploads.md) · [🇫🇷 Français](../fr/Feature-Uploads.md) · [🇪🇸 Español](../es/Feature-Uploads.md) · [🇮🇹 Italiano](../it/Feature-Uploads.md)

# File uploads

The library sends files in two ways:

- **multipart/form-data** — files together with text form fields (uploading to a
  server, usually `POST`). A single file, several files, several files in one
  field, control over the MIME type and name, sending from memory.
- **streaming upload** — the request body is the entire file (usually `PUT`); the
  file is read as a stream without loading it into memory. See also [Streaming](Feature-Streaming.md).

## A single file

The first argument of `withMultipart()` is the text fields, the second is the files
(a "field name → path" map). cURL builds the boundary and
`Content-Type: multipart/form-data`.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://api.example.com/upload')
    ->withMultipart(
        ['title' => 'August report'], // text fields
        ['document' => '/path/report.pdf'] // file
    )
    ->post();
```

## Several files

### Under separate fields

Each file under its own field name:

```php
Curl::request('https://api.example.com/upload')
    ->withMultipart(
        ['user_id' => '42'],
        [
            'avatar'   => '/path/avatar.jpg',
            'passport' => '/path/passport.pdf',
            'contract' => '/path/contract.docx',
        ]
    )
    ->post();
```

### Several files in one field

If the server expects an array of files in a single field (`files[]`), pass a list.
It expands into `files[0]`, `files[1]`, … — just as an HTML form with
`<input type="file" name="files[]" multiple>` would send it:

```php
Curl::request('https://api.example.com/gallery')
    ->withMultipart([], [
        'files' => [
            '/path/photo1.jpg',
            '/path/photo2.jpg',
            '/path/photo3.jpg',
        ],
    ])
    ->post();
```

## MIME type and file name

A plain path string leaves MIME-type detection to cURL and takes the part's name
from the file's base name. When the server requires a specific `Content-Type` for
the part or a particular name, wrap the file in {@see CloudCastle\Curl\UploadFile}:

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\UploadFile;

Curl::request('https://api.example.com/upload')
    ->withMultipart([], [
        'document' => UploadFile::fromPath(
            '/path/tmp-8a3f.bin', // actual path on disk
            'application/pdf',    // MIME type of the part
            'report.pdf',         // file name to send
        ),
    ])
    ->post();
```

`UploadFile` can be freely mixed with path strings and used inside a list for
several files in one field.

## File from memory

When the content is already in a variable (a generated CSV, an image from the
database) and you would rather not write a temporary file, use
`UploadFile::fromString()` — the data is sent directly through `CURLStringFile`,
without touching the disk:

```php
use CloudCastle\Curl\UploadFile;

$csv = "id,name\n1,Ada\n2,Grace\n";

Curl::request('https://api.example.com/import')
    ->withMultipart([], [
        'report' => UploadFile::fromString($csv, 'report.csv', 'text/csv'),
    ])
    ->post();
```

## Streaming upload of a large file

When the request body is the file itself (not a form), use `withFile()`. The file
is read as a stream and is not loaded into memory in its entirety; resumable
uploads (`withResumeFrom()`) and progress (`withProgress()`) are supported.

```php
Curl::request('https://storage.example.com/o/big.iso')
    ->withFile('/path/big.iso', 'application/octet-stream')
    ->put();
```

## Security

- The file path is checked for readability while the body is assembled: an
  inaccessible file or directory raises `RequestException` before any network
  access.
- The body preview and the export to a `curl` command show only the file name, not
  its content — this way secrets do not leak into logs and debug output.

## Lifecycle

```mermaid
flowchart TD
    A[withMultipart: fields + files] --> B{file value}
    B -->|path string| C[CURLFile from path]
    B -->|UploadFile::fromPath| D[CURLFile with MIME/name]
    B -->|UploadFile::fromString| E[CURLStringFile from memory]
    B -->|list| F[expand into name_0, name_1, …]
    C --> G[readability check]
    D --> G
    F --> G
    G -->|file inaccessible| H[RequestException]
    G -->|ok| I[CURLOPT_POSTFIELDS: multipart/form-data]
    E --> I
    I --> J[cURL sets boundary and Content-Type]
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Streaming file upload | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 4 |
| multipart/form-data | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | tie: 5 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | tie: 5 |
| Expect: 100-continue control | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| **Total** | **4/4** | **4/4** | 3/4 | 1/4 | 0/4 | 3/4 | 1/4 | 4/4 | tie: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Uploads.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Uploads.md) · [🇫🇷 Français](../fr/Feature-Uploads.md) · [🇪🇸 Español](../es/Feature-Uploads.md) · [🇮🇹 Italiano](../it/Feature-Uploads.md)
