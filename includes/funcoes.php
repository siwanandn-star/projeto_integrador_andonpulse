<?php
// Garante a hora do Brasil (senão o tema dia/noite troca no horário errado)
date_default_timezone_set('America/Sao_Paulo');

// Nome da pasta do projeto. Com o servidor "php -S" a raiz do site é "/"
define('BASE', '/');

// Deixa o texto seguro antes de mostrar na tela.
// Sem isso, alguém poderia cadastrar código malicioso como se fosse um nome
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

// O "segurança da porta": só entra quem fez login
function exigirLogin(): void
{
    // A sessão é a memória do servidor sobre quem está logado
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    // Se não existe usuario_id na sessão, a pessoa não entrou
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: ' . BASE . 'login.php'); // manda para o login
        exit; // para o código aqui, para não mostrar a página
    }
}

// O "segurança da sala do chefe": só o gestor entra
function exigirGestor(): void
{
    exigirLogin(); // primeiro confere se está logado
    if ($_SESSION['nivel'] !== 'gestor') {
        header('Location: ' . BASE . 'index.php?acesso=negado');
        exit;
    }
}

// Decide o tema pela hora: dia das 6h às 18h, noite no resto.
// Devolve o nome da classe CSS que o <body> vai usar
function temaDoMomento(): string
{
    $hora = (int)date('G');   // hora atual, de 0 a 23
    return ($hora >= 10 && $hora < 14) ? 'tema-dia' : 'tema-noite';
}