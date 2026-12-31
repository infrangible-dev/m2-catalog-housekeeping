<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogHousekeeping\Model\ResourceModel;

use FeWeDev\Base\Variables;
use Infrangible\CatalogHousekeeping\Model\ImagePath;
use Magento\Catalog\Model\Product;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

/**
 * Reads which product images are used.
 */
class Images
{
    private const GALLERY_TABLE = 'catalog_product_entity_media_gallery';

    private const LINK_TABLE = 'catalog_product_entity_media_gallery_value_to_entity';

    private const BATCH_SIZE = 1000;

    /** Texts that can contain product images. */
    private const TEXTS = [
        'cms_page'                    => ['content', 'layout_update_xml'],
        'cms_block'                   => ['content'],
        'catalog_product_entity_text' => ['value'],
        'catalog_category_entity_text' => ['value'],
        'widget_instance'             => ['widget_parameters'],
        'core_config_data'            => ['value']
    ];

    /**
     * @param ResourceConnection $resourceConnection
     * @param ImagePath $imagePath
     * @param Variables $variables
     */
    public function __construct(
        protected ResourceConnection $resourceConnection,
        protected ImagePath $imagePath,
        protected Variables $variables
    ) {
    }

    /**
     * Tells whether there is any image of a product.
     *
     * @return bool
     */
    public function hasImages(): bool
    {
        $connection = $this->resourceConnection->getConnection();

        $select = $connection->select();

        $select->from($this->resourceConnection->getTableName(self::LINK_TABLE), ['value_id']);
        $select->limit(1);

        return $connection->fetchOne($select) !== false;
    }

    /**
     * Returns the images of products whose path starts with a directory, as keys.
     *
     * @param string $directory
     *
     * @return array
     * @phpstan-return array<string, bool>
     */
    public function getUsedPaths(string $directory): array
    {
        $connection = $this->resourceConnection->getConnection();

        $gallery = $connection->select();

        $gallery->distinct();
        $gallery->from(['gallery' => $this->resourceConnection->getTableName(self::GALLERY_TABLE)], ['value']);
        $gallery->join(
            ['link' => $this->resourceConnection->getTableName(self::LINK_TABLE)],
            'link.value_id = gallery.value_id',
            []
        );
        $this->addDirectoryFilter($gallery, 'gallery.value', $directory);

        // also images that are only selected in an attribute, without an entry in the gallery
        $attributes = $connection->select();

        $attributes->distinct();
        $attributes->from(
            ['image' => $this->resourceConnection->getTableName('catalog_product_entity_varchar')],
            ['value']
        );
        $attributes->join(
            ['attribute' => $this->resourceConnection->getTableName('eav_attribute')],
            'attribute.attribute_id = image.attribute_id',
            []
        );
        $attributes->join(
            ['entity_type' => $this->resourceConnection->getTableName('eav_entity_type')],
            'entity_type.entity_type_id = attribute.entity_type_id',
            []
        );
        $attributes->where('entity_type.entity_type_code = ?', Product::ENTITY);
        $this->addDirectoryFilter($attributes, 'image.value', $directory);

        $paths = [];

        foreach ([$gallery, $attributes] as $select) {
            foreach ($connection->fetchCol($select) as $value) {
                $paths[ $this->imagePath->normalize($this->variables->stringValueOrDefault($value)) ] = true;
            }
        }

        return $paths;
    }

    /**
     * Returns the product images that are used in texts and settings, as keys.
     *
     * @return array
     * @phpstan-return array<string, bool>
     */
    public function getPathsInTexts(): array
    {
        $connection = $this->resourceConnection->getConnection();

        $paths = [];

        foreach (self::TEXTS as $table => $columns) {
            $tableName = $this->resourceConnection->getTableName($table);

            if (! $connection->isTableExists($tableName)) {
                continue;
            }

            foreach ($columns as $column) {
                $select = $connection->select();

                $select->from($tableName, [$column]);
                $select->where($column . ' LIKE ?', '%catalog%product%');

                foreach ($connection->fetchCol($select) as $text) {
                    foreach ($this->imagePath->findInText($this->variables->stringValueOrDefault($text)) as $path) {
                        $paths[ $path ] = true;
                    }
                }
            }
        }

        return $paths;
    }

    /**
     * Returns the number of entries of the gallery without a product, which Magento keeps when products are deleted.
     *
     * @return int
     */
    public function countUnusedEntries(): int
    {
        $select = $this->getUnusedEntries();

        $select->reset(Select::COLUMNS);
        $select->columns('COUNT(*)');

        return $this->variables->intValue($this->resourceConnection->getConnection()->fetchOne($select));
    }

    /**
     * Deletes the entries of the gallery without a product.
     *
     * @return int number of entries
     */
    public function deleteUnusedEntries(): int
    {
        $connection = $this->resourceConnection->getConnection();

        $select = $this->getUnusedEntries();

        $select->limit(self::BATCH_SIZE);

        $count = 0;

        do {
            $valueIds = $connection->fetchCol($select);

            $deleted = $valueIds === [] ? 0 : $connection->delete(
                $this->resourceConnection->getTableName(self::GALLERY_TABLE),
                ['value_id IN (?)' => $valueIds]
            );

            $count += $deleted;
        } while ($deleted > 0);

        return $count;
    }

    /**
     * Returns the query of the entries of the gallery without a product.
     *
     * @return Select
     */
    private function getUnusedEntries(): Select
    {
        $select = $this->resourceConnection->getConnection()->select();

        $select->from(
            ['gallery' => $this->resourceConnection->getTableName(self::GALLERY_TABLE)],
            ['value_id']
        );
        $select->joinLeft(
            ['link' => $this->resourceConnection->getTableName(self::LINK_TABLE)],
            'link.value_id = gallery.value_id',
            []
        );
        $select->where('link.value_id IS NULL');

        return $select;
    }

    /**
     * Only selects the values of a directory. The comparison ignores upper and lower case, so it can find some more.
     *
     * @param Select $select
     * @param string $column
     * @param string $directory
     *
     * @return void
     */
    private function addDirectoryFilter(Select $select, string $column, string $directory): void
    {
        $select->where(
            sprintf("LEFT(TRIM(LEADING '/' FROM %s), %d) = ?", $column, mb_strlen($directory) + 1),
            $directory . '/'
        );
    }
}
