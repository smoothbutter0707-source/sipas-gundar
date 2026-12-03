<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sipas_catatan', function (Blueprint $table) {
            $table->id('sipas_catatan_id');
            $table->foreignId('sipas_pendaftaran_id')
                ->constrained('sipas_pendaftaran', 'sipas_pendaftaran_id')
                ->cascadeOnDelete();
            $table->foreignId('sipas_user_id')
                ->constrained('sipas_users', 'sipas_user_id')
                ->restrictOnDelete();
            $table->string('sipas_catatan_kategori', 20)->index();
            $table->text('sipas_catatan_isi')->nullable();
            $table->text('sipas_catatan_tindak_lanjut')->nullable();
            $table->boolean('sipas_catatan_tampil_ke_mahasiswa')->default(true);
            $table->timestamp('sipas_catatan_tanggal')->index();

            $table->index(
                ['sipas_pendaftaran_id', 'sipas_catatan_tampil_ke_mahasiswa'],
                'idx_sipas_catatan_visibilitas'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sipas_catatan');
    }
};
