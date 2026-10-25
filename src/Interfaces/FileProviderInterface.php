<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\FileProvider\Interfaces;

/**
 * Minimal interface for file providers.
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
interface FileProviderInterface
{
    /**
     * Check if the path prefix is handled by this provider
     */
    public function canHandle(string $path): bool;

    /**
     * Check if the path lives in the temporary filesystem (its tmp alias).
     */
    public function isTempPath(string $path): bool;

    /**
     * Alias of the temporary filesystem (resumable uploads land there).
     */
    public function getTempAlias(): string;
}
