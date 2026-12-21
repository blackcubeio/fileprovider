# fileprovider — Provider and adapters

## Constructor

`FileProvider(Aliases $aliases, array $filesystems = [], string $defaultAlias = self::ALIAS_FS, string $tempAlias = self::ALIAS_TMP, ?string $imageDriver = null)` (`src/FileProvider.php:57-63`). Constants `ALIAS_TMP = '@bltmp'`, `ALIAS_FS = '@blfs'` (`:46-47`). The image manager is created once here (`ImageManagerFactory::create($imageDriver)`, `:64`) and shared by every clone.

`$filesystems` is `alias => config`; the constructor reads `config['type']` and builds the adapter (`:66-101`):

| `type` | keys read | adapter |
|---|---|---|
| `local` | `path` (resolved through `Aliases::get()`) | `FlysystemLocal` |
| `s3` | `bucket` (required), `key`, `secret`, `region`, `endpoint`, `prefix` (`''`), `pathStyleEndpoint` (`false`), `version` (`'latest'`) | `FlysystemAwsS3` |
| `ftp` | `host`, `username`, `password` (required), `root` (`'/'`), `port` (`21`), `ssl` (`false`) | `FlysystemFtp` |
| `sftp` | `host`, `username` (required), `password`, `privateKey`, `root` (`'/'`), `port` (`22`) | `FlysystemSftp` |
| other | — | `InvalidArgumentException('Unknown filesystem type: …')` (`:97-99`) |

Any adapter option absent from this table (S3 `baseUrl`, `credentials`, `options`, `streamReads`; FTP `timeout`, `passive`, `utf8`…; SFTP `passphrase`, `useAgent`, `fingerprint`…; visibility converters, mime detectors, Flysystem `$config`, `PathNormalizer`) is reachable only by instantiating the adapter and registering it with `addFilesystem()`.

## Registry

| Method | Behaviour |
|---|---|
| `addFilesystem(string $alias, FlysystemProviderInterface $filesystem): self` | stores under the alias, overwrites silently (`:107-111`) |
| `getFilesystem(string $alias): FlysystemProviderInterface` | `UnknownFilesystemException('Unknown filesystem alias: …')` when absent (`:116-122`) |
| `hasFilesystem(string $alias): bool` | (`:127-130`) |
| `getAliases(bool $withTmp = true): string[]` | registration order; `false` drops `tempAlias` (`:154-167`) |
| `getDefaultAlias()`, `getTempAlias()` | the two constructor strings (`:135-146`) |

## Routing

`extractPaths(string $path): array{0: string, 1: string}` (`:174-199`): the first registered alias such that `$path` starts with `<alias>/` gives `[alias, rest]`; `$path === alias` gives `[alias, '']`; no match gives `[defaultAlias, $path]`. The trailing slash in the comparison keeps `@bl` and `@blfs` independent.

`canHandle(string $path): bool` (`:204-213`): true only for a registered prefix (`<alias>/…` or the bare alias). `isTempPath(string $path): bool` (`:215-218`): starts with `<tempAlias>/`.

`findPathFilesystem()` (`private`, `:329-347`), used by every operation:

| Situation | Result |
|---|---|
| no filesystem registered at all | `RuntimeException('No filesystems configured. Set filesystems in params.php under blackcube/fileprovider.')` |
| path without a known prefix and `defaultAlias` not registered | `UnknownFilesystemException` |
| otherwise | `[adapter, relativePath]` |

## Operations

The 18 methods of `FlysystemProviderInterface` (`src/Interfaces/FlysystemProviderInterface.php:24-64`) exist on `FileProvider`, each resolving the alias then delegating to the adapter with the relative path (`src/FileProvider.php:349-516`). What the provider adds:

| Method | Added behaviour |
|---|---|
| `read(string $path): string` | applies the processing chain when one is stacked, mime from the adapter (`:367-378`) |
| `readStream(string $path): mixed` | same; when a processed stream replaces the source, the source resource is closed (`:380-395`) |
| `write(string $path, string $contents, array $config = []): void` | processing before routing; mime from `finfo` on the contents, fallback on the extension (`:397-406`, `:615-620`) |
| `writeStream(string $path, mixed $stream, array $config = []): void` | processing before routing; mime from the extension only (`:408-417`, `:622-634`) |
| `move(string $source, string $destination, array $config = []): void` | same adapter instance → adapter `move()`; different adapters → `readStream` + `writeStream` in a `try`/`finally` that closes the stream, then `delete` of the source (`:440-458`) |
| `copy(…)` | same split, without the delete (`:463-480`) |
| `listContents(string $path, bool $recursive = false): DirectoryListing` | items carry paths relative to the adapter root, without alias (`:512-516`) |
| `fileExists`, `directoryExists`, `has`, `delete`, `deleteDirectory`, `createDirectory`, `mimeType`, `fileSize`, `lastModified`, `visibility`, `setVisibility` | pure delegation |

`$config` arrays are Flysystem write options (`visibility`, …) passed as-is.

## Adapters

`Flysystem` (abstract, `src/Flysystem/Flysystem.php`): `__construct(array $config = [], ?PathNormalizer $pathNormalizer = null)` calls `prepareAdapter()` then builds `League\Flysystem\Filesystem($adapter, $config, $pathNormalizer)` (`:30-36`); every interface method delegates 1:1 (`:40-128`). `$config` is the Flysystem configuration (`visibility`, `directory_visibility`, …).

| Class | Constructor | Adapter built in `prepareAdapter()` |
|---|---|---|
| `FlysystemLocal` | `(string $path, ?VisibilityConverter $visibility = null, int $writeFlags = LOCK_EX, int $linkHandling = LocalFilesystemAdapter::DISALLOW_LINKS, ?MimeTypeDetector $mimeTypeDetector = null, array $config = [], ?PathNormalizer $pathNormalizer = null)` (`src/Flysystem/FlysystemLocal.php:28-38`) | `LocalFilesystemAdapter` (`:40-49`) |
| `FlysystemAwsS3` | `(string $bucket, ?string $key = null, ?string $secret = null, ?string $region = null, ?string $endpoint = null, ?string $baseUrl = null, string $prefix = '', bool $pathStyleEndpoint = false, string $version = 'latest', mixed $credentials = null, ?VisibilityConverter $visibility = null, ?MimeTypeDetector $mimeTypeDetector = null, array $options = [], bool $streamReads = true, array $config = [], ?PathNormalizer $pathNormalizer = null)` (`src/Flysystem/FlysystemAwsS3.php:50-69`) | `Aws\S3\S3Client` + `AwsS3V3Adapter` (`:103-149`); `InvalidConfigurationException('Either credentials or key/secret pair must be provided')` when neither `credentials` nor `key`+`secret` (`:105-107`); `use_path_style_endpoint` set when `pathStyleEndpoint` (MinIO) |
| `FlysystemFtp` | `(string $host, string $root, string $username, string $password, int $port = 21, bool $ssl = false, int $timeout = 90, bool $utf8 = false, bool $passive = true, int $transferMode = FTP_BINARY, ?string $systemType = null, ?bool $ignorePassiveAddress = null, bool $timestampsOnUnixListingsEnabled = false, bool $recurseManually = true, ?VisibilityConverter $visibility = null, ?FtpConnectionProvider $connectionProvider = null, ?ConnectivityChecker $connectivityChecker = null, ?MimeTypeDetector $mimeTypeDetector = null, array $config = [], ?PathNormalizer $pathNormalizer = null)` (`src/Flysystem/FlysystemFtp.php:31-54`), note `root` in second position | `FtpConnectionOptions::fromArray()` + `FtpAdapter` (`:56-82`) |
| `FlysystemSftp` | `(string $host, string $username, string $root, ?string $password = null, ?string $privateKey = null, ?string $passphrase = null, int $port = 22, bool $useAgent = false, int $timeout = 10, int $maxTries = 4, ?string $fingerprint = null, ?VisibilityConverter $visibility = null, ?ConnectivityChecker $connectivityChecker = null, ?MimeTypeDetector $mimeTypeDetector = null, array $config = [], ?PathNormalizer $pathNormalizer = null)` (`src/Flysystem/FlysystemSftp.php:30-49`), note `root` in third position | `SftpConnectionProvider` + `SftpAdapter` (`:51-73`) |

`FlysystemAwsS3::deleteDirectory(string $location)` is rewritten (`:74-101`): deletes every file of the recursive listing, then the `<prefix>/<location>/` placeholder object through the S3 client, which Flysystem cannot address because it strips trailing slashes.

The S3, FTP and SFTP classes reference the optional `league/flysystem-*` packages at instantiation: without the matching package, `new FlysystemAwsS3(…)` fails with a class-not-found `Error`, not with a package exception.
