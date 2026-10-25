# fileprovider — Image processing

## The chain

Each processor clones the provider and appends to its private `$processors` (`src/FileProvider.php:220-322`); the original instance is untouched.

| Processor | Signature |
|---|---|
| scale | `scale(?int $width, ?int $height = null): static` |
| cover | `cover(int $width, int $height): static` |
| pad | `pad(int $width, int $height, string $background = '#000000'): static` |
| watermark | `watermark(string $image, string $position = 'bottom-right', int $padding = 10): static` |
| crop | `crop(int $width, int $height, ?int $x = null, ?int $y = null): static` |
| rotate | `rotate(float $angle): static` |
| flip | `flip(string $direction = 'horizontal'): static` |
| grayscale | `grayscale(): static` |
| blur | `blur(int $amount = 5): static` |
| quality | `quality(int $quality): static` — first call wins (`$clone->quality ??= $quality`, `:293`) |
| format | `format(string $format): static` — first call wins (`:300`) |

Processors run in call order. `hasProcessing()` (`private`, `:521-524`) is true as soon as one processor, a quality or a format is stacked: a bare `quality(80)` re-encodes a JPEG.

## When the chain applies

`applyProcessors(string $contents, string $mimeType)` (`protected`, `:526-568`) processes only when all four hold:

1. `hasProcessing()`;
2. an `ImageManager` exists (`intervention/image` installed and a driver found, see Driver);
3. `$mimeType` starts with `image/`;
4. `InterventionAdapter::supports($manager, $mimeType)` (the driver's own `supports()`).

Otherwise the original bytes come back: no exception, no log. The stream variant `applyProcessorsToStream()` (`protected`, `:590-613`) reads the whole stream with `stream_get_contents()`, calls `applyProcessors()`, and returns a new `php://temp` resource; when nothing applies it returns the input stream itself.

## Mime per entry point

| Entry point | Mime source |
|---|---|
| `read()`, `readStream()` | adapter `mimeType($relativePath)` (`:373`, `:386`) |
| `write()` | `finfo(FILEINFO_MIME_TYPE)->buffer($contents)`, fallback on the extension (`detectMimeType()`, `:615-620`) |
| `writeStream()` | extension only (`detectMimeTypeFromPath()`, `:622-634`): `jpg`/`jpeg`, `png`, `gif`, `webp`, `avif`, `svg`; anything else is `application/octet-stream`, so no processing |

## Mapping to intervention/image

| Processor | Call (`:538-551`) |
|---|---|
| scale | `$image->scale($width, $height)` |
| cover | `$image->cover($width, $height)` |
| pad | `$image->contain($width, $height, $background)` |
| watermark | `InterventionAdapter::insert($image, $options['image'], $position, $padding)`: the watermark is the file path given to `watermark()` |
| crop with `$x` | `$image->crop($width, $height, $x, $y)` |
| crop without `$x` | `$image->cover($width, $height)`: not a cut-out of the original |
| rotate | `$image->rotate($angle)` |
| flip | `InterventionAdapter::flip($image, $direction)` |
| grayscale | `InterventionAdapter::grayscale($image)` |
| blur | `$image->blur($amount)` |

`InterventionAdapter` (`src/Image/InterventionAdapter.php`) bridges the two majors; version 4 is detected by `enum_exists(Intervention\Image\Direction::class)` (`:29-32`):

| Operation | v4 | v3 |
|---|---|---|
| `supports()` | `$manager->driver->supports()` | `$manager->driver()->supports()` |
| `decode()` | `$manager->decode($contents)` | `$manager->read($contents)` |
| `grayscale()` | `grayscale()` | `greyscale()` |
| `flip('horizontal')` / `flip('vertical')` | `flip(Direction::HORIZONTAL)` / `flip(Direction::VERTICAL)` | `flop()` / `flip()` |
| `insert()` | `insert($element, $padding, $padding, $position)` | `place($element, $position, $padding, $padding)` |
| `colorAt()` | `colorAt($x, $y)` | `pickColor($x, $y)` |

## Encoding

Output format = `format()` when set, else derived from the source mime (`formatFromMimeType()`, `private`, `:573-584`): `image/png` → png, `image/gif` → gif, `image/bmp` → bmp, `image/webp` → webp, `image/avif` → avif, `image/tiff` → tiff, anything else → jpg. Encoders (`:554-564`):

| Format | Encoder |
|---|---|
| `png` | `PngEncoder()` |
| `gif` | `GifEncoder()` |
| `bmp` | `BmpEncoder()` |
| `webp` | `WebpEncoder(quality)` |
| `avif` | `AvifEncoder(quality)` |
| `tiff`, `tif` | `TiffEncoder(quality)` |
| any other string (`jpg`, `jpeg`, unknown) | `JpegEncoder(quality)` |

`quality` defaults to 90. `format('svg')` is not an SVG output: it falls in the JPEG branch.

## Driver

`ImageManagerFactory::create(?string $driver = null): ?ImageManager` (`src/Image/ImageManagerFactory.php:31-51`):

| Call | Result |
|---|---|
| `Intervention\Image\ImageManager` class absent | `null` (the provider then never processes) |
| `null` driver | first available of `vips` (extension loaded and driver class present), `imagick` (same), `gd` (class present) |
| `'vips'` / `'imagick'` / `'gd'` with the class missing | `InvalidArgumentException('Driver "x" is not available')` |
| any other name | `InvalidArgumentException('Unknown driver: x')` |

The driver is chosen once, in the `FileProvider` constructor (`src/FileProvider.php:64`), from the `imageDriver` param.
