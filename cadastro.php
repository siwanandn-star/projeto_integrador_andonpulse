<?php
session_start();
require_once __DIR__ . '/config/conexao.php';
require_once __DIR__ . '/includes/funcoes.php';

$erro = '';
$sucesso = '';
$nome = '';
$email = '';
$nivel = 'operador';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $confirmarSenha = $_POST['confirmar_senha'] ?? '';
    $nivelInformado = $_POST['nivel'] ?? 'operador';

    // Ajusta os valores conforme o ENUM definido na coluna "nivel"
    $niveisPermitidos = ['operador', 'gestor'];
    $nivel = in_array($nivelInformado, $niveisPermitidos, true) ? $nivelInformado : 'operador';

    if ($nome === '' || $email === '' || $senha === '') {
        $erro = 'Preencha nome, e-mail e senha.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um e-mail válido.';
    } elseif (strlen($senha) < 6) {
        $erro = 'A senha deve ter pelo menos 6 caracteres.';
    } elseif ($senha !== $confirmarSenha) {
        $erro = 'A confirmação de senha não confere.';
    } else {
        try {
            $stmtVerifica = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
            $stmtVerifica->execute([':email' => $email]);

            if ($stmtVerifica->fetch()) {
                $erro = 'Este e-mail já está cadastrado.';
            } else {
                $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

                $stmtInsere = $pdo->prepare(
                    'INSERT INTO usuarios (nome, email, senha, nivel)
                     VALUES (:nome, :email, :senha, :nivel)'
                );
                $stmtInsere->execute([
                    ':nome' => $nome,
                    ':email' => $email,
                    ':senha' => $senhaHash,
                    ':nivel' => $nivel,
                ]);

                $sucesso = 'Utilizador registado com sucesso!';
                $nome = '';
                $email = '';
                $nivel = 'operador';
            }
        } catch (PDOException $e) {
            $erro = 'Erro ao guardar o registo na base de dados: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Utilizador</title>
    <link rel="stylesheet" href="asset/css/style.css">
</head>
<body>
    <main class="container">
        <h1>Cadastro</h1>

        <?php if ($erro !== ''): ?>
            <div class="alerta erro"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($sucesso !== ''): ?>
            <div class="alerta sucesso"><?= htmlspecialchars($sucesso, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST" action="cadastro.php">
            <div>
                <label for="nome">Nome completo</label>
                <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div>
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div>
                <label for="nivel">Nível</label>
                <select id="nivel" name="nivel">
                    <option value="operador" <?= $nivel === 'operador' ? 'selected' : '' ?>>Operador</option>
                    <option value="gestor" <?= $nivel === 'gestor' ? 'selected' : '' ?>>Gestor</option>
                </select>
            </div>

            <div>
                <label for="senha">Senha</label>
                <input type="password" id="senha" name="senha" required>
            </div>

            <div>
                <label for="confirmar_senha">Confirmar senha</label>
                <input type="password" id="confirmar_senha" name="confirmar_senha" required>
            </div>

            <button type="submit">Cadastrar</button>
        </form>

        <p><a href="login.php">Já tem conta? Fazer login</a></p>
    </main>
</body>
</html>
