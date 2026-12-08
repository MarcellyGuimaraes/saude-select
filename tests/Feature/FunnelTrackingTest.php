<?php

use App\Models\FunnelEvent;
use App\Services\FunnelReport;
use Illuminate\Support\Facades\Schema;

/** Endereço do painel (definido em routes/web.php). */
const PAINEL = '/funil-bp-36452e38e5e1';

/** Navegador de verdade: sem User-Agent o /api/track trata como robo e nao grava. */
const NAVEGADOR = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36';

beforeEach(fn () => $this->withHeader('User-Agent', NAVEGADOR));

test('track grava evento valido sem dados pessoais', function () {
    $this->postJson('/api/track', [
        'event' => 'quiz_step_view',
        'session_id' => 'abc-123',
        'page' => '/',
        'step' => 2,
        'utm' => ['utm_source' => 'meta', 'utm_campaign' => 'saude1'],
        'props' => ['profile' => 'cpf', 'state_name' => 'Rio de Janeiro', 'phone' => '21999998888'],
    ])->assertNoContent();

    $event = FunnelEvent::first();
    expect($event->event)->toBe('quiz_step_view')
        ->and($event->step)->toBe(2)
        ->and($event->utm_source)->toBe('meta')
        ->and($event->profile)->toBe('cpf')
        ->and($event->props)->not->toHaveKey('phone');
});

test('track rejeita evento desconhecido', function () {
    $this->postJson('/api/track', ['event' => 'hack', 'session_id' => 'x'])
        ->assertUnprocessable();

    expect(FunnelEvent::count())->toBe(0);
});

test('painel abre sem login e o endereco antigo nao existe mais', function () {
    $this->get(PAINEL)->assertOk()->assertSee('Funil por etapas');
    $this->get('/admin/funil')->assertNotFound();
});

test('painel cria a tabela sozinho quando ela nao existe', function () {
    Schema::dropIfExists('funnel_events');
    expect(Schema::hasTable('funnel_events'))->toBeFalse();

    $this->get(PAINEL)->assertOk()->assertSee('Funil por etapas');

    expect(Schema::hasTable('funnel_events'))->toBeTrue();
});

test('o /api/track cria a tabela sozinho e grava o evento mesmo sem a migration', function () {
    Schema::dropIfExists('funnel_events');

    $this->postJson('/api/track', ['event' => 'quiz_start', 'session_id' => 'primeiro'])->assertNoContent();

    expect(Schema::hasTable('funnel_events'))->toBeTrue()
        ->and(FunnelEvent::where('session_id', 'primeiro')->count())->toBe(1);
});

test('se o banco falhar, o painel mostra o motivo na tela e nao um erro mudo', function () {
    $this->mock(FunnelReport::class, fn ($m) => $m->shouldReceive('funnel')->andThrow(new RuntimeException('falha de teste no banco')));

    $this->get(PAINEL)
        ->assertStatus(500)
        ->assertSee('Não consegui montar o funil')
        ->assertSee('falha de teste no banco');
});

test('dashboard mostra so o funil na horizontal: 9 etapas, quantidade e conversao entre elas', function () {
    $this->get(PAINEL)
        ->assertOk()
        ->assertSee('Funil por etapas')
        ->assertSeeInOrder(['Presell', 'Clicou no botão', 'Abriu o quiz', 'Nome', 'Perfil', 'Vidas', 'Planos', 'WhatsApp', 'Lead'])
        ->assertSee('Do quiz ao lead')
        ->assertViewHas('funnel', fn ($f) => count($f) === 9)
        ->assertDontSee('Presell: clicou')
        ->assertDontSee('Leads por estado')
        ->assertDontSee('Erros mais frequentes')
        ->assertDontSee('Origem e campanha')
        ->assertDontSee('Leads por dia');
});

test('dashboard aceita periodo personalizado e ignora datas invalidas', function () {
    FunnelEvent::create(['session_id' => 'a', 'event' => 'quiz_start', 'created_at' => '2026-11-10 15:00:00']);
    FunnelEvent::create(['session_id' => 'b', 'event' => 'quiz_start', 'created_at' => '2026-11-12 15:00:00']);

    // so o dia 10 (um quiz aberto)
    $this->get(PAINEL.'?period=custom&from=2026-11-10&to=2026-11-10')
        ->assertOk()->assertViewHas('cards', fn ($c) => $c['quiz'] === 1)->assertViewHas('period', 'custom');

    // intervalo invertido ou texto qualquer: cai nos ultimos 7 dias
    $this->get(PAINEL.'?period=custom&from=2026-11-20&to=2026-11-10')
        ->assertOk()->assertViewHas('period', '7d');
    $this->get(PAINEL.'?period=custom&from=abc&to=xyz')
        ->assertOk()->assertViewHas('period', '7d');
});

test('dashboard tem os periodos pre-definidos no menu, na ordem pedida', function () {
    $this->get(PAINEL)
        ->assertOk()
        ->assertSeeInOrder(['Hoje', 'Ontem', 'Hoje e ontem', '3 dias', '7 dias', '14 dias', 'Este mês', 'Mês passado', 'Personalizado'])
        ->assertSee('family=Sora', false);
});

test('cada periodo pre-definido filtra o intervalo certo (fuso de Sao Paulo)', function () {
    // "agora": 19/11/2026 12:00 em Sao Paulo (15:00 UTC)
    $this->travelTo(\Carbon\CarbonImmutable::parse('2026-11-19 15:00:00', 'UTC'));

    foreach (['2026-11-19 14:00:00' => 'd19', '2026-11-18 15:00:00' => 'd18', '2026-11-17 15:00:00' => 'd17',
              '2026-11-13 15:00:00' => 'd13', '2026-11-06 15:00:00' => 'd06', '2026-11-02 15:00:00' => 'd02',
              '2026-10-20 15:00:00' => 'o20'] as $quando => $sid) {
        FunnelEvent::create(['session_id' => $sid, 'event' => 'quiz_start', 'created_at' => $quando]);
    }

    $quiz = fn (string $periodo) => $this->get(PAINEL."?period=$periodo")->viewData('cards')['quiz'];

    expect($quiz('today'))->toBe(1)             // 19
        ->and($quiz('yesterday'))->toBe(1)      // 18
        ->and($quiz('today_yesterday'))->toBe(2) // 18 e 19
        ->and($quiz('3d'))->toBe(3)             // 17, 18, 19
        ->and($quiz('7d'))->toBe(4)             // + 13
        ->and($quiz('14d'))->toBe(5)            // + 06
        ->and($quiz('month'))->toBe(6)          // + 02 (novembro inteiro ate agora)
        ->and($quiz('last_month'))->toBe(1);    // outubro (20)
});

test('dashboard destaca a maior perda entre etapas e nao passa de 100%', function () {
    // 4 sessoes passam pela presell; 10 abrem o quiz (6 chegaram direto);
    // 8 veem o passo 1; 2 veem o passo 2 (a maior perda: 75%) e essas 2 seguem ate virar lead.
    foreach (range(1, 4) as $i) {
        FunnelEvent::create(['session_id' => "p$i", 'event' => 'presell_view']);
    }
    foreach (range(1, 4) as $i) { FunnelEvent::create(['session_id' => "p$i", 'event' => 'presell_cta_click']); }
    foreach (range(1, 10) as $i) { FunnelEvent::create(['session_id' => "s$i", 'event' => 'quiz_start']); }
    foreach (range(1, 8) as $i) { FunnelEvent::create(['session_id' => "s$i", 'event' => 'quiz_step_view', 'step' => 1]); }
    foreach (range(1, 2) as $i) {
        foreach ([2, 3, 4, 5] as $step) { FunnelEvent::create(['session_id' => "s$i", 'event' => 'quiz_step_view', 'step' => $step]); }
        FunnelEvent::create(['session_id' => "s$i", 'event' => 'generate_lead', 'step' => 6]);
    }

    $this->get(PAINEL.'?period=today')
        ->assertOk()
        ->assertSee('Maior perda')
        ->assertSee('acessos diretos')
        // [2] = quiz (6 chegaram direto, sem % acima de 100); [4] = Perfil, onde saem 75%
        ->assertViewHas('funnel', fn ($f) => $f[2]['pct_prev'] === null && $f[2]['direct'] === 6 && $f[4]['lost_pct'] === 75.0)
        ->assertViewHas('worst', 4);
});

test('aviso de acessos diretos concorda no singular e no plural', function () {
    // 1 sessao que abriu o quiz sem passar pela presell
    FunnelEvent::create(['session_id' => 'a', 'event' => 'quiz_start']);
    $this->get(PAINEL.'?period=today')
        ->assertOk()
        ->assertSee('O quiz inclui 1 acesso direto, sem passar pelo botão da presell.')
        ->assertDontSee('1 acessos diretos');

    // 3 sessoes
    FunnelEvent::create(['session_id' => 'b', 'event' => 'quiz_start']);
    FunnelEvent::create(['session_id' => 'c', 'event' => 'quiz_start']);
    $this->get(PAINEL.'?period=today')
        ->assertOk()
        ->assertSee('O quiz inclui 3 acessos diretos, sem passar pelo botão da presell.')
        ->assertDontSee('3 acesso direto');
});

test('dashboard conta sessoes unicas por etapa', function () {
    foreach (['s1', 's1', 's2'] as $sid) {
        FunnelEvent::create(['session_id' => $sid, 'event' => 'quiz_start']);
    }
    FunnelEvent::create(['session_id' => 's1', 'event' => 'generate_lead']);

    $this->get(PAINEL.'?period=today')
        ->assertOk()
        ->assertViewHas('cards', fn ($c) => $c['quiz'] === 2 && $c['leads'] === 1 && $c['rate'] === 50.0);
});

test('presell abre e o funil continua com o snippet de rastreamento', function () {
    $this->get('/presell')->assertOk()->assertSee('presell_view');
    $this->get('/')->assertOk()->assertSee('fsTrack', false);
});

test('gtm so aparece quando GTM_ID esta configurado', function () {
    config(['services.gtm.id' => null]);
    $this->get('/')->assertDontSee('googletagmanager.com', false);

    config(['services.gtm.id' => 'GTM-TEST123']);
    $this->get('/')->assertSee('GTM-TEST123', false);
});

test('robos (sem User-Agent, bot declarado ou IP do Google) nao entram no funil', function () {
    $corpo = ['event' => 'presell_view', 'session_id' => 'r1'];

    $this->withHeader('User-Agent', '')->postJson('/api/track', $corpo)->assertNoContent();
    $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1)')->postJson('/api/track', $corpo)->assertNoContent();
    $this->withHeader('User-Agent', NAVEGADOR)->withServerVariables(['REMOTE_ADDR' => '66.249.66.1'])->postJson('/api/track', $corpo)->assertNoContent();
    expect(FunnelEvent::count())->toBe(0);

    $this->withHeader('User-Agent', NAVEGADOR)->withServerVariables(['REMOTE_ADDR' => '189.10.20.30'])->postJson('/api/track', $corpo)->assertNoContent();
    expect(FunnelEvent::count())->toBe(1);
});

test('filtro de origem separa Google, Meta, direto e outras', function () {
    $evento = fn ($sid, $src) => FunnelEvent::create(['session_id' => $sid, 'event' => 'quiz_start', 'utm_source' => $src]);
    $evento('g1', 'google'); $evento('g2', 'google'); $evento('m1', 'facebook');
    $evento('d1', null); $evento('d2', ''); $evento('d3', null); $evento('o1', 'bing');

    $quiz = fn (string $origem) => $this->get(PAINEL.'?period=today&origin='.$origem)->viewData('cards')['quiz'];

    expect($quiz(''))->toBe(7)
        ->and($quiz('google'))->toBe(2)
        ->and($quiz('meta'))->toBe(1)
        ->and($quiz('direto'))->toBe(3)
        ->and($quiz('outras'))->toBe(1)
        ->and($quiz('qualquer-coisa'))->toBe(7); // origem invalida = todas

    $this->get(PAINEL.'?period=today')->assertOk()
        ->assertViewHas('originCounts', ['google' => 2, 'meta' => 1, 'direto' => 3, 'outras' => 1])
        ->assertSee('Google')->assertSee('Origem das sessões');
});

test('a semana reconstruida do log entra uma unica vez e vem com aviso', function () {
    config(['services.funil.backfill' => true]);
    $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-09 15:00:00', 'UTC'));

    $this->get(PAINEL.'?period=custom&from=2026-12-01&to=2026-12-09')
        ->assertOk()
        ->assertSee('reconstruídos do log do servidor')
        ->assertViewHas('originCounts', fn ($o) => $o['google'] > 0)
        ->assertViewHas('funnel', fn ($f) => $f[0]['count'] > 0 && $f[8]['count'] >= 1);

    $linhas = FunnelEvent::count();
    $this->get(PAINEL.'?period=custom&from=2026-12-01&to=2026-12-09')->assertOk();
    expect(FunnelEvent::count())->toBe($linhas); // segunda visita nao duplica
});

test('sem backfill ligado o painel nao mostra aviso de reconstruido', function () {
    $this->get(PAINEL.'?period=7d')->assertOk()->assertDontSee('reconstruídos do log');
});
