<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('driver_cards')) {
            Schema::create('driver_cards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->string('card_number')->unique();
                $table->string('card_type')->default('skzi'); // skzi / estr
                $table->string('driver_full_name');
                $table->date('driver_birth_date')->nullable();
                $table->string('driver_license_number')->nullable();
                $table->date('issued_at')->nullable();
                $table->date('expires_at')->nullable();
                $table->timestamp('last_read_at')->nullable();
                $table->string('reader_name')->nullable();
                $table->string('ddd_file_path')->nullable();
                $table->integer('total_km')->default(0);
                $table->integer('violations_count')->default(0);
                $table->json('violations')->nullable();
                $table->json('activity_chart')->nullable();
                $table->json('vehicles_used')->nullable();
                $table->json('raw_metadata')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_cards');
    }
};