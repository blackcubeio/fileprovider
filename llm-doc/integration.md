# fileprovider — Integration

## Split

- Package: provider, adapters, processing, `CacheFile`, the config-plugin files, the filetype icons (`src/resources/filetypes/*.png`).
- Application: the `blackcube/fileprovider` params block, the `Aliases` entries the paths use (`@runtime`, `@assets`, `@assetsUrl`, …), `Injector::init($container)` for `CacheFile::from()`, the optional packages per adapter and for processing, a web-served cache directory.

## Yii (config-plugin)

`config/configuration.php`: `params` → `common/params.php`, `di` → `common/di.php`, `source-directory` `config`.

Params (`config/common/params.php:13-33`), block `blackcube/fileprovider`:

| Key | Default | Use |
|---|---|---|
| `filesystems` | `@blfs` local `@runtime/uploads`, `@bltmp` local `@runtime/tmp` | `alias => config`, see `provider.md` for the keys per `type` |
| `defaultAlias` | `FileProvider::ALIAS_FS` (`@blfs`) | alias of a path without known prefix |
| `tempAlias` | `FileProvider::ALIAS_TMP` (`@bltmp`) | alias of the temporary store (`isTempPath()`, uploads) |
| `imageDriver` | `null` (auto-detect) | `vips`, `imagick` or `gd` |
| `cache.path` | `null` | alias of the cache directory, required by `CacheFile` (e.g. `@assets`) |
| `cache.url` | `null` | alias of the cache base URL, required by `CacheFile` (e.g. `@assetsUrl`) |

DI (`config/common/di.php:17-35`):

| Id | Definition |
|---|---|
| `FileProviderInterface::class` | `FileProvider` with `filesystems`, `defaultAlias`, `tempAlias`, `imageDriver` from the params; `Aliases` autowired |
| `CacheFile::class` | `CacheFile` with `cachePath` = `cache.path`, `cacheUrl` = `cache.url`; `FileProviderInterface` and `Aliases` autowired |

Type-hint `FileProviderInterface` in constructors to receive the provider. `CacheFile::from()` goes through `Blackcube\Injector\Injector::get(CacheFile::class)` (`src/CacheFile.php:62`): the application calls `Injector::init($container)` at bootstrap, before the first template renders.

## Standalone

```php
$provider = new FileProvider(new Aliases());
$provider->addFilesystem('@bltmp', new FlysystemLocal('/tmp/uploads'));
$provider->addFilesystem('@blfs', new FlysystemLocal('/var/www/storage'));
$provider->move('@bltmp/upload.jpg', '@blfs/images/photo.jpg');
```

(`README.md:18-28`.) `CacheFile` has no standalone path: its only path setter is `from()`, which needs `Injector` with a `CacheFile::class` definition.

## Optional packages

| Need | Package |
|---|---|
| any processor, `quality()`, `format()` | `intervention/image` ^3.11 or ^4.3 |
| `s3` filesystem / `FlysystemAwsS3` | `league/flysystem-aws-s3-v3` |
| `ftp` filesystem / `FlysystemFtp` | `league/flysystem-ftp` |
| `sftp` filesystem / `FlysystemSftp` | `league/flysystem-sftp-v3` |
| chunked uploads, preview and delete on `tempAlias` | `blackcube/resumable` |

## Tests

`make test` runs the Codeception suites `Integration`, `Local` and `Provider` (`Makefile:4-8`); a `DocExamples` suite exists (`tests/DocExamples.suite.yml`) outside the Makefile. No server, no database.
