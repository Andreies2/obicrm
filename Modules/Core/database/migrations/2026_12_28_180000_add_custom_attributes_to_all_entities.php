<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = ['companies', 'vehicles', 'orders', 'products', 'product_serials', 'invoices'];
        foreach ($tables as $t) {
            if (Schema::hasTable($t) && ! Schema::hasColumn($t, 'custom_attributes')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->json('custom_attributes')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        //
    }
};