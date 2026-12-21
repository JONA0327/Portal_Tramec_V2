<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Preferencia del administrador: "Ver solo mis cotizaciones" en el historial se conserva entre visitas.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'historial_solo_mias')) {
            Schema::table('users', fn (Blueprint $t) => $t->boolean('historial_solo_mias')->default(false));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'historial_solo_mias')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('historial_solo_mias'));
        }
    }
};
