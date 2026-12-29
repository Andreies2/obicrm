<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('staff_chat_groups')) {
            Schema::create('staff_chat_groups', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->boolean('is_general')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('staff_chat_group_user')) {
            Schema::create('staff_chat_group_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('group_id')->constrained('staff_chat_groups')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('staff_chat_messages')) {
            Schema::create('staff_chat_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('recipient_id')->nullable()->constrained('users')->cascadeOnDelete();
                $table->foreignId('group_id')->nullable()->constrained('staff_chat_groups')->cascadeOnDelete();
                $table->text('body')->nullable();
                $table->string('attachment_path')->nullable();
                $table->string('attachment_name')->nullable();
                $table->string('attachment_type')->nullable(); // image | file
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        //
    }
};