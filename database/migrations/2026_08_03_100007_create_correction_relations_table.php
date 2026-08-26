<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('correction_relations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_transaction_id')->constrained('transactions');
            $table->foreignId('reversing_transaction_id')->constrained('transactions');
            $table->foreignId('replacement_transaction_id')->nullable()->constrained('transactions');
            $table->text('reason');
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('correction_relations');
    }
};
