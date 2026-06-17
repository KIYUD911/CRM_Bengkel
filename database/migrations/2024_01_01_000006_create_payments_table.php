<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            
            // Foreign keys
            $table->foreignId('service_order_id')->constrained()->onDelete('cascade');
            $table->foreignId('received_by')->nullable()->constrained('users')->onDelete('set null');
            
            // Payment details
            $table->decimal('amount', 12, 2);
            $table->enum('method', ['cash', 'transfer', 'card', 'check'])->default('cash');
            $table->string('reference')->nullable(); // Invoice number, transfer ref, etc
            
            // Status
            $table->enum('status', ['pending', 'completed', 'cancelled'])->default('completed');
            
            // Timestamps
            $table->timestamp('paid_at');
            $table->timestamps();
            
            // Notes
            $table->text('notes')->nullable();
            
            // Indexes
            $table->index('service_order_id');
            $table->index('paid_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
