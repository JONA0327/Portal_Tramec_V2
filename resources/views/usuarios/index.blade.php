<x-layouts.dashboard>

    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <span>
                            Usuarios
                            @if($pendientes > 0)
                                <a href="{{ route('users.index', ['estado' => 'inactivos']) }}" class="badge bg-warning text-dark text-decoration-none">{{ $pendientes }} inactivo(s) / pendiente(s)</a>
                            @endif
                        </span>
                        <a href="{{ route('users.create') }}" class="btn btn-sm btn-primary">Nuevo usuario</a>
                    </div>

                    <div class="card-body">
                        @if(session('status'))
                            <div class="alert alert-success">{{ session('status') }}</div>
                        @endif
                        @if(session('error'))
                            <div class="alert alert-danger">{{ session('error') }}</div>
                        @endif

                        {{-- Desactivar solas las cuentas que dejan de conectarse (lo aplica `usuarios:desactivar-inactivos`, cada noche). --}}
                        <form method="POST" action="{{ route('users.ajustes') }}" class="mb-3 p-3 border rounded d-flex flex-wrap align-items-center" style="gap: 8px;">
                            @csrf
                            <span>Desactivar la cuenta si pasan</span>
                            <input type="number" name="dias" value="{{ $diasInactividad ?: '' }}" min="0" max="3650" step="1" inputmode="numeric" class="form-control" style="width: 90px;" placeholder="0" aria-label="Días sin conexión">
                            <span>días sin conectarse</span>
                            <button type="submit" class="btn btn-secondary">Guardar</button>
                            <small class="text-muted w-100">
                                @if($diasInactividad > 0)
                                    Activado: {{ $seDesactivarian }} cuenta(s) activa(s) se desactivarían en la próxima revisión (diaria, 3:00). Los administradores nunca se desactivan; una cuenta que reactives vuelve a contar desde hoy.
                                @else
                                    Apagado (vacío o 0). Los administradores nunca se desactivan.
                                @endif
                            </small>
                        </form>

                        <form method="GET" action="{{ route('users.index') }}" class="mb-3 d-flex flex-wrap" style="gap: 8px;">
                            <input type="hidden" name="por_pagina" value="{{ $perPage }}">
                            <input type="text" name="buscar" value="{{ $buscar }}" class="form-control" style="max-width: 280px;" placeholder="Nombre o correo" autocomplete="off">
                            <select name="estado" class="form-control" style="max-width: 160px;" onchange="this.form.submit()">
                                <option value="">Todos</option>
                                <option value="activos" @selected($estado === 'activos')>Activos</option>
                                <option value="inactivos" @selected($estado === 'inactivos')>Inactivos</option>
                            </select>
                            <select name="nivel" class="form-control" style="max-width: 260px;" onchange="this.form.submit()">
                                <option value="">Todos los niveles</option>
                                <option value="sin" @selected($nivel === 'sin')>Sin nivel</option>
                                @foreach(\App\Models\PriceRule::NIVELES as $n => $label)
                                    <option value="{{ $n }}" @selected($nivel === (string) $n)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <select name="inactividad" class="form-control" style="max-width: 240px;" onchange="this.form.submit()" aria-label="Última conexión">
                                <option value="">Cualquier última conexión</option>
                                @foreach([30, 60, 90, 180, 365] as $d)
                                    <option value="{{ $d }}" @selected($inactividad === $d)>Sin conectarse en {{ $d }} días</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-secondary">Buscar</button>
                        </form>

                        <x-por-pagina :actual="$perPage" />

                        @if($users->isEmpty())
                            <p class="mb-0">No se encontraron usuarios.</p>
                        @else
                            {{-- Las casillas viven en las filas y apuntan a este formulario con form="form-masivo" (no se pueden anidar formularios). --}}
                            <form method="POST" action="{{ route('users.destroy-many') }}" id="form-masivo" data-confirmar-usuarios class="d-flex align-items-center mb-2" style="gap: 10px;">
                                @csrf
                                <span>Seleccionados: <strong id="sel-cuenta">0</strong></span>
                                <button type="submit" class="btn btn-sm btn-danger" id="sel-eliminar" disabled>Eliminar seleccionados</button>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-bordered table-striped align-middle">
                                    <thead>
                                        <tr>
                                            <th style="width: 34px;"><input type="checkbox" id="sel-todos" aria-label="Seleccionar todos los de esta página"></th>
                                            <th>Nombre</th>
                                            <th>Correo</th>
                                            <th>Nivel</th>
                                            <th>Estado</th>
                                            <th>Última conexión</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($users as $u)
                                            @php
                                                $activo = (int) $u->active_flag === 1;
                                                $nombre = trim($u->first_name.' '.$u->last_name);
                                                $api = $usoApi[$u->id] ?? null; // último uso de la API con su token
                                                $ultima = collect([$u->ultima_conexion, $api ? \Illuminate\Support\Carbon::parse($api) : null])->filter()->max();
                                                $porApi = $ultima && $api && ! $u->ultima_conexion?->gte($ultima);
                                                $conexion = $ultima ? \App\Support\SyncLog::mx($ultima->toDateTimeString()) : null;
                                                $vencida = $diasInactividad > 0 && ($ultima ?? $u->created_at)?->lt(now()->subDays($diasInactividad));
                                            @endphp
                                            <tr class="{{ $activo ? '' : 'table-warning' }}">
                                                <td>
                                                    @if($u->id !== auth()->id())
                                                        <input type="checkbox" class="sel-fila" name="ids[]" value="{{ $u->id }}" form="form-masivo" data-nombre="{{ $nombre }}" aria-label="Seleccionar a {{ $nombre }}">
                                                    @endif
                                                </td>
                                                <td>{{ $nombre }}</td>
                                                <td>{{ $u->email }}</td>
                                                <td>
                                                    <form method="POST" action="{{ route('users.quick', $u) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <select name="level" class="form-control form-control-sm" style="min-width: 220px;" onchange="this.form.submit()" aria-label="Nivel de {{ $u->first_name }}">
                                                            @if($u->level === null || ! array_key_exists((int) $u->level, \App\Models\PriceRule::NIVELES))<option value="" selected>— Sin nivel{{ $u->level !== null ? ' (nivel '.$u->level.' retirado)' : '' }} —</option>@endif
                                                            @foreach(\App\Models\PriceRule::NIVELES as $n => $label)
                                                                <option value="{{ $n }}" @selected($u->level !== null && (int) $u->level === $n)>{{ $label }}</option>
                                                            @endforeach
                                                        </select>
                                                    </form>
                                                </td>
                                                <td>{{ $activo ? 'Activo' : 'Inactivo' }}</td>
                                                <td class="text-nowrap {{ $vencida ? 'text-danger' : '' }}">
                                                    @if($conexion)
                                                        {{ $conexion->format('d/m/Y H:i') }}
                                                        <br><small class="{{ $vencida ? '' : 'text-muted' }}">{{ $conexion->locale('es')->diffForHumans() }}@if($porApi) · por API @endif</small>
                                                    @else
                                                        <span class="text-muted">Sin registro</span>
                                                    @endif
                                                </td>
                                                <td class="text-nowrap">
                                                    <form method="POST" action="{{ route('users.quick', $u) }}" class="d-inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="active_flag" value="{{ $activo ? 0 : 1 }}">
                                                        <button type="submit" class="btn btn-sm {{ $activo ? 'btn-outline-secondary' : 'btn-success' }}">{{ $activo ? 'Desactivar' : 'Activar' }}</button>
                                                    </form>
                                                    <a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-primary">Editar</a>
                                                    @if($u->id !== auth()->id())
                                                        <form method="POST" action="{{ route('users.destroy', $u) }}" class="d-inline" data-confirmar="¿Eliminar a {{ $nombre }}? Se borra la cuenta, su carrito y sus tokens de API. No se puede deshacer.">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                                        </form>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-4">{{ $users->links('vendor.pagination.portal') }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Confirmación con el diseño del portal (en vez del cuadro del navegador). --}}
    <dialog id="modal-confirmar" class="modal-confirmar" aria-labelledby="modal-confirmar-titulo">
        <form method="dialog">
            <div class="conf-cabecera"><h5 id="modal-confirmar-titulo">Confirmar</h5></div>
            <div class="conf-cuerpo">
                <p data-conf-texto class="mb-2"></p>
                <ul data-conf-lista class="conf-lista mb-0"></ul>
            </div>
            <div class="conf-pie">
                <button type="button" class="btn btn-limpiar" data-conf-cancelar>Cancelar</button>
                <button type="button" class="btn btn-danger" data-conf-aceptar>Eliminar</button>
            </div>
        </form>
    </dialog>

    <style>
        .modal-confirmar { width: min(440px, calc(100vw - 32px)); padding: 0; border: 0; border-radius: 16px; box-shadow: 0 20px 60px rgba(15, 30, 60, .28); }
        .modal-confirmar::backdrop { background: rgba(15, 30, 60, .45); }
        .modal-confirmar form { margin: 0; }
        .conf-cabecera { padding: 16px 20px; border-bottom: 1px solid #e8eef5; }
        .conf-cabecera h5 { margin: 0; font-weight: 600; }
        .conf-cuerpo { padding: 16px 20px; }
        .conf-lista { max-height: 180px; overflow-y: auto; color: #6b7a8c; padding-left: 20px; }
        .conf-pie { display: flex; justify-content: flex-end; gap: 8px; padding: 12px 20px 18px; }
    </style>

    <script>
        (function () {
            var filas = function () { return Array.prototype.slice.call(document.querySelectorAll('.sel-fila')); };
            var cuenta = document.getElementById('sel-cuenta'), boton = document.getElementById('sel-eliminar'), todos = document.getElementById('sel-todos');
            var modal = document.getElementById('modal-confirmar'), alAceptar = null;

            function actualizar() {
                var marcadas = filas().filter(function (c) { return c.checked; });
                if (cuenta) { cuenta.textContent = marcadas.length; }
                if (boton) { boton.disabled = marcadas.length === 0; }
                if (todos) { todos.checked = marcadas.length > 0 && marcadas.length === filas().length; }
            }

            function confirmar(texto, nombres, aceptar) {
                modal.querySelector('[data-conf-texto]').textContent = texto;
                var lista = modal.querySelector('[data-conf-lista]');
                lista.innerHTML = '';
                (nombres || []).forEach(function (n) { var li = document.createElement('li'); li.textContent = n; lista.appendChild(li); });
                alAceptar = aceptar;
                modal.showModal();
            }

            modal.querySelector('[data-conf-cancelar]').addEventListener('click', function () { modal.close(); });
            modal.querySelector('[data-conf-aceptar]').addEventListener('click', function () { modal.close(); if (alAceptar) { alAceptar(); } });

            if (todos) { todos.addEventListener('change', function () { filas().forEach(function (c) { c.checked = todos.checked; }); actualizar(); }); }
            document.addEventListener('change', function (e) { if (e.target.classList && e.target.classList.contains('sel-fila')) { actualizar(); } });

            // Eliminar uno (cada fila) o varios (formulario de arriba): primero se confirma.
            document.addEventListener('submit', function (e) {
                var f = e.target, masivo = f.hasAttribute('data-confirmar-usuarios');
                if (!masivo && !f.hasAttribute('data-confirmar')) { return; }
                e.preventDefault();
                if (masivo) {
                    var nombres = filas().filter(function (c) { return c.checked; }).map(function (c) { return c.getAttribute('data-nombre'); });
                    if (!nombres.length) { return; }
                    confirmar('¿Eliminar ' + nombres.length + ' usuario(s)? Se borran sus cuentas, carritos y tokens de API. No se puede deshacer.', nombres, function () { f.submit(); });
                } else {
                    confirmar(f.getAttribute('data-confirmar'), [], function () { f.submit(); });
                }
            });

            actualizar();
        })();
    </script>

</x-layouts.dashboard>
