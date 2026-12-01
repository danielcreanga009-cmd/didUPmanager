<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LUNGHEZZA_PRECEDENTE = 255;

    private const NUOVA_LUNGHEZZA = 512;

    public function up(): void
    {
        Schema::table('materie', function (Blueprint $table) {
            $table->string('argo_id', self::NUOVA_LUNGHEZZA)->change();
        });

        Schema::table('compiti', function (Blueprint $table) {
            $table->string('lezione_argo_id', self::NUOVA_LUNGHEZZA)->change();
        });

        Schema::table('voti', function (Blueprint $table) {
            $table->string('voto_argo_id', self::NUOVA_LUNGHEZZA)->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('idArgo', self::NUOVA_LUNGHEZZA)->change();
        });
    }

    public function down(): void
    {
        $campiConIdentificatoriLunghi = [
            ['materie', 'argo_id'],
            ['compiti', 'lezione_argo_id'],
            ['voti', 'voto_argo_id'],
            ['users', 'idArgo'],
        ];

        foreach ($campiConIdentificatoriLunghi as [$tabella, $colonna]) {
            $esisteUnIdentificatoreLungo = DB::table($tabella)
                ->whereRaw("CHAR_LENGTH(`{$colonna}`) > ?", [self::LUNGHEZZA_PRECEDENTE])
                ->exists();

            if ($esisteUnIdentificatoreLungo) {
                throw new RuntimeException(
                    "Impossibile ridurre {$tabella}.{$colonna}: contiene identificatori Argo piu lunghi di " . self::LUNGHEZZA_PRECEDENTE . ' caratteri.'
                );
            }
        }

        Schema::table('materie', function (Blueprint $table) {
            $table->string('argo_id', self::LUNGHEZZA_PRECEDENTE)->change();
        });

        Schema::table('compiti', function (Blueprint $table) {
            $table->string('lezione_argo_id', self::LUNGHEZZA_PRECEDENTE)->change();
        });

        Schema::table('voti', function (Blueprint $table) {
            $table->string('voto_argo_id', self::LUNGHEZZA_PRECEDENTE)->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('idArgo', self::LUNGHEZZA_PRECEDENTE)->change();
        });
    }
};
