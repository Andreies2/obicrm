<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'price')) {
                $table->decimal('price', 12, 2)->default(0);
            }
            if (! Schema::hasColumn('products', 'purchase_price')) {
                $table->decimal('purchase_price', 12, 2)->default(0);
            }
            if (! Schema::hasColumn('products', 'min_stock_alert')) {
                $table->decimal('min_stock_alert', 10, 2)->default(0);
            }
            if (! Schema::hasColumn('products', 'master_bonus')) {
                $table->decimal('master_bonus', 12, 2)->default(0);
            }
            if (! Schema::hasColumn('products', 'description')) {
                $table->text('description')->nullable();
            }
        });
    }

    public function down(): void
    {
        //
    }
};