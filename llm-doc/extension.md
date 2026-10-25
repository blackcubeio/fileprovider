# fileprovider — Extension

## Extension points

| Point | Where | Use |
|---|---|---|
| New storage backend | class implementing `FlysystemProviderInterface` (18 methods), or extending `Flysystem` with `protected prepareAdapter(): FilesystemAdapter` | any `League\Flysystem\FilesystemAdapter` (memory, Google Cloud, …), registered with `addFilesystem('@alias', $instance)` |
| Adapter options beyond the params table | instantiate `FlysystemLocal` / `FlysystemAwsS3` / `FlysystemFtp` / `FlysystemSftp` yourself, then `addFilesystem()` | `credentials`, `baseUrl`, `options`, `streamReads`, visibility converters, mime detectors, Flysystem `$config`, `PathNormalizer` |
| Processing | `protected applyProcessors(string $contents, string $mimeType): string` and `protected applyProcessorsToStream(mixed $stream, string $mimeType): mixed` in a `FileProvider` subclass | another library, extra effects: the subclass re-implements the whole `match` (`src/FileProvider.php:538-551`) |
| Image driver | `imageDriver` param or constructor argument (`vips`, `imagick`, `gd`) | force a driver |
| DI | redefine `FileProviderInterface::class` / `CacheFile::class` in the application `di.php` | a `FileProvider` subclass, another cache location |
| Aliases | any number of filesystems, any prefix string, registered before use | `getAliases(false)` hides the temporary one |

## Not extensible

| Element | Reason |
|---|---|
| Config `type` values (`local`, `s3`, `ftp`, `sftp`) | `match` in the constructor (`src/FileProvider.php:67-100`), no hook: a new type goes through `addFilesystem()` |
| Processor list and their mapping | `private array $processors`, `match` inside `applyProcessors()`: nothing to override short of the whole method |
| `quality` / `format` first-wins | `??=` on private properties (`:293`, `:300`) |
| Output encoders and the mime → format map | `private formatFromMimeType()` and the encoder `match` (`:556-584`) |
| Mime detection on write | `private detectMimeType()` / `detectMimeTypeFromPath()`, fixed extension list (`:615-634`) |
| `CacheFile` naming | `private const HASH_LENGTH = 6`, `private buildCacheFilename()`, `private cacheFile()`, private ops tokens |
| `CacheFile` extension lists | `private const IMAGE_EXTENSIONS`, `private const SVG_EXTENSIONS` (`src/CacheFile.php:32-40`) |
| Filetype icons | `public const FILETYPE_ICONS_PATH = __DIR__ . '/resources/filetypes/'` (`:30`): a fixed package directory; a new icon is a `<ext>.png` added there |
| `CacheFile::from()` singleton | `private static $instance`, resolved once per process through `Injector` (`:42`, `:59-63`) |
| S3 placeholder deletion | `private deletePlaceholder()` (`src/Flysystem/FlysystemAwsS3.php:89-101`) |
| intervention/image majors | `InterventionAdapter` static methods with a hardcoded 3/4 switch |
