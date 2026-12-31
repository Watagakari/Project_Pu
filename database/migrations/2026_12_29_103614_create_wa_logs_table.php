<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wa_logs', function (Blueprint $table) {
            $table->id();
            // Kosong untuk rekap mingguan yang memuat banyak tiket
            $table->unsignedInteger('id_keluhan')->nullable();
            // Kosong jika pengirim tidak dikenal
            $table->unsignedInteger('id_user')->nullable()->comment('PIC');
            $table->string('no_wa', 20);
            $table->enum('arah', ['keluar', 'masuk']);
            $table->enum('jenis', ['tiket_baru', 'follow_up', 'balasan_pic', 'konfirmasi', 'info_status']);
            $table->text('isi');
            $table->enum('status', ['menunggu', 'terkirim', 'gagal', 'diterima'])->default('menunggu');
            $table->unsignedTinyInteger('percobaan')->default(0);
            // ID pesan dari penyedia WhatsApp, untuk mengabaikan webhook ganda
            $table->string('message_id')->nullable()->unique();
            // Mencegah pesan keluar yang sama dibuat dua kali
            $table->string('kunci_unik', 100)->nullable()->unique();
            $table->timestamps();

            $table->foreign('id_keluhan')
                ->references('id_keluhan')->on('keluhan')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreign('id_user')
                ->references('id_user')->on('user')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->index(['status', 'arah']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_logs');
    }
};
