<?php

namespace App\Support;

use App\Models\ExistenciaOverride;
use App\Models\Warehouse;
use App\Services\StockLevelService;
use Illuminate\Support\Facades\Cache;

/**
 * Existencia de cada producto sumada en todos los almacenes, para la columna "Cantidad total" de Productos.
 * Cuenta lo mismo que muestra Existencias: la cantidad temporal manda, el Excel de Schenker usa su cantidad guardada,
 * y lo oculto o en cero no suma.
 */
class CantidadesPorProducto
{
    /** @return array<string, array{total: float, almacenes: list<array{nombre: string, cantidad: float}>}> por "EMPRESA:id_producto" */
    public static function mapa(StockLevelService $stockLevels): array
    {
        $overrides = ExistenciaOverride::all()->keyBy->key();
        $niveles = collect($stockLevels->getLevels());
        $enErp = $niveles->mapWithKeys(fn (array $l) => [($l['empresa_codigo'] ?? 'TRAMEC').':'.$l['id_producto'].':'.$l['id_almacen'] => true]);

        // Cantidades del Excel que el ERP no trae: entran como un nivel más con cantidad ERP en 0.
        $soloManuales = $overrides
            ->filter(fn (ExistenciaOverride $o) => $o->cantidad_manual !== null && ! $enErp->has($o->key()))
            ->map(fn (ExistenciaOverride $o) => ['empresa_codigo' => $o->empresa, 'id_producto' => $o->id_producto, 'id_almacen' => $o->id_almacen, 'cantidad' => 0, 'sin_erp' => true]);

        $apodos = Warehouse::query()->whereNotNull('idERP_empresa')->whereNotNull('almacen_erp_id')->get()
            ->mapWithKeys(fn (Warehouse $w) => [strtoupper($w->idERP_empresa).':'.$w->almacen_erp_id => $w->alias ?: $w->name]);
        $nombres = collect(Cache::get('stock_service.warehouse_names', [])); // los que ya trajo Existencias del servicio

        $mapa = [];

        foreach ($niveles->concat($soloManuales) as $nivel) {
            $empresa = $nivel['empresa_codigo'] ?? 'TRAMEC';
            $o = $overrides->get("{$empresa}:{$nivel['id_producto']}:{$nivel['id_almacen']}");
            $usaManual = $o && $o->cantidad_manual !== null && ($nivel['sin_erp'] ?? false);
            $cantidad = (float) ($o?->cantidad_temporal ?? ($usaManual ? $o->cantidad_manual : $nivel['cantidad']));

            if ($cantidad <= 0 || $o?->oculto) {
                continue;
            }

            $almacen = "{$empresa}:{$nivel['id_almacen']}";
            $clave = "{$empresa}:{$nivel['id_producto']}";
            $mapa[$clave]['total'] = ($mapa[$clave]['total'] ?? 0) + $cantidad;
            $mapa[$clave]['almacenes'][] = ['nombre' => (string) ($apodos->get($almacen) ?? $nombres->get($almacen) ?? "Almacén #{$nivel['id_almacen']}"), 'cantidad' => $cantidad];
        }

        foreach ($mapa as &$p) {
            usort($p['almacenes'], fn ($a, $b) => $b['cantidad'] <=> $a['cantidad']);
        }

        return $mapa;
    }
}
