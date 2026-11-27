<?php
declare(strict_types=1);
require __DIR__ . '/config/helpers.php';
require __DIR__ . '/config/db.php';
$spaConfig = $pdo->query('SELECT * FROM config_spa ORDER BY id LIMIT 1')->fetch();

$etapa = filter_input(INPUT_GET, 'etapa', FILTER_VALIDATE_INT);
$etapa = $etapa !== false && $etapa !== null && $etapa >= 1 && $etapa <= 4 ? $etapa : 1;
$tiposValidos = ['Agendar Horário / Procedimento', 'Falar com Especialista de um Setor'];
$tipo = $_GET['tipo'] ?? '';
if (!is_string($tipo) || !in_array($tipo, $tiposValidos, true)) {
    $tipo = '';
}

$setor = null;
$protocolo = '';
if ($etapa === 2 && $tipo === '') {
    redirect('index.php');
}
if ($etapa === 3) {
    $setorId = filter_input(INPUT_GET, 'setor', FILTER_VALIDATE_INT);
    if ($tipo === '' || $setorId === false || $setorId === null || $setorId < 1) {
        redirect('index.php?etapa=2&tipo=' . rawurlencode($tipo ?: $tiposValidos[0]));
    }
    $statement = $pdo->prepare('SELECT * FROM setores WHERE id = ? AND ativo = 1');
    $statement->execute([$setorId]);
    $setor = $statement->fetch();
    if (!$setor) {
        redirect('index.php?etapa=2&tipo=' . rawurlencode($tipo));
    }
}
if ($etapa === 4) {
    $protocolo = $_GET['protocolo'] ?? '';
    if (!is_string($protocolo) || !preg_match('/^SPA-\d{4}-\d{4}$/', $protocolo)) {
        redirect('index.php');
    }
    $statement = $pdo->prepare('SELECT en.*, s.nome_setor, s.responsavel_nome, s.whatsapp_setor, s.telefone_setor, s.mensagem_whatsapp FROM encaminhamentos en JOIN setores s ON s.id = en.setor_id WHERE en.protocolo = ?');
    $statement->execute([$protocolo]);
    $encaminhamento = $statement->fetch();
    if (!$encaminhamento) {
        redirect('index.php');
    }
    $setor = $encaminhamento;
}
$setores = $etapa === 2 ? $pdo->query('SELECT * FROM setores WHERE ativo = 1 ORDER BY ordem, nome_setor')->fetchAll() : [];
$online = spa_is_open();
$progress = $etapa;
$telRecepcao = phone_digits($spaConfig['telefone_recepcao']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($spaConfig['nome_spa']) ?> | Recepção Digital</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body{font-family:'Plus Jakarta Sans',sans-serif;background:#fbf8f5;color:#493b3b}
        h1,h2,.serif{font-family:'Cormorant Garamond',serif}
        .gold{color:#a87943}.rose{background:#f8eeeb}.card{box-shadow:0 18px 55px rgba(89,58,51,.08)}
    </style>
</head>
<body class="min-h-screen">
<header class="border-b border-rose-100 bg-white/80">
    <div class="mx-auto flex max-w-6xl items-center justify-between px-5 py-5">
        <a href="index.php" class="serif text-3xl font-semibold tracking-wide text-[#684a47]">Lumière <span class="gold">&</span> Beleza</a>
        <div class="hidden text-right text-xs text-stone-500 sm:block"><?= e($spaConfig['endereco']) ?><br><?= e($spaConfig['horario_funcionamento']) ?></div>
    </div>
</header>
<main class="mx-auto max-w-5xl px-5 py-10 md:py-14">
    <div class="mx-auto mb-9 max-w-2xl">
        <div class="mb-3 flex justify-between text-xs font-semibold uppercase tracking-[.18em] text-stone-400"><span>Recepção Digital</span><span>Etapa <?= $progress ?> de 4</span></div>
        <div class="h-1.5 overflow-hidden rounded-full bg-rose-100"><div class="h-full rounded-full bg-[#b58a62]" style="width:<?= (int) ($progress * 25) ?>%"></div></div>
    </div>
    <section class="card mx-auto max-w-4xl rounded-[2rem] border border-white bg-white px-6 py-9 md:px-12 md:py-12">
        <?php if ($etapa === 1): ?>
            <div class="text-center">
                <p class="mb-3 text-xs font-semibold uppercase tracking-[.28em] gold">Um refúgio de beleza e bem-estar</p>
                <h1 class="text-5xl font-medium leading-tight text-[#684a47] md:text-6xl"><?= e($spaConfig['nome_spa']) ?></h1>
                <p class="serif mt-3 text-2xl italic text-stone-500"><?= e($spaConfig['slogan']) ?></p>
                <div class="mt-6 inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm <?= $online ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' ?>">
                    <span class="h-2 w-2 rounded-full <?= $online ? 'bg-emerald-500' : 'bg-amber-500' ?>"></span>
                    <?= $online ? 'Recepção Online Agora' : 'Atendimento Agendado' ?>
                </div>
                <div class="mt-10 grid gap-4 text-left md:grid-cols-3">
                    <a href="index.php?etapa=2&amp;tipo=<?= rawurlencode($tiposValidos[0]) ?>" class="rounded-2xl border border-rose-100 p-6 transition hover:border-[#c39a71] hover:bg-[#fcf8f5]">
                        <span class="serif text-3xl gold">01</span><h2 class="mt-3 text-xl font-semibold text-[#684a47]">Agendar Horário / Procedimento</h2><p class="mt-2 text-sm leading-6 text-stone-500">Encontre o cuidado ideal para você.</p>
                    </a>
                    <a href="index.php?etapa=2&amp;tipo=<?= rawurlencode($tiposValidos[1]) ?>" class="rounded-2xl border border-rose-100 p-6 transition hover:border-[#c39a71] hover:bg-[#fcf8f5]">
                        <span class="serif text-3xl gold">02</span><h2 class="mt-3 text-xl font-semibold text-[#684a47]">Falar com Especialista</h2><p class="mt-2 text-sm leading-6 text-stone-500">Nossa equipe está pronta para orientar.</p>
                    </a>
                    <a href="tel:<?= e($telRecepcao) ?>" class="rounded-2xl border border-rose-100 p-6 transition hover:border-[#c39a71] hover:bg-[#fcf8f5]">
                        <span class="serif text-3xl gold">03</span><h2 class="mt-3 text-xl font-semibold text-[#684a47]">Ligar para a Recepção</h2><p class="mt-2 text-sm leading-6 text-stone-500"><?= e($spaConfig['telefone_recepcao']) ?></p>
                    </a>
                </div>
                <p class="mt-8 text-sm text-stone-500"><?= e($spaConfig['endereco']) ?></p>
            </div>
        <?php elseif ($etapa === 2): ?>
            <div class="mb-8">
                <p class="text-xs font-semibold uppercase tracking-[.2em] gold">Encontre seu momento</p>
                <h1 class="mt-2 text-4xl font-semibold text-[#684a47] md:text-5xl">Escolha um setor</h1>
                <p class="mt-2 text-stone-500"><?= e($tipo) ?></p>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <?php foreach ($setores as $item): ?>
                    <a href="index.php?etapa=3&amp;tipo=<?= rawurlencode($tipo) ?>&amp;setor=<?= (int) $item['id'] ?>" class="rounded-2xl border border-rose-100 p-5 transition hover:border-[#c39a71] hover:bg-[#fcf8f5]">
                        <h2 class="serif text-2xl font-semibold text-[#684a47]"><?= e($item['nome_setor']) ?></h2>
                        <p class="mt-1 text-sm font-medium gold"><?= e($item['subtitulo']) ?></p>
                        <p class="mt-3 text-sm leading-6 text-stone-500"><?= e($item['descricao']) ?></p>
                        <div class="mt-4 flex flex-wrap justify-between gap-2 border-t border-rose-100 pt-4 text-xs text-stone-500"><span>Especialista: <strong><?= e($item['responsavel_nome']) ?></strong></span><span>Retorno: <strong><?= e($item['tempo_medio_espera']) ?></strong></span></div>
                    </a>
                <?php endforeach; ?>
            </div>
            <nav class="mt-8 flex flex-wrap justify-between gap-3"><a class="rounded-full border border-stone-200 px-5 py-3 text-sm font-semibold text-stone-600 hover:bg-stone-50" href="index.php?etapa=1">← Voltar à Tela Anterior</a><a class="rounded-full bg-[#684a47] px-5 py-3 text-sm font-semibold text-white hover:bg-[#523a38]" href="index.php">⌂ Tela Inicial</a></nav>
        <?php elseif ($etapa === 3): ?>
            <p class="text-xs font-semibold uppercase tracking-[.2em] gold">Atendimento personalizado</p>
            <h1 class="serif mt-2 text-4xl font-semibold text-[#684a47]"><?= e($setor['nome_setor']) ?></h1>
            <p class="mt-2 text-stone-500"><?= e($setor['descricao']) ?></p>
            <div class="rose mt-6 rounded-2xl p-5 text-sm text-stone-600"><strong>Especialista:</strong> <?= e($setor['responsavel_nome']) ?> <span class="mx-2">·</span><strong>Tempo médio:</strong> <?= e($setor['tempo_medio_espera']) ?></div>
            <form action="encaminhar.php" method="post" class="mt-8 space-y-5">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="setor_id" value="<?= (int) $setor['id'] ?>">
                <input type="hidden" name="tipo_atendimento" value="<?= e($tipo) ?>">
                <label class="block text-sm font-semibold text-stone-700">Seu nome
                    <input required maxlength="100" name="cliente_nome" autocomplete="name" class="mt-2 w-full rounded-xl border border-rose-100 bg-[#fffdfc] px-4 py-3 outline-none focus:border-[#b58a62]" placeholder="Como podemos chamar você?">
                </label>
                <label class="block text-sm font-semibold text-stone-700">WhatsApp / Telefone
                    <input required maxlength="30" name="cliente_telefone" autocomplete="tel" class="mt-2 w-full rounded-xl border border-rose-100 bg-[#fffdfc] px-4 py-3 outline-none focus:border-[#b58a62]" placeholder="(11) 99999-9999">
                </label>
                <label class="block text-sm font-semibold text-stone-700">Observação <span class="font-normal text-stone-400">(opcional)</span>
                    <textarea maxlength="1000" name="observacao" rows="3" class="mt-2 w-full rounded-xl border border-rose-100 bg-[#fffdfc] px-4 py-3 outline-none focus:border-[#b58a62]" placeholder="Conte um pouquinho sobre o que você precisa."></textarea>
                </label>
                <p class="text-sm font-semibold text-stone-700">Como prefere ser atendida?</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <button name="canal" value="WhatsApp" class="rounded-xl bg-[#806055] px-5 py-4 font-semibold text-white transition hover:bg-[#684a47]">Encaminhar para WhatsApp do Setor</button>
                    <button name="canal" value="Ligação" class="rounded-xl border border-[#806055] px-5 py-4 font-semibold text-[#684a47] transition hover:bg-rose-50">Encaminhar para Ligação Telefônica</button>
                </div>
            </form>
            <nav class="mt-8 flex flex-wrap justify-between gap-3"><a class="rounded-full border border-stone-200 px-5 py-3 text-sm font-semibold text-stone-600 hover:bg-stone-50" href="index.php?etapa=2&amp;tipo=<?= rawurlencode($tipo) ?>">← Voltar à Escolha de Setores</a><a class="rounded-full bg-[#684a47] px-5 py-3 text-sm font-semibold text-white hover:bg-[#523a38]" href="index.php">⌂ Cancelar e Voltar ao Início</a></nav>
        <?php else: ?>
            <div class="text-center">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-3xl text-emerald-700">✓</div>
                <p class="mt-5 text-xs font-semibold uppercase tracking-[.2em] gold">Solicitação registrada</p>
                <h1 class="serif mt-2 text-5xl font-semibold text-[#684a47]">Obrigada, <?= e($encaminhamento['cliente_nome']) ?>!</h1>
                <p class="mt-3 text-stone-500">Nossa equipe dará continuidade ao seu atendimento.</p>
                <div class="rose mx-auto mt-7 max-w-xl rounded-2xl p-6 text-left">
                    <p class="text-xs font-semibold uppercase tracking-widest text-stone-500">Seu protocolo</p><p class="serif mt-1 text-3xl font-semibold gold"><?= e($encaminhamento['protocolo']) ?></p>
                    <div class="mt-4 space-y-2 border-t border-white pt-4 text-sm text-stone-600"><p><strong>Setor:</strong> <?= e($encaminhamento['nome_setor']) ?></p><p><strong>Especialista:</strong> <?= e($encaminhamento['responsavel_nome']) ?></p><p><strong>Canal escolhido:</strong> <?= e($encaminhamento['canal_escolhido']) ?></p></div>
                </div>
                <?php
                $mensagem = $encaminhamento['mensagem_whatsapp'] . ' Meu protocolo é ' . $encaminhamento['protocolo'] . '.';
                $waUrl = 'https://wa.me/' . phone_digits($encaminhamento['whatsapp_setor']) . '?text=' . rawurlencode($mensagem);
                $telSetor = phone_digits($encaminhamento['telefone_setor']);
                ?>
                <div class="mt-7 flex flex-wrap justify-center gap-3">
                    <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer" class="rounded-full bg-[#55765b] px-6 py-3 font-semibold text-white hover:bg-[#436449]">Abrir WhatsApp da Especialista</a>
                    <a href="tel:<?= e($telSetor) ?>" class="rounded-full border border-[#806055] px-6 py-3 font-semibold text-[#684a47] hover:bg-rose-50">Ligar para o Setor</a>
                </div>
            </div>
            <nav class="mt-9 flex flex-wrap justify-between gap-3"><a class="rounded-full border border-stone-200 px-5 py-3 text-sm font-semibold text-stone-600 hover:bg-stone-50" href="index.php?etapa=3&amp;tipo=<?= rawurlencode($encaminhamento['tipo_atendimento']) ?>&amp;setor=<?= (int) $encaminhamento['setor_id'] ?>">← Voltar à Tela Anterior</a><a class="rounded-full bg-[#684a47] px-5 py-3 text-sm font-semibold text-white hover:bg-[#523a38]" href="index.php">⌂ Iniciar Novo Atendimento</a></nav>
        <?php endif; ?>
    </section>
</main>
<footer class="px-5 pb-8 text-center text-xs text-stone-400">
    <p><?= e($spaConfig['nome_spa']) ?> · <?= e($spaConfig['telefone_recepcao']) ?></p>
    <a href="login.php" class="mt-3 inline-block hover:text-[#806055]">Painel da Gestora</a>
</footer>
</body>
</html>
