<?php
require_once __DIR__ . '/../includes/funcoes.php';
require_once __DIR__ . '/../config/conexao.php';
exigirGestor();

// Se alguém abrir este arquivo direto, sem enviar o formulário, volta para a lista
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: maquinas.php');
    exit;
}

// 1) RECEBER o que veio do formulário
$id = (int)($_POST['id'] ?? 0);
$codigo = strtoupper(trim($_POST['codigo'] ?? '')); // m1 vira M1
$nome = trim($_POST['nome'] ?? '');
$status = $_POST['status'] ?? '';
// Confere se a posição é um número inteiro entre 1 e 6 (senão vira false)
$posicao = filter_var($_POST['posicao'] ?? '', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 6],
]);

// 2) VALIDAR: nunca confie no que veio do navegador
$statusValidos = ['ativa', 'manutencao', 'defeito'];

if ($codigo === '' || strlen($codigo) > 10
    || $nome === '' || strlen($nome) > 100
    || $posicao === false
    || !in_array($status, $statusValidos, true)) {
    header('Location: maquina_form.php?id=' . $id . '&erro=invalido');
    exit;
}

// 3) GUARDAR no banco
try {
    if ($id > 0) {
        // UPDATE = alterar uma máquina que já existe. O WHERE id é essencial:
        // sem ele, TODAS as máquinas seriam alteradas!
        $sql = 'UPDATE maquinas
                SET codigo = :codigo, nome = :nome, posicao = :posicao, status = :status
                WHERE id = :id';
        $dados = [
            ':codigo' => $codigo, ':nome' => $nome,
            ':posicao' => $posicao, ':status' => $status, ':id' => $id,
        ];
        $aviso = 'editada';
    } else {
        // INSERT = criar uma máquina nova
        $sql = 'INSERT INTO maquinas (codigo, nome, posicao, status)
                VALUES (:codigo, :nome, :posicao, :status)';
        $dados = [
            ':codigo' => $codigo, ':nome' => $nome,
            ':posicao' => $posicao, ':status' => $status,
        ];
        $aviso = 'criada';
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($dados);

    // 4) MOSTRAR: volta para a lista com o aviso de sucesso
    header('Location: maquinas.php?msg=' . $aviso);
    exit;

} catch (PDOException $erro) {
    // 23000 = violação de regra do banco (aqui, código repetido, pois ele é UNIQUE)
    $tipo = ($erro->getCode() === '23000') ? 'duplicado' : 'falha';
    header('Location: maquina_form.php?id=' . $id . '&erro=' . $tipo);
    exit;
}