<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\PropostaController;
use App\Http\Controllers\StepController;
use App\Services\SimuladorOnlineService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class , 'index'])->name('home');

Route::get('/admin', function () {
    return view('welcome');
})->name('home');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/step/{step}', [StepController::class , 'show'])->name('step.show');
Route::get('/step-final', [StepController::class , 'final'])->name('step.final');

// API para buscar hospitais (Step 1)
Route::get('/api/hospitais/buscar', [StepController::class , 'buscarHospitais'])->name('api.hospitais.buscar');

// API para buscar planos (Step 4)
Route::post('/api/planos/buscar', [StepController::class , 'buscarPlanos'])->name('api.planos.buscar');

// Rotas de Proposta
Route::controller(PropostaController::class)->group(function () {
    Route::get('/proposta', 'index')->name('proposta.index');
    Route::post('/proposta/gerar', 'gerar')->name('proposta.gerar');
    Route::get('/proposta/sistema', 'showSystemHtml')->name('proposta.sistema');
    Route::get('/proposta/cliente', 'showClientHtml')->name('proposta.cliente');
    Route::post('/proposta/enviar', [\App\Http\Controllers\SendProposalController::class , 'send'])->name('proposta.enviar');
});

// Presell (página de aquecimento antes do quiz) e rastreamento do funil
Route::view('/presell', 'presell')->name('presell');
// Versao 2 da presell (anuncios do Google): o botao abre um pop-up e segue direto para o WhatsApp
Route::view('/google', 'presell-whatsapp')->name('presell.google');
Route::get('/Google', fn (\Illuminate\Http\Request $r) => redirect('/google'.($r->getQueryString() ? '?'.$r->getQueryString() : ''), 301));
Route::view('/privacidade', 'site.privacidade')->name('site.privacidade');
Route::view('/termos', 'site.termos')->name('site.termos');
Route::post('/api/track', [\App\Http\Controllers\TrackController::class , 'store'])
    ->middleware('throttle:240,1')
    ->name('api.track');
// Painel do funil (sem login). O "segredo" é o próprio nome do endereço: não divulgue o link.
// Para trocar o endereço, é só mudar o texto abaixo.
Route::get('/funil-bp-36452e38e5e1', [\App\Http\Controllers\FunnelDashboardController::class , 'index'])
    ->middleware('throttle:60,1')
    ->name('funil.painel');

require __DIR__ . '/settings.php';
