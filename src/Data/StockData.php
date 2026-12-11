<?php

declare(strict_types=1);

namespace JustBetter\MagentoStock\Data;

use Illuminate\Validation\Rule;
use JustBetter\MagentoStock\Enums\Backorders;
use JustBetter\MagentoStock\Repositories\BaseRepository;

class StockData extends Data
{
    #[\Override]
    public function rules(): array
    {
        $repository = BaseRepository::resolve();

        $rules = [
            'sku' => ['required'],
            'backorders' => ['nullable', Rule::enum(Backorders::class)],

            'advanced_stock' => ['nullable', 'array:use_config_manage_stock,manage_stock,use_config_min_qty,min_qty,use_config_min_sale_qty,min_sale_qty,use_config_max_sale_qty,max_sale_qty,use_config_notify_stock_qty,notify_stock_qty,use_config_qty_increments,qty_increments,use_config_enable_qty_inc,enable_qty_increments'],
            'advanced_stock.use_config_manage_stock' => ['boolean'],
            'advanced_stock.manage_stock' => ['boolean'],
            'advanced_stock.use_config_min_qty' => ['boolean'],
            'advanced_stock.min_qty' => ['numeric'],
            'advanced_stock.use_config_min_sale_qty' => ['boolean'],
            'advanced_stock.min_sale_qty' => ['numeric'],
            'advanced_stock.use_config_max_sale_qty' => ['boolean'],
            'advanced_stock.max_sale_qty' => ['numeric'],
            'advanced_stock.use_config_notify_stock_qty' => ['boolean'],
            'advanced_stock.notify_stock_qty' => ['numeric'],
            'advanced_stock.use_config_qty_increments' => ['boolean'],
            'advanced_stock.qty_increments' => ['numeric'],
            'advanced_stock.use_config_enable_qty_inc' => ['boolean'],
            'advanced_stock.enable_qty_increments' => ['boolean'],
        ];

        if ($repository->msi()) {
            return array_merge($rules, [
                'msi_quantity' => ['required', 'array'],
                'msi_quantity.*' => ['numeric'],

                'msi_status' => ['required', 'array'],
                'msi_status.*' => ['boolean'],
            ]);
        }

        return array_merge($rules, [
            'in_stock' => ['required', 'boolean'],
            'quantity' => ['required', 'numeric'],
        ]);
    }

    public function checksum(): string
    {
        $json = json_encode($this->validated());

        throw_if($json === false, 'Failed to generate checksum');

        return md5($json);
    }
}
