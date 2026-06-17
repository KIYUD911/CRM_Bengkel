<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            
            // Reference to inventory item
            $table->foreignId('inventory_id')->constrained('inventories')->onDelete('cascade');
            
            // Who made the movement
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            
            // Movement details
            $table->enum('type', ['in', 'out', 'adjust', 'waste']); // in=restock, out=used, adjust=correction, waste=loss
            $table->integer('quantity'); // Positive for 'in'/'adjust', negative for 'out'/'waste'
            $table->decimal('unit_price', 12, 2)->nullable(); // Price at movement (e.g. purchase price)
            
            // Reference to WO if applicable
            $table->foreignId('service_order_id')->nullable()->constrained('service_orders')->onDelete('set null');
            
            // Description/Notes
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index('inventory_id');
            $table->index('created_at');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
