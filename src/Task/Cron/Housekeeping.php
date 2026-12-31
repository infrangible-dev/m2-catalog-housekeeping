<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogHousekeeping\Task\Cron;

use Infrangible\Task\Cron\Base;
use Infrangible\CatalogHousekeeping\Traits\Task;

/**
 * The cron job task_catalog_housekeeping, which looks for unused data of the catalog.
 */
class Housekeeping extends Base
{
    use Task;
}
