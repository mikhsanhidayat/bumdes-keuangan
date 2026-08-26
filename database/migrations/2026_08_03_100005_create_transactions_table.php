<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number')->unique();
            $table->date('transaction_date');
            $table->foreignId('fiscal_year_id')->constrained('fiscal_years');
            $table->foreignId('business_unit_id')->constrained('business_units');
            $table->foreignId('transaction_category_id')->constrained('transaction_categories');
            $table->string('type'); // income | expense
            $table->decimal('amount', 19, 2);
            $table->string('proof_number')->nullable();
            $table->string('recipient_payer_name')->nullable();
            $table->text('description');
            $table->text('note')->nullable();
            $table->foreignId('creator_id')->constrained('users');
            $table->string('status')->default('recorded'); // recorded | corrected | reversing | replacement
            $table->timestamps();
            
            $table->index(['transaction_date', 'fiscal_year_id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('transactions');
    }
};
