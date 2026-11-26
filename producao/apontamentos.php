<?php
// Traz os ajudantes (e(), exigirLogin) e a ponte com o banco
require_once __DIR__ . '/../includes/funcoes.php';
require_once __DIR__ . '/../config/conexao.php';

// O segurança da porta: só quem fez login entra
exigirLogin();

// Os 3 turnos: o que fica no banco => o texto bonito da tela
$turnos = ['manha' => 'Manhã', 'tarde' => 'Tarde', 'noite' => 'Noite'];

// COOKIE (ler): lembra o turno que o operador usou da última vez.
// Se nunca escolheu, começa em 'manha'
$turnoPreferido = $_COOKIE['turno_preferido'] ?? 'manha';
// Nunca confie num cookie: a pessoa pode alterá-lo. Confere se o valor é válido
if (!array_key_exists($turnoPreferido, $turnos)) {
    $turnoPreferido = 'manha';
}

// Valores iniciais do formulário
$dados = [
    'maquina_id' => 0,
    'ordem_id'   => 0,
    'data'       => date('Y-m-d'),   // hoje
    'meta'       => '',
    'boas'       => 0,
    'refugo'     => 0,
    'retrabalho' => 0,
];
$turnoEscolhido = $turnoPreferido;
$erro  = '';
$aviso = (($_GET['msg'] ?? '') === 'ok') ? 'Apontamento registrado!' : '';

// Este bloco só roda quando o formulário foi ENVIADO (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1) RECEBER o que veio do formulário
    $maquina_id = (int)($_POST['maquina_id'] ?? 0);
    $ordem_id   = (int)($_POST['ordem_id'] ?? 0);
    $data       = $_POST['data_apontamento'] ?? '';
    $turno      = $_POST['turno'] ?? '';

    // filter_var confere se é número inteiro (e o menor valor permitido)
    $meta       = filter_var($_POST['meta'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $boas       = filter_var($_POST['pecas_boas'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $refugo     = filter_var($_POST['refugo'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $retrabalho = filter_var($_POST['retrabalho'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

    // 2) VALIDAR: a data precisa existir de verdade (2026-02-31 não vale)
    $dataObj    = DateTime::createFromFormat('Y-m-d', $data);
    $dataValida = $dataObj && $dataObj->format('Y-m-d') === $data;

    // Se der erro, devolvemos ao formulário o que a pessoa digitou (ela não digita tudo de novo)
    $dados = [
        'maquina_id' => $maquina_id,
        'ordem_id'   => $ordem_id,
        'data'       => $dataValida ? $data : date('Y-m-d'),
        'meta'       => trim($_POST['meta'] ?? ''),
        'boas'       => trim($_POST['pecas_boas'] ?? ''),
        'refugo'     => trim($_POST['refugo'] ?? ''),
        'retrabalho' => trim($_POST['retrabalho'] ?? ''),
    ];
    if (array_key_exists($turno, $turnos)) {
        $turnoEscolhido = $turno;
    }

    if ($maquina_id < 1 || $ordem_id < 1 || !$dataValida
        || !array_key_exists($turno, $turnos)
        || $meta === false || $boas === false
        || $refugo === false || $retrabalho === false) {
        $erro = 'Confira os campos: escolha a máquina e a ordem, e use só números (0 ou mais).';
    } else {
        // 3) GUARDAR no banco. Os valores entram pelos ":nome" (prepared statement),
        // o que impede que alguém digite um comando malicioso no formulário
        try {
            $sql = 'INSERT INTO apontamentos_producao
                      (maquina_id, ordem_id, usuario_id, data_apontamento, turno,
                       meta, pecas_boas, refugo, retrabalho)
                    VALUES
                      (:maquina, :ordem, :usuario, :data, :turno,
                       :meta, :boas, :refugo, :retrabalho)';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':maquina'    => $maquina_id,
                ':ordem'      => $ordem_id,
                ':usuario'    => $_SESSION['usuario_id'], // quem está logado (vem do crachá)
                ':data'       => $data,
                ':turno'      => $turno,
                ':meta'       => $meta,
                ':boas'       => $boas,
                ':refugo'     => $refugo,
                ':retrabalho' => $retrabalho,
            ]);

            // COOKIE (guardar): lembra o turno por 30 dias (60*60*24*30 segundos).
            // Precisa vir ANTES de qualquer HTML na tela
            setcookie('turno_preferido', $turno, [
                'expires'  => time() + 60 * 60 * 24 * 30,
                'path'     => '/',       // vale para o site todo
                'httponly' => true,      // o JavaScript não consegue ler (mais seguro)
                'samesite' => 'Lax',
            ]);

            // Recarrega a página com o aviso. Assim, se a pessoa apertar F5,
            // o formulário NÃO é enviado de novo (não duplica o apontamento)
            header('Location: apontamentos.php?msg=ok');
            exit;

        } catch (PDOException $e) {
            // Mensagem simples: o erro técnico nunca vai para a tela do operador
            $erro = 'Não foi possível salvar agora. Tente novamente.';
        }
    }
}

// As listas que alimentam as caixas de seleção
$maquinas = $pdo->query('SELECT id, codigo, nome FROM maquinas ORDER BY posicao')->fetchAll();
$ordens   = $pdo->query('SELECT id, produto, cliente FROM ordens_producao ORDER BY prazo')->fetchAll();

// Se nenhuma ordem foi escolhida ainda, já deixa a primeira marcada
if ($dados['ordem_id'] === 0 && !empty($ordens)) {
    $dados['ordem_id'] = (int)$ordens[0]['id'];
}

// HISTÓRICO: os últimos 10 apontamentos.
// INNER JOIN junta as tabelas para mostrar o NOME da máquina e de quem registrou
$historico = $pdo->query(
    'SELECT a.data_apontamento, a.turno, a.meta, a.pecas_boas, a.refugo, a.retrabalho,
            m.codigo, u.nome AS operador
     FROM apontamentos_producao a
     INNER JOIN maquinas m ON m.id = a.maquina_id
     INNER JOIN usuarios u ON u.id = a.usuario_id
     ORDER BY a.id DESC
     LIMIT 10'
)->fetchAll();

include __DIR__ . '/../includes/cabecalho.php';
?>

<main class="container estreito">
    <h2>Apontamento de produção</h2>
    <p class="subtitulo">Registre o que a máquina produziu no turno.</p>

    <?php if ($erro !== ''): ?>
        <div class="aviso erro"><p><?= e($erro) ?></p></div>
    <?php endif; ?>
    <?php if ($aviso !== ''): ?>
        <div class="aviso sucesso"><p><?= e($aviso) ?></p></div>
    <?php endif; ?>

    <?php if (empty($maquinas) || empty($ordens)): ?>
        <div class="aviso erro">
            <p>Antes de apontar, é preciso ter pelo menos uma máquina e uma ordem de produção cadastradas.</p>
        </div>
    <?php else: ?>

    <form method="POST" action="apontamentos.php" class="formulario">

        <!-- ETAPA 1 -->
        <div class="passo"><span class="num">1</span> Onde e quando</div>

        <label for="maquina_id">Máquina</label>
        <select id="maquina_id" name="maquina_id" required>
            <option value="">Escolha a máquina...</option>
            <?php foreach ($maquinas as $m): ?>
                <!-- "selected" deixa marcada a opção que já estava escolhida -->
                <option value="<?= (int)$m['id'] ?>" <?= $dados['maquina_id'] === (int)$m['id'] ? 'selected' : '' ?>>
                    <?= e($m['codigo'] . ' · ' . $m['nome']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="ordem_id">Ordem de produção</label>
        <select id="ordem_id" name="ordem_id" required>
            <?php foreach ($ordens as $o): ?>
                <option value="<?= (int)$o['id'] ?>" <?= $dados['ordem_id'] === (int)$o['id'] ? 'selected' : '' ?>>
                    <?= e($o['produto'] . ' · ' . $o['cliente']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <div class="rotulo">Turno</div>
        <div class="turnos">
            <?php foreach ($turnos as $valor => $texto): ?>
                <!-- O turno vindo do cookie já aparece marcado -->
                <label class="turno">
                    <input type="radio" name="turno" value="<?= $valor ?>" <?= $turnoEscolhido === $valor ? 'checked' : '' ?>>
                    <span><?= e($texto) ?></span>
                </label>
            <?php endforeach; ?>
        </div>

        <label for="data_apontamento">Data</label>
        <input type="date" id="data_apontamento" name="data_apontamento" value="<?= e($dados['data']) ?>" required>

        <!-- ETAPA 2 -->
        <div class="passo"><span class="num">2</span> Quanto produziu</div>

        <div class="grid-2">
            <div>
                <label for="meta">Meta do turno</label>
                <input type="number" id="meta" name="meta" min="1" inputmode="numeric" value="<?= e((string)$dados['meta']) ?>" required>
            </div>
            <div class="campo-boas">
                <label for="pecas_boas">Peças boas</label>
                <input type="number" id="pecas_boas" name="pecas_boas" min="0" inputmode="numeric" value="<?= e((string)$dados['boas']) ?>" required>
            </div>
            <div class="campo-refugo">
                <label for="refugo">Refugo</label>
                <input type="number" id="refugo" name="refugo" min="0" inputmode="numeric" value="<?= e((string)$dados['refugo']) ?>" required>
            </div>
            <div class="campo-retrabalho">
                <label for="retrabalho">Retrabalho</label>
                <input type="number" id="retrabalho" name="retrabalho" min="0" inputmode="numeric" value="<?= e((string)$dados['retrabalho']) ?>" required>
            </div>
        </div>

        <!-- Resumo que se atualiza sozinho enquanto a pessoa digita -->
        <div class="resumo-ef">
            <div class="linha-ef">
                <span>Eficiência deste apontamento</span>
                <strong id="ef-texto">--</strong>
            </div>
            <div class="barra"><div id="ef-barra" class="ef-vazio" style="width: 0%"></div></div>
        </div>

        <button type="submit" class="botao botao-grande">Registrar apontamento</button>
    </form>

    <?php endif; ?>
</main>

<!-- HISTÓRICO -->
<section class="container">
    <h3>Últimos apontamentos</h3>
    <div class="tabela-rolagem">
        <table class="tabela">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Turno</th>
                    <th>Máquina</th>
                    <th>Meta</th>
                    <th>Boas</th>
                    <th>Refugo</th>
                    <th>Retrabalho</th>
                    <th>Registrado por</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($historico)): ?>
                    <tr><td colspan="8">Nenhum apontamento registrado ainda.</td></tr>
                <?php else: ?>
                    <?php foreach ($historico as $h): ?>
                        <tr>
                            <td><?= e(date('d/m/Y', strtotime($h['data_apontamento']))) ?></td>
                            <td><?= e($turnos[$h['turno']] ?? $h['turno']) ?></td>
                            <td><?= e($h['codigo']) ?></td>
                            <td><?= (int)$h['meta'] ?></td>
                            <td><?= (int)$h['pecas_boas'] ?></td>
                            <td><?= (int)$h['refugo'] ?></td>
                            <td><?= (int)$h['retrabalho'] ?></td>
                            <td><?= e($h['operador']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Um pouquinho de JavaScript, só para o resumo visual.
     Se falhar, o formulário continua funcionando normalmente -->
<script>
const campoMeta = document.getElementById('meta');
const campoBoas = document.getElementById('pecas_boas');
const textoEf   = document.getElementById('ef-texto');
const barraEf   = document.getElementById('ef-barra');

function atualizarResumo() {
    if (!campoMeta || !campoBoas) { return; }
    const meta = parseInt(campoMeta.value) || 0;
    const boas = parseInt(campoBoas.value) || 0;

    if (meta <= 0) {                       // sem meta não dá para calcular
        textoEf.textContent = '--';
        barraEf.style.width = '0%';
        barraEf.className = 'ef-vazio';
        return;
    }
    const pct = Math.round(boas / meta * 100);
    textoEf.textContent = pct + '%';
    barraEf.style.width = Math.min(100, pct) + '%';
    // As mesmas cores do painel: verde, amarelo e vermelho
    barraEf.className = pct >= 85 ? 'ef-verde' : (pct >= 60 ? 'ef-amarelo' : 'ef-vermelho');
}

if (campoMeta && campoBoas) {
    campoMeta.addEventListener('input', atualizarResumo);
    campoBoas.addEventListener('input', atualizarResumo);
    atualizarResumo();
}
</script>

<?php include __DIR__ . '/../includes/rodape.php'; ?>