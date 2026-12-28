<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('communication_channels')) {
            Schema::create('communication_channels', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('driver');
                $table->text('bot_token')->nullable();
                $table->string('secret_token')->nullable();
                $table->string('smtp_host')->nullable();
                $table->integer('smtp_port')->nullable();
                $table->string('imap_host')->nullable();
                $table->string('email_login')->nullable();
                $table->text('email_password')->nullable();
                $table->boolean('auto_create_order')->default(true);
                $table->boolean('ai_auto_reply')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('communication_messages')) {
            Schema::create('communication_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('channel_id')->nullable()->constrained('communication_channels')->nullOnDelete();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $table->string('direction')->default('incoming');
                $table->string('external_chat_id')->nullable();
                $table->string('sender_name')->nullable();
                $table->string('subject')->nullable();
                $table->text('body');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('communication_messages');
        Schema::dropIfExists('communication_channels');
    }
};