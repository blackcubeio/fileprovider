# Installation (Yii)

```bash
composer require blackcube/fileprovider
```

The package ships with config-plugin support. Configuration is done via DI and params.

## Parameters

Configure `config/common/params.php`:

```php
<?php

declare(strict_types=1);

use Blackcube\FileProvider\FileProvider;

return [
    'blackcube/fileprovider' => [
        'filesystems' => [
            FileProvider::ALIAS_FS => [
                'type' => 'local',
                'path' => '@runtime/uploads',
            ],
            FileProvider::ALIAS_TMP => [
                'type' => 'local',
                'path' => '@runtime/tmp',
            ],
        ],
        'defaultAlias' => FileProvider::ALIAS_FS,
        'tempAlias' => FileProvider::ALIAS_TMP,
        'imageDriver' => null,  // null = auto-detect, 'gd', 'imagick', 'vips'
        'cache' => [
            'path' => '@assets',
            'url' => '@assetsUrl',
        ],
    ],
];
```

### Parameter reference

| Key | Type | Default | Description |
|-----|------|---------|-------------|
| `filesystems` | `array` | `@blfs` => local `@runtime/uploads`, `@bltmp` => local `@runtime/tmp` | Map of alias => filesystem config |
| `filesystems.*.type` | `string` | — | `local`, `s3`, `ftp`, `sftp` |
| `filesystems.*.path` | `string` | — | Root path (local) |
| `filesystems.*.bucket` | `string` | — | Bucket (s3) |
| `defaultAlias` | `string` | `@blfs` | Default filesystem for non-prefixed paths |
| `imageDriver` | `?string` | `null` | Force image driver (`gd`, `imagick`, `vips`) or `null` for auto-detect |
| `tempAlias` | `string` | `@bltmp` | Temporary uploads alias |
| `cache.path` | `?string` | `null` | Cache filesystem path alias (e.g. `@assets`) |
| `cache.url` | `?string` | `null` | Cache URL alias (e.g. `@assetsUrl`) |

## DI definitions

The DI definitions are provided by the package in `config/common/di.php`:

```php
<?php

declare(strict_types=1);

use Blackcube\FileProvider\CacheFile;
use Blackcube\FileProvider\FileProvider;
use Blackcube\FileProvider\Interfaces\FileProviderInterface;

return [
    FileProviderInterface::class => [
        'class' => FileProvider::class,
        '__construct()' => [
            'filesystems' => $params['blackcube/fileprovider']['filesystems'] ?? [],
            'defaultAlias' => $params['blackcube/fileprovider']['defaultAlias'] ?? FileProvider::ALIAS_FS,
            'tempAlias' => $params['blackcube/fileprovider']['tempAlias'] ?? FileProvider::ALIAS_TMP,
            'imageDriver' => $params['blackcube/fileprovider']['imageDriver'] ?? null,
        ],
    ],

    CacheFile::class => [
        'class' => CacheFile::class,
        '__construct()' => [
            'cachePath' => $params['blackcube/fileprovider']['cache']['path'] ?? null,
            'cacheUrl' => $params['blackcube/fileprovider']['cache']['url'] ?? null,
        ],
    ],
];
```
