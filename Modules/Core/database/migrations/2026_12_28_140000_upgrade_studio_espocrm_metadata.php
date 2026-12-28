<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_entities', function (Blueprint $table) {
            if (! Schema::hasColumn('custom_entities', 'entity_type')) {
                $table->string('entity_type')->default('BasePlus')->after('code');
                $table->boolean('has_stream')->default(true)->after('api_enabled');
                $table->string('default_sort_field')->default('created_at')->after('has_stream');
                $table->string('default_sort_direction')->default('desc')->after('default_sort_field');
            }
        });

        Schema::table('custom_fields', function (Blueprint $table) {
            if (! Schema::hasColumn('custom_fields', 'target_entity')) {
                $table->string('target_entity')->nullable()->after('dictionary_code');
                $table->string('default_value')->nullable()->after('target_entity');
                $table->string('placeholder')->nullable()->after('default_value');
                $table->string('tooltip')->nullable()->after('placeholder');
                $table->string('section_name')->default('Дополнительные поля')->after('tooltip');
                $table->integer('column_span')->default(1)->after('section_name');
                $table->boolean('is_readonly')->default(false)->after('is_required');
                $table->boolean('is_searchable')->default(true)->after('is_readonly');
            }
        });
    }

    public function down(): void
    {
        //
    }
};