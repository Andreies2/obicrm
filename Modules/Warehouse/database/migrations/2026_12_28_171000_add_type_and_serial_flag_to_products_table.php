<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'type')) {
                $table->string('type')->default('equipment');
            }
            if (! Schema::hasColumn('products', 'unit')) {
                $table->string('unit')->default('шт');
            }
            if (! Schema::hasColumn('products', 'has_serial_number')) {
                $table->boolean('has_serial_number')->default(false);
            }
        });
    }

    public function down(): void
    {
        //
    }
};