<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user', function (Blueprint $table) {
            // role: 1 = pelanggan (User), 2 = CS (PIC), 3 = admin
            $table->enum('tipe_pic', ['internal', 'eksternal'])->nullable()->after('role')->comment('Hanya untuk role 2');
            $table->boolean('aktif')->default(true)->after('password');
            $table->string('foto')->nullable()->after('aktif');
        });

        Schema::table('aplikasi', function (Blueprint $table) {
            $table->string('kepanjangan', 150)->nullable()->after('aplikasi');
            $table->string('nama_lain')->nullable()->after('kepanjangan')->comment('Dipisah koma, dikenali asisten chat');
            $table->unsignedInteger('id_pic_internal')->nullable()->after('pic');
            $table->unsignedInteger('id_pic_eksternal')->nullable()->after('id_pic_internal');
            $table->boolean('aktif')->default(true)->after('id_pic_eksternal');

            $table->foreign('id_pic_internal')->references('id_user')->on('user')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('id_pic_eksternal')->references('id_user')->on('user')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::table('keluhan', function (Blueprint $table) {
            // Nama disalin supaya laporan lama tidak ikut berubah saat profil diubah.
            $table->string('nama_pelapor', 100)->nullable()->after('id_user');
            $table->string('permasalahan', 150)->default('')->after('kategori');
            $table->dateTime('ditanggapi_pada')->nullable()->after('tanggal_keluhan');
            $table->index('tanggal_keluhan');
            $table->index(['id_aplikasi', 'status']);
        });

        Schema::table('keluhan', function (Blueprint $table) {
            $table->enum('status', ['open', 'proses', 'selesai', 'ditolak'])->default('open')->change();
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->json('data')->nullable()->after('title')->comment('Isian laporan yang sudah terkumpul');
            $table->unsignedInteger('id_keluhan')->nullable()->unique()->after('data');
            $table->foreign('id_keluhan')->references('id_keluhan')->on('keluhan')->nullOnDelete();
        });

        // Melengkapi data yang sudah ada sebelum kolom ini dibuat.
        DB::table('user')->where('role', 2)->update(['tipe_pic' => 'internal']);
        DB::table('keluhan')->update([
            'permasalahan' => DB::raw('substr(keluhan, 1, 80)'),
            'nama_pelapor' => DB::raw('(select u.nama from '.DB::getQueryGrammar()->wrapTable('user').' u where u.id_user = keluhan.id_user)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropForeign(['id_keluhan']);
            $table->dropUnique(['id_keluhan']);
            $table->dropColumn(['data', 'id_keluhan']);
        });

        Schema::table('keluhan', function (Blueprint $table) {
            // Indeks tunggal dibuat dulu karena foreign key id_aplikasi membutuhkannya di MySQL.
            $table->index('id_aplikasi');
            $table->dropIndex(['tanggal_keluhan']);
            $table->dropIndex(['id_aplikasi', 'status']);
            $table->dropColumn(['nama_pelapor', 'permasalahan', 'ditanggapi_pada']);
        });

        Schema::table('aplikasi', function (Blueprint $table) {
            $table->dropForeign(['id_pic_internal']);
            $table->dropForeign(['id_pic_eksternal']);
            $table->dropColumn(['kepanjangan', 'nama_lain', 'id_pic_internal', 'id_pic_eksternal', 'aktif']);
        });

        Schema::table('user', function (Blueprint $table) {
            $table->dropColumn(['tipe_pic', 'aktif', 'foto']);
        });
    }
};
