<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventories', function (Blueprint $table) {
            $table->id();
            
            // Part info
            $table->string('part_name')->unique();
            $table->text('description')->nullable();
            
            // Stock tracking
            $table->integer('quantity')->default(0);
            $table->integer('min_stock')->default(5);
            
            // Financial
            $table->decimal('unit_price', 12, 2);
            
            // Timestamps
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index('part_name');
            $table->index('quantity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventories');
    }
};
