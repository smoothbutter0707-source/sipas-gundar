<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sipas_riwayat_periode', function (Blueprint $table) {
            $table->id('sipas_riwayat_periode_id');
            $table->foreignId('sipas_periode_id')
                ->constrained('sipas_periode_pendaftaran', 'sipas_periode_id')
                ->cascadeOnDelete();
            $table->foreignId('sipas_user_id')
                ->nullable()
                ->constrained('sipas_users', 'sipas_user_id')
                ->nullOnDelete();
            $table->string('sipas_riwayat_periode_sebelumnya', 20);
            $table->string('sipas_riwayat_periode_status_baru', 20);
            $table->string('sipas_riwayat_periode_keterangan', 50);
            $table->timestamp('sipas_riwayat_periode_tanggal')->index();

            $table->index('sipas_periode_id', 'idx_sipas_riwayat_periode_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sipas_riwayat_periode');
    }
};
