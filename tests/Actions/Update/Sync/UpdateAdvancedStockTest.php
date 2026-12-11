<?php

declare(strict_types=1);

namespace JustBetter\MagentoStock\Tests\Actions\Update\Sync;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use JustBetter\MagentoStock\Actions\Update\Sync\UpdateAdvancedStock;
use JustBetter\MagentoStock\Models\Stock;
use JustBetter\MagentoStock\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class UpdateAdvancedStockTest extends TestCase
{
    #[Test]
    public function it_updates_advanced_stock(): void
    {
        Http::fake([
            'magento/rest/all/V1/products/%3A%3Asku%3A%3A' => Http::response(),
        ])->preventStrayRequests();

        /** @var Stock $model */
        $model = Stock::query()->create([
            'sku' => '::sku::',
            'advanced_stock' => [
                'use_config_max_sale_qty' => false,
                'max_sale_qty' => 500,
            ],
        ]);

        /** @var UpdateAdvancedStock $action */
        $action = app(UpdateAdvancedStock::class);
        $action->update($model);

        Http::assertSent(fn (Request $request): bool => $request->data() === [
            'product' => [
                'extension_attributes' => [
                    'stock_item' => [
                        'use_config_max_sale_qty' => false,
                        'max_sale_qty' => 500,
                    ],
                ],
            ],
        ]);
    }

    #[Test]
    public function it_registers_failure(): void
    {
        Http::fake([
            'magento/rest/all/V1/products/%3A%3Asku%3A%3A' => Http::response(null, 500),
        ])->preventStrayRequests();

        /** @var Stock $model */
        $model = Stock::query()->create([
            'sku' => '::sku::',
            'advanced_stock' => [
                'use_config_max_sale_qty' => false,
                'max_sale_qty' => 500,
            ],
        ]);

        /** @var UpdateAdvancedStock $action */
        $action = app(UpdateAdvancedStock::class);
        $action->update($model);

        $model->refresh();

        $this->assertSame(1, $model->fail_count);
        $this->assertInstanceOf(Carbon::class, $model->last_failed);
    }
}
