/*
 * Carpeta de descarga de las cotizaciones (solo en el navegador de escritorio que lo permite: Chrome / Edge).
 *
 * Una página web no puede cambiar la carpeta de descargas del navegador, pero sí pedir al usuario que elija una carpeta y
 * escribir ahí los archivos (File System Access API). La carpeta elegida se guarda en este navegador (IndexedDB), así que
 * cada equipo tiene la suya. En teléfonos, Firefox y Safari no existe esa función: ahí la cotización se descarga como siempre,
 * en la carpeta de descargas del navegador.
 *
 * Con carpeta elegida, los botones "Guardar y descargar PDF" del carrito y "Descargar PDF" del historial piden el PDF con
 * fetch y lo escriben en la carpeta. Si algo falla (permiso negado, carpeta borrada) se descarga normal.
 */
(function (global) {
    'use strict';

    var BASE = 'portal-tramec', ALMACEN = 'ajustes', CLAVE = 'carpeta-cotizaciones', MARCA = 'carpeta-cotizaciones-activa';
    var soportado = !!(global.showDirectoryPicker && global.indexedDB && global.isSecureContext);

    function abrirDb() {
        return new Promise(function (ok, mal) {
            var r = global.indexedDB.open(BASE, 1);
            r.onupgradeneeded = function () { r.result.createObjectStore(ALMACEN); };
            r.onsuccess = function () { ok(r.result); };
            r.onerror = function () { mal(r.error); };
        });
    }

    function operacion(modo, fn) {
        return abrirDb().then(function (db) {
            return new Promise(function (ok, mal) {
                var req = fn(db.transaction(ALMACEN, modo).objectStore(ALMACEN));
                req.onsuccess = function () { ok(req.result); };
                req.onerror = function () { mal(req.error); };
            });
        });
    }

    function leer() { return operacion('readonly', function (s) { return s.get(CLAVE); }).then(function (h) { return h || null; }); }

    function guardar(handle) {
        return operacion('readwrite', function (s) { return s.put(handle, CLAVE); }).then(function () { try { global.localStorage.setItem(MARCA, '1'); } catch (e) {} });
    }

    function quitar() {
        return operacion('readwrite', function (s) { return s.delete(CLAVE); }).then(function () { try { global.localStorage.removeItem(MARCA); } catch (e) {} });
    }

    /** Chrome pide confirmar el acceso a la carpeta una vez por sesión: debe pedirse dentro de un clic del usuario. */
    function permiso(handle) {
        var op = { mode: 'readwrite' };
        return handle.queryPermission(op).then(function (p) {
            return p === 'granted' ? true : handle.requestPermission(op).then(function (r) { return r === 'granted'; });
        });
    }

    /** filename="Cotizacion AM1213 RIKPAK.pdf" del encabezado Content-Disposition. */
    function nombreDe(cabecera) {
        var m = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(cabecera || '');
        return m ? decodeURIComponent(m[1]).replace(/[\\/:*?"<>|]+/g, '_') : 'Cotizacion.pdf';
    }

    /** Si ya hay un archivo con ese nombre se agrega " (2)", " (3)"… (como hace el navegador) en vez de sobrescribirlo. */
    function nombreLibre(carpeta, nombre) {
        var punto = nombre.lastIndexOf('.'), base = punto > 0 ? nombre.slice(0, punto) : nombre, ext = punto > 0 ? nombre.slice(punto) : '';
        function probar(n, i) {
            var candidato = i === 1 ? nombre : base + ' (' + i + ')' + ext;
            return carpeta.getFileHandle(candidato).then(
                function () { return n > 200 ? candidato : probar(n + 1, i + 1); }, // ya existe: se prueba el siguiente
                function () { return candidato; }                                      // no existe: libre
            );
        }
        return probar(1, 1);
    }

    function escribir(carpeta, nombre, blob) {
        return nombreLibre(carpeta, nombre).then(function (libre) {
            return carpeta.getFileHandle(libre, { create: true }).then(function (archivo) {
                return archivo.createWritable().then(function (w) { return w.write(blob).then(function () { return w.close(); }); });
            }).then(function () { return libre; });
        });
    }

    function descargarNormal(blob, nombre) {
        var a = global.document.createElement('a');
        a.href = global.URL.createObjectURL(blob);
        a.download = nombre;
        global.document.body.appendChild(a);
        a.click();
        a.remove();
    }

    /**
     * Pide el PDF y lo guarda en la carpeta elegida. Devuelve una promesa con:
     *   false  -> no se usó la carpeta (no hay una elegida, no se dio permiso o la respuesta no era un PDF): hay que descargar normal.
     *   string -> nombre del archivo ya entregado (en la carpeta o, si no se pudo escribir, como descarga normal).
     */
    function intentar(pedirPdf) {
        if (!soportado || !global.localStorage || global.localStorage.getItem(MARCA) !== '1') { return Promise.resolve(false); }

        return leer().then(function (carpeta) {
            if (!carpeta) { return false; }

            return permiso(carpeta).then(function (dado) {
                if (!dado) { return false; }

                return pedirPdf().then(function (resp) {
                    if (!resp.ok || !/application\/pdf/i.test(resp.headers.get('Content-Type') || '')) { return false; }
                    var nombre = nombreDe(resp.headers.get('Content-Disposition'));

                    return resp.blob().then(function (blob) {
                        return escribir(carpeta, nombre, blob).catch(function () { descargarNormal(blob, nombre); return nombre; });
                    });
                });
            });
        }).catch(function () { return false; });
    }

    global.CarpetaDescargas = { soportado: soportado, leer: leer, guardar: guardar, quitar: quitar, permiso: permiso, intentar: intentar, nombreDe: nombreDe, nombreLibre: nombreLibre, escribir: escribir };

    if (!global.document) { return; }

    // ---- Carrito: los botones "Guardar y descargar PDF" -------------------------------------------------------------
    var omitir = false;

    global.document.addEventListener('submit', function (e) {
        var b = e.submitter, f = e.target;
        if (omitir || !b || !/\/cotizador\/pdf\//.test(b.getAttribute('formaction') || '') || !soportado || global.localStorage.getItem(MARCA) !== '1') { return; }

        e.preventDefault();
        e.stopImmediatePropagation(); // el guardado automático y la redirección de cotizador.js esperan a saber cómo terminó

        intentar(function () {
            return global.fetch(b.getAttribute('formaction'), { method: 'POST', body: new FormData(f), credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        }).then(function (nombre) {
            if (nombre === false) { // sin carpeta: el envío normal de siempre
                omitir = true;
                f.requestSubmit(b);
                omitir = false;
                return;
            }
            // Igual que sin carpeta: con una sola moneda el carrito queda vacío y se regresa a Existencias; con varias se recarga.
            var vacio = parseInt(f.getAttribute('data-grupos'), 10) <= 1;
            global.location.href = vacio ? f.getAttribute('data-si-vacio') : global.location.pathname;
        });
    }, true);

    // ---- Historial: los enlaces "Descargar PDF" ---------------------------------------------------------------------
    global.document.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a[data-descarga-pdf]') : null;
        if (!a || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || !soportado || global.localStorage.getItem(MARCA) !== '1') { return; }

        e.preventDefault();
        var original = a.textContent;
        a.textContent = 'Guardando…';

        intentar(function () { return global.fetch(a.href, { credentials: 'same-origin' }); }).then(function (nombre) {
            a.textContent = nombre === false ? original : '¡Guardada!';
            if (nombre === false) { global.location.href = a.href; return; }
            setTimeout(function () { a.textContent = original; }, 2500);
        });
    }, true);
})(typeof window !== 'undefined' ? window : globalThis);

// Aviso en el carrito: a qué carpeta se van a guardar los PDF (si hay una elegida en este navegador).
(function (global) {
    if (!global.document || !global.CarpetaDescargas || !global.CarpetaDescargas.soportado) { return; }
    global.document.addEventListener('DOMContentLoaded', function () {
        var aviso = global.document.getElementById('carpeta-aviso');
        if (!aviso || global.localStorage.getItem('carpeta-cotizaciones-activa') !== '1') { return; }
        global.CarpetaDescargas.leer().then(function (c) {
            if (c) { aviso.textContent = 'Los PDF se guardan en la carpeta «' + c.name + '» (se cambia en Mi perfil).'; aviso.hidden = false; }
        }).catch(function () {});
    });
})(typeof window !== 'undefined' ? window : globalThis);
