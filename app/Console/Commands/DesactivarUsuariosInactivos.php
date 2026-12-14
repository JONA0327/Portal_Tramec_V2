<?php

namespace App\Console\Commands;

use App\Models\Ajuste;
use App\Models\User;
use Illuminate\Console\Command;

class DesactivarUsuariosInactivos extends Command
{
    protected $signature = 'usuarios:desactivar-inactivos';

    protected $description = 'Desactiva las cuentas que llevan más de N días sin conectarse (N se fija en Usuarios; 0 = apagado)';

    public function handle(): int
    {
        $dias = Ajuste::diasInactividad();

        if ($dias < 1) {
            $this->info('Desactivación por inactividad apagada.');

            return self::SUCCESS;
        }

        $total = User::paraDesactivar($dias)->update(['active_flag' => 0]);
        $this->info("Cuentas desactivadas por llevar más de {$dias} días sin conectarse: {$total}.");

        return self::SUCCESS;
    }
}
