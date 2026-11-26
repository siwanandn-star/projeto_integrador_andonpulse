<?php
require_once __DIR__ . '/../includes/funcoes.php';
require_once __DIR__ . '/../config/conexao.php';

exigirLogin();

$statusManutencaoOpcoes = [
    'esperando_peca' => 'Esperando peça',
    'esperando_manutencao' => 'Esperando manutenção',
    'falta_material' => 'Falta de material',
    'manutencao_corretiva' => 'Manutenção corretiva',
    'manutencao_preventiva'=> 'Manutenção preventiva',
];

$erros = [];
$sucesso = isset($_GET['salvo']) && $_GET['salvo'] === '1';

$usuarioId = (int)
($_SESSION['usuario_id'] ?? 0 );

// Pasta pública relativa à BASE para exibir imagens e PDFs anexados
$pastaRelativaUploads = 'uploads/paradas/';
$pastaFisicaUploads = __DIR__ . '/../uploads/paradas/';

function parseDataHoraLocal(string $valor): ?DateTimeImmutable
{
    $valor = trim($valor);
    if ($valor === '') {
        return null;
    }

    // Aceita formato <input type="datetime-local"> (Y-m-d\TH:i ou Y-m-d\TH:i:s) ou padrão SQL (Y-m-d H:i:s)
    $formatos = ['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i:s', 'Y-m-d H:i'];
    foreach ($formatos as $formato) {
        $dt = DateTimeImmutable::createFromFormat($formato, $valor);
        if ($dt !== false) {
            return $dt;
        }
    }

    return null;
}

$dados = [
    'maquina_id' => '',
    'motivo_id' => '',
    'status_manutencao' => 'esperando_manutencao',
    'inicio' => date('Y-m-d\TH:i'),
    'fim' => '',
    'minutos' => '0',
    'acao_tomada' => '',
];

// Carrega listas de apoio (máquinas e motivos de parada)
$maquinas = [];
$motivos = [];

try {
    $maquinas = $pdo->query('SELECT id, codigo, nome, status FROM maquinas ORDER BY id ASC')->fetchAll();
    $motivos = $pdo->query(
        'SELECT id, descricao, instrucao_operador, instrucao_mecanico, instrucao_gestor
         FROM motivos_parada
         ORDER BY id ASC'
    )->fetchAll();
} catch (PDOException $e) {
    $erros[] = 'Não foi possível carregar máquinas ou motivos de parada.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados['maquina_id'] = trim((string)($_POST['maquina_id'] ?? ''));
    $dados['motivo_id'] = trim((string)($_POST['motivo_id'] ?? ''));
    $dados['status_manutencao'] = trim((string)($_POST['status_manutencao'] ?? 'esperando_manutencao'));
    $dados['inicio'] = trim((string)($_POST['inicio'] ?? ''));
    $dados['fim'] = trim((string)($_POST['fim'] ?? ''));
    $dados['minutos'] = trim((string)($_POST['minutos'] ?? '0'));
    $dados['acao_tomada'] = trim((string)($_POST['acao_tomada'] ?? ''));

    $maquinaId = filter_var($dados['maquina_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $motivoId = filter_var($dados['motivo_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($maquinaId === false) {
        $erros[] = 'Selecione uma máquina válida.';
    }
    if ($motivoId === false) {
        $erros[] = 'Selecione um motivo de parada válido.';
    }
    if (!array_key_exists($dados['status_manutencao'], $statusManutencaoOpcoes)) {
        $erros[] = 'Selecione um status de manutenção válido.';
    }
    if ($usuarioId <= 0) {
        $erros[] = 'Sessão do usuário inválida. Faça login novamente.';
    }

    $dtInicio = parseDataHoraLocal($dados['inicio']);
    if ($dtInicio === null) {
        $erros[] = 'Informe uma data e hora de início válidas.';
    }

    $dtFim = null;
    if ($dados['fim'] !== '') {
        $dtFim = parseDataHoraLocal($dados['fim']);
        if ($dtFim === null) {
            $erros[] = 'Informe uma data e hora de fim válidas ou deixe em branco.';
        } elseif ($dtInicio !== null && $dtFim < $dtInicio) {
            $erros[] = 'A data/hora de fim não pode ser anterior à data/hora de início.';
        }
    }

    $minutosInformados = filter_var($dados['minutos'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($minutosInformados === false) {
        $erros[] = 'Informe uma quantidade de minutos válida (0 ou maior).';
    }

    $minutosFinais = (int)($minutosInformados !== false ? $minutosInformados : 0);
    if ($dtInicio !== null && $dtFim !== null) {
        $diferencaSegundos = $dtFim->getTimestamp() - $dtInicio->getTimestamp();
        $minutosFinais = max(0, (int)round($diferencaSegundos / 60));
    }

    // Tratamento seguro de anexo (foto ou PDF) sem exigir a classe finfo  trecho restaurado pois nao quis fazer pelo init do php 
    $anexoArquivoSalvo = null;
    $anexoTipoSalvo = null;

    if (isset($_FILES['anexo']) && (int)($_FILES['anexo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $erroUpload = (int)$_FILES['anexo']['error'];
        $tamanhoUpload = (int)($_FILES['anexo']['size'] ?? 0);
        $tmpUpload = (string)($_FILES['anexo']['tmp_name'] ?? '');
        $nomeOriginal = (string)($_FILES['anexo']['name'] ?? '');
        $tamanhoMaximoBytes = 5 * 1024 * 1024; // 5 MB

        if ($erroUpload !== UPLOAD_ERR_OK) {
            $erros[] = 'Falha ao enviar o arquivo anexado.';
        } elseif ($tamanhoUpload <= 0 || $tamanhoUpload > $tamanhoMaximoBytes) {
            $erros[] = 'O anexo deve ter no máximo 5 MB.';
        } elseif (!is_uploaded_file($tmpUpload)) {
            $erros[] = 'Arquivo de upload inválido.';
        } else {
            $extensao = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));
            $mimesDetectados = [];

            if (function_exists('mime_content_type')) {
                $mimeSimples = @mime_content_type($tmpUpload);
                if (is_string($mimeSimples) && $mimeSimples !== '') {
                    $mimesDetectados[] = strtolower(trim(explode(';', $mimeSimples)[0]));
                }
            }

            $assinaturaValida = false;
            if (in_array($extensao, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $infoImagem = @getimagesize($tmpUpload);
                if ($infoImagem !== false && !empty($infoImagem['mime'])) {
                    $mimeImg = strtolower((string)$infoImagem['mime']);
                    $mimesDetectados[] = $mimeImg;
                    $mimesEsperadosImg = [
                        'jpg' => ['image/jpeg'],
                        'jpeg' => ['image/jpeg'],
                        'png' => ['image/png'],
                        'webp' => ['image/webp'],
                    ];
                    $assinaturaValida = in_array($mimeImg, $mimesEsperadosImg[$extensao], true);
                }
            } elseif ($extensao === 'pdf') {
                $fh = @fopen($tmpUpload, 'rb');
                if ($fh !== false) {
                    $cabecalho = (string)fread($fh, 5);
                    fclose($fh);
                    $assinaturaValida = ($cabecalho === '%PDF-');
                }
            }

            $mimesPermitidosPorExt = [
                'jpg' => ['image/jpeg', 'image/pjpeg'],
                'jpeg' => ['image/jpeg', 'image/pjpeg'],
                'png' => ['image/png'],
                'webp' => ['image/webp'],
                'pdf' => ['application/pdf'],
            ];

            $mimeOk = empty($mimesDetectados);
            foreach ($mimesDetectados as $mDet) {
                if (in_array($mDet, $mimesPermitidosPorExt[$extensao] ?? [], true)) {
                    $mimeOk = true;
                }
            }

            if (!isset($mimesPermitidosPorExt[$extensao]) || !$assinaturaValida || !$mimeOk) {
                $erros[] = 'Formato não permitido. Envie apenas JPG, JPEG, PNG, WEBP ou PDF.';
            } else {
                if (!is_dir($pastaFisicaUploads) && !mkdir($pastaFisicaUploads, 0775, true) && !is_dir($pastaFisicaUploads)) {
                    $erros[] = 'Não foi possível preparar a pasta de anexos no servidor.';
                } else {
                    $tipoAnexo = ($extensao === 'pdf') ? 'documento' : 'imagem';
                    $nomeSeguro = 'parada_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extensao;
                    $destinoFisico = $pastaFisicaUploads . $nomeSeguro;

                    if (!move_uploaded_file($tmpUpload, $destinoFisico)) {
                        $erros[] = 'Não foi possível salvar o arquivo anexado.';
                    } else {
                        $anexoArquivoSalvo = $nomeSeguro;
                        $anexoTipoSalvo = $tipoAnexo;
                    }
                }
            }
        }
    }

    if (empty($erros) && $dtInicio !== null) {
        try {
            $sqlInsert = 'INSERT INTO paradas (
                maquina_id,
                motivo_id,
                usuario_id,
                inicio,
                fim,
                minutos,
                acao_tomada,
                status_manutencao,
                anexo_arquivo,
                anexo_tipo
            ) VALUES (
                :maquina_id,
                :motivo_id,
                :usuario_id,
                :inicio,
                :fim,
                :minutos,
                :acao_tomada,
                :status_manutencao,
                :anexo_arquivo,
                :anexo_tipo
            )';

            $stmtInsert = $pdo->prepare($sqlInsert);
            $stmtInsert->execute([
                ':maquina_id' => $maquinaId,
                ':motivo_id' => $motivoId,
                ':usuario_id' => $usuarioId,
                ':inicio' => $dtInicio->format('Y-m-d H:i:s'),
                ':fim' => $dtFim ? $dtFim->format('Y-m-d H:i:s') : null,
                ':minutos' => $minutosFinais,
                ':acao_tomada' => $dados['acao_tomada'] !== '' ? $dados['acao_tomada'] : null,
                ':status_manutencao' => $dados['status_manutencao'],
                ':anexo_arquivo' => $anexoArquivoSalvo,
                ':anexo_tipo' => $anexoTipoSalvo,
            ]);

            // Padrão PRG: evita duplicar registro ao atualizar a página (F5)
            header('Location: ' . BASE . 'producao/paradas.php?salvo=1');
            exit;
        } catch (PDOException $e) {
            if ($anexoArquivoSalvo !== null && is_file($pastaFisicaUploads . $anexoArquivoSalvo)) {
                @unlink($pastaFisicaUploads . $anexoArquivoSalvo);
            }
            $erros[] = 'Erro ao salvar a parada no banco de dados.';
        }
    } elseif ($anexoArquivoSalvo !== null && is_file($pastaFisicaUploads . $anexoArquivoSalvo)) {
        // Se houve erro de validação após salvar o arquivo, remove o arquivo órfão
        @unlink($pastaFisicaUploads . $anexoArquivoSalvo);
    }
}

// Consulta histórico de paradas com JOINs
$historicoParadas = [];
try {
    $sqlHistorico = 'SELECT
            p.id,
            p.inicio,
            p.fim,
            p.minutos,
            p.acao_tomada,
            p.status_manutencao,
            p.anexo_arquivo,
            p.anexo_tipo,
            m.codigo AS maquina_codigo,
            m.nome AS maquina_nome,
            mp.descricao AS motivo_descricao,
            mp.instrucao_operador,
            mp.instrucao_mecanico,
            mp.instrucao_gestor,
            u.nome AS usuario_nome
        FROM paradas p
        INNER JOIN maquinas m ON m.id = p.maquina_id
        INNER JOIN motivos_parada mp ON mp.id = p.motivo_id
        LEFT JOIN usuarios u ON u.id = p.usuario_id
        ORDER BY p.inicio DESC, p.id DESC
        LIMIT 50';

    $historicoParadas = $pdo->query($sqlHistorico)->fetchAll();
} catch (PDOException $e) {
    $erros[] = 'Não foi possível carregar o histórico de paradas.';
}

include __DIR__ . '/../includes/cabecalho.php';
?>

<main class="container largo">
    <div class="barra-topo">
        <div>
            <h2>Registro e acompanhamento de paradas</h2>
            <p class="subtitulo">Controle o status da manutenção, instruções do motivo e evidências em foto ou PDF.</p>
        </div>
        <div class="acoes-topo">
            <a class="botao-auto botao-secundario" href="<?= BASE ?>producao/motivos_parada.php">Ver guia de motivos</a>
            <a class="botao-auto botao-secundario" href="<?= BASE ?>index.php">Voltar ao painel</a>
        </div>
    </div>

    <?php if ($sucesso): ?>
        <div class="aviso sucesso"><p>Parada registrada com sucesso no sistema.</p></div>
    <?php endif; ?>

    <?php if (!empty($erros)): ?>
        <div class="aviso erro">
            <ul>
                <?php foreach ($erros as $erroItem): ?>
                    <li><?= e($erroItem) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <section class="card">
        <h3>Nova parada / manutenção</h3>

        <form method="post" action="" enctype="multipart/form-data" class="formulario">
            <div class="grade-campos">
                <div class="campo">
                    <label for="maquina_id">Máquina</label>
                    <select name="maquina_id" id="maquina_id" required>
                        <option value="">Escolha a máquina...</option>
                        <?php foreach ($maquinas as $maq): ?>
                            <?php $selecionada = ((string)$dados['maquina_id'] === (string)$maq['id']) ? 'selected' : ''; ?>
                            <option value="<?= (int)$maq['id'] ?>" <?= $selecionada ?>>
                                <?= e($maq['codigo'] . ' · ' . $maq['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="motivo_id">Motivo da parada</label>
                    <select name="motivo_id" id="motivo_id" required>
                        <option value="">Escolha o motivo...</option>
                        <?php foreach ($motivos as $mot): ?>
                            <?php $selecionada = ((string)$dados['motivo_id'] === (string)$mot['id']) ? 'selected' : ''; ?>
                            <option
                                value="<?= (int)$mot['id'] ?>"
                                data-operador="<?= e($mot['instrucao_operador'] ?? '') ?>"
                                data-mecanico="<?= e($mot['instrucao_mecanico'] ?? '') ?>"
                                data-gestor="<?= e($mot['instrucao_gestor'] ?? '') ?>"
                                <?= $selecionada ?>
                            >
                                <?= e($mot['descricao']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="status_manutencao">Status da manutenção</label>
                    <select name="status_manutencao" id="status_manutencao" required>
                        <?php foreach ($statusManutencaoOpcoes as $chaveStatus => $rotuloStatus): ?>
                            <?php $selecionado = ($dados['status_manutencao'] === $chaveStatus) ? 'selected' : ''; ?>
                            <option value="<?= e($chaveStatus) ?>" <?= $selecionado ?>>
                                <?= e($rotuloStatus) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div id="painel-instrucao-motivo" class="aviso" style="display: none;">
                <p><strong>Operador:</strong> <span id="inst-operador"></span></p>
                <p><strong>Mecânico:</strong> <span id="inst-mecanico"></span></p>
                <p><strong>Gestor:</strong> <span id="inst-gestor"></span></p>
            </div>

            <div class="grade-campos">
                <div class="campo">
                    <label for="inicio">Início da parada</label>
                    <input type="datetime-local" name="inicio" id="inicio" value="<?= e($dados['inicio']) ?>" required>
                </div>

                <div class="campo">
                    <label for="fim">Fim da parada (opcional)</label>
                    <input type="datetime-local" name="fim" id="fim" value="<?= e($dados['fim']) ?>">
                </div>

                <div class="campo">
                    <label for="minutos">Duração (minutos)</label>
                    <input type="number" name="minutos" id="minutos" min="0" value="<?= e($dados['minutos']) ?>" required>
                </div>
            </div>

            <div class="grade-campos">
                <div class="campo">
                    <label for="acao_tomada">Ação tomada / observação</label>
                    <input
                        type="text"
                        name="acao_tomada"
                        id="acao_tomada"
                        value="<?= e($dados['acao_tomada']) ?>"
                        placeholder="Ex.: Aguardando rolamento no almoxarifado, limpeza realizada..."
                    >
                </div>

                <div class="campo">
                    <label for="anexo">Foto ou documento (JPG, PNG, WEBP ou PDF — até 5 MB)</label>
                    <input type="file" name="anexo" id="anexo" accept=".jpg,.jpeg,.png,.webp,.pdf,image/*,application/pdf">
                </div>
            </div>

            <div class="acoes-form">
                <button type="submit" class="botao-auto">Salvar parada</button>
            </div>
        </form>
    </section>

    <section class="container largo">
        <div class="barra-topo">
            <h3>Histórico de paradas e status de manutenção</h3>
            <div class="busca">
                <input type="search" id="filtro-paradas" placeholder="Filtrar por máquina, motivo, status ou ação...">
            </div>
        </div>

        <div class="tabela-rolagem">
            <table class="tabela" id="tabela-paradas">
                <thead>
                    <tr>
                        <th>Início</th>
                        <th>Fim</th>
                        <th>Min.</th>
                        <th>Máquina</th>
                        <th>Motivo</th>
                        <th>Status manutenção</th>
                        <th>Ação tomada</th>
                        <th>Evidência / Anexo</th>
                        <th>Responsável</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($historicoParadas)): ?>
                        <tr><td colspan="9">Nenhuma parada registrada até o momento.</td></tr>
                    <?php else: ?>
                        <?php foreach ($historicoParadas as $p): ?>
                            <?php
                            $chaveSt = (string)($p['status_manutencao'] ?? '');
                            $rotuloSt = $statusManutencaoOpcoes[$chaveSt] ?? ($chaveSt !== '' ? $chaveSt : 'Não informado');
                            $urlAnexo = !empty($p['anexo_arquivo']) ? (BASE . $pastaRelativaUploads . rawurlencode((string)$p['anexo_arquivo'])) : '';
                            ?>
                            <tr>
                                <td><?= e(date('d/m/Y H:i', strtotime((string)$p['inicio']))) ?></td>
                                <td><?= !empty($p['fim']) ? e(date('d/m/Y H:i', strtotime((string)$p['fim']))) : 'Em aberto' ?></td>
                                <td><?= (int)($p['minutos'] ?? 0) ?></td>
                                <td><strong><?= e($p['maquina_codigo']) ?></strong> · <?= e($p['maquina_nome']) ?></td>
                                <td><?= e($p['motivo_descricao']) ?></td>
                                <td><span class="badge"><?= e($rotuloSt) ?></span></td>
                                <td><?= e((string)($p['acao_tomada'] ?? '—')) ?></td>
                                <td>
                                    <?php if ($urlAnexo === ''): ?>
                                        <span>Sem anexo</span>
                                    <?php elseif (($p['anexo_tipo'] ?? '') === 'imagem'): ?>
                                        <a href="<?= e($urlAnexo) ?>" target="_blank" rel="noopener noreferrer">
                                            <img
                                                src="<?= e($urlAnexo) ?>"
                                                alt="Evidência da parada"
                                                style="width: 56px; height: 42px; object-fit: cover; border-radius: 6px; display: block; margin-bottom: 4px;"
                                            >
                                            <span>Ver foto</span>
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= e($urlAnexo) ?>" target="_blank" rel="noopener noreferrer">Abrir PDF</a>
                                    <?php endif; ?>
                                </td>
                                <td><?= e((string)($p['usuario_nome'] ?? 'Sistema')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<script>
const selectMotivo = document.getElementById('motivo_id');
const painelInstrucao = document.getElementById('painel-instrucao-motivo');
const instOperador = document.getElementById('inst-operador');
const instMecanico = document.getElementById('inst-mecanico');
const instGestor = document.getElementById('inst-gestor');

function atualizarInstrucaoMotivo() {
    if (!selectMotivo || !painelInstrucao) { return; }
    const opt = selectMotivo.options[selectMotivo.selectedIndex];
    if (!opt || !opt.value) {
        painelInstrucao.style.display = 'none';
        return;
    }

    const op = opt.getAttribute('data-operador') || '—';
    const mec = opt.getAttribute('data-mecanico') || '—';
    const ges = opt.getAttribute('data-gestor') || '—';

    if (instOperador) { instOperador.textContent = op; }
    if (instMecanico) { instMecanico.textContent = mec; }
    if (instGestor) { instGestor.textContent = ges; }

    painelInstrucao.style.display = '';
}

const campoInicio = document.getElementById('inicio');
const campoFim = document.getElementById('fim');
const campoMinutos = document.getElementById('minutos');

function calcularMinutosAutomatico() {
    if (!campoInicio || !campoFim || !campoMinutos) { return; }
    if (!campoInicio.value || !campoFim.value) { return; }

    const dInicio = new Date(campoInicio.value);
    const dFim = new Date(campoFim.value);

    if (Number.isNaN(dInicio.getTime()) || Number.isNaN(dFim.getTime())) { return; }
    if (dFim >= dInicio) {
        const diffMin = Math.round((dFim.getTime() - dInicio.getTime()) / 60000);
        campoMinutos.value = String(diffMin);
    }
}

const campoFiltroParadas = document.getElementById('filtro-paradas');
const tabelaParadas = document.getElementById('tabela-paradas');

function filtrarTabelaParadas() {
    if (!campoFiltroParadas || !tabelaParadas) { return; }
    const termo = campoFiltroParadas.value.trim().toLowerCase();
    tabelaParadas.querySelectorAll('tbody tr').forEach((linha) => {
        if (linha.querySelector('td[colspan]')) { return; }
        linha.style.display = linha.textContent.toLowerCase().includes(termo) ? '' : 'none';
    });
}

if (selectMotivo) {
    selectMotivo.addEventListener('change', atualizarInstrucaoMotivo);
    atualizarInstrucaoMotivo();
}
if (campoInicio) { campoInicio.addEventListener('change', calcularMinutosAutomatico); }
if (campoFim) { campoFim.addEventListener('change', calcularMinutosAutomatico); }
if (campoFiltroParadas) { campoFiltroParadas.addEventListener('input', filtrarTabelaParadas); }
</script>

<?php include __DIR__ . '/../includes/rodape.php'; ?>
