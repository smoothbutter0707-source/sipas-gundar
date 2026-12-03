<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sipas_periode_pendaftaran', function (Blueprint $table) {
            $table->id('sipas_periode_id');
            $table->string('sipas_periode_nama', 50);
            $table->date('sipas_periode_tanggal_mulai');
            $table->date('sipas_periode_tanggal_akhir');
            $table->string('sipas_periode_status', 20)->default('Belum Dibuka')->index();
            $table->boolean('sipas_periode_ditutup_manual')->default(false);
            $table->timestamps();

            $table->index(['sipas_periode_tanggal_mulai', 'sipas_periode_tanggal_akhir'], 'idx_sipas_periode_rentang');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sipas_periode_pendaftaran');
    }
};
