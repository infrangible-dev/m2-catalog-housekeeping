<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogHousekeeping\Console\Command\Script;

use Infrangible\Task\Console\Command\Script\Task;

/**
 * Runs the task on the console.
 */
class Housekeeping extends Task
{
    use \Infrangible\CatalogHousekeeping\Traits\Task;
}
