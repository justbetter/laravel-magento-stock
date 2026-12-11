<?php

declare(strict_types=1);

namespace JustBetter\MagentoStock\Actions\Update\Async;

use Illuminate\Support\Collection;
use JustBetter\MagentoStock\Contracts\Update\Async\UpdatesBackordersAsync;
use JustBetter\MagentoStock\Contracts\Update\Async\UpdatesMsiStockAsync;
use JustBetter\MagentoStock\Contracts\Update\Async\UpdatesSimpleStockAsync;
use JustBetter\MagentoStock\Contracts\Update\Async\UpdatesStockAsync;
use JustBetter\MagentoStock\Models\Stock;
use JustBetter\MagentoStock\Repositories\BaseRepository;

class UpdateStockAsync implements UpdatesStockAsync
{
    public function __construct(
        protected UpdatesBackordersAsync $backorders,
        protected UpdatesSimpleStockAsync $simpleStock,
        protected UpdatesMsiStockAsync $msiStock,
    ) {}

    // Magento stores every async message as a complete stock item, fields that are not sent are reset.
    // All stock item fields are therefore sent in one message per product.
    public function update(Collection $stocks): void
    {
        if ($stocks->isEmpty()) {
            return;
        }

        $repository = BaseRepository::resolve();

        if (! $repository->msi()) {
            $this->simpleStock->update($stocks);

            return;
        }

        $stockItems = $repository->backorders()
            ? $stocks
            : $stocks->filter(fn (Stock $stock): bool => $stock->advanced_stock !== null)->values();

        if ($stockItems->isNotEmpty()) {
            $this->backorders->update($stockItems);
        }

        $this->msiStock->update($stocks);
    }

    public static function bind(): void
    {
        app()->singleton(UpdatesStockAsync::class, static::class);
    }
}
