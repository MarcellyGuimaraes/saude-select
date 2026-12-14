@extends('layouts.site')

@section('title', 'Escolha seu plano de saúde e receba cotações no WhatsApp | BuscarPlanos')
@section('robots', 'noindex, follow')
@section('canonical', url('/presell'))
@section('description', 'Escolha seu plano de saúde em menos de 3 minutos e receba as cotações pelo WhatsApp, com apoio de um corretor para fechar a contratação.')

@php
    $faq = [
        [
            'q' => 'Individual, empresarial ou por adesão?',
            'a' => '<ul>
                <li><strong>Individual ou familiar:</strong> contratado com CPF. Poucas operadoras vendem, e o reajuste anual é limitado pela ANS.</li>
                <li><strong>Empresarial (PME):</strong> contratado com CNPJ, incluindo MEI conforme a operadora. O reajuste é negociado.</li>
                <li><strong>Por adesão:</strong> contratado por associação, sindicato ou entidade de classe, com vínculo profissional.</li>
            </ul>',
        ],
        [
            'q' => 'O que é coparticipação?',
            'a' => '<p>Além da mensalidade, você paga uma parte de cada consulta ou exame que usar. Em geral a mensalidade é menor. Sem coparticipação, a mensalidade costuma ser maior e não há cobrança por uso.</p>',
        ],
        [
            'q' => 'O que é carência?',
            'a' => '<p>É o prazo de espera até poder usar certos serviços. Limites máximos previstos em lei:</p>
            <ul>
                <li>urgência e emergência: 24 horas;</li>
                <li>consultas, exames e internações: até 180 dias;</li>
                <li>parto: até 300 dias.</li>
            </ul>
            <p>Para doenças preexistentes, pode haver cobertura parcial temporária de até 24 meses em procedimentos de alta complexidade.</p>',
        ],
        [
            'q' => 'O que conferir na rede credenciada?',
            'a' => '<p>Veja se os hospitais e laboratórios que você usa ficam na sua cidade e fazem parte do plano. Alguns têm rede reduzida ou cobertura restrita, inclusive só de pronto-socorro. Confirme também se a operadora tem registro no <a href="https://www.gov.br/ans/pt-br" target="_blank" rel="noopener noreferrer">site da ANS</a>.</p>',
        ],
    ];
@endphp

@push('schema')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => array_map(fn ($i) => [
        '@type' => 'Question',
        'name' => $i['q'],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($i['a'])],
    ], $faq),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')

{{-- Seção 1: promessa, ação e o caminho em 3 pontos --}}
<section class="hero">
    <div class="wrap">
        <h1 class="rise d1">Escolha seu plano de saúde em menos de 3 minutos e receba as cotações pelo WhatsApp.</h1>
        <p class="lede rise d2">
            Compare valores e rede credenciada e conte com um corretor para fechar a contratação, tudo pelo WhatsApp.
        </p>

        <div class="rise d3">
            <button type="button" data-cta="hero" id="hero-cta" class="btn js-cta">
                Quero meu plano de saúde <span class="arrow" aria-hidden="true">→</span>
            </button>
            <p class="cta-note"><strong>Menos de 3 minutos.</strong> Sem custo para simular.</p>
        </div>

        <ol class="flow" aria-label="Como funciona">
            <li>
                <span class="node" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <i class="n">1</i>
                </span>
                <b>Conte quem usa</b>
                <span class="sub">tipo e idades</span>
            </li>
            <li>
                <span class="node" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="m3 17 2 2 4-4"/><path d="m3 7 2 2 4-4"/><path d="M13 6h8"/><path d="M13 12h8"/><path d="M13 18h8"/></svg>
                    <i class="n">2</i>
                </span>
                <b>Escolha o plano</b>
                <span class="sub">da sua cidade</span>
            </li>
            <li>
                <span class="node" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/><path d="m9 12 2 2 4-4"/></svg>
                    <i class="n">3</i>
                </span>
                <b>Receba</b>
                <span class="sub">pelo WhatsApp</span>
            </li>
        </ol>
    </div>
</section>

{{-- Carrossel infinito de operadoras (duas faixas, sentidos opostos, bordas em blur) --}}
@php
    $logos = config('operadoras', []);
    $rows = [
        array_values(array_filter($logos, fn ($k) => $k % 2 === 0, ARRAY_FILTER_USE_KEY)),
        array_values(array_filter($logos, fn ($k) => $k % 2 === 1, ARRAY_FILTER_USE_KEY)),
    ];
@endphp
@if (count($logos))
<section class="logos" aria-label="Operadoras disponíveis no simulador">
    <p class="logos-note">Operadoras disponíveis no simulador.<br>A oferta varia conforme a cidade e o perfil.</p>
    @foreach ($rows as $i => $row)
        <div class="marquee{{ $i ? ' rev' : '' }}">
            <div class="track" style="--dur: {{ $i ? 150 : 170 }}s">
                @foreach ([false, true] as $dup)
                    <ul class="set"@if ($dup) aria-hidden="true"@endif>
                        @foreach ($row as $logo)
                            <li><span class="logo-card"><img src="/img/operadoras/{{ $logo['file'] }}" alt="{{ $dup ? '' : $logo['alt'] }}" width="{{ $logo['w'] }}" height="{{ $logo['h'] }}" loading="lazy" decoding="async"></span></li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>
    @endforeach
</section>
@endif

{{-- Seção 2: dúvidas comuns --}}
<section class="section" id="guia" aria-label="Dúvidas comuns">
    <div class="wrap guide">
        <div>
            @foreach ($faq as $item)
                <details>
                    <summary>{{ $item['q'] }}</summary>
                    <div class="answer">{!! $item['a'] !!}</div>
                </details>
            @endforeach
        </div>
    </div>
</section>

{{-- Botão fixo no celular: aparece depois que o botão principal sai da tela --}}
<div class="sticky-cta" id="sticky-cta" aria-hidden="true">
    <button type="button" data-cta="fixo" class="btn js-cta" tabindex="-1">Quero meu plano de saúde <span class="arrow" aria-hidden="true">→</span></button>
</div>

{{-- Pop-up: tres perguntas simples e segue para o WhatsApp com as respostas na mensagem --}}
@php
    $operadoras = collect(config('operadoras', []))->pluck('alt')->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();
@endphp
<dialog id="wa-modal" class="modal" aria-labelledby="wa-title">
    <form id="wa-form" class="modal-box" method="dialog" novalidate>
        <button type="button" class="modal-close" id="wa-close" aria-label="Fechar">×</button>
        <h2 id="wa-title">Quase lá! Responda 3 perguntas rápidas</h2>
        <p class="modal-sub">Assim o corretor já chama você com as opções certas.</p>

        <label for="wa-contratacao">Como você quer contratar?</label>
        <select id="wa-contratacao" name="contratacao" required>
            <option value="">Selecione</option>
            <option>Empresa ou MEI (CNPJ)</option>
            <option>Formado, estudante ou servidor (por profissão)</option>
            <option>Para mim ou minha família (CPF)</option>
        </select>

        <label for="wa-vidas">Quantas vidas no plano?</label>
        <select id="wa-vidas" name="vidas" required>
            <option value="">Selecione</option>
            @foreach (['1 vida', '2 vidas', '3 vidas', '4 vidas', '5 vidas', '6 vidas', '7 vidas ou mais'] as $op)
                <option>{{ $op }}</option>
            @endforeach
        </select>

        <label for="wa-plano">Qual plano de saúde tem interesse?</label>
        <select id="wa-plano" name="plano" required>
            <option value="">Selecione</option>
            <option>Ainda não sei, quero comparar</option>
            @foreach ($operadoras as $nome)
                <option>{{ $nome }}</option>
            @endforeach
        </select>

        <p class="modal-err" id="wa-err" role="alert" hidden>Escolha uma opção em cada pergunta.</p>
        <button type="submit" class="btn">Continuar no WhatsApp <span class="arrow" aria-hidden="true">→</span></button>
    </form>
</dialog>

@endsection

@push('scripts')
<script>
(function () {
    var T = window.fsTrack;
    if (typeof T === 'function') {
        T('presell_view', { step: null, variant: 'whatsapp' });

        var sent50 = false;
        window.addEventListener('scroll', function () {
            if (sent50) return;
            var h = document.documentElement;
            if ((h.scrollTop + window.innerHeight) / h.scrollHeight >= 0.5) { sent50 = true; T('presell_scroll_50', {}); }
        }, { passive: true });
    }

    // Carrossel: pausa a animação quando fora da tela (poupa bateria e CPU).
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) { e.target.classList.toggle('off', !e.isIntersecting); });
        });
        document.querySelectorAll('.marquee').forEach(function (m) { io.observe(m); });
    }

    // Botão fixo (celular): mostra quando o CTA principal sai da tela.
    var hero = document.getElementById('hero-cta');
    var sticky = document.getElementById('sticky-cta');
    if (hero && sticky && 'IntersectionObserver' in window) {
        new IntersectionObserver(function (entries) {
            var visible = !entries[0].isIntersecting && entries[0].boundingClientRect.top < 0;
            sticky.classList.toggle('on', visible);
            sticky.setAttribute('aria-hidden', visible ? 'false' : 'true');
            sticky.querySelector('button').tabIndex = visible ? 0 : -1;
        }).observe(hero);
    }

    // Botoes da pagina abrem o pop-up; o envio monta a mensagem e abre o WhatsApp.
    var WA = @json(config('site.whatsapp'));
    var modal = document.getElementById('wa-modal');
    var form = document.getElementById('wa-form');
    var err = document.getElementById('wa-err');
    var lastTrigger = null;

    function abrir(pos) {
        if (typeof T === 'function') T('presell_cta_click', { cta_position: pos, variant: 'whatsapp' });
        if (typeof T === 'function') T('presell_modal_open', { variant: 'whatsapp' });
        if (typeof modal.showModal === 'function') modal.showModal(); else modal.setAttribute('open', '');
        document.documentElement.classList.add('modal-on');
    }
    function fechar() {
        if (typeof modal.close === 'function') modal.close(); else modal.removeAttribute('open');
        document.documentElement.classList.remove('modal-on');
        if (lastTrigger) lastTrigger.focus();
    }

    document.querySelectorAll('.js-cta').forEach(function (b) {
        b.addEventListener('click', function () { lastTrigger = b; abrir(b.getAttribute('data-cta')); });
    });
    document.getElementById('wa-close').addEventListener('click', fechar);
    modal.addEventListener('click', function (e) { if (e.target === modal) fechar(); }); // clique fora
    modal.addEventListener('cancel', function () { document.documentElement.classList.remove('modal-on'); });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var a = form.contratacao.value, b = form.vidas.value, c = form.plano.value;
        if (!a || !b || !c) { err.hidden = false; return; }
        err.hidden = true;

        var texto = 'Olá, vim do site e gostaria de um orçamento de plano de saúde.\n\n'
            + '• Contratação: ' + a + '\n'
            + '• Vidas: ' + b + '\n'
            + '• Plano de interesse: ' + c;
        var url = 'https://wa.me/' + (WA || '') + '?text=' + encodeURIComponent(texto);

        // so categorias das opcoes (nada digitado pela pessoa), para medir no painel/GTM
        if (typeof T === 'function') T('presell_whatsapp_click', { variant: 'whatsapp', vidas: b, profile: a, plano: c });
        setTimeout(function () { window.location.href = url; }, 200);
    });
})();
</script>
@endpush
