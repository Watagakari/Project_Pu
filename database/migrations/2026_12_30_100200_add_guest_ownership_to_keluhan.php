<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('keluhan', function (Blueprint $table): void {
            $table->dropForeign(['id_user']);
            $table->unsignedInteger('id_user')->nullable()->change();
            $table->string('guest_token_hash', 64)->nullable()->index()->after('id_user');
            $table->foreign('id_user')->references('id_user')->on('user')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('keluhan', function (Blueprint $table): void {
            $table->dropForeign(['id_user']);
            $table->dropIndex(['guest_token_hash']);
            $table->dropColumn('guest_token_hash');
            $table->unsignedInteger('id_user')->nullable(false)->change();
            $table->foreign('id_user')->references('id_user')->on('user')->cascadeOnUpdate()->restrictOnDelete();
        });
    }
};
