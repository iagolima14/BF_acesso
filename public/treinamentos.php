<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/layout.php';
use App\{Auth, DB, Csrf, Log};
Auth::require();
$pode = Auth::can(['admin','seguranca','administrativo']);
$db   = DB::get();
$msg  = $err = '';

// Colaborador selecionado
$col_id = (int)($_GET['col'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pode) {
    Csrf::verify();
    $act  = $_POST['act'] ?? '';
    $cid  = (int)($_POST['colaborador_id'] ?? 0);
    $tid  = (int)($_POST['tipo_id'] ?? 0);
    $real = $_POST['data_realizacao'] ?? '';
    $val  = $_POST['data_validade']   ?? '';

    if ($act === 'criar') {
        if (!$cid || !$tid || !$real || !$val) { $err = 'Preencha todos os campos.'; }
        elseif ($val <= $real) { $err = 'Data de validade deve ser posterior à realização.'; }
        else {
            $db->prepare('INSERT INTO treinamentos (colaborador_id,tipo_id,data_realizacao,data_validade) VALUES (?,?,?,?)')->execute([$cid,$tid,$real,$val]);
            Log::add('Cadastro Treinamento', "Colaborador ID $cid, tipo ID $tid");
            $msg = 'Treinamento registrado!';
        }
    }
    if ($act === 'editar') {
        $id = (int)$_POST['id'];
        if ($val <= $real) { $err = 'Data de validade deve ser posterior à realização.'; }
        else {
            $db->prepare('UPDATE treinamentos SET tipo_id=?,data_realizacao=?,data_validade=? WHERE id=?')->execute([$tid,$real,$val,$id]);
            Log::add('Edição Treinamento', "Editou treinamento ID $id");
            $msg = 'Treinamento atualizado!';
        }
    }
    if ($act === 'excluir') {
        $id = (int)$_POST['id'];
        $db->prepare('DELETE FROM treinamentos WHERE id=?')->execute([$id]);
        Log::add('Exclusão Treinamento', "Excluiu treinamento ID $id");
        $msg = 'Treinamento removido.';
    }
}

// Lista de treinamentos
if ($col_id) {
    $colaborador = $db->prepare('SELECT c.*, e.nome as emp_nome FROM colaboradores c LEFT JOIN empresas e ON c.empresa_id=e.id WHERE c.id=?');
    $colaborador->execute([$col_id]);
    $colaborador = $colaborador->fetch();
    $tres = $db->prepare('SELECT t.*, tt.nome as tipo_nome FROM treinamentos t LEFT JOIN tipos_treinamentos tt ON t.tipo_id=tt.id WHERE t.colaborador_id=? ORDER BY t.data_validade DESC');
    $tres->execute([$col_id]);
    $tres = $tres->fetchAll();
} else {
    // Mostrar todos com alertas
    $tres = $db->query("
        SELECT t.*, c.nome as col_nome, e.nome as emp_nome, tt.nome as tipo_nome
        FROM treinamentos t
        JOIN colaboradores c ON t.colaborador_id=c.id
        JOIN empresas e ON c.empresa_id=e.id
        LEFT JOIN tipos_treinamentos tt ON t.tipo_id=tt.id
        ORDER BY t.data_validade ASC
    ")->fetchAll();
    $colaborador = null;
}

$tipos = $db->query('SELECT * FROM tipos_treinamentos ORDER BY nome')->fetchAll();
$cols  = $db->query('SELECT c.id, c.nome, e.nome as emp_nome FROM colaboradores c LEFT JOIN empresas e ON c.empresa_id=e.id WHERE c.status="ativo" ORDER BY c.nome')->fetchAll();
$csrf  = Csrf::field();
$hoje  = date('Y-m-d');

pageHead('Treinamentos');
?>
<body><div class="container-fluid"><div class="row">
<?php sidebar('treinamentos'); ?>
<div class="col-md-10 p-4">
    <?php topAlerts(); ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0">Treinamentos</h4>
            <?php if($colaborador): ?>
            <div class="text-muted small">
                <a href="treinamentos.php" class="text-muted"><i class="bi bi-arrow-left me-1"></i>Todos</a>
                · <?= htmlspecialchars($colaborador['nome']) ?> (<?= htmlspecialchars($colaborador['emp_nome'] ?? '') ?>)
            </div>
            <?php endif; ?>
        </div>
        <?php if($pode): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTre">
            <i class="bi bi-plus-lg me-1"></i>Registrar Treinamento
        </button>
        <?php endif; ?>
    </div>
    <?php flash('success',$msg); flash('danger',$err); ?>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr>
                        <?php if(!$colaborador): ?><th class="ps-4">Colaborador</th><th>Empresa</th><?php else: ?><th class="ps-4">Tipo</th><?php endif; ?>
                        <?php if(!$colaborador): ?><th>Tipo</th><?php endif; ?>
                        <th>Realização</th><th>Validade</th><th>Status</th>
                        <?php if($pode): ?><th class="text-end pe-4">Ações</th><?php endif; ?>
                    </tr></thead>
                    <tbody>
                    <?php foreach($tres as $t):
                        $vencido   = $t['data_validade'] < $hoje;
                        $vencendo  = !$vencido && $t['data_validade'] <= date('Y-m-d', strtotime('+30 days'));
                    ?>
                    <tr class="<?= $vencido?'table-danger':($vencendo?'table-warning':'') ?>">
                        <?php if(!$colaborador): ?>
                        <td class="ps-4 fw-semibold"><?= htmlspecialchars($t['col_nome']) ?></td>
                        <td><?= htmlspecialchars($t['emp_nome']) ?></td>
                        <?php else: ?>
                        <td class="ps-4 fw-semibold"><?= htmlspecialchars($t['tipo_nome'] ?? '—') ?></td>
                        <?php endif; ?>
                        <?php if(!$colaborador): ?><td><?= htmlspecialchars($t['tipo_nome'] ?? '—') ?></td><?php endif; ?>
                        <td><?= date('d/m/Y', strtotime($t['data_realizacao'])) ?></td>
                        <td><?= date('d/m/Y', strtotime($t['data_validade'])) ?></td>
                        <td>
                            <?php if($vencido): ?>
                            <span class="badge bg-danger">Vencido</span>
                            <?php elseif($vencendo): ?>
                            <span class="badge bg-warning text-dark">Vencendo</span>
                            <?php else: ?>
                            <span class="badge bg-success">Válido</span>
                            <?php endif; ?>
                        </td>
                        <?php if($pode): ?>
                        <td class="text-end pe-4">
                            <button class="btn btn-sm btn-outline-primary me-1" onclick='abrirEditar(<?= json_encode($t) ?>)'><i class="bi bi-pencil"></i></button>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Excluir treinamento?')">
                                <?= $csrf ?><input type="hidden" name="act" value="excluir"><input type="hidden" name="id" value="<?= $t['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($tres)): ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted">Nenhum treinamento encontrado.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <footer class="text-center mt-5 py-3">
        <p class="mb-0">Bahiafarma · v1.0 · © COTIC 2026</p>
    </footer>
</div></div></div>

<?php if($pode): ?>
<div class="modal fade" id="modalTre" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
    <form method="POST">
        <?= $csrf ?>
        <input type="hidden" name="act" id="tre-act" value="criar">
        <input type="hidden" name="id"  id="tre-id">
        <div class="modal-header">
            <h5 class="modal-title" id="tre-titulo">Registrar Treinamento</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label">Colaborador</label>
                <select name="colaborador_id" id="tre-col" class="form-select" required>
                    <option value="">Selecione...</option>
                    <?php foreach($cols as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $col_id==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['nome']) ?> (<?= htmlspecialchars($c['emp_nome'] ?? '') ?>)</option>
                    <?php endforeach; ?>
                </select></div>
            <div class="mb-3"><label class="form-label">Tipo de Treinamento</label>
                <select name="tipo_id" id="tre-tipo" class="form-select" required>
                    <option value="">Selecione...</option>
                    <?php foreach($tipos as $t): ?>
                    <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nome']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="row">
                <div class="col-md-6 mb-3"><label class="form-label">Data Realização</label>
                    <input type="date" name="data_realizacao" id="tre-real" class="form-control" required></div>
                <div class="col-md-6 mb-3"><label class="form-label">Data Validade</label>
                    <input type="date" name="data_validade" id="tre-val" class="form-control" required></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">Salvar</button>
        </div>
    </form></div></div>
</div>
<script>
function abrirEditar(t){
    document.getElementById('tre-titulo').textContent='Editar Treinamento';
    document.getElementById('tre-act').value='editar';
    document.getElementById('tre-id').value=t.id;
    document.getElementById('tre-col').value=t.colaborador_id;
    document.getElementById('tre-tipo').value=t.tipo_id;
    document.getElementById('tre-real').value=t.data_realizacao;
    document.getElementById('tre-val').value=t.data_validade;
    new bootstrap.Modal(document.getElementById('modalTre')).show();
}
</script>
<?php endif; ?>
<?php pageScripts(); ?>
