<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('service_order_items', function (Blueprint $table) {
            $table->integer('warranty_period_days')->default(0)->after('subtotal');
            $table->date('warranty_expiry_date')->nullable()->after('warranty_period_days');
        });

        Schema::table('service_orders', function (Blueprint $table) {
            $table->integer('rating')->nullable()->after('amount_paid');
            $table->text('customer_feedback')->nullable()->after('rating');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_order_items', function (Blueprint $table) {
            $table->dropColumn(['warranty_period_days', 'warranty_expiry_date']);
        });

        Schema::table('service_orders', function (Blueprint $table) {
            $table->dropColumn(['rating', 'customer_feedback']);
        });
    }
};
