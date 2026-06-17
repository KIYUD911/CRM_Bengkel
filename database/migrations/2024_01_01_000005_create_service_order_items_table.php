<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_order_items', function (Blueprint $table) {
            $table->id();
            
            // Foreign keys
            $table->foreignId('service_order_id')->constrained()->onDelete('cascade');
            $table->foreignId('inventory_id')->constrained('inventories')->onDelete('restrict');
            
            // Quantity & Cost
            $table->integer('quantity_used')->default(1);
            $table->decimal('unit_price_at_time', 12, 2);
            $table->decimal('labor_cost', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            
            $table->timestamps();
            
            // Indexes
            $table->index('service_order_id');
            $table->index('inventory_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_order_items');
    }
};
