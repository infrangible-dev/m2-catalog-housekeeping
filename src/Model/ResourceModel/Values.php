<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogHousekeeping\Model\ResourceModel;

use FeWeDev\Base\Variables;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

/**
 * Finds the attribute values that Magento no longer reads, because the attribute was changed to another type.
 */
class Values
{
    private const TYPES = ['datetime', 'decimal', 'int', 'text', 'varchar'];

    private const BATCH_SIZE = 1000;

    /**
     * @param ResourceConnection $resourceConnection
     * @param Variables $variables
     */
    public function __construct(protected ResourceConnection $resourceConnection, protected Variables $variables)
    {
    }

    /**
     * Returns the number of unused values by their table and attribute.
     *
     * @return array
     * @phpstan-return array<string, array<string, int>>
     */
    public function getUnusedValues(): array
    {
        $connection = $this->resourceConnection->getConnection();

        $result = [];

        foreach ($this->getTables() as $table => [$entityType, $type]) {
            $select = $this->getSelect($table, $entityType, $type);

            $select->reset(Select::COLUMNS);
            $select->columns(['attribute.attribute_code', 'COUNT(*)']);
            $select->group('attribute.attribute_code');

            foreach ($connection->fetchPairs($select) as $attributeCode => $count) {
                $result[ $table ][ (string)$attributeCode ] = $this->variables->intValue($count);
            }
        }

        return $result;
    }

    /**
     * Deletes the unused values of a table.
     *
     * @param string $table
     *
     * @return int number of values
     */
    public function deleteUnusedValues(string $table): int
    {
        [$entityType, $type] = $this->getTables()[ $table ] ?? [null, null];

        if ($entityType === null || $type === null) {
            return 0;
        }

        $connection = $this->resourceConnection->getConnection();

        $select = $this->getSelect($table, $entityType, $type);

        $select->limit(self::BATCH_SIZE);

        $count = 0;

        do {
            $valueIds = $connection->fetchCol($select);

            $deleted = $valueIds === [] ? 0 : $connection->delete(
                $this->resourceConnection->getTableName($table),
                ['value_id IN (?)' => $valueIds]
            );

            $count += $deleted;
        } while ($deleted > 0);

        return $count;
    }

    /**
     * Returns the tables with their entity type and the type of their values.
     *
     * @return array
     * @phpstan-return array<string, array{string, string}>
     */
    private function getTables(): array
    {
        $tables = [];

        foreach ([Product::ENTITY, Category::ENTITY] as $entityType) {
            foreach (self::TYPES as $type) {
                $tables[ $entityType . '_entity_' . $type ] = [$entityType, $type];
            }
        }

        return $tables;
    }

    /**
     * Returns the query of the unused values. Attributes with their own table are left out.
     *
     * @param string $table
     * @param string $entityType
     * @param string $type
     *
     * @return Select
     */
    private function getSelect(string $table, string $entityType, string $type): Select
    {
        $select = $this->resourceConnection->getConnection()->select();

        $select->from(['entity_value' => $this->resourceConnection->getTableName($table)], ['value_id']);
        $select->join(
            ['attribute' => $this->resourceConnection->getTableName('eav_attribute')],
            'attribute.attribute_id = entity_value.attribute_id',
            []
        );
        $select->join(
            ['entity_type' => $this->resourceConnection->getTableName('eav_entity_type')],
            'entity_type.entity_type_id = attribute.entity_type_id',
            []
        );
        $select->where('entity_type.entity_type_code = ?', $entityType);
        $select->where('attribute.backend_type <> ?', $type);
        $select->where("attribute.backend_table IS NULL OR attribute.backend_table = ''");

        return $select;
    }
}
