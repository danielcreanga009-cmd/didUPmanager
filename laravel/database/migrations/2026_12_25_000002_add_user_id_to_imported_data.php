<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materie', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users');
            $table->dropUnique('materie_argo_id_unique');
            $table->unique(['user_id', 'argo_id']);
        });

        Schema::table('voti', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->dropUnique('voti_voto_argo_id_unique');
            $table->unique(['user_id', 'voto_argo_id']);
        });

        Schema::table('compiti', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->dropUnique('compiti_identificatore_unique');
            $table->unique(['user_id', 'identificatore']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Il rollback potrebbe eliminare associazioni utente o impedire il ripristino degli indici univoci.');
    }
};
