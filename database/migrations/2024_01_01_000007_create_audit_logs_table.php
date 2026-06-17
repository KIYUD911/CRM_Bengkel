<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            
            // Who did what
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->string('user_name')->nullable(); // Snapshot of user name at time of action
            
            // What changed
            $table->string('table_name'); // customers, service_orders, inventory, etc
            $table->unsignedBigInteger('record_id'); // ID dari record yang berubah
            
            // The action
            $table->enum('action', ['CREATE', 'UPDATE', 'DELETE', 'RESTORE'])->default('UPDATE');
            
            // Before & after values (stored as JSON untuk flexibility)
            $table->json('old_values')->nullable(); // Previous data
            $table->json('new_values')->nullable(); // Current data
            $table->json('changed_fields')->nullable(); // Which fields changed
            
            // Context
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('description')->nullable(); // Human readable description
            
            // Timing
            $table->timestamp('created_at')->useCurrent();
            
            // Indexes untuk query yang cepat
            $table->index('user_id');
            $table->index('table_name');
            $table->index('record_id');
            $table->index('action');
            $table->index('created_at');
            $table->index(['table_name', 'record_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
