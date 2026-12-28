<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu laporan dapat memiliki banyak tanggapan.
        Schema::create('tanggapan', function (Blueprint $table) {
            $table->increments('id_tanggapan');
            $table->unsignedInteger('id_keluhan');
            $table->unsignedInteger('id_user')->comment('PIC yang menanggapi');
            $table->text('isi');
            $table->enum('status', ['open', 'proses', 'selesai', 'ditolak']);
            $table->dateTime('diubah_pada')->nullable();
            $table->timestamps();

            $table->foreign('id_keluhan')->references('id_keluhan')->on('keluhan')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('id_user')->references('id_user')->on('user')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('lampiran', function (Blueprint $table) {
            $table->increments('id_lampiran');
            $table->unsignedInteger('id_user')->comment('Pengunggah');
            $table->foreignId('conversation_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('id_keluhan')->nullable();
            $table->unsignedInteger('id_tanggapan')->nullable();
            $table->string('nama');
            $table->string('path');
            $table->string('mime', 100);
            $table->unsignedInteger('ukuran');
            $table->timestamps();

            $table->foreign('id_user')->references('id_user')->on('user')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('id_keluhan')->references('id_keluhan')->on('keluhan')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('id_tanggapan')->references('id_tanggapan')->on('tanggapan')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lampiran');
        Schema::dropIfExists('tanggapan');
    }
};
