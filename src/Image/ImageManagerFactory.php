<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\FileProvider\Image;

use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\DriverInterface;

/**
 * Creates ImageManager with auto-detection.
 *
 * Priority: vips > imagick > gd
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class ImageManagerFactory
{
    private const DRIVER_GD = 'Intervention\Image\Drivers\Gd\Driver';
    private const DRIVER_IMAGICK = 'Intervention\Image\Drivers\Imagick\Driver';
    private const DRIVER_VIPS = 'Intervention\Image\Drivers\Vips\Driver';

    public static function create(?string $driver = null): ?ImageManager
    {
        $manager = null;
        if (class_exists(ImageManager::class) === true) {
            if ($driver !== null) {
                $driverInstance = self::driverFromName($driver);
                if ($driverInstance === null) {
                    throw new \InvalidArgumentException('Driver "' . $driver . '" is not available');
                }
                $manager = new ImageManager($driverInstance);
            } elseif (extension_loaded('vips') === true && class_exists(self::DRIVER_VIPS) === true) {
                $manager = new ImageManager(new (self::DRIVER_VIPS)());
            } elseif (extension_loaded('imagick') === true && class_exists(self::DRIVER_IMAGICK) === true) {
                $manager = new ImageManager(new (self::DRIVER_IMAGICK)());
            } elseif (class_exists(self::DRIVER_GD) === true) {
                $manager = new ImageManager(new (self::DRIVER_GD)());
            }
        }

        return $manager;
    }

    private static function driverFromName(string $name): ?DriverInterface
    {
        return match ($name) {
            'vips' => class_exists(self::DRIVER_VIPS) === true ? new (self::DRIVER_VIPS)() : null,
            'imagick' => class_exists(self::DRIVER_IMAGICK) === true ? new (self::DRIVER_IMAGICK)() : null,
            'gd' => class_exists(self::DRIVER_GD) === true ? new (self::DRIVER_GD)() : null,
            default => throw new \InvalidArgumentException('Unknown driver: ' . $name),
        };
    }
}
