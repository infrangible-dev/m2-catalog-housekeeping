<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogHousekeeping\Task\Cron\Execution;

use Infrangible\Task\Cron\Execution\Base;
use Infrangible\CatalogHousekeeping\Traits\Task;

/**
 * Backend model of the cron expression of the task in the configuration.
 */
class Housekeeping extends Base
{
    use Task;
}
