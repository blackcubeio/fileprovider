<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\FileProvider\Image;

use Intervention\Image\Direction;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ColorInterface;
use Intervention\Image\Interfaces\ImageInterface;

/**
 * Bridges the intervention/image 3.x and 4.x APIs.
 *
 * Version 4 is detected by its Direction enum, absent from 3.x.
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class InterventionAdapter
{
    public static function isVersion4(): bool
    {
        return enum_exists(Direction::class);
    }

    public static function supports(ImageManager $manager, string $mimeType): bool
    {
        $driver = self::isVersion4() === true ? $manager->driver : $manager->driver();
        return $driver->supports($mimeType);
    }

    public static function decode(ImageManager $manager, string $contents): ImageInterface
    {
        return self::isVersion4() === true ? $manager->decode($contents) : $manager->read($contents);
    }

    public static function grayscale(ImageInterface $image): ImageInterface
    {
        return self::isVersion4() === true ? $image->grayscale() : $image->greyscale();
    }

    public static function flip(ImageInterface $image, string $direction): ImageInterface
    {
        if (self::isVersion4() === true) {
            $flipped = $image->flip($direction === 'horizontal' ? Direction::HORIZONTAL : Direction::VERTICAL);
        } else {
            $flipped = $direction === 'horizontal' ? $image->flop() : $image->flip();
        }
        return $flipped;
    }

    public static function insert(ImageInterface $image, mixed $element, string $position, int $padding): ImageInterface
    {
        if (self::isVersion4() === true) {
            $inserted = $image->insert($element, $padding, $padding, $position);
        } else {
            $inserted = $image->place($element, $position, $padding, $padding);
        }
        return $inserted;
    }

    public static function colorAt(ImageInterface $image, int $x, int $y): ColorInterface
    {
        return self::isVersion4() === true ? $image->colorAt($x, $y) : $image->pickColor($x, $y);
    }
}
