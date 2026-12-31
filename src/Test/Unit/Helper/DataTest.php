<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogHousekeeping\Test\Unit\Helper;

use FeWeDev\Base\Variables;
use Infrangible\CatalogHousekeeping\Helper\Data;
use Infrangible\Core\Helper\Stores;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests reading the settings, which must not lead to deleting by mistake.
 */
class DataTest extends TestCase
{
    /**
     * Only the exact setting deletes something.
     *
     * @param string|null $value
     * @param string $expected
     *
     * @dataProvider getActions
     * @return void
     */
    #[DataProvider('getActions')]
    public function testAction(?string $value, string $expected): void
    {
        $this->assertSame($expected, $this->createHelper(['images' => $value])->getImageAction());
        $this->assertSame($expected, $this->createHelper(['values' => $value])->getValueAction());
    }

    /**
     * Returns the values of the setting.
     *
     * @return array<string, array{string|null, string}>
     */
    public static function getActions(): array
    {
        return [
            'none'    => ['none', 'none'],
            'report'  => ['report', 'report'],
            'delete'  => ['delete', 'delete'],
            'missing' => [null, 'report'],
            'unknown' => ['1', 'report']
        ];
    }

    /**
     * New files are never deleted.
     *
     * @param string|null $value
     * @param int|null $expected
     *
     * @dataProvider getDays
     * @return void
     */
    #[DataProvider('getDays')]
    public function testDays(?string $value, ?int $expected): void
    {
        $this->assertSame($expected, $this->createHelper(['image_days' => $value])->getImageDays());
    }

    /**
     * Returns the values of the setting.
     *
     * @return array<string, array{string|null, int|null}>
     */
    public static function getDays(): array
    {
        return [
            'default'  => ['30', 30],
            'minimum'  => ['1', 1],
            'zero'     => ['0', null],
            'missing'  => [null, null],
            'negative' => ['-1', null],
            'text'     => ['30 days', null]
        ];
    }

    /**
     * Creates the helper with settings.
     *
     * @param array<string, string|null> $values
     *
     * @return Data
     */
    private function createHelper(array $values): Data
    {
        $stores = $this->createStub(Stores::class);
        $stores->method('getStoreConfig')->willReturnCallback(
            static fn (string $path, mixed $default = null): mixed =>
                $values[ str_replace('infrangible_cataloghousekeeping/general/', '', $path) ] ?? $default
        );

        return new Data($stores, new Variables());
    }
}
