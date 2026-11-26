<?php
ini_set('dispaly_errors',1);
error_reporting(E_ALL); 


require_once __DIR__ . '/includes/funcoes.php';
require_once __DIR__ . '/config/conexao.php';
exigirLogin(); // só quem fez login vê a fábrica

define('LIMITE_ALARME', 15);   // minutos: acima disso, o alarme dispara
$atualizarAuto = true;         // o cabeçalho lê isto e recarrega a cada 30 s

// Escolhe a cor da barra conforme a eficiência (o semáforo)
function classeEficiencia(?int $pct): string
{
    if ($pct === null) return 'ef-vazio';
    if ($pct >= 85) return 'ef-verde';
    if ($pct >= 60) return 'ef-amarelo';
    return 'ef-vermelho';
}

// 1) AS MÁQUINAS + o que produziram HOJE
// LEFT JOIN: a máquina aparece mesmo sem produção lançada (INNER JOIN a esconderia)
// SUM = soma. COALESCE troca "sem valor" por 0
$sql = "SELECT m.id, m.codigo, m.nome, m.status, m.foto,
               COALESCE(SUM(a.pecas_boas), 0) AS boas,
               COALESCE(SUM(a.meta), 0)       AS meta
        FROM maquinas m
        LEFT JOIN apontamentos_producao a
               ON a.maquina_id = m.id AND a.data_apontamento = CURDATE()
        GROUP BY m.id, m.codigo, m.nome, m.posicao, m.status, m.foto
        ORDER BY m.posicao";
$maquinas = $pdo->query($sql)->fetchAll();

// 2) AS PARADAS ABERTAS (fim vazio = a máquina ainda está parada)
// INNER JOIN: junta a parada com o NOME da máquina e o NOME do motivo
// TIMESTAMPDIFF calcula há quantos minutos ela começou
$sql = "SELECT m.codigo, m.nome AS maquina, mo.descricao AS motivo,
               TIMESTAMPDIFF(MINUTE, p.inicio, NOW()) AS minutos
        FROM paradas p
        INNER JOIN maquinas m         ON m.id  = p.maquina_id
        INNER JOIN motivos_parada mo  ON mo.id = p.motivo_id
        WHERE p.fim IS NULL
        ORDER BY p.inicio";
$abertas = $pdo->query($sql)->fetchAll();

// Só as que passaram do limite entram no alarme
$alarmes = array_filter($abertas, fn($p) => $p['minutos'] > LIMITE_ALARME);

// 3) O LOTE DA MONTADORA (o que vence primeiro)
$lote = $pdo->query('SELECT id, produto, cliente, meta_pecas, prazo
                     FROM ordens_producao ORDER BY prazo LIMIT 1')->fetch();

$entregues = 0;
$pctLote   = 0;
if ($lote) {
    // Peça ENTREGUE é a que saiu da ÚLTIMA máquina da esteira.
    // Se somássemos as 6, a mesma peça seria contada 6 vezes!
    $busca = $pdo->prepare(
        'SELECT COALESCE(SUM(pecas_boas), 0)
         FROM apontamentos_producao
         WHERE ordem_id = :ordem
           AND maquina_id = (SELECT id FROM maquinas ORDER BY posicao DESC LIMIT 1)'
    );
    $busca->execute([':ordem' => $lote['id']]);
    $entregues = (int)$busca->fetchColumn();

    if ($lote['meta_pecas'] > 0) {
        $pctLote = min(100, (int)round($entregues / $lote['meta_pecas'] * 100));
    }
}

// 4) AS CONTAS DOS CARTÕES
$ativas = 0;
$somaBoas = 0;
$somaMeta = 0;
foreach ($maquinas as $m) {
    if ($m['status'] === 'ativa') $ativas++;
    $somaBoas += $m['boas'];
    $somaMeta += $m['meta'];
}
// Se ninguém lançou meta hoje, não dá para calcular: fica null (vazio)
$eficLinha = $somaMeta > 0 ? (int)round($somaBoas / $somaMeta * 100) : null;

$rotulos = ['ativa' => 'Ativa', 'manutencao' => 'Em manutenção', 'defeito' => 'Com defeito'];

include __DIR__ . '/includes/cabecalho.php';
?>

<main class="container largo">

    <!-- ALARME: aparece (e pisca) só quando há parada acima do limite -->
    <?php foreach ($alarmes as $p): ?>
        <div class="alarme">
            <strong>ALARME:</strong>
            <?= e($p['codigo'] . ' - ' . $p['maquina']) ?> parada há
            <?= (int)$p['minutos'] ?> min (<?= e($p['motivo']) ?>).
            Escalone para o gestor!
        </div>
    <?php endforeach; ?>

    <div class="barra-topo">
        <h2>Linha de produção</h2>
        <span class="ao-vivo">Ao vivo · atualiza a cada 30 s</span>
    </div>

    <!-- CARTÕES DE RESUMO -->
    <section class="resumo">
        <div class="cartao-info">
            <div class="titulo">Máquinas ativas</div>
            <div class="numero"><?= $ativas ?> de <?= count($maquinas) ?></div>
        </div>
        <div class="cartao-info">
            <div class="titulo">Eficiência da linha (hoje)</div>
            <div class="numero"><?= $eficLinha === null ? '--' : $eficLinha . '%' ?></div>
            <div class="detalhe">peças boas ÷ meta</div>
        </div>
        <div class="cartao-info">
            <div class="titulo">Paradas abertas</div>
            <div class="numero"><?= count($abertas) ?></div>
        </div>
    </section>

    <!-- O MAPA DA LINHA -->
    <h3>Mapa da linha</h3>
    <div class="linha-rolagem">
        <div class="linha">
            <?php foreach ($maquinas as $i => $m): ?>
                <?php
                    // Eficiência desta máquina hoje (null = sem meta lançada)
                    $pct = $m['meta'] > 0 ? (int)round($m['boas'] / $m['meta'] * 100) : null;
                ?>
                <article class="maquina st-<?= e($m['status']) ?>">
                    <!-- A etiqueta de status fica bem em cima da máquina -->
                    <span class="status status-<?= e($m['status']) ?>">
                        <?= e($rotulos[$m['status']]) ?>
                    </span>

                    <!-- Moldura padrão da foto: se não há foto, mostra o código -->
                    <div class="foto">
                        <?php if ($m['foto']): ?>
                            <img src="<?= BASE ?>asset/img/<?= e($m['foto']) ?>" alt="<?= e($m['nome']) ?>">
                        <?php else: ?>
                            <?= e($m['codigo']) ?>
                        <?php endif; ?>
                    </div>

                    <h4><?= e($m['codigo']) ?></h4>
                    <div class="nome"><?= e($m['nome']) ?></div>

                    <div class="pct"><?= $pct === null ? 'Sem dados' : $pct . '%' ?></div>
                    <div class="barra">
                        <!-- A largura da barra é a própria porcentagem (no máximo 100) -->
                        <div class="<?= classeEficiencia($pct) ?>"
                             style="width: <?= $pct === null ? 0 : min(100, $pct) ?>%"></div>
                    </div>
                </article>

                <!-- A esteira liga uma máquina à próxima (menos depois da última).
                     Se a máquina anterior não está ativa, a esteira para e fica vermelha -->
                <?php if ($i < count($maquinas) - 1): ?>
                    <div class="esteira <?= $m['status'] !== 'ativa' ? 'parada' : '' ?>"></div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- META DO LOTE -->
    <section class="lote">
        <h3>Meta de entrega do lote</h3>
        <?php if ($lote): ?>
            <p>
                <?= e($lote['produto']) ?> para <?= e($lote['cliente']) ?>
                · prazo <?= date('d/m/Y', strtotime($lote['prazo'])) ?>
            </p>
            <div class="pct"><?= $entregues ?> de <?= (int)$lote['meta_pecas'] ?> peças (<?= $pctLote ?>%)</div>
            <div class="barra grande">
                <div class="ef-azul" style="width: <?= $pctLote ?>%"></div>
            </div>
        <?php else: ?>
            <p>Nenhuma ordem de produção cadastrada.</p>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/includes/rodape.php'; ?>