<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('internal_messages', function (Blueprint $table) {
            if (! Schema::hasColumn('internal_messages', 'attachment_path')) {
                $table->string('attachment_path')->nullable();
            }
            if (! Schema::hasColumn('internal_messages', 'attachment_name')) {
                $table->string('attachment_name')->nullable();
            }
            if (! Schema::hasColumn('internal_messages', 'attachment_mime')) {
                $table->string('attachment_mime')->nullable();
            }
        });
    }

    public function down(): void
    {
        //
    }
};