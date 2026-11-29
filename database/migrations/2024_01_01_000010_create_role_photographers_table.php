<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_photographers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_user')->nullable()->constrained('users')->onDelete('cascade');
            $table->string('nama', 255)->nullable();
            $table->string('nomor_telepon', 20)->nullable();
            $table->string('link_sosmed', 255)->nullable();
            $table->string('foto', 100)->nullable();
            $table->string('foto_sampul', 255)->nullable();
            $table->text('alamat')->nullable();
            $table->char('province_code', 2)->nullable();
            $table->char('city_code', 4)->nullable();
            $table->text('deskripsi_bio')->nullable();
            $table->string('nama_bank', 50)->nullable();
            $table->string('nomor_rekening', 50)->nullable();
            $table->string('atas_nama_rekening', 100)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->enum('status_verifikasi', ['menunggu', 'terverifikasi', 'ditolak'])->default('menunggu');
            $table->text('catatan_penolakan')->nullable();
            $table->enum('status_etalase', ['belum_diajukan', 'menunggu', 'disetujui', 'ditolak'])->default('belum_diajukan');
            $table->text('catatan_penolakan_etalase')->nullable();
            $table->boolean('jadwal_dikonfirmasi')->default(false);
            $table->timestamp('etalase_diajukan_at')->nullable();
            $table->timestamp('etalase_disetujui_at')->nullable();
            $table->string('kategori_penghapusan')->nullable();
            $table->text('alasan_penghapusan')->nullable();
            $table->boolean('is_onboarded')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_photographers');
    }
};
