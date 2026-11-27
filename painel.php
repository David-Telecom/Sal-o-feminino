<?php
declare(strict_types=1);
require __DIR__ . '/config/helpers.php';
require __DIR__ . '/config/db.php';
require_admin();

$abas = ['visao-geral', 'fila', 'setores', 'configuracoes'];
$aba = $_GET['aba'] ?? 'visao-geral';
if (!is_string($aba) || !in_array($aba, $abas, true)) {
    $aba = 'visao-geral';
}
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'status') {
        $id = filter_input(INPUT_POST, 'encaminhamento_id', FILTER_VALIDATE_INT);
        $status = $_POST['status_atendimento'] ?? '';
        $allowedStatuses = ['Encaminhado', 'Em Atendimento', 'Retorno Realizado', 'Concluído'];
        if ($id && is_string($status) && in_array($status, $allowedStatuses, true)) {
            $statement = $pdo->prepare('UPDATE encaminhamentos SET status_atendimento = ? WHERE id = ?');
            $statement->execute([$status, $id]);
            $_SESSION['flash'] = 'Status do atendimento atualizado.';
        } else {
            $_SESSION['flash'] = 'Não foi possível atualizar o status.';
        }
        redirect('painel.php?aba=fila');
    }

    if ($action === 'toggle_setor' || $action === 'salvar_setor') {
        if ($action === 'toggle_setor') {
            $id = filter_input(INPUT_POST, 'setor_id', FILTER_VALIDATE_INT);
            if ($id) {
                $statement = $pdo->prepare('UPDATE setores SET ativo = CASE WHEN ativo = 1 THEN 0 ELSE 1 END WHERE id = ?');
                $statement->execute([$id]);
                $_SESSION['flash'] = 'Disponibilidade do setor atualizada.';
            } else {
                $_SESSION['flash'] = 'Setor inválido.';
            }
            redirect('painel.php?aba=setores');
        }

        $id = filter_input(INPUT_POST, 'setor_id', FILTER_VALIDATE_INT);
        $nome = trim((string) ($_POST['nome_setor'] ?? ''));
        $subtitulo = trim((string) ($_POST['subtitulo'] ?? ''));
        $descricao = trim((string) ($_POST['descricao'] ?? ''));
        $responsavel = trim((string) ($_POST['responsavel_nome'] ?? ''));
        $whatsapp = trim((string) ($_POST['whatsapp_setor'] ?? ''));
        $telefone = trim((string) ($_POST['telefone_setor'] ?? ''));
        $mensagem = trim((string) ($_POST['mensagem_whatsapp'] ?? ''));
        $espera = trim((string) ($_POST['tempo_medio_espera'] ?? ''));
        if ($nome === '' || $subtitulo === '' || $descricao === '' || $responsavel === '' || phone_digits($whatsapp) === '' || phone_digits($telefone) === '' || $mensagem === '' || $espera === '' || mb_strlen($nome) > 150 || mb_strlen($descricao) > 1000 || mb_strlen($mensagem) > 500) {
            $_SESSION['flash'] = 'Preencha todos os dados do setor com valores válidos.';
        } elseif ($id !== false && $id !== null && $id > 0) {
            $statement = $pdo->prepare('UPDATE setores SET nome_setor=?, subtitulo=?, descricao=?, responsavel_nome=?, whatsapp_setor=?, telefone_setor=?, mensagem_whatsapp=?, tempo_medio_espera=? WHERE id=?');
            $statement->execute([$nome, $subtitulo, $descricao, $responsavel, $whatsapp, $telefone, $mensagem, $espera, $id]);
            $_SESSION['flash'] = 'Setor atualizado com sucesso.';
        } else {
            $nextOrder = (int) $pdo->query('SELECT COALESCE(MAX(ordem), 0) + 1 FROM setores')->fetchColumn();
            $statement = $pdo->prepare('INSERT INTO setores (nome_setor, subtitulo, descricao, responsavel_nome, whatsapp_setor, telefone_setor, mensagem_whatsapp, tempo_medio_espera, ativo, ordem) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)');
            $statement->execute([$nome, $subtitulo, $descricao, $responsavel, $whatsapp, $telefone, $mensagem, $espera, $nextOrder]);
            $_SESSION['flash'] = 'Novo setor adicionado.';
        }
        redirect('painel.php?aba=setores');
    }

    if ($action === 'salvar_config') {
        $nome = trim((string) ($_POST['nome_spa'] ?? ''));
        $slogan = trim((string) ($_POST['slogan'] ?? ''));
        $telefone = trim((string) ($_POST['telefone_recepcao'] ?? ''));
        $whatsapp = trim((string) ($_POST['whatsapp_recepcao'] ?? ''));
        $endereco = trim((string) ($_POST['endereco'] ?? ''));
        $horario = trim((string) ($_POST['horario_funcionamento'] ?? ''));
        if ($nome === '' || $slogan === '' || phone_digits($telefone) === '' || phone_digits($whatsapp) === '' || $endereco === '' || $horario === '' || mb_strlen($nome) > 150 || mb_strlen($horario) > 150) {
            $_SESSION['flash'] = 'Revise os campos obrigatórios das configurações.';
        } else {
            $statement = $pdo->prepare('UPDATE config_spa SET nome_spa=?, slogan=?, telefone_recepcao=?, whatsapp_recepcao=?, endereco=?, horario_funcionamento=? WHERE id=(SELECT id FROM config_spa ORDER BY id LIMIT 1)');
            $statement->execute([$nome, $slogan, $telefone, $whatsapp, $endereco, $horario]);
            $_SESSION['flash'] = 'Configurações do Spa salvas.';
        }
        redirect('painel.php?aba=configuracoes');
    }
    $_SESSION['flash'] = 'Ação inválida.';
    redirect('painel.php?aba=' . rawurlencode($aba));
}

$spaConfig = $pdo->query('SELECT * FROM config_spa ORDER BY id LIMIT 1')->fetch();
$today = (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d');
$statement = $pdo->prepare('SELECT COUNT(*) FROM encaminhamentos WHERE substr(criado_em, 1, 10) = ?');
$statement->execute([$today]);
$todayTotal = (int) $statement->fetchColumn();
$channelCounts = $pdo->query("SELECT canal_escolhido, COUNT(*) AS total FROM encaminhamentos GROUP BY canal_escolhido")->fetchAll();
$channels = ['WhatsApp' => 0, 'Ligação' => 0];
foreach ($channelCounts as $row) {
    if (isset($channels[$row['canal_escolhido']])) {
        $channels[$row['canal_escolhido']] = (int) $row['total'];
    }
}
$channelTotal = array_sum($channels);
$sectorStats = $pdo->query('SELECT s.nome_setor, COUNT(en.id) AS total FROM setores s LEFT JOIN encaminhamentos en ON en.setor_id=s.id GROUP BY s.id ORDER BY s.ordem, s.nome_setor')->fetchAll();
$encaminhamentos = $aba === 'fila' ? $pdo->query('SELECT en.*, s.nome_setor, s.whatsapp_setor FROM encaminhamentos en JOIN setores s ON s.id=en.setor_id ORDER BY en.criado_em DESC, en.id DESC')->fetchAll() : [];
$setores = $aba === 'setores' ? $pdo->query('SELECT * FROM setores ORDER BY ordem, nome_setor')->fetchAll() : [];
$editId = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT);
$editSector = null;
if ($aba === 'setores' && $editId) {
    $statement = $pdo->prepare('SELECT * FROM setores WHERE id = ?');
    $statement->execute([$editId]);
    $editSector = $statement->fetch() ?: null;
}
$sectorForm = $editSector ?: ['id' => '', 'nome_setor' => '', 'subtitulo' => '', 'descricao' => '', 'responsavel_nome' => '', 'whatsapp_setor' => '', 'telefone_setor' => '', 'mensagem_whatsapp' => '', 'tempo_medio_espera' => 'Até 15 min'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Painel | <?= e($spaConfig['nome_spa']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body{font-family:'Plus Jakarta Sans',sans-serif;background:#fbf8f5}h1,h2,.serif{font-family:'Cormorant Garamond',serif}</style>
</head>
<body class="min-h-screen text-stone-700">
<header class="border-b border-rose-100 bg-white">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-5">
        <a href="painel.php" class="serif text-3xl font-semibold text-[#684a47]"><?= e($spaConfig['nome_spa']) ?> <span class="text-sm font-sans font-normal text-stone-400">· Gestão</span></a>
        <div class="flex items-center gap-4 text-sm"><a class="text-stone-500 hover:text-[#684a47]" href="index.php">⌂ Ver Recepção Pública</a><form method="post" action="logout.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="font-semibold text-[#684a47] hover:underline">Sair</button></form></div>
    </div>
</header>
<main class="mx-auto max-w-7xl px-5 py-8">
    <div class="mb-7"><p class="text-xs font-semibold uppercase tracking-[.2em] text-[#a87943]">Painel da Gestora</p><h1 class="mt-1 text-5xl font-semibold text-[#684a47]">Visão do atendimento</h1></div>
    <nav class="mb-7 flex flex-wrap gap-2">
        <?php foreach (['visao-geral' => 'Visão geral', 'fila' => 'Encaminhamentos', 'setores' => 'Setores & profissionais', 'configuracoes' => 'Configurações'] as $key => $label): ?>
            <a href="painel.php?aba=<?= e($key) ?>" class="rounded-full px-4 py-2 text-sm font-semibold <?= $aba === $key ? 'bg-[#684a47] text-white' : 'bg-white text-stone-600 hover:bg-rose-50' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if ($flash !== ''): ?><p role="status" class="mb-6 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><?= e($flash) ?></p><?php endif; ?>

    <?php if ($aba === 'visao-geral'): ?>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <article class="rounded-2xl bg-white p-6 shadow-sm"><p class="text-sm text-stone-500">Atendimentos hoje</p><p class="serif mt-2 text-5xl font-semibold text-[#684a47]"><?= $todayTotal ?></p></article>
            <article class="rounded-2xl bg-white p-6 shadow-sm"><p class="text-sm text-stone-500">Encaminhamentos por WhatsApp</p><p class="serif mt-2 text-5xl font-semibold text-[#684a47]"><?= $channels['WhatsApp'] ?></p><p class="mt-2 text-xs text-stone-400"><?= $channelTotal ? (int) round($channels['WhatsApp'] * 100 / $channelTotal) : 0 ?>% do total</p></article>
            <article class="rounded-2xl bg-white p-6 shadow-sm"><p class="text-sm text-stone-500">Solicitações de ligação</p><p class="serif mt-2 text-5xl font-semibold text-[#684a47]"><?= $channels['Ligação'] ?></p><p class="mt-2 text-xs text-stone-400"><?= $channelTotal ? (int) round($channels['Ligação'] * 100 / $channelTotal) : 0 ?>% do total</p></article>
        </div>
        <section class="mt-6 rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="serif text-3xl font-semibold text-[#684a47]">Distribuição por setor</h2>
            <?php foreach ($sectorStats as $stat): $count = (int) $stat['total']; $percent = $channelTotal ? (int) round($count * 100 / $channelTotal) : 0; ?>
                <div class="mt-5">
                    <div class="mb-2 flex justify-between gap-4 text-sm"><span><?= e($stat['nome_setor']) ?></span><span class="shrink-0 text-stone-500"><?= $count ?> · <?= $percent ?>%</span></div>
                    <div class="h-2 overflow-hidden rounded-full bg-rose-100"><div class="h-full rounded-full bg-[#b58a62]" style="width:<?= $percent ?>%"></div></div>
                </div>
            <?php endforeach; ?>
        </section>
    <?php elseif ($aba === 'fila'): ?>
        <section class="overflow-hidden rounded-2xl bg-white shadow-sm">
            <div class="border-b border-rose-100 p-6"><h2 class="serif text-3xl font-semibold text-[#684a47]">Fila de encaminhamentos & retornos</h2></div>
            <?php if (!$encaminhamentos): ?><p class="p-6 text-sm text-stone-500">Ainda não há encaminhamentos.</p><?php else: ?>
                <div class="overflow-x-auto"><table class="w-full min-w-[980px] text-left text-sm">
                    <thead class="bg-[#fcf8f5] text-xs uppercase tracking-wide text-stone-500"><tr><th class="p-4">Protocolo / Data</th><th class="p-4">Cliente</th><th class="p-4">Setor / Canal</th><th class="p-4">Observação</th><th class="p-4">Status</th><th class="p-4">Contato</th></tr></thead>
                    <tbody class="divide-y divide-rose-50">
                    <?php foreach ($encaminhamentos as $item): ?>
                        <tr class="align-top"><td class="p-4"><strong class="text-[#684a47]"><?= e($item['protocolo']) ?></strong><br><span class="text-xs text-stone-400"><?= e(date('d/m/Y H:i', strtotime($item['criado_em']))) ?></span></td>
                        <td class="p-4"><?= e($item['cliente_nome']) ?><br><span class="text-xs text-stone-500"><?= e($item['cliente_telefone']) ?></span></td>
                        <td class="p-4"><?= e($item['nome_setor']) ?><br><span class="text-xs text-stone-500"><?= e($item['canal_escolhido']) ?></span></td>
                        <td class="max-w-xs whitespace-normal p-4 text-stone-500"><?= $item['observacao'] !== '' ? e($item['observacao']) : '—' ?></td>
                        <td class="p-4"><form method="post" class="flex gap-2"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="encaminhamento_id" value="<?= (int) $item['id'] ?>"><select name="status_atendimento" class="rounded-lg border border-rose-100 px-2 py-2"><?php foreach (['Encaminhado', 'Em Atendimento', 'Retorno Realizado', 'Concluído'] as $status): ?><option value="<?= e($status) ?>" <?= $item['status_atendimento'] === $status ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select><button class="rounded-lg bg-[#684a47] px-3 py-2 text-white">Salvar</button></form></td>
                        <td class="p-4"><a class="whitespace-nowrap font-semibold text-[#55765b] hover:underline" target="_blank" rel="noopener noreferrer" href="https://wa.me/<?= e(phone_digits($item['cliente_telefone'])) ?>?text=<?= rawurlencode('Olá, ' . $item['cliente_nome'] . '! Aqui é da Lumière Spa & Beleza sobre o protocolo ' . $item['protocolo'] . '.') ?>">Retornar no WhatsApp ↗</a></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </section>
    <?php elseif ($aba === 'setores'): ?>
        <div class="grid items-start gap-6 lg:grid-cols-[1.4fr_1fr]">
            <section class="space-y-3">
                <?php foreach ($setores as $item): ?>
                    <article class="rounded-2xl bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div><h2 class="serif text-2xl font-semibold text-[#684a47]"><?= e($item['nome_setor']) ?></h2><p class="mt-1 text-sm text-stone-500"><?= e($item['responsavel_nome']) ?> · <?= e($item['tempo_medio_espera']) ?></p><p class="mt-2 text-xs <?= $item['ativo'] ? 'text-emerald-700' : 'text-stone-400' ?>"><?= $item['ativo'] ? 'Ativo na recepção' : 'Inativo' ?></p></div>
                            <div class="flex gap-2"><a class="rounded-full border border-rose-100 px-4 py-2 text-xs font-semibold text-[#684a47]" href="painel.php?aba=setores&amp;editar=<?= (int) $item['id'] ?>">Editar</a><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_setor"><input type="hidden" name="setor_id" value="<?= (int) $item['id'] ?>"><button class="rounded-full bg-[#684a47] px-4 py-2 text-xs font-semibold text-white"><?= $item['ativo'] ? 'Desativar' : 'Ativar' ?></button></form></div>
                        </div>
                        <p class="mt-3 text-xs text-stone-500">WhatsApp: <?= e($item['whatsapp_setor']) ?> · Telefone: <?= e($item['telefone_setor']) ?></p>
                    </article>
                <?php endforeach; ?>
            </section>
            <section class="rounded-2xl bg-white p-6 shadow-sm">
                <h2 class="serif text-3xl font-semibold text-[#684a47]"><?= $editSector ? 'Editar setor' : 'Adicionar setor' ?></h2>
                <?php if ($editSector): ?><a href="painel.php?aba=setores" class="mt-1 inline-block text-xs text-stone-500 underline">Cancelar edição</a><?php endif; ?>
                <form method="post" class="mt-5 space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="salvar_setor"><input type="hidden" name="setor_id" value="<?= e($sectorForm['id']) ?>">
                    <label class="block text-sm font-semibold">Nome do setor<input required maxlength="150" name="nome_setor" value="<?= e($sectorForm['nome_setor']) ?>" class="mt-1 w-full rounded-lg border border-rose-100 px-3 py-2"></label>
                    <label class="block text-sm font-semibold">Subtítulo<input required name="subtitulo" value="<?= e($sectorForm['subtitulo']) ?>" class="mt-1 w-full rounded-lg border border-rose-100 px-3 py-2"></label>
                    <label class="block text-sm font-semibold">Descrição<textarea required maxlength="1000" name="descricao" rows="3" class="mt-1 w-full rounded-lg border border-rose-100 px-3 py-2"><?= e($sectorForm['descricao']) ?></textarea></label>
                    <label class="block text-sm font-semibold">Responsável<input required name="responsavel_nome" value="<?= e($sectorForm['responsavel_nome']) ?>" class="mt-1 w-full rounded-lg border border-rose-100 px-3 py-2"></label>
                    <div class="grid gap-3 sm:grid-cols-2"><label class="block text-sm font-semibold">WhatsApp<input required name="whatsapp_setor" value="<?= e($sectorForm['whatsapp_setor']) ?>" class="mt-1 w-full rounded-lg border border-rose-100 px-3 py-2"></label><label class="block text-sm font-semibold">Telefone<input required name="telefone_setor" value="<?= e($sectorForm['telefone_setor']) ?>" class="mt-1 w-full rounded-lg border border-rose-100 px-3 py-2"></label></div>
                    <label class="block text-sm font-semibold">Mensagem automática<textarea required maxlength="500" name="mensagem_whatsapp" rows="2" class="mt-1 w-full rounded-lg border border-rose-100 px-3 py-2"><?= e($sectorForm['mensagem_whatsapp']) ?></textarea></label>
                    <label class="block text-sm font-semibold">Tempo médio de retorno<input required name="tempo_medio_espera" value="<?= e($sectorForm['tempo_medio_espera']) ?>" class="mt-1 w-full rounded-lg border border-rose-100 px-3 py-2"></label>
                    <button class="w-full rounded-xl bg-[#684a47] px-4 py-3 font-semibold text-white hover:bg-[#523a38]"><?= $editSector ? 'Salvar alterações' : 'Adicionar setor' ?></button>
                </form>
            </section>
        </div>
    <?php else: ?>
        <section class="max-w-3xl rounded-2xl bg-white p-6 shadow-sm md:p-8">
            <h2 class="serif text-3xl font-semibold text-[#684a47]">Configurações gerais do Spa</h2>
            <form method="post" class="mt-6 grid gap-5 sm:grid-cols-2">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="salvar_config">
                <label class="block text-sm font-semibold">Nome do Spa<input required maxlength="150" name="nome_spa" value="<?= e($spaConfig['nome_spa']) ?>" class="mt-2 w-full rounded-xl border border-rose-100 px-4 py-3"></label>
                <label class="block text-sm font-semibold">Slogan<input required name="slogan" value="<?= e($spaConfig['slogan']) ?>" class="mt-2 w-full rounded-xl border border-rose-100 px-4 py-3"></label>
                <label class="block text-sm font-semibold">Telefone da recepção<input required name="telefone_recepcao" value="<?= e($spaConfig['telefone_recepcao']) ?>" class="mt-2 w-full rounded-xl border border-rose-100 px-4 py-3"></label>
                <label class="block text-sm font-semibold">WhatsApp da recepção<input required name="whatsapp_recepcao" value="<?= e($spaConfig['whatsapp_recepcao']) ?>" class="mt-2 w-full rounded-xl border border-rose-100 px-4 py-3"></label>
                <label class="block text-sm font-semibold sm:col-span-2">Endereço<input required name="endereco" value="<?= e($spaConfig['endereco']) ?>" class="mt-2 w-full rounded-xl border border-rose-100 px-4 py-3"></label>
                <label class="block text-sm font-semibold sm:col-span-2">Horário de funcionamento<input required maxlength="150" name="horario_funcionamento" value="<?= e($spaConfig['horario_funcionamento']) ?>" class="mt-2 w-full rounded-xl border border-rose-100 px-4 py-3"><span class="mt-1 block text-xs font-normal text-stone-400">Para o status online, informe uma faixa de horário como 09:00 às 20:00.</span></label>
                <button class="rounded-xl bg-[#684a47] px-5 py-3 font-semibold text-white hover:bg-[#523a38] sm:col-span-2">Salvar configurações</button>
            </form>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
