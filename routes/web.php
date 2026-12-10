<?php

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarritoController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\CotizacionClienteController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\PedidoClienteController;
use App\Http\Controllers\PedidoPanelController;
use App\Http\Controllers\CotizacionPanelController;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\RecuperarContrasenaController;
use App\Http\Controllers\RegistroController;
use App\Http\Controllers\SucursalController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. Sitio público (cualquier visitante)
|--------------------------------------------------------------------------
*/

Route::get('/', InicioController::class)->name('inicio');

// Catálogo: cualquier visitante puede ver productos y precios.
Route::get('/productos', [CatalogoController::class, 'index'])->name('catalogo.index');
Route::get('/productos/{producto}', [CatalogoController::class, 'show'])->name('catalogo.show');

/*
|--------------------------------------------------------------------------
| 2. Solo visitantes SIN sesión (si ya entraron, se les redirige)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/ingresar', [AuthController::class, 'create'])->name('login');
    Route::post('/ingresar', [AuthController::class, 'store'])->name('login.store');

    Route::get('/registro', [RegistroController::class, 'create'])->name('registro');
    Route::post('/registro', [RegistroController::class, 'store'])
        ->middleware('throttle:6,1')   // máximo 6 registros por minuto desde la misma IP
        ->name('registro.store');

    // Recuperar contraseña. Los nombres password.* son los que Laravel espera.
    Route::get('/olvide-contrasena', [RecuperarContrasenaController::class, 'create'])->name('password.request');
    Route::post('/olvide-contrasena', [RecuperarContrasenaController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/restablecer-contrasena/{token}', [RecuperarContrasenaController::class, 'edit'])->name('password.reset');
    Route::post('/restablecer-contrasena', [RecuperarContrasenaController::class, 'update'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

/*
|--------------------------------------------------------------------------
| 3. Cualquier persona CON sesión (clientes y personal)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::post('/cerrar-sesion', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/mi-cuenta', [CuentaController::class, 'edit'])->name('cuenta.edit');
    Route::put('/mi-cuenta', [CuentaController::class, 'updatePerfil'])->name('cuenta.perfil');
    Route::put('/mi-cuenta/contrasena', [CuentaController::class, 'updatePassword'])->name('cuenta.password');
});

/*
|--------------------------------------------------------------------------
| 3b. Compras: solo clientes con sesión (carrito y cotizaciones)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'rol:Cliente'])->group(function () {
    Route::get('/carrito', [CarritoController::class, 'index'])->name('carrito.index');
    Route::post('/carrito/productos/{producto}', [CarritoController::class, 'agregar'])
        ->middleware('throttle:60,1')
        ->name('carrito.agregar');
    Route::patch('/carrito/items/{detalle}', [CarritoController::class, 'actualizar'])->name('carrito.actualizar');
    Route::delete('/carrito/items/{detalle}', [CarritoController::class, 'quitar'])->name('carrito.quitar');

    Route::post('/cotizar', [CotizacionClienteController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('cotizacion.store');
    Route::get('/mis-cotizaciones', [CotizacionClienteController::class, 'index'])->name('mis.cotizaciones');
    Route::get('/mis-cotizaciones/{cotizacion}', [CotizacionClienteController::class, 'show'])->name('mis.cotizacion');

    // Parte 4: pedidos y pagos del cliente.
    Route::get('/mis-cotizaciones/{cotizacion}/pedido', [PedidoClienteController::class, 'crear'])->name('pedido.crear');
    Route::post('/mis-cotizaciones/{cotizacion}/pedido', [PedidoClienteController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('pedido.store');
    Route::get('/mis-pedidos', [PedidoClienteController::class, 'index'])->name('mis.pedidos');
    Route::get('/mis-pedidos/{pedido}', [PedidoClienteController::class, 'show'])->name('mis.pedido');
    Route::post('/mis-pedidos/{pedido}/pagar', [PagoController::class, 'iniciar'])
        ->middleware('throttle:10,1')
        ->name('pago.iniciar');
    Route::get('/pagos/retorno', [PagoController::class, 'retorno'])->name('pago.retorno');
    // Solo con APP_ENV=local y WOMPI_SIMULADO=true (demostración).
    Route::get('/pagos/{pago}/simulado', [PagoController::class, 'simuladoVer'])->name('pago.simulado.ver');
    Route::post('/pagos/{pago}/simulado', [PagoController::class, 'simuladoResolver'])->name('pago.simulado');
});

/*
|--------------------------------------------------------------------------
| 4. Panel de la ferretería (solo el personal)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'rol:personal'])->prefix('panel')->group(function () {
    Route::get('/', [PanelController::class, 'index'])->name('panel.index');

    // Usuarios: Administrador y Administrador de Sucursal.
    Route::middleware('rol:Administrador,Administrador de Sucursal')->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::patch('/usuarios/{usuario}/estado', [UsuarioController::class, 'cambiarEstado'])->name('usuarios.estado');
        Route::post('/usuarios/{usuario}/enlace-contrasena', [UsuarioController::class, 'enviarEnlace'])->name('usuarios.enlace');
    });

    // Sucursales y auditoría: solo el Administrador.
    Route::middleware('rol:Administrador')->group(function () {
        Route::get('/sucursales', [SucursalController::class, 'index'])->name('sucursales.index');
        Route::post('/sucursales', [SucursalController::class, 'store'])->name('sucursales.store');
        Route::put('/sucursales/{sucursal}', [SucursalController::class, 'update'])->name('sucursales.update');

        Route::get('/auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');
    });

    // Categorías y productos: solo el Administrador.
    Route::middleware('rol:Administrador')->group(function () {
        Route::get('/categorias', [CategoriaController::class, 'index'])->name('categorias.index');
        Route::post('/categorias', [CategoriaController::class, 'store'])->name('categorias.store');
        Route::put('/categorias/{categoria}', [CategoriaController::class, 'update'])->name('categorias.update');

        Route::get('/productos', [ProductoController::class, 'index'])->name('productos.index');
        Route::post('/productos', [ProductoController::class, 'store'])->name('productos.store');
        // Las fotos viajan por POST con _method=PUT (los navegadores no envían archivos por PUT).
        Route::put('/productos/{producto}', [ProductoController::class, 'update'])->name('productos.update');
    });

    // Inventario: Administrador (todas las sedes), Administrador de Sucursal y Empleado (la suya).
    Route::middleware('rol:Administrador,Administrador de Sucursal,Empleado')->group(function () {
        Route::get('/inventario', [InventarioController::class, 'index'])->name('inventario.index');
        Route::post('/inventario/movimiento', [InventarioController::class, 'movimiento'])->name('inventario.movimiento');
        Route::put('/inventario/minimo', [InventarioController::class, 'minimo'])->name('inventario.minimo');
    });

    // Cotizaciones: Administrador (todas), Administrador de Sucursal y Vendedor (las de su sucursal).
    Route::middleware('rol:Administrador,Administrador de Sucursal,Vendedor')->group(function () {
        Route::get('/cotizaciones', [CotizacionPanelController::class, 'index'])->name('cotizaciones.index');
        Route::get('/cotizaciones/{cotizacion}', [CotizacionPanelController::class, 'show'])->name('cotizaciones.show');
        Route::put('/cotizaciones/{cotizacion}', [CotizacionPanelController::class, 'update'])->name('cotizaciones.update');
    });

    // Pedidos: Administrador (todos), Administrador de Sucursal, Vendedor y Empleado (los de su sucursal).
    Route::middleware('rol:Administrador,Administrador de Sucursal,Vendedor,Empleado')->group(function () {
        Route::get('/pedidos', [PedidoPanelController::class, 'index'])->name('pedidos.index');
        Route::get('/pedidos/{pedido}', [PedidoPanelController::class, 'show'])->name('pedidos.show');
        Route::put('/pedidos/{pedido}', [PedidoPanelController::class, 'update'])->name('pedidos.update');
    });
});
