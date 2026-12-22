<?php

namespace App\Http\Controllers;

use App\Models\ManualSubido;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Manuales y catálogos: los PDF de tramec.mx/descargas (config/manuales.php) más los que el administrador sube desde el portal.
 * Cada PDF subido vive en storage/app/private/manuales y se descarga por /manuales/archivo/{slug}. Para reemplazar uno de los
 * existentes se sube con su mismo slug: la ruta no cambia y se descarga con el nombre que tenía ({slug}.pdf).
 * Quitar el reemplazo de uno de config lo regresa al enlace original de tramec.mx.
 */
class ManualesController extends Controller
{
    private const PDF = ['required', 'file', 'max:102400', 'mimes:pdf', 'mimetypes:application/pdf'];

    private const MENSAJES = [
        'archivo.max' => 'El archivo pesa más de 100 MB.',
        'archivo.uploaded' => 'No se pudo subir el archivo: pesa más de lo que permite el servidor.',
        'archivo.mimes' => 'Solo se pueden subir archivos PDF.',
        'archivo.mimetypes' => 'Solo se pueden subir archivos PDF.',
    ];

    public function index(): View
    {
        $datos = config('manuales');
        $subidos = ManualSubido::orderBy('titulo')->get();
        $porSlug = $subidos->keyBy('slug');
        $propios = $subidos->reject(fn ($s) => in_array($s->slug, $this->slugsConfig(), true)); // los nuevos; los demás reemplazan uno de config

        return view('manuales', $datos + [
            'porSlug' => $porSlug,
            'propios' => $propios,
            'seccionesNombres' => array_unique(array_merge(array_keys($datos['secciones']), $propios->pluck('seccion')->all())),
            'gruposNombres' => array_unique(array_merge(
                collect($datos['secciones'])->flatMap(fn ($g) => array_keys($g))->all(),
                $propios->pluck('grupo')->all()
            )),
        ]);
    }

    /** Catálogo nuevo (no existía en la lista). */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'seccion' => ['required', 'string', 'max:120'],
            'grupo' => ['required', 'string', 'max:120'],
            'titulo' => ['required', 'string', 'max:160'],
            'archivo' => self::PDF,
        ], self::MENSAJES);

        $slug = $base = Str::slug($datos['titulo']) ?: 'archivo';
        for ($i = 2; in_array($slug, $this->slugsConfig(), true) || ManualSubido::where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        $this->guardar($request, ['slug' => $slug, 'seccion' => trim($datos['seccion']), 'grupo' => trim($datos['grupo']), 'titulo' => trim($datos['titulo']), 'nombre_original' => $request->file('archivo')->getClientOriginalName()]);

        return back()->with('success', 'Catálogo subido: ya lo pueden descargar los demás usuarios.');
    }

    /** Reemplaza un PDF (de config o ya subido) conservando su ruta y su nombre de archivo. */
    public function reemplazar(Request $request, string $slug): RedirectResponse
    {
        $request->validate(['archivo' => self::PDF], self::MENSAJES);

        $actual = ManualSubido::where('slug', $slug)->first();
        if ($actual) {
            Storage::delete($actual->archivo);
            $this->guardar($request, [], $actual);
        } else {
            $origen = $this->entradaConfig($slug);
            abort_unless($origen, 404);
            $this->guardar($request, ['slug' => $slug, 'seccion' => $origen[0], 'grupo' => $origen[1], 'titulo' => $origen[2], 'nombre_original' => $slug.'.pdf']);
        }

        return back()->with('success', 'Archivo actualizado: la ruta de descarga sigue siendo la misma.');
    }

    public function archivo(string $slug): StreamedResponse
    {
        $manual = ManualSubido::where('slug', $slug)->firstOrFail();
        abort_unless(Storage::exists($manual->archivo), 404, 'El archivo ya no está en el servidor.');

        return Storage::download($manual->archivo, $manual->nombre_original);
    }

    public function destroy(ManualSubido $manual): RedirectResponse
    {
        Storage::delete($manual->archivo);
        $manual->delete();

        return back()->with('success', 'Listo.');
    }

    private function guardar(Request $request, array $campos, ?ManualSubido $manual = null): void
    {
        $archivo = $request->file('archivo');
        $campos += ['archivo' => $archivo->store('manuales'), 'tamano' => $archivo->getSize(), 'user_id' => $request->user()->id];
        $manual ? $manual->update(array_intersect_key($campos, array_flip(['archivo', 'tamano', 'user_id']))) : ManualSubido::create($campos);
    }

    /** @return string[] */
    private function slugsConfig(): array
    {
        return $this->todasLasEntradas()->keys()->all();
    }

    /** @return array{0:string,1:string,2:string}|null [sección, grupo, título] */
    private function entradaConfig(string $slug): ?array
    {
        return $this->todasLasEntradas()->get($slug);
    }

    private function todasLasEntradas()
    {
        $r = collect();
        foreach (config('manuales.secciones') as $seccion => $grupos) {
            foreach ($grupos as $grupo => $archivos) {
                foreach ($archivos as [$titulo, , $slug]) {
                    $r[$slug] = [$seccion, $grupo, $titulo];
                }
            }
        }

        return $r;
    }
}
