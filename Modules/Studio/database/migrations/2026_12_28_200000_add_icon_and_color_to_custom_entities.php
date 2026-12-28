<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_entities', function (Blueprint $table) {
            if (! Schema::hasColumn('custom_entities', 'icon')) {
                $table->string('icon')->nullable()->default('heroicon-o-rectangle-stack');
            }
            if (! Schema::hasColumn('custom_entities', 'color')) {
                $table->string('color')->nullable();
            }
        });
    }

    public function down(): void
    {
        //
    }
};