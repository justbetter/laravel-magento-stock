<?php

declare(strict_types=1);

namespace JustBetter\MagentoStock\Actions\Update\Async;

use Illuminate\Support\Collection;
use JustBetter\MagentoStock\Contracts\Update\Async\UpdatesAdvancedStockAsync;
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
        protected UpdatesAdvancedStockAsync $advancedStock,
    ) {}

    public function update(Collection $stocks): void
    {
        if ($stocks->isEmpty()) {
            return;
        }

        $repository = BaseRepository::resolve();

        if ($repository->backorders()) {
            $this->backorders->update($stocks);
        }

        $advancedStocks = $stocks
            ->filter(fn (Stock $stock): bool => $stock->advanced_stock !== null)
            ->values();

        if ($advancedStocks->isNotEmpty()) {
            $this->advancedStock->update($advancedStocks);
        }

        if ($repository->msi()) {
            $this->msiStock->update($stocks);
        } else {
            $this->simpleStock->update($stocks);
        }
    }

    public static function bind(): void
    {
        app()->singleton(UpdatesStockAsync::class, static::class);
    }
}
