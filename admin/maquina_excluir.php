<?php
require_once __DIR__ . '/../includes/funcoes.php';
require_once __DIR__ . '/../config/conexao.php';
exigirGestor();

// PARTE 2: a pessoa clicou em "Sim, excluir" (veio por POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);

    try {
        // DELETE = apagar. De novo o WHERE id: sem ele, apagaria tudo
        $apagar = $pdo->prepare('DELETE FROM maquinas WHERE id = :id');
        $apagar->execute([':id' => $id]);
        header('Location: maquinas.php?msg=excluida');
    } catch (PDOException $erro) {
        // O banco recusa apagar máquinas que já têm paradas ou produção (chave estrangeira)
        header('Location: maquinas.php?msg=erro_fk');
    }
    exit;
}

// PARTE 1: a pessoa chegou pelo link "Excluir". Mostra a pergunta de confirmação
$id = (int)($_GET['id'] ?? 0);
$busca = $pdo->prepare('SELECT id, codigo, nome FROM maquinas WHERE id = :id');
$busca->execute([':id' => $id]);
$maquina = $busca->fetch();

if (!$maquina) {
    header('Location: maquinas.php');
    exit;
}
