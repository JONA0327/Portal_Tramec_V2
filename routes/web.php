<?php

use App\Http\Controllers\BajasController;
use App\Http\Controllers\CotizadorController;
use App\Http\Controllers\ExistenciasController;
use App\Http\Controllers\ManualesController;
use App\Http\Controllers\PriceRulesController;
use App\Http\Controllers\ProductsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StockWebhookController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\WarehousesController;
use Illuminate\Support\Facades\Route;

// La raíz del sitio siempre manda al login (no hay landing pública en este portal).
Route::get('/', function () {
    return redirect()->route('login');
});

// Direcciones del portal anterior (v1): quien las tiene en favoritos llega a la pantalla equivalente.
Route::redirect('/admin', '/dashboard');
Route::redirect('/admin/stocks', '/existencias');
Route::redirect('/admin/products', '/productos');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Descuentos y aumentos de precio (solo al mostrar, ver PriceAdjuster). Solo
// ADMINISTRADOR (users.level 0), igual que la administración de usuarios en v1.
Route::middleware(['auth', 'verified', 'can:admin'])->prefix('precios')->name('price-rules.')->group(function () {
    Route::get('/', [PriceRulesController::class, 'index'])->name('index');
    Route::get('/nueva', [PriceRulesController::class, 'create'])->name('create');
    Route::get('/vista-previa', [PriceRulesController::class, 'preview'])->name('preview');
    Route::post('/', [PriceRulesController::class, 'store'])->name('store');
    Route::get('/{priceRule}/editar', [PriceRulesController::class, 'edit'])->name('edit');
    Route::put('/{priceRule}', [PriceRulesController::class, 'update'])->name('update');
    Route::patch('/{priceRule}/activar', [PriceRulesController::class, 'toggle'])->name('toggle');
    Route::patch('/{priceRule}/mover/{direccion}', [PriceRulesController::class, 'mover'])->whereIn('direccion', ['subir', 'bajar'])->name('mover');
    Route::delete('/{priceRule}', [PriceRulesController::class, 'destroy'])->name('destroy');
});

// Carrito de cotización y Cotizador: administrador y equipo Tramec (ver User::puedeCotizar()).
Route::middleware(['auth', 'verified', 'can:cotizar'])->prefix('cotizador')->name('cotizador')->group(function () {
    Route::get('/', [CotizadorController::class, 'index']);
    Route::post('/agregar', [CotizadorController::class, 'agregar'])->name('.agregar');
    Route::post('/guardar', [CotizadorController::class, 'guardar'])->name('.guardar');
    Route::post('/convertir-mxn', [CotizadorController::class, 'convertirMxn'])->name('.convertir-mxn');
    Route::post('/historial/{registro}/mxn', [CotizadorController::class, 'historialMxn'])->name('.historial.mxn');
    Route::post('/pdf/{moneda}', [CotizadorController::class, 'pdf'])->name('.pdf');
    Route::get('/historial', [CotizadorController::class, 'historial'])->name('.historial');
    Route::post('/historial/{registro}/editar', [CotizadorController::class, 'historialEditar'])->name('.historial.editar');
    Route::get('/siguiente-folio', [CotizadorController::class, 'siguienteFolio'])->name('.siguiente-folio');
    Route::post('/libre', [CotizadorController::class, 'libre'])->name('.libre');
    Route::get('/historial/{registro}/pdf', [CotizadorController::class, 'historialPdf'])->name('.historial.pdf');
    Route::delete('/historial/{registro}', [CotizadorController::class, 'historialEliminar'])->name('.historial.eliminar');
    Route::delete('/items/{item}', [CotizadorController::class, 'quitar'])->name('.quitar');
    Route::delete('/', [CotizadorController::class, 'vaciar'])->name('.vaciar');
});

// Manuales y catálogos (enlaces a tramec.mx/descargas).
Route::get('/manuales', [ManualesController::class, 'index'])
    ->middleware(['auth', 'verified', 'nivel:manuales'])
    ->name('manuales');
Route::get('/manuales/archivo/{slug}', [ManualesController::class, 'archivo'])
    ->middleware(['auth', 'verified', 'nivel:manuales'])
    ->name('manuales.archivo');
Route::middleware(['auth', 'verified', 'nivel:manuales', 'can:admin'])->group(function () {
    Route::post('/manuales', [ManualesController::class, 'store'])->name('manuales.store');
    Route::post('/manuales/archivo/{slug}', [ManualesController::class, 'reemplazar'])->name('manuales.reemplazar');
    Route::delete('/manuales/{manual}', [ManualesController::class, 'destroy'])->name('manuales.destroy');
});

// Productos dados de baja (solo ADMINISTRADOR): se ven aparte, se reactivan aquí y el portal los ignora aunque CONTPAQi los siga enviando.
Route::middleware(['auth', 'verified', 'can:admin'])->prefix('bajas')->name('bajas')->group(function () {
    Route::get('/', [BajasController::class, 'index']);
    Route::post('/', [BajasController::class, 'store'])->name('.store');
    Route::post('/{baja}/reactivar', [BajasController::class, 'reactivar'])->name('.reactivar');
});

// Administración de usuarios (solo ADMINISTRADOR): alta, edición, activar/desactivar y nivel.
Route::middleware(['auth', 'verified', 'can:admin'])->prefix('usuarios')->name('users.')->group(function () {
    Route::get('/', [UsersController::class, 'index'])->name('index');
    Route::get('/nuevo', [UsersController::class, 'create'])->name('create');
    Route::post('/', [UsersController::class, 'store'])->name('store');
    Route::post('/ajustes', [UsersController::class, 'ajustes'])->name('ajustes');
    Route::post('/eliminar-masivo', [UsersController::class, 'destroyMany'])->name('destroy-many');
    Route::get('/{user}/editar', [UsersController::class, 'edit'])->name('edit');
    Route::put('/{user}', [UsersController::class, 'update'])->name('update');
    Route::patch('/{user}', [UsersController::class, 'quick'])->name('quick');
    Route::delete('/{user}', [UsersController::class, 'destroy'])->name('destroy');
    Route::post('/{user}/api-tokens', [UsersController::class, 'crearToken'])->name('api-tokens.store');
    Route::delete('/{user}/api-tokens/{token}', [UsersController::class, 'revocarToken'])->name('api-tokens.destroy');
});

// Sondeo del banner "servicio de existencias caído" (ver x-stock-status).
Route::get('/stock/estado', function () {
    \App\Support\StockHealth::check();
    $since = \App\Support\StockHealth::downSince();

    return response()->json([
        'down' => (bool) $since,
        'since' => $since ? \Illuminate\Support\Carbon::parse($since)->locale('es')->diffForHumans() : null,
    ]);
})->middleware(['auth', 'verified'])->name('stock.status');

// Catálogo servido desde la caché del microservicio de existencias (ver StockService).
// v1 además filtraba por marca/clasificación y traía import/export; eso todavía no
// se porta acá.
Route::get('/productos', [ProductsController::class, 'index'])
    ->middleware(['auth', 'verified', 'nivel:productos'])
    ->name('products');

// Precios por canal, fusionado dentro del mismo catálogo de arriba: cada fila
// del ERP se cruza con la tabla local `products` por idERP/idERP_empresa (ver
// ProductErpMatcher). El nombre/código nunca se edita acá: lo mantiene al día
// el ERP (ver App\Listeners\SyncLocalProductFromErp).
Route::middleware(['auth', 'verified', 'nivel:productos', 'can:admin'])->prefix('productos')->name('products.')->group(function () {
    Route::post('/registrar', [ProductsController::class, 'register'])->name('register');
    Route::post('/bloquear', [ProductsController::class, 'block'])->name('block');
    Route::post('/masivo', [ProductsController::class, 'masivo'])->name('masivo');
    Route::get('/{product}', [ProductsController::class, 'show'])->name('show');
    Route::get('/{product}/editar', [ProductsController::class, 'edit'])->name('edit');
    Route::put('/{product}', [ProductsController::class, 'update'])->name('update');
});

// Almacenes: se empareja con el ERP en vivo en cada visita a index() (ver
// WarehouseErpMatcher), son muy pocas filas y así un nombre editado en
// CONTPAQi se refleja solo, sin scheduler ni botón.
Route::get('/almacenes', [WarehousesController::class, 'index'])
    ->middleware(['auth', 'verified', 'nivel:almacenes'])
    ->name('warehouses');

// Registrar y borrar: solo ADMINISTRADOR; los demás niveles con acceso solo consultan.
Route::middleware(['auth', 'verified', 'nivel:almacenes', 'can:admin'])->prefix('almacenes')->name('warehouses.')->group(function () {
    Route::post('/registrar', [WarehousesController::class, 'register'])->name('register');
    Route::get('/{warehouse}/eliminar', [WarehousesController::class, 'confirmDestroy'])->name('confirm-destroy');
    Route::delete('/{warehouse}', [WarehousesController::class, 'destroy'])->name('destroy');
});

// Existencias: cantidad por producto+almacén, en vivo desde StockLevelService
// (caché + sync completo + webhook en tiempo real, ver servicio-stock::_vigilar_existencias).
// Se puede guardar un ajuste manual por encima (ver ExistenciaOverride), pero
// nunca se toca el ERP ni servicio-stock desde acá.
Route::get('/existencias', [ExistenciasController::class, 'index'])
    ->middleware(['auth', 'verified', 'nivel:existencias'])
    ->name('existencias');

// Importación de Excel: solo ADMINISTRADOR, en dos pasos (importar -> revisar -> confirmar).
Route::middleware(['auth', 'verified', 'can:admin'])->prefix('existencias/importar')->name('existencias.importar')->group(function () {
    Route::post('/', [ExistenciasController::class, 'importar'])->name('');
    Route::get('/revisar', [ExistenciasController::class, 'revisarImportacion'])->name('.revisar');
    Route::post('/confirmar', [ExistenciasController::class, 'confirmarImportacion'])->name('.confirmar');
    Route::post('/cancelar', [ExistenciasController::class, 'cancelarImportacion'])->name('.cancelar');
});

Route::middleware(['auth', 'verified', 'nivel:existencias', 'can:admin'])->prefix('existencias')->name('existencias.')->group(function () {

    Route::get('/{empresa}/{idProducto}/{idAlmacen}/editar', [ExistenciasController::class, 'edit'])->name('edit');
    Route::post('/{empresa}/{idProducto}/{idAlmacen}/ocultar', [ExistenciasController::class, 'ocultar'])->name('ocultar');
    Route::post('/{empresa}/{idProducto}/{idAlmacen}/restaurar', [ExistenciasController::class, 'restaurar'])->name('restaurar');
    Route::post('/{empresa}/{idProducto}/{idAlmacen}/cantidad', [ExistenciasController::class, 'cantidadTemporal'])->name('cantidad');
    Route::post('/{empresa}/{idProducto}/{idAlmacen}/resincronizar', [ExistenciasController::class, 'resincronizar'])->name('resincronizar');
    Route::get('/{empresa}/{idProducto}/{idAlmacen}/dar-de-baja', [ExistenciasController::class, 'confirmBaja'])->name('confirm-baja');
    Route::post('/{empresa}/{idProducto}/{idAlmacen}/dar-de-baja', [ExistenciasController::class, 'darDeBaja'])->name('dar-de-baja');
});

// servicio-stock llama acá apenas detecta un cambio en el catálogo (ver
// main.py::_vigilar_catalogo). No lleva 'auth' (no es un usuario logueado quien
// llama) — se valida con un secreto compartido, ver StockWebhookController.
Route::post('/webhooks/stock-changed', [StockWebhookController::class, 'handle'])
    ->name('webhooks.stock-changed');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';
