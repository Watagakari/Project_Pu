<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user', function (Blueprint $table): void {
            $table->string('no_wa', 20)->nullable()->unique()->after('email');
        });

        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropForeign(['id_user']);
            $table->unsignedInteger('id_user')->nullable()->change();
            $table->dropIndex(['session_id']);
            $table->string('session_id')->unique()->change();
            $table->string('guest_token_hash', 64)->nullable()->index()->after('session_id');
            $table->dateTime('claimed_at')->nullable()->after('guest_token_hash');
            $table->foreign('id_user')->references('id_user')->on('user')->cascadeOnUpdate()->nullOnDelete();
        });

        Schema::table('messages', function (Blueprint $table): void {
            $table->string('client_key', 64)->nullable()->after('metadata');
            $table->unique(['conversation_id', 'client_key']);
        });

        Schema::table('tanggapan', function (Blueprint $table): void {
            $table->string('wa_message_id')->nullable()->unique()->after('diubah_pada');
        });
    }

    public function down(): void
    {
        Schema::table('tanggapan', function (Blueprint $table): void {
            $table->dropUnique(['wa_message_id']);
            $table->dropColumn('wa_message_id');
        });

        Schema::table('messages', function (Blueprint $table): void {
            $table->dropUnique(['conversation_id', 'client_key']);
            $table->dropColumn('client_key');
        });

        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropForeign(['id_user']);
            $table->dropUnique(['session_id']);
            $table->dropIndex(['guest_token_hash']);
            $table->dropColumn(['guest_token_hash', 'claimed_at']);
            $table->string('session_id')->index()->change();
            $table->unsignedInteger('id_user')->nullable(false)->change();
            $table->foreign('id_user')->references('id_user')->on('user')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::table('user', function (Blueprint $table): void {
            $table->dropUnique(['no_wa']);
            $table->dropColumn('no_wa');
        });
    }
};
