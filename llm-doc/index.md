# blackcube/fileprovider — LLM index

**Role:** one entry point for several filesystems keyed by alias prefixes (`@blfs/…`, `@bltmp/…`): every operation is routed to the right Flysystem adapter from the prefix; moves and copies work across filesystems; a fluent, immutable image-processing chain runs inside `read()` / `write()`; `CacheFile` is the template helper that materializes a processed file (or an inline SVG) in a web-served cache directory under a deterministic name.

## Package card

| | |
|---|---|
| Namespace | `Blackcube\FileProvider` |
| Provider | `FileProvider` (implements `FileProviderInterface` and `FlysystemProviderInterface`), `Interfaces\FileProviderInterface` (3 methods: `canHandle`, `isTempPath`, `getTempAlias`), `Interfaces\FlysystemProviderInterface` (the 18 file operations) |
| Adapters | `Flysystem\Flysystem` (abstract, wraps `League\Flysystem\Filesystem`), `Flysystem\FlysystemLocal`, `Flysystem\FlysystemAwsS3`, `Flysystem\FlysystemFtp`, `Flysystem\FlysystemSftp` |
| Images | `Image\ImageManagerFactory`, `Image\InterventionAdapter` (bridge between intervention/image 3.x and 4.x) |
| Cache | `CacheFile` |
| Exceptions | `Exception\UnknownFilesystemException`, `Exception\InvalidConfigurationException` (both extend `InvalidArgumentException`) |
| Requires | PHP ^8.2, `ext-fileinfo`, `blackcube/injector` ^1.0, `league/flysystem` ^3.36, `psr/log` ^3.0, `yiisoft/aliases` ^3.1. Optional: `intervention/image` ^3.11 ‖ ^4.3 (processing; `<3.11 ‖ >=5.0` declared in `conflict`), `league/flysystem-aws-s3-v3` ^3.35 (S3 / MinIO), `league/flysystem-ftp` ^3.36, `league/flysystem-sftp-v3` ^3.36. Suggests `blackcube/resumable` (chunked uploads landing on the temp alias). |
| Yii config | config-plugin: `config/common/params.php` (block `blackcube/fileprovider`), `config/common/di.php` (`FileProviderInterface`, `CacheFile`). |
| License | BSD-3-Clause |

## Rules

- A path is `<alias>/<relative>`. An unknown prefix is not an error: the whole string becomes a relative path on the default alias (`extractPaths()`, `src/FileProvider.php:174-199`). `canHandle()` is the only way to test a prefix.
- Processing is never in place: each processor returns a clone (`static`), the chain runs only inside `read()`, `readStream()`, `write()`, `writeStream()` of that clone, and only on `image/*` contents the driver supports. Anything else passes through untouched; without `intervention/image` nothing is processed, silently.
- `quality()` and `format()` keep the first value set (`??=`, `src/FileProvider.php:293,300`); processors stack in call order.
- Cross-filesystem `move()` / `copy()` = `readStream` + `writeStream` (+ `delete` of the source for move): not atomic (`src/FileProvider.php:440-480`).
- `CacheFile::from()` resolves the instance through `Blackcube\Injector\Injector` (`src/CacheFile.php:59-63`): the application initializes `Injector` with the container, and sets `cache.path` / `cache.url`, otherwise `__toString()` / `svg()` throw `RuntimeException` (`src/CacheFile.php:268-273`). A missing source file gives `''`, never an exception.
- `CacheFile` is typed on `FileProviderInterface` but calls `fileExists()`, `extractPaths()`, `read()` and the processors of `FileProvider`: give it a `FileProvider`.
- The cache is never invalidated by the package: a cached name depends on the relative path and the operations, not on the file contents.

## Parts

| File | Content | Read when |
|---|---|---|
| `provider.md` | Constructor and params-driven filesystems (keys per `type`), registry, routing rules and their exceptions, the 18 operations and what each one adds, the four adapters with their constructor signatures, S3 placeholder deletion. | before reading or writing a file |
| `image.md` | The processors, when the chain applies, mapping to intervention/image (3 vs 4), encoders and output format, mime detection per entry point, stream handling, driver detection. | before processing an image |
| `cachefile.md` | `from()` and the `Injector` singleton, ops hash and cache name, `__toString()` outcomes, `thumbnail()` rules and filetype icons, `svg()` / `svgFile()`, cache lifecycle. | before writing a template |
| `integration.md` | config-plugin files, params keys and defaults, DI definitions, what the application provides, standalone use, optional packages, tests. | before plugging the package in |
| `extension.md` | New backends, adapter options beyond params, protected processing hooks, DI overrides; what does not extend. | before extending |
