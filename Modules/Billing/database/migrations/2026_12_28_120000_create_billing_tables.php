<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tariffs')) {
            Schema::create('tariffs', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->decimal('monthly_price', 10, 2)->default(0);
                $table->string('billing_mode')->default('monthly');
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('vehicle_subscriptions')) {
            Schema::create('vehicle_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
                $table->foreignId('tariff_id')->constrained('tariffs')->restrictOnDelete();
                $table->string('status')->default('active');
                $table->decimal('custom_price', 10, 2)->nullable();
                $table->date('started_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('invoices')) {
            Schema::create('invoices', function (Blueprint $table) {
                $table->id();
                $table->string('number')->unique();
                $table->date('issued_at');
                $table->date('due_at')->nullable();
                $table->foreignId('own_company_id')->constrained('own_companies')->restrictOnDelete();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $table->string('status')->default('draft');
                $table->decimal('subtotal', 12, 2)->default(0);
                $table->decimal('vat_amount', 12, 2)->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->string('payment_proof_path')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('invoice_items')) {
            Schema::create('invoice_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
                $table->string('name');
                $table->string('unit')->default('шт');
                $table->decimal('quantity', 10, 2)->default(1);
                $table->decimal('price', 12, 2)->default(0);
                $table->decimal('total', 12, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('bank_payments')) {
            Schema::create('bank_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
                $table->string('document_number')->nullable();
                $table->date('payment_date');
                $table->decimal('amount', 12, 2);
                $table->string('payer_inn', 12)->nullable();
                $table->string('payer_name')->nullable();
                $table->text('purpose')->nullable();
                $table->string('source')->default('manual');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('vehicle_subscriptions');
        Schema::dropIfExists('tariffs');
    }
};