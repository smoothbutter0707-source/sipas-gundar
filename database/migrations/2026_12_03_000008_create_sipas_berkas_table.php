<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sipas_berkas', function (Blueprint $table) {
            $table->id('sipas_berkas_id');
            $table->foreignId('sipas_pendaftaran_id')
                ->constrained('sipas_pendaftaran', 'sipas_pendaftaran_id')
                ->cascadeOnDelete();
            $table->string('sipas_berkas_jenis', 50);
            $table->string('sipas_berkas_nama_file', 100);
            $table->string('sipas_berkas_file_path', 255);
            $table->unsignedInteger('sipas_berkas_ukuran')->nullable();
            $table->unsignedInteger('sipas_berkas_versi')->default(1);
            $table->string('sipas_berkas_hasil', 20)->default('Belum Diperiksa')->index();
            $table->text('sipas_berkas_catatan')->nullable();
            $table->timestamp('sipas_berkas_tanggal_upload')->index();

            $table->index(
                ['sipas_pendaftaran_id', 'sipas_berkas_jenis', 'sipas_berkas_versi'],
                'idx_sipas_berkas_versi'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sipas_berkas');
    }
};
