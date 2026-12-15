<?php

namespace App\Database;

use Illuminate\Database\MySqlConnection;
use Illuminate\Filesystem\Filesystem;

/**
 * Igual que la conexión normal de MySQL, pero el esquema base (database/schema/mysql-schema.sql) se carga desde PHP.
 * Laravel lo carga con el programa `mysql` de la línea de comandos, que en una instalación normal de Windows no está
 * en el PATH: `php artisan migrate` en una base vacía fallaba ahí.
 */
class PortalMySqlConnection extends MySqlConnection
{
    public function getSchemaState(?Filesystem $files = null, ?callable $processFactory = null)
    {
        return new PortalMySqlSchemaState($this, $files, $processFactory);
    }
}
