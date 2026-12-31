<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogHousekeeping\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * What happens to unused data.
 */
class Action implements OptionSourceInterface
{
    public const NONE = 'none';

    public const REPORT = 'report';

    public const DELETE = 'delete';

    /**
     * Returns the options.
     *
     * @return array
     * @phpstan-return array<int, array<string, mixed>>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::NONE, 'label' => __('Ignore')],
            ['value' => self::REPORT, 'label' => __('Only report')],
            ['value' => self::DELETE, 'label' => __('Delete')]
        ];
    }
}
