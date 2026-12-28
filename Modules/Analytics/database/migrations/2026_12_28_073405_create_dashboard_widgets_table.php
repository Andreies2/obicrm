<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_widgets', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('widget_type'); // kpi_card | line_chart | bar_chart | funnel_chart | expiring_skzi_table | recent_orders_table
            $table->string('metric_source'); // orders_active | revenue_month | invoices_unpaid | vehicles_active | skzi_expiring | companies_total | orders_by_month | revenue_by_month | orders_funnel
            $table->string('color')->default('primary'); // primary | success | warning | danger | info
            $table->integer('column_span')->default(1); // 1 (половина) | 2 (во всю ширину)
            $table->integer('sort_order')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_widgets');
    }
};