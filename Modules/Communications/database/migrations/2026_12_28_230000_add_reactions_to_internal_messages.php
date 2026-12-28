<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('internal_messages', function (Blueprint $table) {
            if (! Schema::hasColumn('internal_messages', 'reactions')) {
                $table->json('reactions')->nullable();
            }
        });
    }

    public function down(): void
    {
        //
    }
};