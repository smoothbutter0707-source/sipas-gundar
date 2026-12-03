<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sipas_riwayat_status', function (Blueprint $table) {
            $table->id('sipas_riwayat_id');
            $table->foreignId('sipas_pendaftaran_id')
                ->constrained('sipas_pendaftaran', 'sipas_pendaftaran_id')
                ->cascadeOnDelete();
            $table->foreignId('sipas_status_lama_id')
                ->nullable()
                ->constrained('sipas_status', 'sipas_status_id')
                ->restrictOnDelete();
            $table->foreignId('sipas_status_baru_id')
                ->constrained('sipas_status', 'sipas_status_id')
                ->restrictOnDelete();
            $table->foreignId('sipas_user_id')
                ->constrained('sipas_users', 'sipas_user_id')
                ->restrictOnDelete();
            $table->timestamp('sipas_riwayat_waktu')->index();

            $table->index('sipas_pendaftaran_id', 'idx_sipas_riwayat_pendaftaran');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sipas_riwayat_status');
    }
};
