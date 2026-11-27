<?php
declare(strict_types=1);
require __DIR__ . '/config/helpers.php';
require __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
verify_csrf();

$setorId = filter_input(INPUT_POST, 'setor_id', FILTER_VALIDATE_INT);
$nome = trim((string) ($_POST['cliente_nome'] ?? ''));
$telefone = trim((string) ($_POST['cliente_telefone'] ?? ''));
$observacao = trim((string) ($_POST['observacao'] ?? ''));
$tipo = $_POST['tipo_atendimento'] ?? '';
$canal = $_POST['canal'] ?? '';
$tiposValidos = ['Agendar Horário / Procedimento', 'Falar com Especialista de um Setor'];

if (
    $setorId === false || $setorId === null || $setorId < 1 ||
    $nome === '' || mb_strlen($nome) > 100 ||
    $telefone === '' || mb_strlen($telefone) > 30 || phone_digits($telefone) === '' ||
    mb_strlen($observacao) > 1000 ||
    !is_string($tipo) || !in_array($tipo, $tiposValidos, true) ||
    !is_string($canal) || !in_array($canal, ['WhatsApp', 'Ligação'], true)
) {
    http_response_code(422);
    exit('Não foi possível validar os dados informados. Volte e confira o formulário.');
}

$checkSector = $pdo->prepare('SELECT id FROM setores WHERE id = ? AND ativo = 1');
$checkSector->execute([$setorId]);
if (!$checkSector->fetchColumn()) {
    http_response_code(422);
    exit('O setor selecionado não está disponível. Volte e escolha outro setor.');
}

do {
    $protocol = sprintf('SPA-%s-%04d', date('Y'), random_int(0, 9999));
    $checkProtocol = $pdo->prepare('SELECT 1 FROM encaminhamentos WHERE protocolo = ?');
    $checkProtocol->execute([$protocol]);
} while ($checkProtocol->fetchColumn());

$statement = $pdo->prepare("
    INSERT INTO encaminhamentos
        (protocolo, setor_id, cliente_nome, cliente_telefone, tipo_atendimento, canal_escolhido, observacao, status_atendimento, criado_em)
    VALUES (?, ?, ?, ?, ?, ?, ?, 'Encaminhado', ?)
");
$statement->execute([$protocol, $setorId, $nome, $telefone, $tipo, $canal, $observacao, date('Y-m-d H:i:s')]);
redirect('index.php?etapa=4&protocolo=' . rawurlencode($protocol));
