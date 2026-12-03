<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sipas_mahasiswa', function (Blueprint $table) {
            $table->id('sipas_mahasiswa_id');
            $table->foreignId('sipas_user_id')
                ->unique()
                ->constrained('sipas_users', 'sipas_user_id')
                ->cascadeOnDelete();
            $table->string('sipas_mahasiswa_npm', 15)->unique();
            $table->string('sipas_mahasiswa_no_wa', 15)->nullable();
            $table->year('sipas_mahasiswa_angkatan')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sipas_mahasiswa');
    }
};
