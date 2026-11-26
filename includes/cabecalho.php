<?php
// Liga a sessão aqui para o menu saber se há alguém logado
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
// require_once = traz o arquivo, mas só uma vez (evita repetição)
require_once __DIR__ . '/funcoes.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <!-- Esta linha faz o site se ajustar ao celular (responsivo) -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AndonPulse</title>

    <!-- Se a página pedir ($atualizarAuto = true), recarrega a cada 30 segundos.
         É isso que dá o efeito "ao vivo" e faz o tema dia/noite trocar sozinho na TV -->
    <?php if (!empty($atualizarAuto)): ?>
        <meta http-equiv="refresh" content="30">
    <?php endif; ?>

    <link rel="stylesheet" href="<?= BASE ?>asset/css/style.css">
</head>
<!-- A classe do body (tema-dia ou tema-noite) é escolhida pela hora -->
<body class="<?= temaDoMomento() ?>">
<header class="topo">
    <a class="logo" href="<?= BASE ?>index.php">Andon<span>Pulse</span></a>
    <nav>
        <a href="<?= BASE ?>index.php">Linha</a>

        <!-- O menu muda conforme a pessoa estar logada ou não -->
        <?php if (isset($_SESSION['usuario_id'])): ?>
            <a href="<?= BASE ?>producao/apontamentos.php">Produção</a>

        <a href="<?= BASE ?>producao/paradas.php">Paradas</a>

            <!-- Este link só aparece para o gestor -->
            <?php if ($_SESSION['nivel'] === 'gestor'): ?>
                <a href="<?= BASE ?>admin/maquinas.php">Máquinas</a>
            <?php endif; ?>

            <span class="usuario">Olá, <?= e($_SESSION['usuario_nome'] ?? '') ?></span>
            <a href="<?= BASE ?>auth/logout.php">Sair</a>
        <?php else: ?>
            <a href="<?= BASE ?>login.php">Entrar</a>
            <a href="<?= BASE ?>cadastro.php">Cadastrar-se</a>
        <?php endif; ?>
    </nav>
</header>