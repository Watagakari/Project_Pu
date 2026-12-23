<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keluhan', function (Blueprint $table) {
            $table->increments('id_keluhan');

            // Tipe FK harus sama dengan PK di tabel asalnya
            $table->unsignedInteger('id_user');
            $table->unsignedSmallInteger('id_aplikasi');

            $table->string('kategori', 50)->nullable();
            $table->text('keluhan');
            $table->enum('status', ['open', 'proses', 'selesai'])->default('open');
            $table->string('progress')->nullable()->comment('Catatan pengerjaan');
            $table->text('tanggapan')->nullable();
            $table->dateTime('tanggal_keluhan')->useCurrent();
            $table->dateTime('tanggal_selesai')->nullable();
            $table->boolean('is_processed')->default(0);
            $table->timestamps();

            // User/aplikasi yang masih punya keluhan tidak bisa dihapus
            $table->foreign('id_user')
                ->references('id_user')->on('user')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreign('id_aplikasi')
                ->references('id_aplikasi')->on('aplikasi')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keluhan');
    }
};
