<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('main'); // main | mobile_brigade | defect
            $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->nullable()->index(); // Артикул
            $table->string('name');
            $table->string('item_type')->default('product'); // product | service | serial
            $table->string('unit')->default('шт');
            $table->decimal('purchase_price', 12, 2)->default(0);
            $table->decimal('retail_price', 12, 2)->default(0);
            $table->integer('min_stock_alert')->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('product_serials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('serial_number')->unique();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->string('status')->default('in_stock'); // in_stock | reserved | installed | broken
            $table->date('calibration_due_at')->nullable(); // Срок калибровки тахографа
            $table->date('skzi_expires_at')->nullable(); // Срок окончания блока СКЗИ
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_documents', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->string('type'); // receipt | transfer | write_off | inventory
            $table->foreignId('from_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->foreignId('to_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->string('status')->default('draft'); // draft | posted | cancelled
            $table->foreignId('posted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_document_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_document_id')->constrained('stock_documents')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('serial_id')->nullable()->constrained('product_serials')->nullOnDelete();
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('price', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_document_items');
        Schema::dropIfExists('stock_documents');
        Schema::dropIfExists('product_serials');
        Schema::dropIfExists('products');
        Schema::dropIfExists('warehouses');
    }
};