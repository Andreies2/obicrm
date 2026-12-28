<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_types')) {
            Schema::create('product_types', function (Blueprint $table) {
                $table->id();
                $table->string('name'); // Оборудование, Запчасти, Товары, Блоки СКЗИ, Услуги
                $table->string('code')->unique(); // equipment, spare_part, goods, skzi, service
                $table->string('badge_color')->default('info'); // info | warning | success | danger | gray
                $table->boolean('track_stock')->default(true); // Вести складской остаток
                $table->boolean('requires_serial')->default(false); // Требует серийный номер
                $table->boolean('has_expiration')->default(false); // Контроль срока СКЗИ / поверки
                $table->integer('sort_order')->default(10);
                $table->timestamps();
            });
        }

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'product_type_id')) {
                $table->foreignId('product_type_id')->nullable()->after('sku')->constrained('product_types')->nullOnDelete();
                $table->decimal('min_stock_alert', 10, 2)->default(0)->after('purchase_price');
            }
        });
    }

    public function down(): void
    {
        //
    }
};