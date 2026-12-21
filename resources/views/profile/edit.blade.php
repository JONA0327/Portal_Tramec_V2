{{-- Perfil del usuario con el mismo diseño del panel (antes usaba el layout de Breeze/Tailwind y se salía del diseño). --}}
<x-layouts.dashboard>

    <div class="container-fluid">
        <div class="row">
            <div class="col-12 col-xl-6">
                <div class="card">
                    <div class="card-header">Mi perfil</div>
                    <div class="card-body">
                        @if(session('status') === 'profile-updated')
                            <div class="alert alert-success">Datos guardados.</div>
                        @endif

                        @if($errors->hasAny(['first_name', 'last_name', 'email']))
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach($errors->only(['first_name', 'last_name', 'email']) as $messages)
                                        @foreach((array) $messages as $m)<li>{{ $m }}</li>@endforeach
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('profile.update') }}">
                            @csrf
                            @method('PATCH')

                            <div class="mb-3">
                                <label class="form-label" for="first_name">Nombre</label>
                                <input type="text" id="first_name" name="first_name" value="{{ old('first_name', $user->first_name) }}" class="form-control" maxlength="255" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="last_name">Apellido</label>
                                <input type="text" id="last_name" name="last_name" value="{{ old('last_name', $user->last_name) }}" class="form-control" maxlength="255" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="email">Correo</label>
                                @if($user->isAdmin())
                                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" maxlength="255" required autocomplete="username">
                                @else
                                    <input type="email" id="email" value="{{ $user->email }}" class="form-control" disabled>
                                    <div class="form-text">El correo está bloqueado. Si necesitas cambiarlo, pídeselo a un administrador.</div>
                                @endif
                            </div>

                            <button type="submit" class="btn btn-primary">Guardar</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-6">
                <div class="card">
                    <div class="card-header">Cambiar contraseña</div>
                    <div class="card-body">
                        @if(session('status') === 'password-updated')
                            <div class="alert alert-success">Contraseña actualizada.</div>
                        @endif

                        @if($errors->updatePassword->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">@foreach($errors->updatePassword->all() as $m)<li>{{ $m }}</li>@endforeach</ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('password.update') }}">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label class="form-label" for="current_password">Contraseña actual</label>
                                <input type="password" id="current_password" name="current_password" class="form-control" autocomplete="current-password" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="password">Contraseña nueva</label>
                                <input type="password" id="password" name="password" class="form-control" autocomplete="new-password" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label" for="password_confirmation">Confirmar contraseña nueva</label>
                                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                            </div>

                            <button type="submit" class="btn btn-primary">Cambiar contraseña</button>
                        </form>
                    </div>
                </div>
            </div>

            @if($user->puedeCotizar())
            <div class="col-12 col-xl-6 mt-4">
                <div class="card">
                    <div class="card-header">Carpeta de descarga de cotizaciones</div>
                    <div class="card-body">
                        <p id="carpeta-sin-soporte" class="text-muted" hidden>
                            Este navegador o dispositivo no permite elegir una carpeta (teléfonos, Firefox y Safari). Las cotizaciones se descargan en la carpeta
                            de descargas del navegador; ahí mismo se cambia en los ajustes del navegador. Para elegir una carpeta usa Chrome o Edge en una computadora.
                        </p>
                        <div id="carpeta-control" hidden>
                            <p class="mb-3">Carpeta actual: <strong id="carpeta-nombre">ninguna (descarga normal del navegador)</strong></p>
                            <div class="d-flex flex-wrap mb-2" style="gap: 8px;">
                                <button type="button" class="btn btn-primary" id="carpeta-elegir">Elegir carpeta</button>
                                <button type="button" class="btn btn-limpiar" id="carpeta-quitar" hidden>Quitar</button>
                            </div>
                            <div id="carpeta-mensaje" class="small" role="status"></div>
                            <p class="form-text mb-0">
                                Se guarda solo en este equipo y navegador (cada computadora tiene la suya). Al descargar por primera vez en cada sesión,
                                el navegador pide permiso para escribir en esa carpeta; si no lo das, el PDF se descarga normal.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>

    @if($user->puedeCotizar())
    <script src="{{ asset('dash-assets/js/carpeta-descargas.js').'?v='.filemtime(public_path('dash-assets/js/carpeta-descargas.js')) }}" defer></script>
    <script>
        window.addEventListener('DOMContentLoaded', function () {
            var C = window.CarpetaDescargas;
            if (!C || !C.soportado) { document.getElementById('carpeta-sin-soporte').hidden = false; return; }
            document.getElementById('carpeta-control').hidden = false;
            var nombre = document.getElementById('carpeta-nombre'), quitar = document.getElementById('carpeta-quitar'), msg = document.getElementById('carpeta-mensaje');

            function mostrar(c) {
                nombre.textContent = c ? c.name : 'ninguna (descarga normal del navegador)';
                quitar.hidden = !c;
            }
            C.leer().then(mostrar).catch(function () { mostrar(null); });

            document.getElementById('carpeta-elegir').addEventListener('click', function () {
                window.showDirectoryPicker({ id: 'cotizaciones-tramec', mode: 'readwrite', startIn: 'documents' }).then(function (c) {
                    return C.guardar(c).then(function () { mostrar(c); msg.className = 'small text-success'; msg.textContent = 'Listo: las cotizaciones se guardarán en «' + c.name + '».'; });
                }).catch(function (e) {
                    if (e && e.name !== 'AbortError') { msg.className = 'small text-danger'; msg.textContent = 'No se pudo usar esa carpeta (el navegador no permite carpetas del sistema como Documentos o Descargas completas). Elige o crea una subcarpeta.'; }
                });
            });
            quitar.addEventListener('click', function () {
                C.quitar().then(function () { mostrar(null); msg.className = 'small text-muted'; msg.textContent = 'Listo: se vuelve a la descarga normal del navegador.'; });
            });
        });
    </script>
    @endif

</x-layouts.dashboard>
