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
        Schema::table('assets', function (Blueprint $table) {
            $table->foreignId('capital_transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->foreignId('expense_transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropForeign(['capital_transaction_id']);
            $table->dropForeign(['expense_transaction_id']);
            $table->dropColumn(['capital_transaction_id', 'expense_transaction_id']);
        });
    }
};
