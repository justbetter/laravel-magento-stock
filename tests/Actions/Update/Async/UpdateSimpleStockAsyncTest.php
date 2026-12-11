<?php

declare(strict_types=1);

namespace JustBetter\MagentoStock\Tests\Actions\Update\Async;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use JustBetter\MagentoClient\Client\Magento;
use JustBetter\MagentoStock\Actions\Update\Async\UpdateSimpleStockAsync;
use JustBetter\MagentoStock\Enums\Backorders;
use JustBetter\MagentoStock\Models\Stock;
use JustBetter\MagentoStock\Tests\Fakes\FakeBackorderRepository;
use JustBetter\MagentoStock\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class UpdateSimpleStockAsyncTest extends TestCase
{
    #[Test]
    public function it_updates_simple_stock_async(): void
    {
        config()->set('magento-stock.repository', FakeBackorderRepository::class);

        Magento::fake();
        Http::fake([
            'magento/rest/all/async/bulk/V1/products' => Http::response([
                'bulk_uuid' => '::uuid::',
                'request_items' => [
                    [
                        'id' => 0,
                        'status' => 'accepted',
                    ],
                    [
                        'id' => 1,
                        'status' => 'accepted',
                    ],
                ],
            ]),
        ])->preventStrayRequests();

        $stocks = collect();

        $stocks[] = Stock::query()->create([
            'sku' => '::sku_1::',
            'in_stock' => true,
            'quantity' => 10,
            'backorders' => Backorders::Backorders,
            'advanced_stock' => [
                'use_config_min_sale_qty' => false,
                'min_sale_qty' => 5,
            ],
        ]);

        $stocks[] = Stock::query()->create([
            'sku' => '::sku_2::',
            'backorders' => Backorders::NoBackorders,
        ]);

        /** @var UpdateSimpleStockAsync $action */
        $action = app(UpdateSimpleStockAsync::class);

        $action->update($stocks);

        Http::assertSent(fn (Request $request): bool => $request->data() === [
            [
                'product' => [
                    'sku' => '::sku_1::',
                    'extension_attributes' => [
                        'stock_item' => [
                            'use_config_min_sale_qty' => 0,
                            'min_sale_qty' => 5,
                            'use_config_backorders' => false,
                            'backorders' => 1,
                            'is_in_stock' => true,
                            'qty' => 10,
                        ],
                    ],
                ],
            ],
            [
                'product' => [
                    'sku' => '::sku_2::',
                    'extension_attributes' => [
                        'stock_item' => [
                            'use_config_backorders' => false,
                            'backorders' => 0,
                            'is_in_stock' => null,
                            'qty' => null,
                        ],
                    ],
                ],
            ],
        ]);
    }
}
