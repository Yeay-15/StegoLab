<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stego_logs', function (Blueprint $table) {
            $table->id();
            $table->string('operation');
            $table->string('profile');
            $table->string('algorithm');
            $table->unsignedInteger('payload_bytes')->default(0);
            $table->unsignedBigInteger('cover_size_bytes')->nullable();
            $table->unsignedBigInteger('stego_size_bytes')->nullable();
            $table->double('psnr_db')->nullable();
            $table->unsignedInteger('process_time_ms')->default(0);
            $table->string('status');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stego_logs');
    }
};
