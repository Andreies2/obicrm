<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('plate_number', 20)->index(); // Госномер (А123ВС86)
            $table->string('brand')->nullable(); // Марка (КАМАЗ, ГАЗель, Renault)
            $table->string('model')->nullable(); // Модель
            $table->string('vin', 17)->nullable()->index();
            $table->year('year')->nullable();
            $table->string('garage_number')->nullable();
            $table->string('telematics_provider')->nullable(); // glonassoft | omnicomm | null
            $table->string('telematics_object_id')->nullable()->index();
            $table->string('tracker_imei', 30)->nullable();
            $table->string('sim_number', 30)->nullable();
            $table->decimal('last_lat', 10, 7)->nullable();
            $table->decimal('last_lng', 10, 7)->nullable();
            $table->integer('last_speed')->nullable();
            $table->boolean('ignition_on')->default(false);
            $table->decimal('fuel_level', 8, 2)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->string('status')->default('active'); // active | service | blocked | archived
            $table->json('custom_attributes')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};