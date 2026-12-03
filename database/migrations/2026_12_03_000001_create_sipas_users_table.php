<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sipas_users', function (Blueprint $table) {
            $table->id('sipas_user_id');
            $table->string('sipas_user_nama', 50);
            $table->string('sipas_user_email', 100)->unique();
            $table->string('sipas_user_password', 255);
            $table->string('sipas_user_role', 20)->index();
            $table->string('sipas_user_status_verifikasi', 20)->default('Menunggu Verifikasi')->index();
            $table->boolean('sipas_user_aktif')->default(true)->index();
            $table->text('sipas_user_catatan_verifikasi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sipas_users');
    }
};
