<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sipas_pendaftaran', function (Blueprint $table) {
            $table->id('sipas_pendaftaran_id');
            $table->foreignId('sipas_mahasiswa_id')
                ->constrained('sipas_mahasiswa', 'sipas_mahasiswa_id')
                ->restrictOnDelete();
            $table->foreignId('sipas_periode_id')
                ->constrained('sipas_periode_pendaftaran', 'sipas_periode_id')
                ->restrictOnDelete();
            $table->foreignId('sipas_paket_id')
                ->nullable()
                ->constrained('sipas_paket_sidang', 'sipas_paket_id')
                ->nullOnDelete();
            $table->foreignId('sipas_status_id')
                ->constrained('sipas_status', 'sipas_status_id')
                ->restrictOnDelete();
            $table->foreignId('sipas_pendaftaran_diubah_oleh')
                ->nullable()
                ->constrained('sipas_users', 'sipas_user_id')
                ->nullOnDelete();
            $table->string('sipas_pendaftaran_jalur', 20)->index();
            $table->string('sipas_pendaftaran_kategori_sidang', 20)->index();
            $table->string('sipas_pendaftaran_judul', 255)->nullable();
            $table->string('sipas_pendaftaran_dosen_pembimbing', 50)->nullable();
            $table->string('sipas_pendaftaran_dosen_pi', 50)->nullable();
            $table->json('sipas_pendaftaran_paket_snapshot')->nullable();
            $table->timestamp('sipas_pendaftaran_tanggal_daftar')->index();
            $table->timestamp('sipas_pendaftaran_diubah_pada')->index();

            $table->index('sipas_mahasiswa_id', 'idx_sipas_pendaftaran_mahasiswa');
            $table->index('sipas_periode_id', 'idx_sipas_pendaftaran_periode');
            $table->index('sipas_status_id', 'idx_sipas_pendaftaran_status');
            $table->index('sipas_pendaftaran_diubah_oleh', 'idx_sipas_pendaftaran_diubah_oleh');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sipas_pendaftaran');
    }
};
