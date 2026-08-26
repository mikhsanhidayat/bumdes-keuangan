<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('asset_group'); // persediaan | tanah | bangunan | kendaraan | mesin_peralatan | aset_lainnya
            $table->foreignId('business_unit_id')->constrained('business_units');
            $table->date('acquisition_date');
            $table->decimal('acquisition_value', 19, 2);
            $table->integer('quantity');
            $table->string('unit');
            $table->string('condition'); // baik | rusak_ringan | rusak_berat
            $table->text('description')->nullable();
            $table->string('status')->default('active'); // active | released
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('assets');
    }
};
