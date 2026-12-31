<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogHousekeeping\Task;

use Exception;
use Infrangible\CatalogHousekeeping\Helper\Data;
use Infrangible\CatalogHousekeeping\Model\Config\Source\Action;
use Infrangible\CatalogHousekeeping\Model\ResourceModel\Images;
use Infrangible\CatalogHousekeeping\Model\ResourceModel\Report;
use Infrangible\CatalogHousekeeping\Model\ResourceModel\Values;
use Infrangible\CatalogHousekeeping\Model\UnusedImages;
use Infrangible\Core\Helper\Registry;
use Infrangible\SimpleMail\Model\MailFactory;
use Infrangible\Task\Helper\Data as TaskHelper;
use Infrangible\Task\Model\ResourceModel\RunFactory as RunResourceFactory;
use Infrangible\Task\Model\RunFactory;
use Infrangible\Task\Task\Base;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Filesystem\Driver\File;
use Psr\Log\LoggerInterface;

/**
 * Looks for unused images, values, attributes and products of the catalog.
 *
 * Only images and values can be deleted, and only if it is set. In test mode, nothing is deleted.
 */
class Housekeeping extends Base
{
    /** Longer lists are cut off in the log. */
    private const LIST_LENGTH = 200;

    /** @var bool */
    private bool $emptyRun = true;

    /**
     * @param File $file
     * @param Registry $registryHelper
     * @param TaskHelper $helper
     * @param LoggerInterface $logging
     * @param DirectoryList $directoryList
     * @param RunFactory $runFactory
     * @param RunResourceFactory $runResourceFactory
     * @param MailFactory $mailFactory
     * @param Data $housekeepingHelper
     * @param UnusedImages $unusedImages
     * @param Images $imagesResource
     * @param Values $valuesResource
     * @param Report $reportResource
     */
    public function __construct(
        File $file,
        Registry $registryHelper,
        TaskHelper $helper,
        LoggerInterface $logging,
        DirectoryList $directoryList,
        RunFactory $runFactory,
        RunResourceFactory $runResourceFactory,
        MailFactory $mailFactory,
        protected Data $housekeepingHelper,
        protected UnusedImages $unusedImages,
        protected Images $imagesResource,
        protected Values $valuesResource,
        protected Report $reportResource
    ) {
        parent::__construct(
            $file,
            $registryHelper,
            $helper,
            $logging,
            $directoryList,
            $runFactory,
            $runResourceFactory,
            $mailFactory
        );
    }

    /**
     * Resets the result of a previous run.
     *
     * @return void
     */
    protected function prepare(): void
    {
        $this->emptyRun = true;
    }

    /**
     * Runs the enabled parts.
     *
     * @return bool false if a file could not be deleted or a setting is invalid
     * @throws FileSystemException
     * @throws ValidatorException
     */
    protected function runTask(): bool
    {
        // the test mode shows the results before the housekeeping is enabled
        if (! $this->housekeepingHelper->isEnabled() && ! $this->isTest()) {
            $this->logging->debug('The housekeeping of the catalog is disabled');

            return true;
        }

        $result = $this->processImages();

        $this->processValues();

        if ($this->housekeepingHelper->isReportingProducts()) {
            $this->logList('own product attributes without any value', $this->reportResource->getUnusedAttributes());
            $this->logList(
                'products that are not visible and belong to no other product',
                $this->reportResource->getUnlinkedProducts()
            );
            $this->logList(
                'configurable products without variants',
                $this->reportResource->getEmptyConfigurableProducts()
            );
        }

        return $result;
    }

    /**
     * Does nothing after the run.
     *
     * @param bool $success
     *
     * @return void
     */
    protected function dismantle(bool $success): void // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock
    {
        // every file and value is finished on its own, there is nothing to clean up
    }

    /**
     * Tells whether nothing was found.
     *
     * @return bool
     */
    public function isEmptyRun(): bool
    {
        return $this->emptyRun;
    }

    /**
     * Reports or deletes the unused images.
     *
     * @return bool
     * @throws FileSystemException
     * @throws ValidatorException
     */
    private function processImages(): bool
    {
        $action = $this->housekeepingHelper->getImageAction();

        if ($action === Action::NONE) {
            return true;
        }

        $days = $this->housekeepingHelper->getImageDays();

        if ($days === null) {
            $this->logging->error(
                sprintf('The unused images need an age of at least %d day(s)', Data::MINIMUM_DAYS)
            );

            return false;
        }

        // probably an incomplete database: all files would be unused
        if (! $this->imagesResource->hasImages()) {
            $this->logging->warning('No product has an image, so the image files are not checked');

            return true;
        }

        $isDelete = $action === Action::DELETE && ! $this->isTest();

        $entries = $isDelete ? $this->imagesResource->deleteUnusedEntries() :
            $this->imagesResource->countUnusedEntries();

        $count = 0;
        $size = 0;
        $errors = 0;

        foreach ($this->unusedImages->find($days) as $path => $fileSize) {
            if ($isDelete && ! $this->deleteImage($path)) {
                $errors++;

                continue;
            }

            $this->logging->info(sprintf('%s: %s', $isDelete ? 'Deleted the unused image' : 'Unused image', $path));

            $count++;
            $size += $fileSize;
        }

        $this->emptyRun = $this->emptyRun && $count === 0 && $entries === 0 && $errors === 0;

        $this->logging->info(
            sprintf(
                '%s %d unused image(s) with %.1f MB and %d entries of the gallery without a product',
                $isDelete ? 'Deleted' : 'Found',
                $count,
                $size / 1024 / 1024,
                $entries
            )
        );

        return $errors === 0;
    }

    /**
     * Deletes an image.
     *
     * @param string $path
     *
     * @return bool
     */
    private function deleteImage(string $path): bool
    {
        try {
            $this->unusedImages->delete($path);
        } catch (Exception $exception) {
            $this->logging->error(
                sprintf('Could not delete the image: %s because: %s', $path, $exception->getMessage())
            );

            return false;
        }

        return true;
    }

    /**
     * Reports or deletes the unused values.
     *
     * @return void
     */
    private function processValues(): void
    {
        $action = $this->housekeepingHelper->getValueAction();

        if ($action === Action::NONE) {
            return;
        }

        foreach ($this->valuesResource->getUnusedValues() as $table => $attributes) {
            $this->emptyRun = false;

            foreach ($attributes as $attributeCode => $count) {
                $this->logging->info(
                    sprintf('Found %d unused value(s) of the attribute: %s in: %s', $count, $attributeCode, $table)
                );
            }

            if ($action === Action::DELETE && ! $this->isTest()) {
                $deleted = $this->valuesResource->deleteUnusedValues($table);

                $this->logging->info(sprintf('Deleted %d unused value(s) in: %s', $deleted, $table));
            }
        }
    }

    /**
     * Writes a list to the log.
     *
     * @param string $title
     * @param string[] $entries
     *
     * @return void
     */
    private function logList(string $title, array $entries): void
    {
        $count = count($entries);

        if ($count === 0) {
            return;
        }

        $this->emptyRun = false;

        $this->logging->info(
            sprintf(
                'Found %d %s: %s%s',
                $count,
                $title,
                implode(', ', array_slice($entries, 0, self::LIST_LENGTH)),
                $count > self::LIST_LENGTH ? ', ...' : ''
            )
        );
    }
}
