<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telematics_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Например: Основной сервер Глонассофт / Omnicomm ХМАО
            $table->string('provider'); // glonassoft | omnicomm
            $table->string('api_url');
            $table->string('login')->nullable();
            $table->text('password_or_token')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telematics_accounts');
    }
};