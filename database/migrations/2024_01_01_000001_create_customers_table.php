<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            
            // Basic customer info
            $table->string('name');
            $table->string('phone')->unique();
            $table->string('email')->nullable()->unique();
            $table->text('address')->nullable();
            
            // CRM tracking
            $table->integer('total_orders')->default(0);
            $table->decimal('total_spent', 12, 2)->default(0);
            $table->timestamp('last_visit_date')->nullable();
            $table->string('status')->default('active'); // active, inactive, blocked
            
            // Notes & tags
            $table->text('notes')->nullable();
            $table->string('tags')->nullable(); // comma-separated tags for CRM segmentation
            
            // Timestamps
            $table->timestamps();
            $table->softDeletes(); // untuk soft delete, bisa restore data
            
            // Indexes untuk query yang cepat
            $table->index('phone');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
