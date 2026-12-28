<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_agents', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Диспетчер-консультант / Помощник мастера СКЗИ
            $table->string('provider')->default('gigachat'); // gigachat | yandexgpt | openai_compatible
            $table->string('model_name')->default('GigaChat-Pro');
            $table->string('api_url')->nullable();
            $table->text('credentials')->nullable(); // Токен / API-ключ (encrypted)
            $table->string('folder_id')->nullable(); // Для YandexGPT (Catalog / Folder ID)
            $table->string('mcp_endpoint')->nullable();
            $table->text('system_prompt')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ai_knowledge_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_agent_id')->nullable()->constrained('ai_agents')->nullOnDelete();
            $table->string('topic');
            $table->text('question_pattern');
            $table->text('answer_solution');
            $table->string('source')->default('manual'); // manual | order_history
            $table->boolean('is_approved')->default(true);
            $table->timestamps();
        });

        Schema::create('ai_dialog_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_agent_id')->nullable()->constrained('ai_agents')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel')->default('admin'); // admin | portal | telegram | max | vk
            $table->text('user_message');
            $table->text('assistant_reply')->nullable();
            $table->integer('tokens_used')->default(0);
            $table->string('status')->default('success'); // success | error
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_dialog_logs');
        Schema::dropIfExists('ai_knowledge_entries');
        Schema::dropIfExists('ai_agents');
    }
};