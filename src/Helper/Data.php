<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogHousekeeping\Helper;

use FeWeDev\Base\Variables;
use Infrangible\CatalogHousekeeping\Model\Config\Source\Action;
use Infrangible\Core\Helper\Stores;

/**
 * Settings of the housekeeping.
 */
class Data
{
    /** Younger files are never deleted, because their product may not be saved yet. */
    public const MINIMUM_DAYS = 1;

    private const CONFIG_PATH = 'infrangible_cataloghousekeeping/general/';

    /**
     * @param Stores $storeHelper
     * @param Variables $variables
     */
    public function __construct(protected Stores $storeHelper, protected Variables $variables)
    {
    }

    /**
     * Tells whether the housekeeping is enabled.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->storeHelper->getStoreConfigFlag(self::CONFIG_PATH . 'enabled');
    }

    /**
     * Returns what happens to unused images. Unknown values never lead to deleting.
     *
     * @return string
     */
    public function getImageAction(): string
    {
        return $this->getAction('images');
    }

    /**
     * Returns what happens to unused attribute values.
     *
     * @return string
     */
    public function getValueAction(): string
    {
        return $this->getAction('values');
    }

    /**
     * Returns the lowest age of unused images in days, or null without a valid number.
     *
     * @return int|null
     */
    public function getImageDays(): ?int
    {
        $value = $this->getValue('image_days');

        return ctype_digit($value) && (int)$value >= self::MINIMUM_DAYS ? (int)$value : null;
    }

    /**
     * Tells whether unused attributes and products are listed.
     *
     * @return bool
     */
    public function isReportingProducts(): bool
    {
        return $this->storeHelper->getStoreConfigFlag(self::CONFIG_PATH . 'report_products');
    }

    /**
     * Returns the action of a setting.
     *
     * @param string $field
     *
     * @return string
     */
    private function getAction(string $field): string
    {
        $value = $this->getValue($field);

        return in_array($value, [Action::NONE, Action::DELETE], true) ? $value : Action::REPORT;
    }

    /**
     * Returns a setting as string.
     *
     * @param string $field
     *
     * @return string
     */
    private function getValue(string $field): string
    {
        return trim(
            $this->variables->stringValueOrDefault($this->storeHelper->getStoreConfig(self::CONFIG_PATH . $field, ''))
        );
    }
}
