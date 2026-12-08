<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Painel do funil | Erro</title>
    <style>
        body { margin: 0; background: #F6F3EC; color: #10233F; font: 400 1rem/1.55 system-ui, -apple-system, 'Segoe UI', sans-serif; }
        .wrap { width: min(720px, 100% - 2rem); margin: 3rem auto; }
        h1 { font-size: 1.5rem; margin: 0 0 .6rem; }
        .box { background: #FDECEA; border: 1px solid #E7B4AE; color: #7A2A20; border-radius: 12px; padding: 1rem 1.1rem; margin-top: 1rem; font-size: .92rem; word-break: break-word; }
        .box b { display: block; margin-bottom: .3rem; }
        a { color: #154FA3; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Não consegui montar o funil</h1>
    <p>O painel não conseguiu ler ou criar a tabela de acessos no banco de dados. Mande esta tela para quem cuida do servidor.</p>
    <div class="box"><b>{{ $tipo }}</b>{{ $mensagem }}</div>
    <p style="margin-top:1.2rem"><a href="">Tentar de novo</a></p>
</div>
</body>
</html>
