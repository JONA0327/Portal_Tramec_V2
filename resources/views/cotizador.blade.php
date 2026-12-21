{{-- Cotizador: datos generales de la cotización + renglones del carrito (agregados desde Productos y Existencias). --}}
<x-layouts.dashboard>

    @php $c = $cotizacion; @endphp

    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <span>Carrito cotizador</span>
                        <span><a href="{{ route('cotizador.historial') }}" class="btn btn-sm btn-secondary">Historial de cotizaciones</a> <small class="text-muted ml-2">{{ $c->items->count() }} producto(s) en el carrito</small></span>
                    </div>

                    <div class="card-body">
                        @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
                        @if($errors->any())
                            <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
                        @endif

                        <form id="form-cot" data-url-folio="{{ route('cotizador.siguiente-folio') }}" method="POST" action="{{ route('cotizador.guardar') }}" data-grupos="{{ count($grupos) }}" data-si-vacio="{{ route('existencias') }}">
                            @csrf
                            <input type="hidden" name="cotizacion_id" value="{{ $c->id }}">
                            <input type="hidden" name="tipo_cambio" value="">

                            <div id="paso-carrito" {{ $errors->any() ? 'hidden' : '' }}>
                            <h6 class="mb-3">Productos en el carrito</h6>

                                <div class="mb-3" style="max-width: 420px;">
                                    <label class="form-label" for="precio_base">Poner todos a precio de:</label>
                                    <select id="precio_base" name="precio_base" class="form-control">
                                        @foreach($columnas as $clave => $etiqueta)
                                            <option value="{{ $clave }}" @selected(old('precio_base', $c->precio_base) === $clave)>{{ $etiqueta }}</option>
                                        @endforeach
                                    </select>
                                </div>


                                <div class="mb-3">
                                    <button type="button" class="btn btn-sm btn-secondary" data-libre-toggle>+ Añadir renglón libre</button>
                                    <div id="libre-caja" class="border rounded p-2 mt-2" hidden>
                                        <div class="row">
                                            <div class="col-12 col-sm-4 mb-2"><input type="text" name="libre_codigo" form="form-libre" class="form-control" maxlength="100" placeholder="Código" required></div>
                                            <div class="col-12 col-sm-8 mb-2"><input type="text" name="libre_descripcion" form="form-libre" class="form-control" maxlength="500" placeholder="Descripción (texto libre)"></div>
                                            <div class="col-6 col-sm-2 mb-2"><input type="text" inputmode="decimal" name="libre_cantidad" form="form-libre" class="form-control" value="1" placeholder="Cantidad" aria-label="Cantidad"></div>
                                            <div class="col-6 col-sm-2 mb-2">
                                                <select name="libre_moneda" form="form-libre" class="form-control" aria-label="Moneda"><option value="MXN">MXN</option><option value="USD">USD</option></select>
                                            </div>
                                            <div class="col-6 col-sm-2 mb-2"><input type="text" inputmode="decimal" name="libre_precio" form="form-libre" class="form-control" placeholder="Precio unitario"></div>
                                            <div class="col-6 col-sm-3 mb-2"><input type="text" name="libre_tiempo_entrega" form="form-libre" class="form-control" maxlength="100" placeholder="Tiempo de entrega"></div>
                                            <div class="col-12 col-sm-3 mb-2"><button type="submit" form="form-libre" class="btn btn-primary btn-block">Añadir al carrito</button></div>
                                        </div>
                                        <div class="form-text">Para otros productos o servicios que no están en el catálogo. La cantidad y el precio se pueden cambiar después en la lista.</div>
                                    </div>
                                </div>

                            @if($c->items->isEmpty())
                                <p class="text-muted">El carrito está vacío. Marca productos en <a href="{{ route('products') }}">Productos</a> o <a href="{{ route('existencias') }}">Existencias</a> y usa "Agregar al carrito de cotización".</p>
                            @endif

                            @if(count($grupos) > 1)
                                <div class="alert alert-info">
                                    Hay productos en <strong>{{ implode(' y ', array_keys($grupos)) }}</strong>: una cotización no mezcla monedas, así que cada moneda
                                    se descarga como un PDF aparte (el folio lleva el sufijo de la moneda).
                                </div>
                            @endif

                            @foreach($grupos as $moneda => $g)
                                <div class="mb-4 cot-grupo" data-moneda="{{ $moneda }}">
                                    <h6 class="mb-2"><span class="badge bg-dark text-white">{{ $moneda }}</span> <small class="text-muted">{{ $g['items']->count() }} producto(s)</small></h6>

                                    <div class="table-responsive">
                                        <table class="table table-bordered align-middle mb-2 cot-items">
                                            <thead>
                                                <tr>
                                                    <th>Código</th>
                                                    <th style="min-width: 240px;">Descripción</th>
                                                    <th style="width: 90px;">Cant.</th>
                                                    <th style="width: 150px;">Tiempo de entrega</th>
                                                    <th style="width: 150px;">Canal</th>
                                                    <th style="width: 130px;">Precio unitario</th>
                                                    <th class="text-end" style="width: 130px;">Importe</th>
                                                    <th style="width: 44px;"></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($g['items'] as $it)
                                                    @php $pu = $it->precioUnitario(old('precio_base', $c->precio_base)); $canalFila = old("items.{$it->id}.canal", $it->canal ?: old('precio_base', $c->precio_base)); @endphp
                                                    <tr class="cot-fila" data-moneda="{{ $moneda }}" data-precios='@json($it->precios ?? [])' data-manual="{{ $it->precio_manual !== null ? 1 : 0 }}">
                                                        <td class="text-nowrap" data-label="Código"><strong>{{ $it->codigo }}</strong></td>
                                                        <td data-label="Descripción"><input type="text" name="items[{{ $it->id }}][descripcion]" value="{{ old("items.{$it->id}.descripcion", $it->descripcion) }}" class="form-control" maxlength="500"></td>
                                                        <td data-label="Cantidad"><input type="text" inputmode="decimal" name="items[{{ $it->id }}][cantidad]" value="{{ old("items.{$it->id}.cantidad", rtrim(rtrim(number_format($it->cantidad, 2, '.', ''), '0'), '.')) }}" class="form-control cot-cant" required></td>
                                                        <td data-label="Tiempo de entrega"><input type="text" name="items[{{ $it->id }}][tiempo_entrega]" value="{{ old("items.{$it->id}.tiempo_entrega", $it->tiempo_entrega) }}" class="form-control" maxlength="100"></td>
                                                        <td data-label="Canal">
                                                            @if(empty($it->precios))<span class="text-muted small">Renglón libre</span>@endif
                                                            <select name="items[{{ $it->id }}][canal]" class="form-control cot-canal" aria-label="Canal de {{ $it->codigo }}" @if(empty($it->precios)) hidden @endif>
                                                                @foreach($columnas as $clave => $etiqueta)
                                                                    <option value="{{ $clave }}" @selected($canalFila === $clave)>{{ $etiqueta }}</option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                        <td data-label="Precio unitario">
                                                            <input type="text" inputmode="decimal" name="items[{{ $it->id }}][precio]" value="{{ old("items.{$it->id}.precio", number_format($pu, 2, '.', '')) }}" class="form-control cot-precio {{ $pu <= 0 ? 'is-invalid' : '' }}">
                                                            @if($pu <= 0)<small class="text-danger sin-precio">Sin precio</small>@endif
                                                        </td>
                                                        <td class="text-end text-nowrap cot-importe" data-label="Importe">{{ number_format($it->importe(old('precio_base', $c->precio_base)), 2) }}</td>
                                                        <td>
                                                            <button type="submit" name="_method" value="DELETE" formaction="{{ route('cotizador.quitar', $it) }}" formnovalidate
                                                                class="btn btn-sm btn-limpiar" title="Quitar del carrito" aria-label="Quitar {{ $it->codigo }}">×</button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="d-flex flex-wrap justify-content-end align-items-start" style="gap: 12px;">
                                        <table class="table table-sm table-bordered mb-0 cot-totales" style="width: auto; min-width: 260px;">
                                            <tr><td>Subtotal</td><td class="text-end cot-sub">{{ number_format($g['subtotal'], 2) }}</td></tr>
                                            <tr><td>Descuento</td><td class="text-end cot-desc">{{ number_format($g['descuento'], 2) }}</td></tr>
                                            <tr><td>IVA</td><td class="text-end cot-iva">{{ number_format($g['iva'], 2) }}</td></tr>
                                            <tr><td><strong>Total {{ $moneda }}</strong></td><td class="text-end"><strong class="cot-total">{{ number_format($g['total'], 2) }}</strong></td></tr>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                            </div>

                            <div id="paso-datos" {{ $errors->any() ? '' : 'hidden' }}>
                                <button type="button" class="btn btn-sm btn-limpiar mb-3" data-paso="carrito">← Volver al carrito</button>
                            <h6 class="mb-3">Datos de la cotización</h6>
                            <div class="row">
                                <div class="col-12 col-sm-6 col-lg-3 mb-3">
                                    <label class="form-label" for="fecha">Fecha</label>
                                    <input type="date" id="fecha" name="fecha" class="form-control" value="{{ old('fecha', $c->fecha?->format('Y-m-d')) }}" required>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-3 mb-3">
                                    <div class="row">
                                        <div class="col-5">
                                            <label class="form-label" for="serie">Serie</label>
                                            <input type="text" id="serie" name="serie" class="form-control text-uppercase" value="{{ old('serie', $c->serie) }}" maxlength="10" placeholder="Ej.: JL" autocomplete="off">
                                        </div>
                                        <div class="col-7">
                                            <label class="form-label" for="folio_numero">Folio</label>
                                            <input type="number" id="folio_numero" name="folio_numero" class="form-control" min="0" step="1" value="{{ old('folio_numero', $c->folio_numero ?? \App\Models\Cotizacion::siguienteFolio($c->serie)) }}">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-3 mb-3">
                                    <label class="form-label" for="vigencia">Vigencia</label>
                                    <input type="text" id="vigencia" name="vigencia" class="form-control" value="{{ old('vigencia', $c->vigencia) }}" maxlength="60" placeholder="Ej.: 30 Días.">
                                </div>
                                <div class="col-12 col-sm-6 col-lg-3 mb-3">
                                    <label class="form-label" for="condiciones_pago">Condiciones de pago</label>
                                    @php $cp = old('condiciones_pago', $c->condiciones_pago); @endphp
                                    <select id="condiciones_lista" class="form-control mb-1" aria-label="Elegir condición de pago">
                                        <option value="">Otra (escribirla)</option>
                                        @foreach(\App\Models\Cotizacion::CONDICIONES_PAGO as $op)
                                            <option value="{{ $op }}" @selected(rtrim((string) $cp, '. ') === $op)>{{ $op }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" id="condiciones_pago" name="condiciones_pago" class="form-control" value="{{ $cp }}" maxlength="191" aria-label="Condiciones de pago (se puede modificar)">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-12 col-sm-6 col-lg-3 mb-3">
                                    <label class="form-label" for="cliente_empresa">Cliente (empresa)</label>
                                    <input type="text" id="cliente_empresa" name="cliente_empresa" class="form-control" value="{{ old('cliente_empresa', $c->cliente_empresa) }}" maxlength="191">
                                </div>
                                <div class="col-12 col-sm-6 col-lg-3 mb-3">
                                    <label class="form-label" for="cliente_atencion">Atención</label>
                                    <input type="text" id="cliente_atencion" name="cliente_atencion" class="form-control" value="{{ old('cliente_atencion', $c->cliente_atencion) }}" maxlength="191" placeholder="A quien corresponda.">
                                </div>
                                <div class="col-12 col-sm-6 col-lg-3 mb-3">
                                    <label class="form-label" for="cliente_telefono">Teléfono</label>
                                    <input type="text" id="cliente_telefono" name="cliente_telefono" class="form-control" value="{{ old('cliente_telefono', $c->cliente_telefono) }}" maxlength="60">
                                </div>
                                <div class="col-12 col-sm-6 col-lg-3 mb-3">
                                    <label class="form-label" for="cliente_email">Correo del cliente</label>
                                    <input type="email" id="cliente_email" name="cliente_email" class="form-control" value="{{ old('cliente_email', $c->cliente_email) }}" maxlength="191">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-12 col-lg-4 mb-3">
                                    <label class="form-label" for="emisor">Emisor de la cotización</label>
                                    <input type="text" id="emisor" name="emisor" class="form-control" value="{{ old('emisor', $c->emisor) }}" maxlength="191">
                                </div>
                                <div class="col-12 col-sm-6 col-lg-4 mb-3">
                                    <label class="form-label" for="emisor_telefono">Teléfono / Cel del emisor</label>
                                    <input type="text" id="emisor_telefono" name="emisor_telefono" class="form-control" value="{{ old('emisor_telefono', $c->emisor_telefono) }}" maxlength="60">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-12 col-sm-6 col-lg-3 mb-3">
                                    <label class="form-label" for="descuento_pct">Descuento %</label>
                                    <input type="number" id="descuento_pct" name="descuento_pct" class="form-control" step="0.01" min="0" max="100" value="{{ old('descuento_pct', rtrim(rtrim(number_format($c->descuento_pct, 2, '.', ''), '0'), '.') ?: 0) }}">
                                </div>
                                <div class="col-12 col-sm-6 col-lg-3 mb-3">
                                    <label class="form-label" for="iva_pct">IVA</label>
                                    @php $ivaActual = (float) old('iva_pct', $c->iva_pct); @endphp
                                    <select id="iva_pct" name="iva_pct" class="form-control">
                                        <option value="16" @selected($ivaActual === 16.0)>16 %</option>
                                        <option value="0" @selected($ivaActual === 0.0)>0 %</option>
                                        @if(! in_array($ivaActual, [16.0, 0.0], true))<option value="{{ $ivaActual }}" selected>{{ $ivaActual }} %</option>@endif
                                    </select>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label" for="terminos">Términos y condiciones</label>
                                <textarea id="terminos" name="terminos" class="form-control" rows="5" maxlength="3000" style="height: auto;">{{ old('terminos', $c->terminos) }}</textarea>
                            </div>

                                <div class="mb-3">
                                    <label class="mb-1" style="display: flex; align-items: center; gap: 8px; cursor: pointer; user-select: none;">
                                        <input type="checkbox" name="guardar_historial" value="1" checked style="flex: none; width: 16px; height: 16px; min-width: 16px; padding: 0; margin: 0;">
                                        <span>Guardar esta cotización en el historial</span>
                                    </label>
                                    <div class="form-text mt-0">Si no la marcas, solo se descarga el PDF. En ambos casos el carrito se vacía al descargar.</div>
                                </div>
                                <div class="d-flex flex-wrap mb-3" style="gap: 8px;">
                                    @foreach($grupos as $moneda => $g)
                                        <button type="submit" formaction="{{ route('cotizador.pdf', $moneda) }}" class="btn btn-primary">Guardar y descargar PDF ({{ $moneda }})</button>
                                    @endforeach
                                </div>
                                <div class="form-text mb-3" id="carpeta-aviso" hidden></div>
                            </div>

                            @if($c->items->isNotEmpty())
                            <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                <button type="button" class="btn btn-primary" data-paso="datos" {{ $errors->any() ? 'hidden' : '' }}>Generar cotización →</button>
                                @if(array_keys($grupos) === ['USD'])
                                    <button type="submit" formaction="{{ route('cotizador.convertir-mxn') }}" class="btn btn-secondary" data-mxn-carrito>Convertir a MXN</button>
                                @endif
                                <button type="submit" form="form-vaciar" class="btn btn-limpiar">Vaciar carrito / cotización nueva</button>
                            </div>
                            @endif
                        </form>

                        <form id="form-libre" method="POST" action="{{ route('cotizador.libre') }}">@csrf</form>

                        @if($c->items->isNotEmpty())
                            <form id="form-vaciar" method="POST" action="{{ route('cotizador.vaciar') }}"
                                onsubmit="return confirm('¿Vaciar el carrito y empezar una cotización nueva? Se pierden los productos y los datos capturados.')">
                                @csrf
                                @method('DELETE')
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Teléfono: cada producto del carrito es una tarjeta con su etiqueta y el campo a todo el ancho. */
        @media (max-width: 767px) {
            .cot-items thead { display: none; }
            .cot-items, .cot-items tbody, .cot-items tr, .cot-items td { display: block; width: 100%; }
            .cot-items tr { border: 1px solid #dfe6ee; border-radius: 10px; margin-bottom: 12px; padding: 4px 10px; background: #fff; position: relative; }
            .cot-items td { border: 0; padding: 6px 0; display: flex; align-items: center; justify-content: space-between; gap: 12px; text-align: left; }
            .cot-items td[data-label]::before { content: attr(data-label); flex: 0 0 38%; font-size: 12px; color: #6b7a8c; }
            .cot-items td .form-control { flex: 1 1 auto; width: 100%; min-width: 0; }
            .cot-items td:last-child { position: absolute; top: 4px; right: 8px; width: auto; padding: 0; }
            .cot-items td:first-child { padding-right: 44px; font-size: 15px; }
            .cot-items td.cot-importe { font-weight: 600; }
            .cot-totales { width: 100% !important; min-width: 0 !important; }
        }
    </style>

    @include('partials.modal-mxn')
    <script src="{{ asset('dash-assets/js/convertir-mxn.js').'?v='.filemtime(public_path('dash-assets/js/convertir-mxn.js')) }}" defer></script>
    <script src="{{ asset('dash-assets/js/carpeta-descargas.js').'?v='.filemtime(public_path('dash-assets/js/carpeta-descargas.js')) }}" defer></script>
    <script src="{{ asset('dash-assets/js/cotizador.js').'?v='.filemtime(public_path('dash-assets/js/cotizador.js')) }}" defer></script>

</x-layouts.dashboard>
