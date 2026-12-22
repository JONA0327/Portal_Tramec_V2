<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Manual o catálogo subido desde el portal (el archivo vive en el disco local, no es público). */
class ManualSubido extends Model
{
    protected $table = 'manuales_subidos';

    protected $fillable = ['slug', 'seccion', 'grupo', 'titulo', 'archivo', 'nombre_original', 'tamano', 'user_id'];

    public function tamanoLegible(): string
    {
        $b = (int) $this->tamano;

        return $b >= 1048576 ? round($b / 1048576, 1).' MB' : max(1, (int) round($b / 1024)).' KB';
    }
}
