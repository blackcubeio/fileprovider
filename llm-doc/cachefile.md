# fileprovider — CacheFile

## Construction

`CacheFile(FileProviderInterface $fileProvider, Aliases $aliases, ?string $cachePath = null, ?string $cacheUrl = null)` (`src/CacheFile.php:50-57`). The provider has to be a `FileProvider`: `fileExists()` (`:195`, `:245`), `extractPaths()` (`:196`, `:358`), `read()` (`:197`, `:308`, `:318`) and the processors (`:76-157`) are not part of `FileProviderInterface`.

`CacheFile::from(string $path): self` (`:59-71`) is the only way to set the path: the first call stores `Injector::get(CacheFile::class)` in a private static `$instance`; every call clones it and resets `path`, `opsHash`, the processed provider and the thumbnail dimensions. Consequences: the instance in use is the one defined in `config/common/di.php`; without `Blackcube\Injector\Injector::init($container)` there is no usable `CacheFile`.

## The chain

Same processors as the provider, each cloning and appending a token to `$opsHash` (`:73-175`):

| Method | Token |
|---|---|
| `scale(?int $w, ?int $h = null)` | `|scale-WxH` (`null` written as `0`) |
| `cover(int $w, int $h)` | `|cover-WxH` |
| `pad(int $w, int $h, string $background = '#000000')` | `|pad-WxH-#color` |
| `crop(int $w, int $h, ?int $x = null, ?int $y = null)` | `|crop-WxH` or `|crop-WxH-x,y` |
| `rotate(float $angle)` | `|rotate-A` |
| `flip(string $direction = 'horizontal')` | `|flip-D` |
| `grayscale()` | `|grayscale` |
| `blur(int $amount = 5)` | `|blur-N` |
| `watermark(string $image, string $position = 'bottom-right', int $padding = 10)` | `|watermark-<md5(image)>-position-padding` |
| `quality(int $q)` | `|quality-Q` |
| `format(string $f)`, `webp()`, `png()`, `jpg()` | `|format-F` |
| `thumbnail(?int $w, ?int $h = null)` | `|thumbnail-WxH`; one dimension makes a square (`:183-190`) |

The token is appended even when the provider ignores the call (a second `quality()`): two chains that differ only there produce two cache files with the same bytes.

## `__toString()` (`:242-258`)

| Situation | Result |
|---|---|
| `path` null or `''`, or `$fileProvider->fileExists($path)` false | `''` |
| `cachePath` or `cacheUrl` null | `RuntimeException('cachePath is not configured…')` / `('cacheUrl is not configured…')` (`:268-273`) |
| producer returns `null` (no icon for a thumbnail, see below) | `''` |
| otherwise | the cache URL |

Cache name (`buildCacheFilename()`, `private`, `:356-368`): `<dir>/<filename>-<hash>.<ext>` where `[, $relativePath] = extractPaths($path)`, `dir` = dirname of the relative path when not `.`, `hash = substr(sha1($relativePath . $opsHash), 0, 6)`, `ext` = source extension, replaced by `png` for a filetype-icon thumbnail. Example: `@blfs/contents/35/ai-network-torus.jpg` → `contents/35/ai-network-torus-e6c3df.jpg`.

Contents (`readData()`, `:303-311`): with a thumbnail → `readThumbnailData()`; else `$processedProvider->read($path)`, the chain running there.

`readThumbnailData()` (`:313-329`), by source extension:

| Extension | Data |
|---|---|
| `svg` | the file as is (scales through CSS) |
| `png`, `jpg`, `jpeg`, `gif`, `webp`, `avif` | `cover(width, height)` stacked on the current chain |
| anything else | `src/resources/filetypes/<ext>.png`, else `file.png`, else `null` (31 icons shipped: `ai`, `avi`, `css`, `csv`, `dbf`, `doc`, `docx`, `dot`, `dwg`, `exe`, `file`, `fla`, `html`, `iso`, `jpg`, `js`, `json`, `mp3`, `mp4`, `pdf`, `png`, `ppt`, `pptx`, `psd`, `rtf`, `svg`, `txt`, `xls`, `xlsx`, `xml`, `zip`) |

`cacheFile()` (`private`, `:266-301`): absolute path = `rtrim(Aliases::get($cachePath), '/') . '/' . $name`, URL = same with `$cacheUrl`; `mkdir(…, 0775, true)` when the directory is missing; the producer runs only when the file is absent; returns `[absolutePath, url]`.

## SVG

`svg(array $options = [], bool $inline = true): string` (`:192-215`): `''` when the path is empty or the file missing; cached under the bare relative path, no hash, no processing; `inline` true → the file contents, with every `$options` key set as an attribute on the root `<svg>` element through `DOMDocument` (`applySvgOptions()`, `:222-240`; the original string comes back when the root element is not `<svg>`); `inline` false → the cache URL. `svgFile(): string` = `svg(inline: false)` (`:217-220`).

## Cache lifecycle

Nothing in the package invalidates the cache: the name depends on the relative path and the operations, not on the contents or mtime. A source replaced under the same path keeps serving the cached variant until the cache directory is cleaned by the application or the deployment.
