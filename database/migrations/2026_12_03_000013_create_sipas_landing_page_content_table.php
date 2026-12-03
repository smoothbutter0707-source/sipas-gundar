<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sipas_landing_page_content', function (Blueprint $table) {
            $table->id('sipas_landing_content_id');
            $table->string('sipas_landing_content_key', 30)->unique();
            $table->string('sipas_landing_content_judul', 100)->nullable();
            $table->text('sipas_landing_content_isi');
            $table->foreignId('sipas_user_id')
                ->nullable()
                ->constrained('sipas_users', 'sipas_user_id')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sipas_landing_page_content');
    }
};
