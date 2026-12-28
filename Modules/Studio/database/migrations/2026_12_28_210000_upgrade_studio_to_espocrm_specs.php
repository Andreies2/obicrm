<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_entities', function (Blueprint $table) {
            if (! Schema::hasColumn('custom_entities', 'is_disabled')) {
                $table->boolean('is_disabled')->default(false);
            }
            if (! Schema::hasColumn('custom_entities', 'default_order_field')) {
                $table->string('default_order_field')->nullable()->default('id');
            }
            if (! Schema::hasColumn('custom_entities', 'default_order_direction')) {
                $table->string('default_order_direction')->default('desc');
            }
            if (! Schema::hasColumn('custom_entities', 'text_filter_fields')) {
                $table->json('text_filter_fields')->nullable();
            }
            if (! Schema::hasColumn('custom_entities', 'status_field')) {
                $table->string('status_field')->nullable();
            }
            if (! Schema::hasColumn('custom_entities', 'before_save_formula')) {
                $table->text('before_save_formula')->nullable();
            }
        });

        Schema::table('custom_fields', function (Blueprint $table) {
            if (! Schema::hasColumn('custom_fields', 'show_in_filter')) {
                $table->boolean('show_in_filter')->default(false);
            }
            if (! Schema::hasColumn('custom_fields', 'show_in_kanban')) {
                $table->boolean('show_in_kanban')->default(false);
            }
            if (! Schema::hasColumn('custom_fields', 'show_in_mass_update')) {
                $table->boolean('show_in_mass_update')->default(false);
            }
            if (! Schema::hasColumn('custom_fields', 'number_prefix')) {
                $table->string('number_prefix')->nullable();
            }
            if (! Schema::hasColumn('custom_fields', 'foreign_field')) {
                $table->string('foreign_field')->nullable();
            }
        });
    }

    public function down(): void
    {
        //
    }
};