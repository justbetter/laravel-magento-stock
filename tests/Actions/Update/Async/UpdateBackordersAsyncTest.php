<?php

declare(strict_types=1);

namespace JustBetter\MagentoStock\Tests\Actions\Update\Async;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use JustBetter\MagentoClient\Client\Magento;
use JustBetter\MagentoStock\Actions\Update\Async\UpdateBackordersAsync;
use JustBetter\MagentoStock\Enums\Backorders;
use JustBetter\MagentoStock\Models\Stock;
use JustBetter\MagentoStock\Tests\Fakes\FakeBackorderRepository;
use JustBetter\MagentoStock\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class UpdateBackordersAsyncTest extends TestCase
{
    #[Test]
    public function it_updates_backorders(): void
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
            'backorders' => Backorders::Backorders,
            'advanced_stock' => [
                'use_config_max_sale_qty' => true,
            ],
        ]);

        $stocks[] = Stock::query()->create([
            'sku' => '::sku_2::',
            'backorders' => Backorders::NoBackorders,
        ]);

        /** @var UpdateBackordersAsync $action */
        $action = app(UpdateBackordersAsync::class);
        $action->update($stocks);

        Http::assertSent(fn (Request $request): bool => $request->data() === [
            [
                'product' => [
                    'sku' => '::sku_1::',
                    'extension_attributes' => [
                        'stock_item' => [
                            'use_config_max_sale_qty' => 1,
                            'use_config_backorders' => false,
                            'backorders' => 1,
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
                        ],
                    ],
                ],
            ],
        ]);
    }
}
