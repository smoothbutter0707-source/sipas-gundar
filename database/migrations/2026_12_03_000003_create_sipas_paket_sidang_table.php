<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sipas_paket_sidang', function (Blueprint $table) {
            $table->id('sipas_paket_id');
            $table->string('sipas_paket_nama', 50);
            $table->json('sipas_paket_materi');
            $table->boolean('sipas_paket_aktif')->default(true)->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sipas_paket_sidang');
    }
};
