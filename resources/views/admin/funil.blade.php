<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Funil por etapas | BuscarPlanos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --paper: #F6F3EC; --card: #FFFDF9; --ink: #10233F; --muted: #5A6B82; --line: #DDD6C8;
            --brand: #1B66D1; --brand-deep: #154FA3; --brand-soft: #8FB4EC;
            --mint: #E1F2EA; --mint-ink: #1B6A4D; --green: #1F9D6B;
            --amber-bg: #FFF1D6; --amber-ink: #8A4B00; --amber: #E8890C;
            --sans: 'Sora', system-ui, -apple-system, 'Segoe UI', sans-serif;
            --ease: cubic-bezier(.16, 1, .3, 1);
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--paper); color: var(--ink); font: 400 1rem/1.5 var(--sans); -webkit-font-smoothing: antialiased; }
        .wrap { width: min(1100px, 100% - 2rem); margin: 0 auto; padding: 1.5rem 0 3rem; }
        h1 { font: 700 clamp(1.5rem, 4.6vw, 1.95rem)/1.15 var(--sans); letter-spacing: -.03em; margin: 0; }

        /* ---------- topo e filtro de datas ---------- */
        .top { display: flex; flex-wrap: wrap; gap: 1rem 1.5rem; align-items: flex-end; justify-content: space-between; margin-bottom: 1.4rem; }
        .sub { margin: .35rem 0 0; font-size: .9rem; color: var(--muted); }
        .range form { display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; margin: 0; }
        .select { position: relative; display: inline-block; }
        .select::after { content: ""; position: absolute; right: 1rem; top: 50%; width: 7px; height: 7px; border-right: 2px solid var(--muted); border-bottom: 2px solid var(--muted); transform: translateY(-70%) rotate(45deg); pointer-events: none; }
        .select select { appearance: none; -webkit-appearance: none; font: 600 .9rem var(--sans); color: var(--ink); background: var(--card); border: 1px solid var(--line); border-radius: 999px; padding: .6rem 2.6rem .6rem 1.1rem; min-height: 44px; min-width: 180px; cursor: pointer; transition: border-color .2s, box-shadow .2s; }
        .select select:hover { border-color: var(--brand-soft); }
        .select select:focus-visible { border-color: var(--brand); box-shadow: 0 0 0 3px rgba(27,102,209,.15); }
        .dates { display: none; align-items: center; gap: .5rem; font-size: .85rem; color: var(--muted); }
        .dates.on { display: inline-flex; flex-wrap: wrap; }
        .dates label { display: inline-flex; gap: .35rem; align-items: center; }
        .dates input[type=date] { font: inherit; color: var(--ink); border: 1px solid var(--line); border-radius: 12px; background: var(--card); padding: .35rem .6rem; min-height: 40px; }
        .btn { font: 600 .85rem var(--sans); border: 0; border-radius: 999px; background: var(--brand); color: #fff; padding: .55rem 1.1rem; min-height: 40px; cursor: pointer; }
        .btn:hover { background: var(--brand-deep); }
        :focus-visible { outline: 3px solid var(--brand); outline-offset: 2px; border-radius: 8px; }

        /* ---------- funil na horizontal ---------- */
        .panel { background: var(--card); border: 1px solid var(--line); border-radius: 18px; padding: 1.4rem 1rem 1.2rem; }
        .empty { font-size: .9rem; color: var(--muted); background: var(--paper); border-radius: 10px; padding: .6rem .8rem; margin: 0 0 1rem; }
        .scroll { overflow-x: auto; padding-bottom: .4rem; -webkit-overflow-scrolling: touch; }
        .hint { display: none; margin: .6rem 0 0; font-size: .75rem; color: var(--muted); text-align: center; }

        .chart { list-style: none; margin: 0; padding: 0; display: flex; min-width: 760px; }
        .col, .conv { display: grid; grid-template-rows: 2.2rem 190px auto; }
        .col { flex: 1 1 0; min-width: 58px; text-align: center; }
        .conv { flex: 0 0 62px; }

        .count { align-self: end; font: 700 1.35rem/1 var(--sans); letter-spacing: -.02em; font-variant-numeric: tabular-nums; padding-bottom: .35rem; }
        .barwrap { position: relative; border-bottom: 2px solid var(--line); }
        .bar { position: absolute; left: 14%; right: 14%; bottom: 0; border-radius: 10px 10px 0 0; background: linear-gradient(0deg, var(--brand), var(--brand-soft)); transform-origin: bottom; animation: grow .8s var(--ease) both; animation-delay: calc(var(--i) * 60ms); }
        .col.pre .bar { background: linear-gradient(0deg, var(--brand-soft), #BBD1F3); }
        .col.lead .bar { background: linear-gradient(0deg, var(--green), #6FD1A6); }
        .col.lead .count { color: var(--mint-ink); }
        .lbl { padding-top: .6rem; font-size: .85rem; font-weight: 600; line-height: 1.25; }

        /* taxa de conversao entre uma etapa e a proxima */
        .conv .pill-area { grid-row: 2; align-self: center; display: flex; flex-direction: column; align-items: center; gap: .25rem; }
        .conv .arrow { color: var(--line); font-size: 1.1rem; line-height: 1; }
        .pill { font: 700 .8rem/1 var(--sans); font-variant-numeric: tabular-nums; padding: .38rem .55rem; border-radius: 999px; background: var(--mint); color: var(--mint-ink); white-space: nowrap; }
        .pill.mid { background: #FDF3DF; color: var(--amber-ink); }
        .pill.low { background: #FDECEA; color: #A33A2E; }
        .pill.worst { background: var(--amber-bg); color: var(--amber-ink); box-shadow: 0 0 0 1.5px var(--amber) inset; }
        .pill.na { background: var(--paper); color: var(--muted); font-weight: 500; }

        .foot { display: flex; flex-wrap: wrap; gap: .4rem 1.4rem; margin: 1.1rem 0 0; padding-top: 1rem; border-top: 1px solid var(--line); font-size: .85rem; color: var(--muted); }
        .foot b { color: var(--ink); font-weight: 600; }
        .foot .good { color: var(--mint-ink); }
        .foot .bad { color: var(--amber-ink); }

        @keyframes grow { from { transform: scaleY(0); } to { transform: scaleY(1); } }
        @media (max-width: 860px) { .hint { display: block; } }
        @media (prefers-reduced-motion: reduce) { .bar { animation: none; } .select select { transition: none; } }
    </style>
</head>
<body>
@php
    $n = fn ($v) => number_format($v, 0, ',', '.');
    $pct = fn ($v) => $v === null ? '–' : number_format($v, 1, ',', '.').'%';
    // "1 acesso direto" / "2 acessos diretos"
    $diretos = fn ($v) => $n($v).' '.($v === 1 ? 'acesso direto' : 'acessos diretos');
    $today = now('America/Sao_Paulo')->format('Y-m-d');
@endphp
<div class="wrap">
    <header class="top">
        <div>
            <h1>Funil por etapas</h1>
            <p class="sub">{{ $rangeLabel }} · sessões únicas · horário de São Paulo</p>
        </div>
        <div class="range">
            <form method="GET" id="range-form">
                <label class="select" for="period">
                    <span style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)">Período</span>
                    <select name="period" id="period" aria-label="Período">
                        @foreach ($periods as $key => $label)
                            <option value="{{ $key }}" @selected($period === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="select" for="origin">
                    <span style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)">Origem</span>
                    <select name="origin" id="origin" aria-label="Origem">
                        @foreach ($origins as $key => $label)
                            <option value="{{ $key }}" @selected($origin === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <span class="dates {{ $period === 'custom' ? 'on' : '' }}" id="dates">
                    <label>De <input type="date" name="from" value="{{ $from }}" max="{{ $today }}"></label>
                    <label>até <input type="date" name="to" value="{{ $to }}" max="{{ $today }}"></label>
                    <button type="submit" class="btn">Aplicar</button>
                </span>
                <noscript><button type="submit" class="btn">Aplicar</button></noscript>
            </form>
        </div>
    </header>

    <section class="panel" aria-label="Funil: quantidade por etapa e conversão entre etapas">
        @if (! $hasData)
            <p class="empty">Ainda não há acessos neste período. Assim que o site receber visitas, as etapas aparecem aqui.</p>
        @endif

        <div class="scroll">
            <ol class="chart">
                @foreach ($funnel as $i => $row)
                    @if ($i > 0)
                        @php
                            $p = $row['pct_prev'];
                            $classe = $row['direct'] > 0 || $p === null ? 'na'
                                : ($i === $worst ? 'worst' : ($p >= 70 ? '' : ($p >= 40 ? 'mid' : 'low')));
                        @endphp
                        <li class="conv" aria-hidden="true">
                            <span class="pill-area">
                                <span class="pill {{ $classe }}" @if ($row['direct'] > 0) title="inclui {{ $diretos($row['direct']) }}, sem passar pela etapa anterior" @endif>{{ $p === null ? '–' : number_format($p, 0, ',', '.').'%' }}</span>
                                <span class="arrow">→</span>
                            </span>
                        </li>
                    @endif

                    <li class="col {{ $i === 0 ? 'pre' : '' }} {{ $i === count($funnel) - 1 ? 'lead' : '' }}" style="--i: {{ $i }}">
                        <span class="count">{{ $n($row['count']) }}</span>
                        <span class="barwrap" role="img" aria-label="{{ $row['label'] }}: {{ $n($row['count']) }} sessões">
                            <span class="bar" style="height: {{ $max > 0 ? max($row['count'] / $max * 100, $row['count'] > 0 ? 2 : 0) : 0 }}%"></span>
                        </span>
                        <span class="lbl">{{ $row['label'] }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
        <p class="hint">Deslize para o lado para ver todas as etapas →</p>

        <p class="foot">
            <span>Do quiz ao lead: <b class="good">{{ $pct($cards['rate']) }}</b></span>
            @if ($worst !== null)
                <span class="bad">Maior perda: <b>{{ $funnel[$worst - 1]['label'] }} → {{ $funnel[$worst]['label'] }}</b> ({{ $pct($funnel[$worst]['lost_pct']) }} saíram)</span>
            @endif
            @if ($funnel[2]['direct'] > 0)
                <span>O quiz inclui {{ $diretos($funnel[2]['direct']) }}, sem passar pelo botão da presell.</span>
            @endif
            <span>Origem das sessões:
                <b>Google {{ $n($originCounts['google']) }}</b> · Meta {{ $n($originCounts['meta']) }} ·
                Direto {{ $n($originCounts['direto']) }} · Outras {{ $n($originCounts['outras']) }}
            </span>
            @if ($hasBackfill)
                <span>Os dias 01/12 a 08/12 (até 12h50) foram reconstruídos do log do servidor, contando pessoas pelo aparelho e IP, sem robôs. O clique no botão da presell, nesses dias, é estimado.</span>
            @endif
        </p>
    </section>
</div>
<script>
    // Escolher um período envia na hora; "Personalizado" mostra as datas e espera o Aplicar.
    (function () {
        var sel = document.getElementById("period"), org = document.getElementById("origin"), dates = document.getElementById("dates"), form = document.getElementById("range-form");
        if (!sel || !dates || !form) return;
        function enviar() {
            // datas só vão na URL quando o período é "Personalizado"
            if (sel.value !== "custom") dates.querySelectorAll("input").forEach(function (i) { i.disabled = true; });
            if (org && org.value === "") org.disabled = true; // origem "todas" não precisa ir na URL
            form.submit();
        }
        sel.addEventListener("change", function () {
            if (sel.value === "custom") { dates.classList.add("on"); var f = dates.querySelector("input"); if (f) f.focus(); }
            else { dates.classList.remove("on"); enviar(); }
        });
        if (org) org.addEventListener("change", function () { if (sel.value !== "custom") enviar(); else form.submit(); });
    })();
</script>
</body>
</html>
