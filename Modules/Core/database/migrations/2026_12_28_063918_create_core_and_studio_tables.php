<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('group')->default('general');
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('custom_dictionaries', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->json('items')->nullable(); // [{key, label, color}]
            $table->timestamps();
        });

        Schema::create('custom_entities', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // например: company, vehicle, order или custom_equipment
            $table->string('label_singular');
            $table->string('label_plural');
            $table->string('icon')->default('heroicon-o-rectangle-stack');
            $table->boolean('is_system')->default(false);
            $table->boolean('show_in_menu')->default(true);
            $table->boolean('show_in_portal')->default(false);
            $table->boolean('api_enabled')->default(true);
            $table->integer('sort_order')->default(100);
            $table->timestamps();
        });

        Schema::create('custom_fields', function (Blueprint $table) {
            $table->id();
            $table->string('entity_code')->index();
            $table->string('code');
            $table->string('label');
            $table->string('field_type')->default('text'); // text | textarea | number | decimal | date | datetime | boolean | select | multiselect | file
            $table->string('dictionary_code')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('show_in_list')->default(false);
            $table->boolean('show_in_detail')->default(true);
            $table->boolean('show_in_portal')->default(false);
            $table->json('visibility_rules')->nullable();
            $table->integer('sort_order')->default(10);
            $table->timestamps();

            $table->unique(['entity_code', 'code']);
        });

        Schema::create('custom_entity_records', function (Blueprint $table) {
            $table->id();
            $table->string('entity_code')->index();
            $table->string('name');
            $table->json('custom_attributes')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_entity_records');
        Schema::dropIfExists('custom_fields');
        Schema::dropIfExists('custom_entities');
        Schema::dropIfExists('custom_dictionaries');
        Schema::dropIfExists('system_settings');
    }
};