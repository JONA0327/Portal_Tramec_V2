    {{-- Copiar Código/Nombre/Precio al portapapeles, portado tal cual de
         portal-tramec/public/dash-assets/{js/copy-price.js,css/copy-price.css}. --}}
    <style>
        .copy-price-cell { cursor: pointer; position: relative; }
        .copy-price-cell:hover { background-color: #eaf4ff; }
        .copy-price-btn {
            display: inline-block; margin-left: 8px; padding: 0;
            width: 20px; height: 20px; line-height: 20px;
            border: none; border-radius: 4px; background-color: transparent;
            color: #2196f3; font-size: 12px; cursor: pointer;
        }
        .precio-ajustado { box-shadow: inset 3px 0 0 #0dcaf0; }
        .copy-code-btn { margin-left: 4px; padding: 0; width: 20px; height: 20px; line-height: 20px; border: none; border-radius: 4px; background: transparent; color: #2196f3; font-size: 12px; cursor: pointer; }
        .copy-code-btn:hover { background-color: #d6ebff; color: #0d6efd; }
        .copy-price-cell:hover .copy-price-btn { background-color: #d6ebff; }
        .copy-price-btn:hover { color: #0d6efd; }
        .copy-price-toast {
            position: absolute; background-color: #2f9e44; color: #fff;
            padding: 4px 10px; border-radius: 4px; font-size: 12px;
            white-space: nowrap; pointer-events: none; z-index: 9999;
            opacity: 0; transform: translateY(-4px);
            transition: opacity 0.2s ease, transform 0.2s ease;
        }
        .copy-price-toast.show { opacity: 1; transform: translateY(-8px); }
    </style>
    <script>
        {{-- jQuery se carga más abajo en el layout (después de $slot), por eso se
             espera a DOMContentLoaded en vez de llamar $(...) directo acá arriba. --}}
        document.addEventListener('DOMContentLoaded', function () {
        // Copiar solo el código (modelo) de la fila, sin descripción ni precio.
        $(document).on('click', '.copy-code-btn', function (e) {
            e.stopPropagation();
            var boton = this, texto = boton.getAttribute('data-copiar') || '';
            function listo() {
                var $b = $(boton), o = $b.offset(), $t = $('<div class="copy-price-toast">¡Código copiado!</div>').appendTo('body');
                $t.css({ top: o.top - $t.outerHeight() - 6, left: o.left + ($b.outerWidth() / 2) - ($t.outerWidth() / 2) });
                setTimeout(function () { $t.addClass('show'); }, 10);
                setTimeout(function () { $t.removeClass('show'); setTimeout(function () { $t.remove(); }, 200); }, 1200);
            }
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(texto).then(listo);
            } else {
                var $tmp = $('<textarea>').val(texto).css({ position: 'fixed', opacity: 0 }).appendTo('body');
                $tmp.select(); document.execCommand('copy'); $tmp.remove(); listo();
            }
        });
        $(document).on('click', '.copy-price-cell', function () {
            var $cell = $(this);
            // Con precio temporal (en verde) se copia ese precio; si no, el que se ve en la celda.
            var $verde = $cell.find('.precio-temporal');
            var precioTexto = ($verde.length ? $verde.first() : $cell.clone().find('.copy-price-btn').remove().end()).text().trim().replace(/\s+/g, ' ');
            var text = $cell.data('modelo') + '\n' + $cell.data('descripcion') + '\n' + '$' + precioTexto + ' + IVA' + ($cell.data('existencia') ? '\n' + $cell.data('existencia') : '');

            function mostrarCopiado() {
                var offset = $cell.offset();
                var $toast = $('<div class="copy-price-toast">¡Copiado!</div>').appendTo('body');
                $toast.css({
                    top: offset.top - $toast.outerHeight() - 6,
                    left: offset.left + ($cell.outerWidth() / 2) - ($toast.outerWidth() / 2),
                });
                setTimeout(function () { $toast.addClass('show'); }, 10);
                setTimeout(function () {
                    $toast.removeClass('show');
                    setTimeout(function () { $toast.remove(); }, 200);
                }, 1200);
            }

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(mostrarCopiado);
            } else {
                var $tmp = $('<textarea>').val(text).css({ position: 'fixed', opacity: 0 }).appendTo($('body'));
                $tmp.select();
                document.execCommand('copy');
                $tmp.remove();
                mostrarCopiado();
            }
        });
        });
    </script>
