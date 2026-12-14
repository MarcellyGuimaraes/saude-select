<?php

use App\Models\FunnelEvent;

test('/google abre a presell com pop-up e botao que nao vai para o quiz', function () {
    config(['site.whatsapp' => '5521999990000']);

    $this->get('/google')
        ->assertOk()
        ->assertSee('Escolha seu plano de saúde em menos de 3 minutos', false)
        ->assertSee('id="wa-modal"', false)
        ->assertSee('Como você quer contratar?')
        ->assertSee('Quantas vidas no plano?')
        ->assertSee('Qual plano de saúde tem interesse?')
        ->assertSee('Unimed', false)
        ->assertSee('5521999990000', false)
        ->assertSee('noindex', false)
        ->assertSee('<link rel="canonical" href="'.url('/presell').'">', false)
        ->assertDontSee('href="/" data-cta', false);
});

test('/Google com maiuscula redireciona para /google mantendo a query', function () {
    $this->get('/Google?utm_source=google&gclid=abc')
        ->assertRedirect('/google?gclid=abc&utm_source=google')
        ->assertStatus(301);
});

test('a presell original continua igual e indexavel', function () {
    $this->get('/presell')->assertOk()->assertSee('href="/" data-cta', false)->assertSee('index, follow', false)->assertDontSee('wa-modal', false);
});

test('eventos do pop-up sao aceitos pelo rastreamento', function () {
    $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0 Safari/537.36';

    foreach (['presell_modal_open', 'presell_whatsapp_click'] as $i => $evento) {
        $this->withHeader('User-Agent', $ua)->postJson('/api/track', ['event' => $evento, 'session_id' => "w$i"])->assertNoContent();
    }

    expect(FunnelEvent::whereIn('event', ['presell_modal_open', 'presell_whatsapp_click'])->count())->toBe(2);
});
