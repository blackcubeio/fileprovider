# Installation (standalone)

```bash
composer require blackcube/fileprovider
```

## Configure FileProvider

```php
use Blackcube\FileProvider\FileProvider;
use Blackcube\FileProvider\Flysystem\FlysystemLocal;
use Blackcube\FileProvider\Flysystem\FlysystemAwsS3;
use Yiisoft\Aliases\Aliases;

$aliases = new Aliases([
    '@runtime' => __DIR__ . '/runtime',
]);

$provider = new FileProvider($aliases);
$provider->addFilesystem('@bltmp', new FlysystemLocal('/path/to/tmp'));
$provider->addFilesystem('@blfs', new FlysystemAwsS3(
    bucket: 'my-bucket',
    key: 'ACCESS_KEY',
    secret: 'SECRET_KEY',
    region: 'eu-west-1',
));
```

## Use it

```php
// Write to temporary storage
$provider->write('@bltmp/upload.jpg', $content);

// Move to permanent storage (cross-filesystem)
$provider->move('@bltmp/upload.jpg', '@blfs/images/photo.jpg');

// Read with image processing
$thumbnail = $provider->cover(200, 200)->read('@blfs/images/photo.jpg');
```

## Configure CacheFile

CacheFile is reached only through `CacheFile::from()`, which resolves the instance with
`Blackcube\Injector\Injector::get(CacheFile::class)`. Initialize `Injector` with a PSR-11 container that defines
`CacheFile::class` with a cache directory (writable) and its public URL:

```php
use Blackcube\FileProvider\CacheFile;
use Blackcube\Injector\Injector;

// $container resolves CacheFile::class as
// new CacheFile(fileProvider: $provider, aliases: $aliases, cachePath: '/var/www/public/assets', cacheUrl: '/assets')
Injector::init($container);

echo CacheFile::from('@blfs/images/photo.jpg');
```

An instance built with `new` has no path: its outputs are `''`.
