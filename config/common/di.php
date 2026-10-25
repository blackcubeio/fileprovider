<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

use Blackcube\FileProvider\CacheFile;
use Blackcube\FileProvider\FileProvider;
use Blackcube\FileProvider\Interfaces\FileProviderInterface;

/** @var array $params */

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
