<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voti', function (Blueprint $table) {
            $table->decimal('valore', 4, 2)->change();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Il rollback ridurrebbe la precisione dei voti e potrebbe modificare i dati.');
    }
};
