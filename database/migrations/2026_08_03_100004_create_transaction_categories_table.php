<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('transaction_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique()->nullable();
            $table->string('type'); // income | expense
            $table->string('classification'); // operational_expense | asset_acquisition | capital_addition | other
            $table->text('description')->nullable();
            $table->string('status')->default('active'); // active | inactive
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('transaction_categories');
    }
};
