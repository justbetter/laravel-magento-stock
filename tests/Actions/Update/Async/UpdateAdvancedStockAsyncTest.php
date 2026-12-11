<?php

declare(strict_types=1);

namespace JustBetter\MagentoStock\Tests\Actions\Update\Async;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use JustBetter\MagentoClient\Client\Magento;
use JustBetter\MagentoStock\Actions\Update\Async\UpdateAdvancedStockAsync;
use JustBetter\MagentoStock\Models\Stock;
use JustBetter\MagentoStock\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class UpdateAdvancedStockAsyncTest extends TestCase
{
    #[Test]
    public function it_updates_advanced_stock(): void
    {
        Magento::fake();
        Http::fake([
            'magento/rest/all/async/bulk/V1/products' => Http::response([
                'bulk_uuid' => '::uuid::',
                'request_items' => [
                    [
                        'id' => 0,
                        'status' => 'accepted',
                    ],
                ],
            ]),
        ])->preventStrayRequests();

        $stocks = collect([
            Stock::query()->create([
                'sku' => '::sku::',
                'advanced_stock' => [
                    'use_config_max_sale_qty' => false,
                    'max_sale_qty' => 500,
                ],
            ]),
        ]);

        /** @var UpdateAdvancedStockAsync $action */
        $action = app(UpdateAdvancedStockAsync::class);
        $action->update($stocks);

        Http::assertSent(fn (Request $request): bool => $request->data() === [
            [
                'product' => [
                    'sku' => '::sku::',
                    'extension_attributes' => [
                        'stock_item' => [
                            'use_config_max_sale_qty' => false,
                            'max_sale_qty' => 500,
                        ],
                    ],
                ],
            ],
        ]);
    }
}
