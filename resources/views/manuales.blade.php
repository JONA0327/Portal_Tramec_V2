<x-layouts.dashboard>

    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <span>Manuales y Catálogos</span>
                        <small class="text-muted">Los archivos se descargan desde tramec.mx o desde el portal</small>
                    </div>

                    <div class="card-body">
                        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
                        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

                        @can('admin')
                        <details class="mb-4 border rounded p-3" {{ $errors->any() ? 'open' : '' }}>
                            <summary style="cursor:pointer;font-weight:600;">Subir catálogo o manual</summary>
                            <form method="POST" action="{{ route('manuales.store') }}" enctype="multipart/form-data" class="mt-3">
                                @csrf
                                <div class="row">
                                    <div class="col-12 col-md-4 mb-3"><label class="form-label" for="m-seccion">Sección (marca)</label>
                                        <input list="l-secciones" id="m-seccion" name="seccion" class="form-control" value="{{ old('seccion') }}" required maxlength="120"></div>
                                    <div class="col-12 col-md-4 mb-3"><label class="form-label" for="m-grupo">Grupo (línea de producto)</label>
                                        <input list="l-grupos" id="m-grupo" name="grupo" class="form-control" value="{{ old('grupo') }}" required maxlength="120"></div>
                                    <div class="col-12 col-md-4 mb-3"><label class="form-label" for="m-titulo">Título</label>
                                        <input id="m-titulo" name="titulo" class="form-control" value="{{ old('titulo') }}" required maxlength="160"></div>
                                </div>
                                <datalist id="l-secciones">@foreach($seccionesNombres as $n)<option value="{{ $n }}">@endforeach</datalist>
                                <datalist id="l-grupos">@foreach($gruposNombres as $n)<option value="{{ $n }}">@endforeach</datalist>
                                <div class="mb-3"><input type="file" name="archivo" class="form-control" required accept="application/pdf,.pdf"></div>
                                <button type="submit" class="btn btn-primary">Subir</button>
                                <small class="text-muted ms-2">Solo PDF, máximo 100 MB. Elige una sección o grupo existente, o escribe uno nuevo.</small>
                            </form>
                        </details>
                        @endcan

                        <input type="search" id="manuales-filtro" class="form-control mb-4" style="max-width: 360px;" placeholder="Buscar manual o catálogo…" autocomplete="off">

                        @php
                            $todas = $secciones;
                            foreach ($propios as $s) { $todas[$s->seccion][$s->grupo][] = $s; }
                        @endphp
                        @foreach($todas as $seccion => $grupos)
                            <h5 class="mb-3">{{ $seccion }}</h5>
                            <div class="row mb-2">
                                @foreach($grupos as $grupo => $archivos)
                                    <div class="col-12 col-md-6 col-xl-4 mb-4 manual-grupo">
                                        <div class="border rounded h-100 p-3">
                                            <h6 class="mb-3">{{ $grupo }}</h6>
                                            <ul class="list-unstyled mb-0">
                                                @foreach($archivos as $a)
                                                    @php
                                                        $nuevo = $a instanceof \App\Models\ManualSubido;
                                                        $titulo = $nuevo ? $a->titulo : $a[0];
                                                        $slug = $nuevo ? $a->slug : $a[2];
                                                        $rec = $nuevo ? $a : $porSlug->get($slug);   // PDF subido desde el portal (nuevo o que reemplaza uno de la lista)
                                                        $href = $rec ? route('manuales.archivo', $slug) : $base_url.$slug;
                                                        $info = 'PDF · '.($rec ? $rec->tamanoLegible() : $a[1]);
                                                    @endphp
                                                    <li class="mb-2 manual-item d-flex align-items-center" data-t="{{ mb_strtolower($seccion.' '.$grupo.' '.$titulo) }}">
                                                        <a href="{{ $href }}" @unless($rec) target="_blank" rel="noopener" @endunless class="d-flex justify-content-between text-decoration-none flex-grow-1">
                                                            <span>{{ $titulo }}</span>
                                                            <small class="text-muted text-nowrap ms-3">{{ $info }}</small>
                                                        </a>
                                                        @can('admin')
                                                            <form method="POST" action="{{ route('manuales.reemplazar', $slug) }}" enctype="multipart/form-data" class="ms-2 mb-0">@csrf
                                                                <label class="mb-0 text-primary" style="cursor:pointer;" title="Subir un PDF nuevo (la ruta de descarga no cambia)">
                                                                    <i class="fas fa-upload"></i><input type="file" name="archivo" accept="application/pdf,.pdf" hidden onchange="if (confirm('¿Reemplazar «{{ addslashes($titulo) }}» por este PDF?')) { this.form.submit(); } else { this.value = ''; }">
                                                                </label>
                                                            </form>
                                                            @if($rec)
                                                                <form method="POST" action="{{ route('manuales.destroy', $rec) }}" class="ms-2 mb-0" onsubmit="return confirm('{{ $nuevo ? '¿Eliminar este archivo del portal?' : '¿Quitar el PDF subido y volver al original de tramec.mx?' }}');">@csrf @method('DELETE')
                                                                    <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="{{ $nuevo ? 'Eliminar' : 'Volver al original' }}"><i class="fas {{ $nuevo ? 'fa-trash' : 'fa-undo' }}"></i></button>
                                                                </form>
                                                            @endif
                                                        @endcan
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach

                        <p id="manuales-vacio" class="text-muted" hidden>No hay manuales que coincidan.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var input = document.getElementById('manuales-filtro'), vacio = document.getElementById('manuales-vacio');
            input.addEventListener('input', function () {
                var palabras = input.value.toLowerCase().split(/\s+/).filter(Boolean), alguno = false;
                Array.prototype.forEach.call(document.querySelectorAll('.manual-grupo'), function (g) {
                    var visibles = 0;
                    Array.prototype.forEach.call(g.querySelectorAll('.manual-item'), function (li) {
                        var ok = palabras.every(function (w) { return li.getAttribute('data-t').indexOf(w) >= 0; });
                        li.hidden = !ok;
                        if (ok) { visibles++; }
                    });
                    g.hidden = visibles === 0;
                    if (visibles) { alguno = true; }
                });
                vacio.hidden = alguno;
            });
        })();
    </script>

</x-layouts.dashboard>
