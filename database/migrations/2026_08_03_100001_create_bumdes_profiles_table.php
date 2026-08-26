<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('bumdes_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('legal_number')->nullable();
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('report_location')->nullable();
            $table->string('director_name')->nullable();
            $table->string('treasurer_name')->nullable();
            $table->string('director_nip')->nullable();
            $table->string('treasurer_nip')->nullable();
            $table->string('signature_path')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('bumdes_profiles');
    }
};
