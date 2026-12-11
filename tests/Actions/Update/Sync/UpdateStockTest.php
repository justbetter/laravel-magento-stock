<?php

declare(strict_types=1);

namespace JustBetter\MagentoStock\Tests\Actions\Update\Sync;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use JustBetter\MagentoProducts\Contracts\ChecksMagentoExistence;
use JustBetter\MagentoStock\Actions\Update\Sync\UpdateStock;
use JustBetter\MagentoStock\Contracts\Update\Sync\UpdatesAdvancedStock;
use JustBetter\MagentoStock\Contracts\Update\Sync\UpdatesBackorders;
use JustBetter\MagentoStock\Contracts\Update\Sync\UpdatesMsiStock;
use JustBetter\MagentoStock\Contracts\Update\Sync\UpdatesSimpleStock;
use JustBetter\MagentoStock\Events\StockUpdatedEvent;
use JustBetter\MagentoStock\Models\Stock;
use JustBetter\MagentoStock\Tests\Fakes\FakeBackorderRepository;
use JustBetter\MagentoStock\Tests\Fakes\FakeMsiRepository;
use JustBetter\MagentoStock\Tests\Fakes\FakeRepository;
use JustBetter\MagentoStock\Tests\TestCase;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;

final class UpdateStockTest extends TestCase
{
    #[Test]
    public function it_resets_update_when_product_does_not_exist(): void
    {
        $this->mock(ChecksMagentoExistence::class, function (MockInterface $mock): void {
            $mock->shouldReceive('exists')->andReturnFalse();
        });

        /** @var Stock $model */
        $model = Stock::query()->create([
            'sku' => '::sku::',
            'update' => true,
        ]);

        /** @var UpdateStock $action */
        $action = app(UpdateStock::class);
        $action->update($model);

        $model->refresh();

        $this->assertFalse($model->update);
        $this->assertNotInstanceOf(Carbon::class, $model->last_updated);
    }

    #[Test]
    public function it_updates_simple_stock_and_backorders(): void
    {
        config()->set('magento-stock.repository', FakeBackorderRepository::class);
        Event::fake();

        $this->mock(ChecksMagentoExistence::class, function (MockInterface $mock): void {
            $mock->shouldReceive('exists')->andReturnTrue();
        });

        $this->mock(UpdatesBackorders::class, function (MockInterface $mock): void {
            $mock->shouldReceive('update')->once();
        });

        $this->mock(UpdatesSimpleStock::class, function (MockInterface $mock): void {
            $mock->shouldReceive('update')->once();
        });

        /** @var Stock $model */
        $model = Stock::query()->create([
            'sku' => '::sku::',
            'update' => true,
            'last_failed' => now(),
            'fail_count' => 1,
        ]);

        /** @var UpdateStock $action */
        $action = app(UpdateStock::class);
        $action->update($model);

        $model->refresh();

        $this->assertFalse($model->update);
        $this->assertInstanceOf(Carbon::class, $model->last_updated);
        $this->assertNotInstanceOf(Carbon::class, $model->last_failed);
        $this->assertEquals(0, $model->fail_count);

        Event::assertDispatched(StockUpdatedEvent::class);
    }

    #[Test]
    public function it_updates_msi_stock(): void
    {
        config()->set('magento-stock.repository', FakeMsiRepository::class);

        Event::fake();

        $this->mock(ChecksMagentoExistence::class, function (MockInterface $mock): void {
            $mock->shouldReceive('exists')->andReturnTrue();
        });

        $this->mock(UpdatesMsiStock::class, function (MockInterface $mock): void {
            $mock->shouldReceive('update')->once();
        });

        /** @var Stock $model */
        $model = Stock::query()->create([
            'sku' => '::sku::',
            'update' => true,
            'last_failed' => now(),
            'fail_count' => 1,
        ]);

        /** @var UpdateStock $action */
        $action = app(UpdateStock::class);
        $action->update($model);

        $model->refresh();

        $this->assertFalse($model->update);
        $this->assertInstanceOf(Carbon::class, $model->last_updated);
        $this->assertNotInstanceOf(Carbon::class, $model->last_failed);
        $this->assertEquals(0, $model->fail_count);

        Event::assertDispatched(StockUpdatedEvent::class);
    }

    #[Test]
    public function it_updates_advanced_stock(): void
    {
        config()->set('magento-stock.repository', FakeRepository::class);

        $this->mock(ChecksMagentoExistence::class, function (MockInterface $mock): void {
            $mock->shouldReceive('exists')->andReturnTrue();
        });

        $this->mock(UpdatesAdvancedStock::class, function (MockInterface $mock): void {
            $mock->shouldReceive('update')->once();
        });

        $this->mock(UpdatesSimpleStock::class, function (MockInterface $mock): void {
            $mock->shouldReceive('update')->once();
        });

        /** @var Stock $model */
        $model = Stock::query()->create([
            'sku' => '::sku::',
            'update' => true,
            'advanced_stock' => ['use_config_max_sale_qty' => true],
        ]);

        /** @var UpdateStock $action */
        $action = app(UpdateStock::class);
        $action->update($model);

        $this->assertFalse($model->refresh()->update);
    }
}
