[🇷🇺 Русский](../ru/Feature-Uploads.md) · [🇬🇧 English](../en/Feature-Uploads.md) · [🇩🇪 Deutsch](../de/Feature-Uploads.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Uploads.md) · [🇮🇹 Italiano](../it/Feature-Uploads.md)

# Envoi de fichiers

La bibliothèque envoie les fichiers de deux façons :

- **multipart/form-data** — les fichiers accompagnés des champs texte du formulaire
  (envoi vers un serveur, généralement `POST`). Un seul fichier, plusieurs fichiers,
  plusieurs fichiers dans un même champ, contrôle du type MIME et du nom, envoi
  depuis la mémoire.
- **envoi en flux** — le corps de la requête correspond au fichier entier
  (généralement `PUT`) ; le fichier est lu en flux sans être chargé en mémoire.
  Voir aussi [Streaming](Feature-Streaming.md).

## Un seul fichier

Le premier argument de `withMultipart()` correspond aux champs texte, le second aux
fichiers (une table « nom de champ → chemin »). La boundary et
`Content-Type: multipart/form-data` sont produits par cURL.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://api.example.com/upload')
    ->withMultipart(
        ['title' => 'Rapport pour août'], // champs texte
        ['document' => '/path/report.pdf'] // fichier
    )
    ->post();
```

## Plusieurs fichiers

### Sous des champs distincts

Chaque fichier sous son propre nom de champ :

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

### Plusieurs fichiers dans un même champ

Si le serveur attend un tableau de fichiers dans un seul champ (`files[]`), passez
une liste. Elle se déploie en `files[0]`, `files[1]`, … — exactement comme le ferait
un formulaire HTML avec `<input type="file" name="files[]" multiple>` :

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

## Type MIME et nom de fichier

Une simple chaîne de chemin laisse cURL déterminer le type MIME et prend comme nom
de la partie le nom de base du fichier. Lorsque le serveur exige un `Content-Type`
précis pour la partie ou un nom particulier, enveloppez le fichier dans
{@see CloudCastle\Curl\UploadFile} :

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\UploadFile;

Curl::request('https://api.example.com/upload')
    ->withMultipart([], [
        'document' => UploadFile::fromPath(
            '/path/tmp-8a3f.bin', // chemin réel sur le disque
            'application/pdf',    // type MIME de la partie
            'report.pdf',         // nom de fichier envoyé
        ),
    ])
    ->post();
```

`UploadFile` peut être librement mélangé avec des chaînes de chemin et utilisé au
sein d'une liste pour plusieurs fichiers dans un même champ.

## Fichier depuis la mémoire

Lorsque le contenu se trouve déjà dans une variable (un CSV généré, une image issue
de la base de données) et que vous préférez ne pas écrire de fichier temporaire,
utilisez `UploadFile::fromString()` — les données sont envoyées directement via
`CURLStringFile`, sans accès au disque :

```php
use CloudCastle\Curl\UploadFile;

$csv = "id,nom\n1,Ada\n2,Grace\n";

Curl::request('https://api.example.com/import')
    ->withMultipart([], [
        'report' => UploadFile::fromString($csv, 'report.csv', 'text/csv'),
    ])
    ->post();
```

## Envoi en flux d'un gros fichier

Lorsque le corps de la requête est le fichier lui-même (et non un formulaire),
utilisez `withFile()`. Le fichier est lu en flux et n'est pas chargé entièrement en
mémoire ; la reprise d'envoi (`withResumeFrom()`) et la progression (`withProgress()`)
sont prises en charge.

```php
Curl::request('https://storage.example.com/o/big.iso')
    ->withFile('/path/big.iso', 'application/octet-stream')
    ->put();
```

## Sécurité

- Le chemin du fichier est vérifié en lecture lors de l'assemblage du corps : un
  fichier inaccessible ou un répertoire déclenche une `RequestException` avant tout
  accès au réseau.
- Dans l'aperçu du corps et l'export en commande `curl`, seul le nom du fichier est
  affiché, non son contenu — ainsi les secrets ne fuitent pas dans les logs et la
  sortie de débogage.

## Cycle de vie

```mermaid
flowchart TD
    A[withMultipart: champs + fichiers] --> B{valeur du fichier}
    B -->|chaîne de chemin| C[CURLFile depuis le chemin]
    B -->|UploadFile::fromPath| D[CURLFile avec MIME/nom]
    B -->|UploadFile::fromString| E[CURLStringFile depuis la mémoire]
    B -->|liste| F[déployer en nom_0, nom_1, …]
    C --> G[vérification de lisibilité]
    D --> G
    F --> G
    G -->|fichier inaccessible| H[RequestException]
    G -->|ok| I[CURLOPT_POSTFIELDS: multipart/form-data]
    E --> I
    I --> J[cURL définit la boundary et Content-Type]
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Streaming file upload | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 4 |
| multipart/form-data | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | égalité : 5 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | égalité : 5 |
| Expect: 100-continue control | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| **Total** | **4/4** | **4/4** | 3/4 | 1/4 | 0/4 | 3/4 | 1/4 | 4/4 | égalité : 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Uploads.md) · [🇬🇧 English](../en/Feature-Uploads.md) · [🇩🇪 Deutsch](../de/Feature-Uploads.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Uploads.md) · [🇮🇹 Italiano](../it/Feature-Uploads.md)
