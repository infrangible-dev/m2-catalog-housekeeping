<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogHousekeeping\Test\Unit\Model;

use Infrangible\CatalogHousekeeping\Model\ImagePath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests which files are considered and which are used in texts.
 */
class ImagePathTest extends TestCase
{
    /**
     * Only files that Magento created for products are considered.
     *
     * @param string $path
     * @param bool $expected
     *
     * @dataProvider getPaths
     * @return void
     */
    #[DataProvider('getPaths')]
    public function testIsProductImage(string $path, bool $expected): void
    {
        $this->assertSame($expected, (new ImagePath())->isProductImage($path));
    }

    /**
     * Returns the paths.
     *
     * @return array<string, array{string, bool}>
     */
    public static function getPaths(): array
    {
        return [
            'image'           => ['s/h/shirt.jpg', true],
            'upper case'      => ['S/H/SHIRT.JPG', true],
            'short name'      => ['s/_/s.png', true],
            'umlaut'          => ['ü/b/über.webp', true],
            'cache'           => ['cache/abc/s/h/shirt.jpg', false],
            'placeholder'     => ['placeholder/default/image.jpg', false],
            'watermark'       => ['watermark/default/image.png', false],
            'other file type' => ['s/h/shirt.pdf', false],
            'hidden file'     => ['s/h/.htaccess', false],
            'without folder'  => ['shirt.jpg', false],
            'deeper folder'   => ['s/h/i/shirt.jpg', false],
            'parent folder'   => ['./../shirt.jpg', false]
        ];
    }

    /**
     * Images in the content of pages and blocks are found.
     *
     * @param string $text
     * @param string[] $expected
     *
     * @dataProvider getTexts
     * @return void
     */
    #[DataProvider('getTexts')]
    public function testFindInText(string $text, array $expected): void
    {
        $this->assertSame($expected, (new ImagePath())->findInText($text));
    }

    /**
     * Returns the texts with the images in them.
     *
     * @return array<string, array{string, string[]}>
     */
    public static function getTexts(): array
    {
        return [
            'nothing'   => ['<p>Our catalog of products</p>', []],
            'directive' => ['<img src="{{media url=catalog/product/s/h/shirt.jpg}}">', ['s/h/shirt.jpg']],
            'quoted'    => ['{{media url="catalog/product/s/h/shirt.jpg"}}', ['s/h/shirt.jpg']],
            'address'   => ['<img src="/media/catalog/product/s/h/shirt.jpg?width=100">', ['s/h/shirt.jpg']],
            'encoded'   => ['src="/media/catalog/product/s/h/red%20shirt.jpg"', ['s/h/red shirt.jpg']],
            'JSON'      => ['{"image":"catalog\/product\/s\/h\/shirt.jpg"}', ['s/h/shirt.jpg']],
            'style'     => ['background: url(/media/catalog/product/s/h/shirt.jpg)', ['s/h/shirt.jpg']],
            'cached'    => [
                '"/media/catalog/product/cache/abc/s/h/shirt.jpg"',
                ['cache/abc/s/h/shirt.jpg', 's/h/shirt.jpg']
            ],
            'several'   => [
                "'catalog/product/a/b/ab.png' 'catalog/product/c/d/cd.png'",
                ['a/b/ab.png', 'c/d/cd.png']
            ]
        ];
    }
}
