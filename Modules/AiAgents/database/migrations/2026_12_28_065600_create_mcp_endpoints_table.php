<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mcp_endpoints', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Например: Основной MCP для ИИ-диспетчера
            $table->string('slug')->unique(); // например: default -> /api/v1/mcp/default
            $table->json('allowed_tools')->nullable(); // список разрешённых инструментов
            $table->boolean('require_auth')->default(true);
            $table->boolean('is_active')->default(true);
            $table->integer('requests_count')->default(0);
            $table->timestamp('last_called_at')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_endpoints');
    }
};