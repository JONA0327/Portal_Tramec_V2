<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

/** Ajustes sueltos del portal (clave => valor), en la tabla "ajustes". */
class Ajuste
{
    public static function valor(string $clave, ?string $porDefecto = null): ?string
    {
        return DB::table('ajustes')->where('clave', $clave)->value('valor') ?? $porDefecto;
    }

    public static function poner(string $clave, ?string $valor): void
    {
        DB::table('ajustes')->updateOrInsert(['clave' => $clave], ['valor' => $valor]);
    }

    /** Días sin conexión tras los cuales se desactiva una cuenta; 0 = apagado. */
    public static function diasInactividad(): int
    {
        return (int) self::valor('desactivar_inactivos_dias', '0');
    }
}
