<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/layout.php';
use App\{Auth, DB, Csrf, Log};
Auth::require();
$pode = Auth::can(['admin','moderador','seguranca','administrativo']);
$db   = DB::get();
$msg  = $err = '';

// ── PROCESSAR POSTS ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    $act = $_POST['act'] ?? '';

    if ($act === 'criar' && $pode) {
        $col_id      = (int)($_POST['colaborador_id'] ?? 0);
        $eh_vis      = isset($_POST['eh_visitante']);
        $data_inicio = !empty($_POST['data_inicio'])   ? $_POST['data_inicio']   : null;
        $data_exp    = !empty($_POST['data_expiracao']) ? $_POST['data_expiracao'] : null;
        $obs         = trim($_POST['observacao']     ?? '');
        $vmod        = trim($_POST['veiculo_modelo'] ?? '') ?: null;
        $vplaca      = trim($_POST['veiculo_placa']  ?? '') ?: null;

        if ($data_inicio && $data_exp && strtotime($data_inicio) >= strtotime($data_exp)) {
            $err = 'A data de expiração deve ser posterior à data de início.';
        } elseif (!$eh_vis) {
            $dup = $db->prepare("SELECT id FROM autorizacoes WHERE colaborador_id=? AND status='autorizado' AND (data_expiracao IS NULL OR data_expiracao > NOW())");
            $dup->execute([$col_id]);
            if ($dup->fetch()) $err = 'Este colaborador já possui uma autorização ativa!';
        }

        if (!$err) {
            $temInt = $eh_vis;
            if (!$eh_vis) {
                $chk = $db->prepare("SELECT t.id FROM treinamentos t JOIN tipos_treinamentos tt ON t.tipo_id=tt.id WHERE t.colaborador_id=? AND tt.nome='Integração' AND t.data_validade >= CURDATE()");
                $chk->execute([$col_id]);
                $temInt = (bool)$chk->fetch();
            }
            if (!$temInt) {
                $err = 'Colaborador não possui treinamento de Integração válido!';
                Log::add('Tentativa Autorização Negada', "Colaborador ID $col_id sem integração válida");
            } else {
                $uid = Auth::user()['id'];
                $db->prepare("INSERT INTO autorizacoes (colaborador_id,autorizado_por,data_inicio,data_expiracao,status,observacao,veiculo_modelo,veiculo_placa,eh_visitante) VALUES (?,?,?,?,'autorizado',?,?,?,?)")
                   ->execute([$col_id,$uid,$data_inicio,$data_exp,$obs,$vmod,$vplaca,$eh_vis?1:0]);
                Log::add('Autorização Criada', "Autorizou colaborador ID $col_id" . ($vplaca?" veículo $vplaca":''));
                $msg = 'Autorização criada com sucesso!';
            }
        }
    }

    if ($act === 'status' && $pode) {
        $id     = (int)$_POST['id'];
        $status = in_array($_POST['status'],['autorizado','negado','concluido']) ? $_POST['status'] : 'negado';
        $db->prepare('UPDATE autorizacoes SET status=? WHERE id=?')->execute([$status,$id]);
        Log::add('Status Autorização', "ID $id → $status");
        $msg = 'Status atualizado!';
    }

    if ($act === 'entrada') {
        $aut_id = (int)($_POST['autorizacao_id'] ?? 0);
        $col_id = (int)($_POST['colaborador_id'] ?? 0);
        $obsent = trim($_POST['obs_entrada'] ?? '');
        $uid    = Auth::user()['id'];

        $chk = $db->prepare("SELECT id FROM registro_entrada WHERE autorizacao_id=? AND colaborador_id=? AND data_saida IS NULL");
        $chk->execute([$aut_id,$col_id]);
        if ($chk->fetch()) {
            $err = 'Colaborador já está registrado como presente!';
        } else {
            $emp = $db->prepare("SELECT c.empresa_id FROM autorizacoes a JOIN colaboradores c ON a.colaborador_id=c.id WHERE a.id=?");
            $emp->execute([$aut_id]);
            $emp_id = $emp->fetchColumn();
            $db->prepare("INSERT INTO registro_entrada (autorizacao_id,colaborador_id,empresa_id,registrado_por,observacao_entrada,hora_entrada) VALUES (?,?,?,?,?,TIME(NOW()))")
               ->execute([$aut_id,$col_id,$emp_id,$uid,$obsent]);
            Log::add('Entrada Registrada', "Colaborador ID $col_id");
            $msg = 'Entrada registrada!';
        }
    }
}

// ── FILTRO + PAGINAÇÃO ───────────────────────────────────────
$busca   = trim($_GET['q'] ?? '');
$pagina  = max(1, (int)($_GET['p'] ?? 1));
$por_pag = 15;
$offset  = ($pagina - 1) * $por_pag;

$where_base = "a.status='autorizado' AND (a.data_expiracao IS NULL OR a.data_expiracao > NOW())";
$params_cnt = [];
$params_sel = [];

if ($busca) {
    $like        = "%$busca%";
    $where_busca = " AND (c.nome LIKE ? OR c.cpf LIKE ? OR e.nome LIKE ? OR a.veiculo_placa LIKE ? OR a.observacao LIKE ?)";
    $params_cnt  = [$like,$like,$like,$like,$like];
    $params_sel  = [$like,$like,$like,$like,$like];
} else {
    $where_busca = '';
}

// Total
$sql_cnt = "SELECT COUNT(*) FROM autorizacoes a
            JOIN colaboradores c ON a.colaborador_id=c.id
            JOIN empresas e      ON c.empresa_id=e.id
            WHERE $where_base $where_busca";
$st_cnt = $db->prepare($sql_cnt);
$st_cnt->execute($params_cnt);
$total_auts = (int)$st_cnt->fetchColumn();

// Registros da página
$sql_sel = "SELECT a.*, c.nome as col_nome, c.cpf, c.cargo, e.nome as emp_nome, u.nome as aut_nome,
            (SELECT re.id FROM registro_entrada re WHERE re.autorizacao_id=a.id AND re.data_saida IS NULL LIMIT 1) as reg_dentro
            FROM autorizacoes a
            JOIN colaboradores c ON a.colaborador_id=c.id
            JOIN empresas e      ON c.empresa_id=e.id
            JOIN usuarios u      ON a.autorizado_por=u.id
            WHERE $where_base $where_busca
            ORDER BY a.data_autorizacao DESC
            LIMIT $por_pag OFFSET $offset";
$st_sel = $db->prepare($sql_sel);
$st_sel->execute($params_sel);
$auts = $st_sel->fetchAll();

$cols = $db->query("SELECT c.id,c.nome,e.nome as emp_nome FROM colaboradores c LEFT JOIN empresas e ON c.empresa_id=e.id WHERE c.status='ativo' ORDER BY c.nome")->fetchAll();
$csrf = Csrf::field();
$url_pag = '?q=' . urlencode($busca);

pageHead('Autorizações');
?>
<body>
<div class="container-fluid"><div class="row">
<?php sidebar('autorizacoes'); ?>
<div class="col-md-10 p-4">
    <?php topAlerts(); ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0">
            Autorizações de Entrada
            <span class="text-muted fw-normal fs-6">(<?= $total_auts ?>)</span>
        </h4>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-info p-2" id="sync-badge">
                <i class="bi bi-arrow-repeat me-1"></i>Sincronizado
            </span>
            <?php if ($pode): ?>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAut">
                <i class="bi bi-plus-lg me-1"></i>Nova Autorização
            </button>
            <?php endif; ?>
        </div>
    </div>

    <?php flash('success',$msg); flash('danger',$err); ?>

    <!-- Filtro de busca -->
    <div class="card mb-3"><div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-6">
                <input type="text" name="q" class="form-control form-control-sm"
                       placeholder="Buscar por colaborador, CPF, empresa, placa ou observação..."
                       value="<?= htmlspecialchars($busca) ?>">
            </div>
            <div class="col-auto">
                <button class="btn btn-primary btn-sm">
                    <i class="bi bi-search me-1"></i>Buscar
                </button>
                <?php if ($busca): ?>
                <a href="autorizacoes.php" class="btn btn-outline-secondary btn-sm ms-1">
                    <i class="bi bi-x"></i>Limpar
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div></div>

    <?php if ($busca): ?>
    <div class="alert alert-info py-2 small">
        <i class="bi bi-funnel me-1"></i>
        Filtro ativo: <strong><?= htmlspecialchars($busca) ?></strong> —
        <?= $total_auts ?> resultado<?= $total_auts != 1 ? 's' : '' ?> encontrado<?= $total_auts != 1 ? 's' : '' ?>.
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr>
                        <th class="ps-4">Colaborador</th>
                        <th>Empresa</th>
                        <th>Veículo</th>
                        <th>Autorizado por</th>
                        <th>Início</th>
                        <th>Expira</th>
                        <th>Situação</th>
                        <th class="text-end pe-4">Ações</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($auts as $a): ?>
                    <tr>
                        <td class="ps-4">
                            <div class="fw-semibold"><?= htmlspecialchars($a['col_nome']) ?></div>
                            <div class="text-muted" style="font-size:.78rem;"><?= htmlspecialchars($a['cpf']) ?></div>
                        </td>
                        <td><?= htmlspecialchars($a['emp_nome']) ?></td>
                        <td>
                            <?= $a['veiculo_placa']
                                ? htmlspecialchars($a['veiculo_modelo'].' ('.$a['veiculo_placa'].')')
                                : '<span class="text-muted small">—</span>' ?>
                        </td>
                        <td><?= htmlspecialchars($a['aut_nome']) ?></td>
                        <td>
                            <?= $a['data_inicio']
                                ? date('d/m H:i', strtotime($a['data_inicio']))
                                : '<span class="text-muted small">Imediato</span>' ?>
                        </td>
                        <td>
                            <?= $a['data_expiracao']
                                ? date('d/m/Y H:i', strtotime($a['data_expiracao']))
                                : '<span class="text-muted small">Sem exp.</span>' ?>
                        </td>
                        <td>
                            <?php if ($a['reg_dentro']): ?>
                            <span class="badge bg-primary pulsando">
                                <i class="bi bi-building-fill-check me-1"></i>Dentro
                            </span>
                            <?php else: ?>
                            <span class="badge bg-success">Autorizado</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end pe-4">
                            <?php if ($pode): ?>
                            <button class="btn btn-sm btn-success me-1" title="Registrar Entrada"
                                data-bs-toggle="modal" data-bs-target="#modalEntrada"
                                data-aut="<?= $a['id'] ?>"
                                data-col="<?= $a['colaborador_id'] ?>"
                                data-nome="<?= htmlspecialchars($a['col_nome']) ?>">
                                <i class="bi bi-box-arrow-in-right"></i>
                            </button>
                            <form class="d-inline" method="POST">
                                <?= $csrf ?>
                                <input type="hidden" name="act" value="status">
                                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                <input type="hidden" name="status" value="concluido">
                                <button class="btn btn-sm btn-outline-secondary me-1" title="Concluir">
                                    <i class="bi bi-check2-circle"></i>
                                </button>
                            </form>
                            <form class="d-inline" method="POST">
                                <?= $csrf ?>
                                <input type="hidden" name="act" value="status">
                                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                <input type="hidden" name="status" value="negado">
                                <button class="btn btn-sm btn-outline-danger" title="Negar">
                                    <i class="bi bi-x-circle"></i>
                                </button>
                            </form>
                            <?php else: ?>
                            <span class="text-muted small">Apenas visualização</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($auts)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            <?= $busca ? 'Nenhuma autorização encontrada para esta busca.' : 'Nenhuma autorização ativa no momento.' ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php paginacao($total_auts, $pagina, $por_pag, $url_pag); ?>

    <footer class="text-center mt-5 py-3">
        <p class="mb-0">Bahiafarma · v1.0 · © COTIC 2026</p>
    </footer>
</div></div></div>

<!-- Modal Nova Autorização -->
<?php if ($pode): ?>
<div class="modal fade" id="modalAut" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
    <form method="POST">
        <?= $csrf ?>
        <input type="hidden" name="act" value="criar">
        <div class="modal-header">
            <h5 class="modal-title">Nova Autorização de Entrada</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="mb-3">
                <label class="form-label">Colaborador</label>
                <select name="colaborador_id" class="form-select" required>
                    <option value="">Selecione o colaborador...</option>
                    <?php foreach ($cols as $c): ?>
                    <option value="<?= $c['id'] ?>">
                        <?= htmlspecialchars($c['nome']) ?> — <?= htmlspecialchars($c['emp_nome'] ?? '') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="eh_visitante" id="chkVisit" value="1">
                    <label class="form-check-label" for="chkVisit">
                        Marcar como visitante (não exige treinamento de integração)
                    </label>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Data/Hora Início (opcional)</label>
                    <input type="datetime-local" name="data_inicio" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Data/Hora Expiração (opcional)</label>
                    <input type="datetime-local" name="data_expiracao" class="form-control">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Modelo do Veículo</label>
                    <input type="text" name="veiculo_modelo" class="form-control" placeholder="Ex: Gol Branco">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Placa</label>
                    <input type="text" name="veiculo_placa" class="form-control" placeholder="Ex: ABC-1234">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Observações</label>
                <textarea name="observacao" class="form-control" rows="2"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">Autorizar Entrada</button>
        </div>
    </form>
    </div></div>
</div>
<?php endif; ?>

<!-- Modal Registrar Entrada -->
<div class="modal fade" id="modalEntrada" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
    <form method="POST">
        <?= $csrf ?>
        <input type="hidden" name="act"            value="entrada">
        <input type="hidden" name="autorizacao_id" id="ent-aut">
        <input type="hidden" name="colaborador_id" id="ent-col">
        <div class="modal-header">
            <h5 class="modal-title">
                <i class="bi bi-box-arrow-in-right text-success me-2"></i>Registrar Entrada
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <p class="mb-3">
                <strong>Colaborador:</strong>
                <span id="ent-nome" class="text-primary fw-bold"></span>
            </p>
            <div class="mb-3">
                <label class="form-label">Observações (opcional)</label>
                <textarea name="obs_entrada" class="form-control" rows="2"
                          placeholder="Ex: Acompanhado por supervisor..."></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-success">
                <i class="bi bi-check-lg me-1"></i>Confirmar Entrada
            </button>
        </div>
    </form>
    </div></div>
</div>

<script>
document.getElementById('modalEntrada').addEventListener('show.bs.modal', function(e) {
    const btn = e.relatedTarget;
    document.getElementById('ent-aut').value        = btn.dataset.aut;
    document.getElementById('ent-col').value        = btn.dataset.col;
    document.getElementById('ent-nome').textContent = btn.dataset.nome;
});
setInterval(function() {
    const b = document.getElementById('sync-badge');
    b.className = 'badge bg-warning p-2';
    b.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Sincronizando...';
    setTimeout(function() {
        b.className = 'badge bg-info p-2';
        b.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Sincronizado';
    }, 800);
}, 15000);
</script>
<?php pageScripts(); ?>
