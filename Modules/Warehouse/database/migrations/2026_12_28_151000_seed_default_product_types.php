<?php

use Illuminate\Database\Migrations\Migration;
use Modules\Warehouse\Models\Product;
use Modules\Warehouse\Models\ProductType;

return new class extends Migration
{
    public function up(): void
    {
        if (ProductType::count() > 0) {
            return;
        }

        $eq = ProductType::create(['name' => 'Оборудование', 'code' => 'equipment', 'badge_color' => 'info', 'track_stock' => true, 'requires_serial' => true, 'has_expiration' => false, 'sort_order' => 10]);
        ProductType::create(['name' => 'Блоки СКЗИ', 'code' => 'skzi', 'badge_color' => 'danger', 'track_stock' => true, 'requires_serial' => true, 'has_expiration' => true, 'sort_order' => 20]);
        ProductType::create(['name' => 'Запчасти', 'code' => 'spare_part', 'badge_color' => 'warning', 'track_stock' => true, 'requires_serial' => false, 'has_expiration' => false, 'sort_order' => 30]);
        ProductType::create(['name' => 'Товары', 'code' => 'goods', 'badge_color' => 'success', 'track_stock' => true, 'requires_serial' => false, 'has_expiration' => false, 'sort_order' => 40]);
        ProductType::create(['name' => 'Расходные материалы', 'code' => 'consumables', 'badge_color' => 'gray', 'track_stock' => true, 'requires_serial' => false, 'has_expiration' => false, 'sort_order' => 50]);
        $srv = ProductType::create(['name' => 'Услуги и работы', 'code' => 'service', 'badge_color' => 'primary', 'track_stock' => false, 'requires_serial' => false, 'has_expiration' => false, 'sort_order' => 60]);

        Product::where('type', 'service')->whereNull('product_type_id')->update(['product_type_id' => $srv->id]);
        Product::where('type', '!=', 'service')->whereNull('product_type_id')->update(['product_type_id' => $eq->id]);
    }
};