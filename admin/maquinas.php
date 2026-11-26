<?php
// Traz os ajudantes (e(), exigirGestor) e a ponte com o banco
require_once __DIR__ . '/../includes/funcoes.php';
require_once __DIR__ . '/../config/conexao.php';

// O segurança da sala do chefe. Fica ANTES de qualquer HTML
exigirGestor();

// O que a pessoa digitou na busca (?busca=torno). Sem nada, fica vazio
$busca = trim($_GET['busca'] ?? '');

// SELECT = ler dados do banco
// LIKE = "contém estas letras" (os % significam "qualquer coisa antes e depois")
// ORDER BY posicao = mostra na ordem da esteira
$sql = 'SELECT id, codigo, nome, posicao, status
        FROM maquinas
        WHERE nome LIKE :busca1 OR codigo LIKE :busca2
        ORDER BY posicao';
$stmt = $pdo->prepare($sql);
$stmt->execute([':busca1' => "%$busca%", ':busca2' => "%$busca%"]);
$maquinas = $stmt->fetchAll(); // pega todas as linhas de uma vez

// Avisos que chegam pela barra de endereço depois de salvar ou excluir
$avisos = [
    'criada' => ['sucesso', 'Máquina cadastrada!'],
    'editada' => ['sucesso', 'Máquina atualizada!'],
    'excluida' => ['sucesso', 'Máquina excluída.'],
    'erro_fk' => ['erro', 'Não dá para excluir: esta máquina já tem registros de produção ou paradas.'],
];
$msg = $_GET['msg'] ?? '';

// Tradução do texto guardado no banco para o texto bonito da tela
$rotulos = [
    'ativa' => 'Ativa',
    'manutencao' => 'Em manutenção',
    'defeito' => 'Com defeito',
];

include __DIR__ . '/../includes/cabecalho.php';
?>

<main class="container">
    <div class="barra-topo">
        <h2>Máquinas da linha</h2>
        <a href="maquina_form.php" class="botao-auto">+ Nova máquina</a>
    </div>

    <!-- Só mostra o aviso se existir um com este nome na lista -->
    <?php if (isset($avisos[$msg])): ?>
        <div class="aviso <?= $avisos[$msg][0] ?>">
            <p><?= e($avisos[$msg][1]) ?></p>
        </div>
    <?php endif; ?>

    <!-- Busca com GET: o texto vai na barra de endereço (?busca=...) -->
    <form method="GET" class="busca">
        <input type="text" name="busca" placeholder="Buscar por nome ou código" value="<?= e($busca) ?>">
        <button type="submit" class="botao-auto">Buscar</button>
    </form>

    <div class="tabela-rolagem">
        <table class="tabela">
            <thead>
                <tr>
                    <th>Posição</th>
                    <th>Código</th>
                    <th>Nome</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($maquinas)): ?>
                    <tr><td colspan="5">Nenhuma máquina encontrada.</td></tr>
                <?php else: ?>
                    <!-- foreach = repete este bloco para cada máquina da lista -->
                    <?php foreach ($maquinas as $m): ?>
                        <tr>
                            <td><?= (int)$m['posicao'] ?></td>
                            <td><?= e($m['codigo']) ?></td>
                            <td><?= e($m['nome']) ?></td>
                            <td>
                                <span class="status status-<?= e($m['status']) ?>">
                                    <?= e($rotulos[$m['status']]) ?>
                                </span>
                            </td>
                            <td>
                                <a class="link-acao" href="maquina_form.php?id=<?= (int)$m['id'] ?>">Editar</a>
                                <a class="link-acao" href="maquina_excluir.php?id=<?= (int)$m['id'] ?>">Excluir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<?php include __DIR__ . '/../includes/rodape.php'; ?>