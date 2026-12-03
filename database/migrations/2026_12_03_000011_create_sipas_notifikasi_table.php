<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sipas_notifikasi', function (Blueprint $table) {
            $table->id('sipas_notifikasi_id');
            $table->foreignId('sipas_user_id')
                ->constrained('sipas_users', 'sipas_user_id')
                ->cascadeOnDelete();
            $table->foreignId('sipas_pendaftaran_id')
                ->nullable()
                ->constrained('sipas_pendaftaran', 'sipas_pendaftaran_id')
                ->cascadeOnDelete();
            $table->string('sipas_notifikasi_judul', 100)->nullable();
            $table->string('sipas_notifikasi_pesan', 255);
            $table->boolean('sipas_notifikasi_sudah_dibaca')->default(false)->index();
            $table->timestamp('sipas_notifikasi_tanggal')->index();

            $table->index(
                ['sipas_user_id', 'sipas_notifikasi_sudah_dibaca'],
                'idx_sipas_notifikasi_user_unread'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sipas_notifikasi');
    }
};
