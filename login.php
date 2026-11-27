<?php
declare(strict_types=1);
require __DIR__ . '/config/helpers.php';
require __DIR__ . '/config/db.php';

if (!empty($_SESSION['admin_id'])) {
    redirect('painel.php');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $senha = (string) ($_POST['senha'] ?? '');
    $statement = $pdo->prepare('SELECT id, usuario, senha_hash FROM admin WHERE usuario = ?');
    $statement->execute([$usuario]);
    $admin = $statement->fetch();
    if ($admin && password_verify($senha, $admin['senha_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_usuario'] = $admin['usuario'];
        redirect('painel.php');
    }
    $error = 'Usuário ou senha inválidos.';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Painel da Gestora | Lumière</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body{font-family:'Plus Jakarta Sans',sans-serif;background:#fbf8f5}h1{font-family:'Cormorant Garamond',serif}</style>
</head>
<body class="flex min-h-screen items-center justify-center px-5 py-10 text-stone-700">
<main class="w-full max-w-md rounded-[2rem] bg-white p-8 shadow-xl md:p-10">
    <a href="index.php" class="text-sm text-stone-500 hover:text-[#806055]">← Voltar à recepção</a>
    <p class="mt-8 text-xs font-semibold uppercase tracking-[.2em] text-[#a87943]">Área administrativa</p>
    <h1 class="mt-2 text-5xl font-semibold text-[#684a47]">Bem-vinda</h1>
    <p class="mt-2 text-sm text-stone-500">Acesse o painel de gestão da Lumière.</p>
    <?php if ($error !== ''): ?><p role="alert" class="mt-5 rounded-xl bg-rose-50 p-3 text-sm text-rose-800"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="mt-7 space-y-5">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label class="block text-sm font-semibold">Usuário<input required name="usuario" autocomplete="username" class="mt-2 w-full rounded-xl border border-rose-100 px-4 py-3 outline-none focus:border-[#b58a62]"></label>
        <label class="block text-sm font-semibold">Senha<input required type="password" name="senha" autocomplete="current-password" class="mt-2 w-full rounded-xl border border-rose-100 px-4 py-3 outline-none focus:border-[#b58a62]"></label>
        <button class="w-full rounded-xl bg-[#684a47] px-5 py-3 font-semibold text-white hover:bg-[#523a38]">Entrar no painel</button>
    </form>
    <p class="mt-6 text-center text-xs text-stone-400">Acesso inicial: admin / 123456 — altere a senha após a instalação.</p>
</main>
</body>
</html>
