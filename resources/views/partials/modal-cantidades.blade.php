{{-- Ventana con la cantidad de un modelo en cada almacén (la abre el enlace de la columna "Cantidad total"). --}}
<dialog id="modal-cantidades" class="modal-cantidades" aria-labelledby="modal-cantidades-titulo">
    <form method="dialog">
        <div class="cant-cabecera">
            <h5 id="modal-cantidades-titulo">Existencia por almacén</h5>
            <button type="button" class="cant-cerrar" data-cant-cerrar aria-label="Cerrar">&times;</button>
        </div>
        <div class="cant-cuerpo">
            <p class="cant-modelo mb-2"><small class="text-muted">Modelo</small><br><strong data-cant-modelo></strong></p>
            <table class="table table-sm mb-0">
                <thead><tr><th>Almacén</th><th class="text-end">Cantidad</th></tr></thead>
                <tbody data-cant-filas></tbody>
                <tfoot><tr><th>Total</th><th class="text-end" data-cant-total></th></tr></tfoot>
            </table>
        </div>
        <div class="cant-pie"><button type="button" class="btn btn-limpiar" data-cant-cerrar>Cerrar</button></div>
    </form>
</dialog>

<style>
    .modal-cantidades { width: min(440px, calc(100vw - 32px)); max-height: calc(100vh - 32px); padding: 0; border: 0; border-radius: 16px; box-shadow: 0 20px 60px rgba(15, 30, 60, .28); }
    .modal-cantidades::backdrop { background: rgba(15, 30, 60, .45); }
    .modal-cantidades form { margin: 0; }
    .cant-cabecera { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-bottom: 1px solid #e8eef5; }
    .cant-cabecera h5 { margin: 0; font-weight: 600; }
    .cant-cerrar { border: 0; background: none; font-size: 26px; line-height: 1; color: #6b7a8c; cursor: pointer; }
    .cant-cuerpo { padding: 16px 20px; max-height: 60vh; overflow-y: auto; }
    .cant-pie { display: flex; justify-content: flex-end; padding: 8px 20px 16px; }
    a.cantidad-total { font-weight: 600; text-decoration: underline; cursor: pointer; }
</style>

<script>
    (function () {
        var modal = document.getElementById('modal-cantidades');
        function num(n) { return Number(n).toLocaleString('en-US', { maximumFractionDigits: 2 }); }

        // Delegado: la tabla se vuelve a dibujar con la búsqueda en vivo.
        document.addEventListener('click', function (e) {
            var enlace = e.target.closest && e.target.closest('a.cantidad-total');
            if (enlace) {
                e.preventDefault();
                var almacenes = [], total = 0, filas = modal.querySelector('[data-cant-filas]');
                try { almacenes = JSON.parse(enlace.getAttribute('data-almacenes')) || []; } catch (x) { almacenes = []; }
                filas.innerHTML = '';
                almacenes.forEach(function (a) {
                    var tr = document.createElement('tr'), n = document.createElement('td'), c = document.createElement('td');
                    n.textContent = a.nombre; c.textContent = num(a.cantidad); c.className = 'text-end';
                    tr.appendChild(n); tr.appendChild(c); filas.appendChild(tr);
                    total += Number(a.cantidad);
                });
                modal.querySelector('[data-cant-modelo]').textContent = enlace.getAttribute('data-modelo');
                modal.querySelector('[data-cant-total]').textContent = num(total);
                modal.showModal();
            } else if (e.target.closest && e.target.closest('[data-cant-cerrar]')) {
                modal.close();
            }
        });
        modal.addEventListener('click', function (e) { if (e.target === modal) { modal.close(); } }); // clic en el fondo
    })();
</script>
