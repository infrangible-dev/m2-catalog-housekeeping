<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogHousekeeping\Console\Command;

use Infrangible\Task\Console\Command\Task;

/**
 * The command task:catalog_housekeeping, which looks for unused data of the catalog.
 */
class Housekeeping extends Task
{
    use \Infrangible\CatalogHousekeeping\Traits\Task;

    /**
     * Returns the class of the script that runs the task.
     *
     * @return string
     */
    protected function getClassName(): string
    {
        return Script\Housekeeping::class;
    }

    /**
     * Returns the description of the command.
     *
     * @return string
     */
    protected function getCommandDescription(): string
    {
        return 'Find and delete unused product images and attribute values';
    }
}
