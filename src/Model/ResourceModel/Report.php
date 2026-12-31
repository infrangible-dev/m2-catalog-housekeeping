<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogHousekeeping\Model\ResourceModel;

use Exception;
use FeWeDev\Base\Variables;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\EntityManager\MetadataPool;

/**
 * Finds attributes and products that are probably not needed.
 */
class Report
{
    private const TYPES = ['datetime', 'decimal', 'int', 'text', 'varchar'];

    /** Tables with the products that belong to other products, and their column. */
    private const CHILD_TABLES = [
        'catalog_product_super_link'       => 'product_id',
        'catalog_product_bundle_selection' => 'product_id',
        'catalog_product_link'             => 'linked_product_id'
    ];

    /**
     * @param ResourceConnection $resourceConnection
     * @param MetadataPool $metadataPool
     * @param Variables $variables
     */
    public function __construct(
        protected ResourceConnection $resourceConnection,
        protected MetadataPool $metadataPool,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the codes of own product attributes without any value.
     *
     * @return string[]
     */
    public function getUnusedAttributes(): array
    {
        $connection = $this->resourceConnection->getConnection();

        $attributeCodes = [];

        foreach (self::TYPES as $type) {
            $values = $connection->select();

            $values->from(
                ['entity_value' => $this->resourceConnection->getTableName('catalog_product_entity_' . $type)],
                ['value_id']
            );
            $values->where('entity_value.attribute_id = attribute.attribute_id');
            $values->where('entity_value.value IS NOT NULL');

            if ($type === 'text' || $type === 'varchar') {
                $values->where("entity_value.value <> ''");
            }

            $select = $connection->select();

            $select->from(
                ['attribute' => $this->resourceConnection->getTableName('eav_attribute')],
                ['attribute_code']
            );
            $select->join(
                ['entity_type' => $this->resourceConnection->getTableName('eav_entity_type')],
                'entity_type.entity_type_id = attribute.entity_type_id',
                []
            );
            $select->where('entity_type.entity_type_code = ?', Product::ENTITY);
            $select->where('attribute.is_user_defined = 1');
            $select->where('attribute.backend_type = ?', $type);
            $select->where("attribute.backend_table IS NULL OR attribute.backend_table = ''");
            $select->where(sprintf('NOT EXISTS (%s)', $values->assemble()));

            $attributeCodes[] = $this->getStrings($connection->fetchCol($select));
        }

        $attributeCodes = array_merge(...$attributeCodes);

        sort($attributeCodes);

        return $attributeCodes;
    }

    /**
     * Returns the SKUs of products that visitors cannot find, because they are not visible and in no other product.
     *
     * @return string[]
     */
    public function getUnlinkedProducts(): array
    {
        $connection = $this->resourceConnection->getConnection();

        $linkField = $this->getLinkField();

        $select = $connection->select();

        $select->from(['product' => $this->resourceConnection->getTableName('catalog_product_entity')], ['sku']);
        $select->join(
            ['visibility' => $this->resourceConnection->getTableName('catalog_product_entity_int')],
            sprintf('visibility.%1$s = product.%1$s AND visibility.store_id = 0', $linkField),
            []
        );
        $select->join(
            ['attribute' => $this->resourceConnection->getTableName('eav_attribute')],
            'attribute.attribute_id = visibility.attribute_id',
            []
        );
        $select->where('attribute.attribute_code = ?', 'visibility');
        $select->where('visibility.value = ?', Visibility::VISIBILITY_NOT_VISIBLE);
        $select->where('product.type_id IN (?)', [Type::TYPE_SIMPLE, Type::TYPE_VIRTUAL]);

        foreach (self::CHILD_TABLES as $table => $column) {
            $tableName = $this->resourceConnection->getTableName($table);

            if (! $connection->isTableExists($tableName)) {
                continue;
            }

            $links = $connection->select();

            $links->from(['link' => $tableName], [$column]);
            $links->where(sprintf('link.%s = product.entity_id', $column));

            $select->where(sprintf('NOT EXISTS (%s)', $links->assemble()));
        }

        $select->order('product.sku');

        return $this->getStrings($connection->fetchCol($select));
    }

    /**
     * Returns the SKUs of configurable products without variants.
     *
     * @return string[]
     */
    public function getEmptyConfigurableProducts(): array
    {
        $connection = $this->resourceConnection->getConnection();

        $tableName = $this->resourceConnection->getTableName('catalog_product_super_link');

        if (! $connection->isTableExists($tableName)) {
            return [];
        }

        $links = $connection->select();

        $links->from(['link' => $tableName], ['link_id']);
        $links->where(sprintf('link.parent_id = product.%s', $this->getLinkField()));

        $select = $connection->select();

        $select->from(['product' => $this->resourceConnection->getTableName('catalog_product_entity')], ['sku']);
        $select->where('product.type_id = ?', 'configurable');
        $select->where(sprintf('NOT EXISTS (%s)', $links->assemble()));
        $select->order('product.sku');

        return $this->getStrings($connection->fetchCol($select));
    }

    /**
     * Returns the column that links products with their values: entity_id, or row_id in Adobe Commerce.
     *
     * @return string
     */
    private function getLinkField(): string
    {
        try {
            return $this->metadataPool->getMetadata(ProductInterface::class)->getLinkField();
        } catch (Exception) {
            return 'entity_id';
        }
    }

    /**
     * Returns the values as strings.
     *
     * @param array $values
     * @phpstan-param array<int|string, mixed> $values
     *
     * @return string[]
     */
    private function getStrings(array $values): array
    {
        return array_map($this->variables->stringValueOrDefault(...), array_values($values));
    }
}
