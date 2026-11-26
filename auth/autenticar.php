<?php

session_start();
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../includes/funcoes.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST'){
    header ('location: ../login.php');
    exit;
}
$email =trim($_POST['email'] ?? '');
$senha =$_POST['senha'] ?? '';

$busca =$pdo->prepare('SELECT id,nome,senha, nivel FROM usuarios WHERE email=:email LIMIT 1');
$busca->execute([':email'=>$email]);
$usuario =$busca->fetch();

if (!$usuario || !password_verify($senha,$usuario['senha'])){
    header('location: ../login.php?php=1');
    exit;
}
// troca o numero da sessao por um novo , para impedir que roubem a sessao antiga.

session_regenerate_id(true);

$_SESSION ['usuario_id'] = (int)$usuario['id'];
$_SESSION ['usuario_nome'] = $usuario['nome'];
$_SESSION ['nivel'] = $usuario['nivel'];

header ('location: ../index.php');