<?php 
include __DIR__ . '/includes/cabecalho.php';
?>

<main class="container estreito">
    <h2> Entrar </h2>
    <?php if (isset($_GET['erro'])): ?>
        <div class="aviso erro">
            <p>E-mail ou senha incorreta</p>
        </div>
    <?php endif; ?>

<form method="POST" action="auth/autenticar.php" class="formulario">
    <label for="email">E-mail</label>
    <input type="email" id="email" name="email" required>

    <label for="senha">senha</label>
    <input type="password" id="senha" name="senha" required>

    <button type="submit" class="botao">Entrar</button>
    </form>
    <p> Ainda não tem conta? <a href="cadastro.php" style="color: var(--destaque-claro);">CADASTRE-SE</a></p>
</main>
<?php include __DIR__ .'/includes/rodape.php'; ?>
