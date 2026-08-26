<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('balance_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fiscal_year_id')->constrained('fiscal_years');
            $table->date('as_of_date');
            $table->decimal('inventory_value', 19, 2)->default(0);
            $table->decimal('other_non_cash_assets_value', 19, 2)->default(0);
            $table->decimal('liabilities_value', 19, 2)->default(0);
            $table->decimal('initial_capital_value', 19, 2)->default(0);
            $table->decimal('additional_capital_value', 19, 2)->default(0);
            $table->decimal('retained_earnings_value', 19, 2)->default(0);
            $table->timestamps();
            
            $table->unique(['fiscal_year_id', 'as_of_date']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('balance_entries');
    }
};
