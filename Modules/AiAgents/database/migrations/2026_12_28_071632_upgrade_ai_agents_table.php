<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_agents', function (Blueprint $table) {
            $table->string('code')->nullable()->after('name');
            $table->decimal('temperature', 3, 2)->default(0.20)->after('model_name');
            $table->string('mcp_api_token')->nullable()->after('mcp_endpoint');
            $table->string('gigachat_client_id')->nullable()->after('api_url');
            $table->string('gigachat_scope')->default('GIGACHAT_API_PERS')->after('gigachat_client_id');
            $table->boolean('verify_ssl')->default(false)->after('credentials');
            $table->string('ca_cert_path')->nullable()->after('verify_ssl');
            $table->text('yandex_api_key')->nullable()->after('folder_id');
            $table->boolean('fallback_enabled')->default(false)->after('is_active');
            $table->string('fallback_provider')->nullable()->after('fallback_enabled');
            $table->string('fallback_model')->nullable()->after('fallback_provider');
            $table->string('connection_status')->default('not_checked')->after('fallback_model');
            $table->timestamp('last_checked_at')->nullable()->after('connection_status');
            $table->text('last_error')->nullable()->after('last_checked_at');
            $table->text('description')->nullable()->after('system_prompt');
        });
    }

    public function down(): void
    {
        Schema::table('ai_agents', function (Blueprint $table) {
            $table->dropColumn([
                'code', 'temperature', 'mcp_api_token', 'gigachat_client_id',
                'gigachat_scope', 'verify_ssl', 'ca_cert_path', 'yandex_api_key',
                'fallback_enabled', 'fallback_provider', 'fallback_model',
                'connection_status', 'last_checked_at', 'last_error', 'description',
            ]);
        });
    }
};