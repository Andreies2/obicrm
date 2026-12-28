<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('glonasssoft_clients')) {
            Schema::create('glonasssoft_clients', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->string('agent_id')->unique();
                $table->string('parent_id')->nullable();
                $table->string('name');
                $table->string('full_name')->nullable();
                $table->string('inn')->nullable();
                $table->string('kpp')->nullable();
                $table->string('email')->nullable();
                $table->string('director')->nullable();
                $table->text('address')->nullable();
                $table->string('glonasssoft_login')->nullable();
                $table->string('glonasssoft_password')->nullable();
                $table->json('users_list')->nullable();
                $table->integer('vehicles_count')->default(0);
                $table->integer('recycled_vehicles_count')->default(0);
                $table->decimal('balance', 12, 2)->default(0.00);
                $table->integer('deferment_days')->default(0);
                $table->boolean('is_blocked')->default(false);
                $table->timestamp('last_synced_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('glonasssoft_clients');
    }
};