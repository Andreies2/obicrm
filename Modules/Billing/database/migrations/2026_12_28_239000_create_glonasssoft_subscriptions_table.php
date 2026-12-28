<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('glonasssoft_subscriptions')) {
            Schema::create('glonasssoft_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete();
                $table->string('glonasssoft_agent_id')->nullable();
                $table->integer('own_vehicles_count')->default(0);
                $table->integer('incoming_retrans_count')->default(0);
                $table->integer('outgoing_retrans_count')->default(0);
                $table->integer('recycled_vehicles_count')->default(0);
                $table->decimal('base_rate', 10, 2)->default(500.00);
                $table->decimal('incoming_retrans_rate', 10, 2)->default(250.00);
                $table->decimal('outgoing_retrans_rate', 10, 2)->default(250.00);
                $table->decimal('monthly_total', 12, 2)->default(0.00);
                $table->decimal('glonasssoft_balance', 12, 2)->default(0.00);
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_synced_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('glonasssoft_subscriptions');
    }
};