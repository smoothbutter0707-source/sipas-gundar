<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sipas_status', function (Blueprint $table) {
            $table->id('sipas_status_id');
            $table->string('sipas_status_nama', 30)->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sipas_status');
    }
};
