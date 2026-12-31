<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogHousekeeping\Model;

/**
 * Knows how Magento stores the images of products: /s/h/shirt.jpg in the directory catalog/product.
 */
class ImagePath
{
    public const DIRECTORY = 'catalog/product';

    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'];

    /**
     * Tells whether Magento created the file for a product.
     *
     * All other files, for example placeholders, watermarks, cached images and own directories, are left alone.
     *
     * @param string $path path in the directory of the product images
     *
     * @return bool
     */
    public function isProductImage(string $path): bool
    {
        return preg_match('#^[^/.]/[^/.]/[^/]+\.([a-z]+)$#iu', $path, $matches) === 1 &&
            in_array(strtolower($matches[ 1 ]), self::EXTENSIONS, true);
    }

    /**
     * Returns the path of a value in the database, without slash at the beginning.
     *
     * @param string $value
     *
     * @return string
     */
    public function normalize(string $value): string
    {
        return ltrim(trim($value), '/');
    }

    /**
     * Returns the paths of the product images that are used in a text, for example the content of a CMS block.
     *
     * @param string $text
     *
     * @return string[]
     */
    public function findInText(string $text): array
    {
        $count = preg_match_all(
            '#catalog(?:/|\\\\/|%2F)product(?:/|\\\\/|%2F)([^"\'<>(){}?&\s]+)#i',
            $text,
            $matches
        );

        if (! $count) {
            return [];
        }

        $paths = [];

        foreach ($matches[ 1 ] as $match) {
            // phpcs:ignore Magento2.Functions.DiscouragedFunction -- there is no function of Magento for paths
            $path = str_replace('\\', '', rawurldecode($match));

            $paths[] = $path;

            // a resized image: cache/<hash>/s/h/shirt.jpg
            if (preg_match('#^cache/(?:.*/)?([^/]/[^/]/[^/]+)$#u', $path, $cached) === 1) {
                $paths[] = $cached[ 1 ];
            }
        }

        return $paths;
    }
}
