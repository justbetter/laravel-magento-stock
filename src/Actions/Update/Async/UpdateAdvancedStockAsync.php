<?php

declare(strict_types=1);

namespace JustBetter\MagentoStock\Actions\Update\Async;

use Illuminate\Support\Collection;
use JustBetter\MagentoAsync\Client\MagentoAsync;
use JustBetter\MagentoStock\Contracts\Update\Async\UpdatesAdvancedStockAsync;
use JustBetter\MagentoStock\Models\Stock;

class UpdateAdvancedStockAsync implements UpdatesAdvancedStockAsync
{
    public function __construct(protected MagentoAsync $magentoAsync) {}

    public function update(Collection $stocks): void
    {
        $payload = $stocks
            ->map(fn (Stock $stock): array => [
                'product' => [
                    'sku' => $stock->sku,
                    'extension_attributes' => [
                        'stock_item' => $stock->advanced_stock,
                    ],
                ],
            ])
            ->toArray();

        $this->magentoAsync
            ->subjects($stocks->all())
            ->postBulk('products', $payload);
    }

    public static function bind(): void
    {
        app()->singleton(UpdatesAdvancedStockAsync::class, static::class);
    }
}
