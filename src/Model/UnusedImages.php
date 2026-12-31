<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogHousekeeping\Model;

use FeWeDev\Base\Variables;
use Generator;
use Infrangible\CatalogHousekeeping\Model\ResourceModel\Images;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\DataObject;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Filesystem;

/**
 * Finds and deletes the files of product images that are used nowhere.
 *
 * Other modules can protect their images with the event infrangible_catalog_housekeeping_images: they add the paths in
 * the directory catalog/product to the value "paths" of the object "transport", for example "s/h/shirt.jpg".
 */
class UnusedImages
{
    private const SECONDS_PER_DAY = 86400;

    /**
     * @param Filesystem $filesystem
     * @param Images $imagesResource
     * @param ImagePath $imagePath
     * @param ManagerInterface $eventManager
     * @param Variables $variables
     */
    public function __construct(
        protected Filesystem $filesystem,
        protected Images $imagesResource,
        protected ImagePath $imagePath,
        protected ManagerInterface $eventManager,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the unused files with their sizes in bytes.
     *
     * @param int $days lowest age of the files
     *
     * @return Generator
     * @phpstan-return Generator<string, int>
     */
    public function find(int $days): Generator
    {
        $media = $this->filesystem->getDirectoryRead(DirectoryList::MEDIA);

        if (! $media->isDirectory(ImagePath::DIRECTORY)) {
            return;
        }

        $protected = $this->imagesResource->getPathsInTexts() + $this->getPathsOfModules();

        $time = time() - $days * self::SECONDS_PER_DAY;

        foreach ($media->read(ImagePath::DIRECTORY) as $firstPath) {
            $first = $this->getName($firstPath);

            // the directories of product images have a single character
            if (mb_strlen($first) !== 1 || ! $media->isDirectory($firstPath)) {
                continue;
            }

            $used = $this->imagesResource->getUsedPaths($first) + $protected;

            foreach ($media->read($firstPath) as $secondPath) {
                if (mb_strlen($this->getName($secondPath)) !== 1 || ! $media->isDirectory($secondPath)) {
                    continue;
                }

                foreach ($media->read($secondPath) as $file) {
                    $path = sprintf('%s/%s/%s', $first, $this->getName($secondPath), $this->getName($file));

                    if (isset($used[ $path ]) || ! $this->imagePath->isProductImage($path) || ! $media->isFile($file)) {
                        continue;
                    }

                    $stat = $media->stat($file);

                    // without a date, the file could be new
                    if ($this->variables->intValue($stat[ 'mtime' ] ?? PHP_INT_MAX) < $time) {
                        yield $path => $this->variables->intValue($stat[ 'size' ] ?? 0);
                    }
                }
            }
        }
    }

    /**
     * Deletes a file.
     *
     * @param string $path
     *
     * @return void
     * @throws FileSystemException
     */
    public function delete(string $path): void
    {
        $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA)->delete(ImagePath::DIRECTORY . '/' . $path);
    }

    /**
     * Returns the last part of a path. In contrast to basename(), it does not depend on the locale of the server.
     *
     * @param string $path
     *
     * @return string
     */
    private function getName(string $path): string
    {
        $parts = explode('/', rtrim($path, '/'));

        return end($parts);
    }

    /**
     * Returns the images that other modules use, as keys.
     *
     * @return array
     * @phpstan-return array<string, bool>
     */
    private function getPathsOfModules(): array
    {
        $transport = new DataObject(['paths' => []]);

        $this->eventManager->dispatch('infrangible_catalog_housekeeping_images', ['transport' => $transport]);

        $paths = [];

        foreach ((array)$transport->getData('paths') as $path) {
            $paths[ $this->imagePath->normalize($this->variables->stringValueOrDefault($path)) ] = true;
        }

        return $paths;
    }
}
