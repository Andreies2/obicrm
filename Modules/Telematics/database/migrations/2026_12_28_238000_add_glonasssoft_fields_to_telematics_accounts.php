<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('telematics_accounts', function (Blueprint $table) {
            if (! Schema::hasColumn('telematics_accounts', 'login')) {
                $table->string('login')->nullable();
            }
            if (! Schema::hasColumn('telematics_accounts', 'password')) {
                $table->text('password')->nullable();
            }
            if (! Schema::hasColumn('telematics_accounts', 'poll_interval_minutes')) {
                $table->integer('poll_interval_minutes')->default(5);
            }
            if (! Schema::hasColumn('telematics_accounts', 'auto_create_vehicles')) {
                $table->boolean('auto_create_vehicles')->default(false);
            }
            if (! Schema::hasColumn('telematics_accounts', 'last_sync_status')) {
                $table->string('last_sync_status')->nullable();
            }
        });
    }

    public function down(): void
    {
        //
    }
};