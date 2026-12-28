<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('user_type')->default('staff')->after('email');
            $table->unsignedBigInteger('company_id')->nullable()->after('user_type');
            $table->unsignedBigInteger('warehouse_id')->nullable()->after('company_id');
            $table->string('max_chat_id')->nullable();
            $table->string('telegram_chat_id')->nullable();
            $table->string('vk_user_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'user_type',
                'company_id',
                'warehouse_id',
                'max_chat_id',
                'telegram_chat_id',
                'vk_user_id',
            ]);
        });
    }
};
