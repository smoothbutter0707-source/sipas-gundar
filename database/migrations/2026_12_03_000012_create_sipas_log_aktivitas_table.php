<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sipas_log_aktivitas', function (Blueprint $table) {
            $table->id('sipas_log_id');
            $table->foreignId('sipas_user_id')
                ->constrained('sipas_users', 'sipas_user_id')
                ->cascadeOnDelete();
            $table->string('sipas_log_aksi', 255);
            $table->timestamp('sipas_log_waktu')->index();

            $table->index('sipas_user_id', 'idx_sipas_log_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sipas_log_aktivitas');
    }
};
