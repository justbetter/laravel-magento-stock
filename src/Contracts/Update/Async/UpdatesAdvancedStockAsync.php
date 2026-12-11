<?php

declare(strict_types=1);

namespace JustBetter\MagentoStock\Contracts\Update\Async;

use Illuminate\Support\Collection;
use JustBetter\MagentoStock\Models\Stock;

interface UpdatesAdvancedStockAsync
{
    /** @param Collection<int, Stock> $stocks */
    public function update(Collection $stocks): void;
}
