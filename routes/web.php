<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\RecursoController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Client\DashboardController as ClientDashboard;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\DocumentController as AdminDocumentController;
use App\Http\Controllers\Admin\AppointmentController as AdminAppointmentController;

//RUTAS PÚBLICAS 
Route::get('/',                [PublicController::class, 'home'])->name('home');
Route::get('/servicios',       [PublicController::class, 'servicios'])->name('servicios');
Route::get('/nosotros',        [PublicController::class, 'nosotros'])->name('nosotros');
Route::get('/autonomos',       [PublicController::class, 'autonomos'])->name('autonomos');
Route::get('/ecommerce',       [PublicController::class, 'ecommerce'])->name('ecommerce');
Route::get('/contacto',        [PublicController::class, 'contacto'])->name('contacto');
Route::post('/contacto',       [ContactController::class, 'store'])->name('contacto.store')->middleware(['throttle:formularios', 'antispam']);
Route::get('/reserva',         [AppointmentController::class, 'create'])->name('reserva');
Route::post('/reserva',        [AppointmentController::class, 'store'])->name('reserva.store')->middleware(['throttle:formularios', 'antispam']);

// Recursos gratuitos: test de orden fiscal y calculadora (el resultado se ve sin dejar datos)
Route::get('/test-orden-fiscal',          [PublicController::class, 'testFiscal'])->name('test.fiscal');
Route::get('/calculadora-autonomos',      [PublicController::class, 'calculadora'])->name('calculadora');
Route::post('/calculadora-autonomos/calcular', [RecursoController::class, 'calcular'])->name('calculadora.calcular');
Route::post('/recursos/lead',             [RecursoController::class, 'lead'])->name('recursos.lead')->middleware('throttle:formularios');

Route::get('/aviso-legal', [PublicController::class, 'legalNotice'])->name('legal.notice');
Route::get('/politica-de-privacidad', [PublicController::class, 'privacyPolicy'])->name('privacy.policy');
Route::get('/politica-de-cookies', [PublicController::class, 'cookiePolicy'])->name('cookie.policy');

// SEO: sitemap y robots dinámicos (usan APP_URL como dominio canónico)
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt',  [SeoController::class, 'robots'])->name('robots');

// Actualidad Fiscal 
Route::get('/noticias',        [NewsController::class, 'index'])->name('noticias');
// Las noticias enlazan a su fuente: no hay página individual. Las URLs antiguas llevan al listado
// (antes esta ruta apuntaba a un método inexistente y daba un error 500).
Route::get('/noticias/{slug}', fn () => redirect()->route('noticias', [], 301))->name('noticias.show');

// WEBHOOK n8n: Recepción automatizada (Sin CSRF)
Route::post('/noticias/n8n',   [NewsController::class, 'storeFromN8n'])->middleware('throttle:n8n');

require __DIR__.'/auth.php';

// PERFIL GLOBAL 
Route::middleware('auth')->group(function () {
    Route::patch('/profile',       [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    Route::put('/password',        [ProfileController::class, 'updatePassword'])->name('password.update');
    Route::delete('/profile',      [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Destino genérico tras registrarse, verificar el email o confirmar la contraseña
// (los controladores de Breeze redirigen a «dashboard»): cada rol va a su panel.
Route::get('/panel', fn (Request $request) => redirect()->route($request->user()->panelRoute()))
    ->middleware('auth')
    ->name('dashboard');

// Descarga de documentos (cliente dueño, asesor o admin; lo decide DocumentPolicy)
Route::get('/documentos/{document}', [DocumentController::class, 'show'])
    ->middleware(['auth', 'throttle:60,1'])
    ->name('documentos.descargar');

// DASHBOARD CLIENTE 
Route::middleware(['auth', 'role:cliente'])->group(function () {
    Route::get('/dashboard',            [ClientDashboard::class, 'index'])->name('client.index');
    Route::get('/dashboard/citas',      [ClientDashboard::class, 'citas'])->name('client.citas');
    Route::get('/dashboard/documentos', [ClientDashboard::class, 'documentos'])->name('client.documentos');
    Route::get('/dashboard/perfil',     [ClientDashboard::class, 'perfil'])->name('client.perfil');
    Route::get('/dashboard/reserva',    [ClientDashboard::class, 'reserva'])->name('client.reserva');
    Route::post('/dashboard/reserva',   [ClientDashboard::class, 'storeReserva'])->name('client.reserva.store');
});

// DASHBOARD ASESOR 
Route::middleware(['auth', 'role:asesor,admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/',           [AdminDashboard::class, 'index'])->name('index');
    Route::get('/analisis',   [AdminDashboard::class, 'analisis'])->name('analisis');
    Route::get('/citas',      [AdminDashboard::class, 'citas'])->name('citas');
    Route::get('/documentos', [AdminDashboard::class, 'documentos'])->name('documentos');

    // Gestión de Perfil (Soluciona error 405 al guardar cambios)
    Route::get('/perfil',     [AdminDashboard::class, 'perfil'])->name('perfil');
    Route::patch('/perfil',   [ProfileController::class, 'update'])->name('perfil.update');
    Route::put('/perfil',     [ProfileController::class, 'updatePassword'])->name('perfil.password');

    // Gestión de Noticias 
    Route::delete('/noticias/limpiar',          [NewsController::class, 'destroyAll'])->name('noticias.destroyAll');
    Route::get('/noticias',                     [NewsController::class, 'adminIndex'])->name('noticias.index');
    Route::patch('/noticias/{noticia}/aprobar', [NewsController::class, 'aprobar'])->name('noticias.aprobar');
    Route::delete('/noticias/{noticia}',        [NewsController::class, 'destroy'])->name('noticias.destroy');

    // Gestión de Clientes
    Route::get('/clientes',         [UserController::class, 'index'])->name('clientes');
    Route::post('/clientes',        [UserController::class, 'store'])->name('clientes.store');
    Route::get('/clientes/{id}',    [UserController::class, 'show'])->name('clientes.show');
    Route::delete('/clientes/{id}', [UserController::class, 'destroy'])->name('clientes.destroy');

    // Documentos y Citas Admin
    Route::post('/documentos',        [AdminDocumentController::class, 'store'])->name('documentos.store');
    Route::delete('/documentos/{id}', [AdminDocumentController::class, 'destroy'])->name('documentos.destroy');
    Route::post('/citas',              [AdminAppointmentController::class, 'store'])->name('citas.store');
    Route::patch('/citas/{id}/estado', [AdminAppointmentController::class, 'updateEstado'])->name('citas.estado');
    Route::delete('/citas/{id}',       [AdminAppointmentController::class, 'destroy'])->name('citas.destroy');
});