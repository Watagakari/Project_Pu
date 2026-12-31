<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('diskusi_pic')) {
            return;
        }

        Schema::create('diskusi_pic', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('id_keluhan');
            $table->unsignedInteger('id_user');
            $table->text('isi');
            $table->timestamps();
            $table->foreign('id_keluhan')->references('id_keluhan')->on('keluhan')->cascadeOnDelete();
            $table->foreign('id_user')->references('id_user')->on('user')->restrictOnDelete();
            $table->index(['id_keluhan', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('diskusi_pic');
    }
};
