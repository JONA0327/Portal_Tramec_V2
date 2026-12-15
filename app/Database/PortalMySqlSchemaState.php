<?php

namespace App\Database;

use Illuminate\Database\Schema\MySqlSchemaState;

class PortalMySqlSchemaState extends MySqlSchemaState
{
    /** Ejecuta el volcado sentencia por sentencia con PDO (cada una termina en ";" + salto de línea). */
    public function load($path)
    {
        $pdo = $this->connection->getPdo();

        foreach (preg_split('/;\s*\n/', str_replace("\r\n", "\n", file_get_contents($path))) as $sentencia) {
            if (trim($sentencia) !== '') {
                $pdo->exec($sentencia);
            }
        }
    }
}
