<?php

declare(strict_types=1);

namespace JustBetter\MagentoStock\Actions\Update\Sync;

use Illuminate\Http\Client\Response;
use JustBetter\MagentoClient\Client\Magento;
use JustBetter\MagentoStock\Contracts\Update\Sync\UpdatesAdvancedStock;
use JustBetter\MagentoStock\Models\Stock;

class UpdateAdvancedStock implements UpdatesAdvancedStock
{
    public function __construct(protected Magento $magento) {}

    public function update(Stock $stock): void
    {
        $payload = [
            'product' => [
                'extension_attributes' => [
                    'stock_item' => $stock->advancedStockPayload(),
                ],
            ],
        ];

        $response = $this->magento
            ->put('products/'.urlencode($stock->sku), $payload)
            ->onError(function (Response $response) use ($stock, $payload): void {
                $stock->failed();

                activity()
                    ->on($stock)
                    ->useLog('error')
                    ->withProperties([
                        'payload' => $payload,
                        'response' => $response->body(),
                    ])
                    ->log('Failed to update advanced stock');
            });

        if ($response->successful()) {
            activity()
                ->performedOn($stock)
                ->log(sprintf('%s: Updated advanced stock in Magento', $stock->sku));
        }
    }

    public static function bind(): void
    {
        app()->singleton(UpdatesAdvancedStock::class, static::class);
    }
}
