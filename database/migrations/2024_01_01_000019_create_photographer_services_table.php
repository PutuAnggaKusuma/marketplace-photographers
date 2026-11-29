<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photographer_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_photographer')->nullable()->constrained('role_photographers')->onDelete('cascade');
            $table->string('nama_layanan', 100)->nullable();
            $table->string('tarif_harga', 100)->nullable();
            $table->text('deskripsi_layanan')->nullable();
            $table->boolean('spare_time_enabled')->default(false);
            $table->unsignedSmallInteger('spare_before_minutes')->default(0);
            $table->unsignedSmallInteger('spare_after_minutes')->default(0);
            $table->boolean('allow_same_location_bypass')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photographer_services');
    }
};
