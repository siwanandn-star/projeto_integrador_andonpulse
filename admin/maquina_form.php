<?php
require_once __DIR__ . '/../includes/funcoes.php';
require_once __DIR__ . '/../config/conexao.php';
exigirGestor();

// (int) garante que o id é um número, nunca um texto estranho
$id = (int)($_GET['id'] ?? 0);

// Valores iniciais: formulário vazio (cadastro novo)
$maq = ['id' => 0, 'codigo' => '', 'nome' => '', 'posicao' => '', 'status' => 'ativa'];

// Se veio um id, é EDIÇÃO: busca a máquina para preencher os campos
if ($id > 0) {
    $busca = $pdo->prepare('SELECT * FROM maquinas WHERE id = :id');
    $busca->execute([':id' => $id]);
    $encontrada = $busca->fetch();

    if (!$encontrada) { // id que não existe: volta para a lista
        header('Location: maquinas.php');
        exit;
    }
    $maq = $encontrada;
}

// Mensagens de erro que o maquina_salvar.php pode devolver
$mensagensErro = [
    'invalido' => 'Preencha tudo corretamente (posição de 1 a 6, código até 10 letras).',
    'duplicado' => 'Já existe uma máquina com esse código.',
    'falha' => 'Não foi possível salvar agora. Tente novamente.',
];
$erro = $_GET['erro'] ?? '';

$opcoesStatus = [
    'ativa' => 'Ativa',
    'manutencao' => 'Em manutenção',
    'defeito' => 'Com defeito',
];

$titulo = $id > 0 ? 'Editar máquina' : 'Nova máquina';

include __DIR__ . '/../includes/cabecalho.php';
?>

<main class="container estreito">
    <h2><?= e($titulo) ?></h2>

    <?php if (isset($mensagensErro[$erro])): ?>
        <div class="aviso erro"><p><?= e($mensagensErro[$erro]) ?></p></div>
    <?php endif; ?>

    <form method="POST" action="maquina_salvar.php" class="formulario">
        <!-- Campo escondido: leva o id junto. id 0 = nova, id maior que 0 = edição -->
        <input type="hidden" name="id" value="<?= (int)$maq['id'] ?>">

        <label for="codigo">Código (ex.: M1)</label>
        <input type="text" id="codigo" name="codigo" maxlength="10" value="<?= e($maq['codigo']) ?>" required>

        <label for="nome">Nome da máquina</label>
        <input type="text" id="nome" name="nome" maxlength="100" value="<?= e($maq['nome']) ?>" required>

        <label for="posicao">Posição na esteira (1 a 6)</label>
        <input type="number" id="posicao" name="posicao" min="1" max="6" value="<?= e((string)$maq['posicao']) ?>" required>

        <label for="status">Status</label>
        <select id="status" name="status">
            <?php foreach ($opcoesStatus as $valor => $texto): ?>
                <!-- "selected" deixa marcada a opção que a máquina já tem -->
                <option value="<?= $valor ?>" <?= $maq['status'] === $valor ? 'selected' : '' ?>>
                    <?= e($texto) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="botao">Salvar</button>
    </form>

    <p><a class="link-acao" href="maquinas.php">&larr; Voltar para a lista</a></p>
</main>

<?php include __DIR__ . '/../includes/rodape.php'; ?>
