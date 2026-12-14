<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Última conexión de cada usuario (para mostrarla y para desactivar cuentas sin uso) y una tabla chica de ajustes del portal.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'ultima_conexion')) {
            Schema::table('users', fn (Blueprint $t) => $t->timestamp('ultima_conexion')->nullable());

            // Lo que ya hay: el último acceso de la bitácora de inicios de sesión (sessions.loggedin es texto).
            foreach (DB::table('sessions')->whereNotNull('user_id')->groupBy('user_id')->selectRaw('user_id, MAX(loggedin) AS ultimo')->get() as $fila) {
                try {
                    DB::table('users')->where('id', $fila->user_id)->update(['ultima_conexion' => Carbon::parse($fila->ultimo)]);
                } catch (Throwable) {
                    // fecha ilegible: se queda sin registro
                }
            }
        }

        if (! Schema::hasTable('ajustes')) {
            Schema::create('ajustes', function (Blueprint $t) {
                $t->string('clave', 60)->primary();
                $t->string('valor')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ajustes');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('ultima_conexion'));
    }
};
