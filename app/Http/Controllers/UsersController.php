<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Cotizacion;
use App\Models\PriceRule;
use App\Models\User;
use App\Support\PorPagina;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Administración de usuarios (equivalente a admin/users de v1): alta, edición,
 * activar/desactivar, asignar nivel (users.level, ver PriceRule::NIVELES) y
 * eliminar. Solo ADMINISTRADOR -- ver el middleware en routes/web.php. Para un
 * usuario que ya no debe entrar pero cuyo historial conviene conservar, mejor
 * desactivarlo (botón "Desactivar"); eliminar es para dar de baja la cuenta
 * del todo (ver destroy()).
 */
class UsersController extends Controller
{
    private const PER_PAGE = 25;

    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $estado = (string) $request->query('estado', '');
        $nivel = (string) $request->query('nivel', '');
        $inactividad = (int) $request->query('inactividad', 0); // solo con más de N días sin conexión
        $dias = Ajuste::diasInactividad();

        $users = User::query()
            ->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('first_name', 'like', "%{$buscar}%")
                ->orWhere('last_name', 'like', "%{$buscar}%")
                ->orWhere('email', 'like', "%{$buscar}%")))
            ->when($estado === 'activos', fn ($q) => $q->where('active_flag', 1))
            ->when($estado === 'inactivos', fn ($q) => $q->where(fn ($q) => $q->where('active_flag', '!=', 1)->orWhereNull('active_flag')))
            ->when($nivel === 'sin', fn ($q) => $q->whereNull('level'))
            ->when(ctype_digit($nivel), fn ($q) => $q->where('level', (int) $nivel))
            ->when($inactividad > 0, fn ($q) => $q->sinConexion($inactividad))
            // Los pendientes de aprobación primero, luego por nombre.
            ->orderByRaw('COALESCE(active_flag, 0) asc')
            ->orderBy('first_name')
            ->paginate(PorPagina::desde($request, self::PER_PAGE))
            ->withQueryString();

        return view('usuarios.index', [
            'users' => $users,
            'perPage' => $users->perPage(),
            'buscar' => $buscar,
            'estado' => $estado,
            'nivel' => $nivel,
            'inactividad' => $inactividad,
            'usoApi' => DB::table('api_tokens')->whereIn('user_id', $users->pluck('id'))->groupBy('user_id')->pluck(DB::raw('MAX(last_used_at)'), 'user_id'),
            'diasInactividad' => $dias,
            'seDesactivarian' => $dias > 0 ? User::paraDesactivar($dias)->count() : 0,
            'pendientes' => User::where(fn ($q) => $q->where('active_flag', '!=', 1)->orWhereNull('active_flag'))->count(),
        ]);
    }

    public function create(): View
    {
        return view('usuarios.form', ['user' => new User(['active_flag' => 1])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules() + [
            'password' => ['required', Password::defaults()],
        ]);

        User::create($data + ['active_flag' => $request->boolean('active_flag') ? 1 : 0]);

        return redirect()->route('users.index')->with('status', 'Usuario creado.');
    }

    public function edit(User $user): View
    {
        $tokens = $user->exists ? DB::table('api_tokens')->where('user_id', $user->id)->orderByDesc('id')->get() : collect();

        return view('usuarios.form', ['user' => $user, 'tokens' => $tokens]);
    }

    /** Token de API para que un tercero use la cuenta de este usuario (ver routes/api.php). Se muestra una sola vez. */
    public function crearToken(Request $request, User $user): RedirectResponse
    {
        $nombre = $request->validate(['nombre' => ['required', 'string', 'max:60']])['nombre'];
        $token = Str::random(60);
        DB::table('api_tokens')->insert(['user_id' => $user->id, 'nombre' => $nombre, 'token' => hash('sha256', $token), 'created_at' => now(), 'updated_at' => now()]);

        return redirect()->route('users.edit', $user)->with('api_token', $token);
    }

    public function revocarToken(User $user, int $token): RedirectResponse
    {
        DB::table('api_tokens')->where('user_id', $user->id)->where('id', $token)->delete();

        return redirect()->route('users.edit', $user)->with('status', 'Token revocado.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate($this->rules($user) + [
            'password' => ['nullable', Password::defaults()],
        ]);

        if (blank($data['password'] ?? null)) {
            unset($data['password']); // vacío = no cambiar la contraseña
        }

        $activo = $request->boolean('active_flag');

        if ($user->is($request->user()) && (! $activo || (int) $data['level'] !== 0)) {
            return back()->withInput()->withErrors(['level' => 'No podés quitarte tu propio acceso de administrador ni desactivarte.']);
        }

        $reactiva = $activo && (int) $user->active_flag !== 1;
        $user->update($data + ['active_flag' => $activo ? 1 : 0]);
        $reactiva && $user->forceFill(['ultima_conexion' => now()])->save();

        return redirect()->route('users.index')->with('status', 'Usuario actualizado.');
    }

    /** Cambio rápido desde el listado: nivel y/o estado. */
    public function quick(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'level' => ['sometimes', 'nullable', Rule::in(array_keys(PriceRule::NIVELES))],
            'active_flag' => ['sometimes', 'boolean'],
        ]);

        if ($user->is($request->user())
            && ((array_key_exists('active_flag', $data) && ! $data['active_flag'])
                || (array_key_exists('level', $data) && (int) $data['level'] !== 0))) {
            return back()->with('error', 'No podés desactivarte ni quitarte el nivel de administrador a vos mismo.');
        }

        $reactiva = ! empty($data['active_flag']) && (int) $user->active_flag !== 1;
        $user->update($data);
        $reactiva && $user->forceFill(['ultima_conexion' => now()])->save();

        return back()->with('status', "{$user->first_name} {$user->last_name}: actualizado.");
    }

    /**
     * Elimina la cuenta: se van también su carrito (Cotizacion, renglones en cascada) y sus
     * tokens de API, para no dejar basura huérfana. El historial de cotizaciones (cotizacion_historial)
     * se conserva -- su vista ya maneja que el usuario ya no exista (ver cotizador-historial.blade.php).
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'No podés eliminarte a vos mismo.');
        }

        $nombre = trim("{$user->first_name} {$user->last_name}");
        $this->borrar($user);

        return redirect()->route('users.index')->with('status', "{$nombre}: usuario eliminado.");
    }

    /** Eliminar varios a la vez (casillas del listado). Uno mismo nunca se borra. */
    public function destroyMany(Request $request): RedirectResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'max:500'], 'ids.*' => ['integer']])['ids'];

        $usuarios = User::whereIn('id', $ids)->where('id', '!=', $request->user()->id)->get();
        DB::transaction(fn () => $usuarios->each(fn (User $u) => $this->borrar($u)));

        $omitido = count($ids) > $usuarios->count() && in_array($request->user()->id, array_map('intval', $ids), true) ? ' (tu propia cuenta no se elimina)' : '';

        return redirect()->route('users.index')->with('status', $usuarios->count().' usuario(s) eliminado(s)'.$omitido.'.');
    }

    /** Días sin conexión tras los cuales se desactiva la cuenta (0 = apagado); lo aplica `usuarios:desactivar-inactivos` cada noche. */
    public function ajustes(Request $request): RedirectResponse
    {
        $dias = (int) $request->validate(['dias' => ['nullable', 'integer', 'min:0', 'max:3650']])['dias'];
        Ajuste::poner('desactivar_inactivos_dias', (string) $dias);

        return redirect()->route('users.index')->with('status', $dias > 0
            ? "Las cuentas con más de {$dias} días sin conectarse se desactivan solas (revisión diaria a las 3:00; los administradores no)."
            : 'Desactivación automática por inactividad apagada.');
    }

    private function borrar(User $user): void
    {
        DB::table('api_tokens')->where('user_id', $user->id)->delete();
        Cotizacion::where('user_id', $user->id)->delete();
        $user->delete();
    }

    private function rules(?User $user = null): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'level' => ['required', Rule::in(array_keys(PriceRule::NIVELES))],
        ];
    }
}
