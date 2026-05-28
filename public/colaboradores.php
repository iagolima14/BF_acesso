<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/layout.php';
use App\{Auth, DB, Csrf, Log};
Auth::require();
$u  = Auth::user();
$db = DB::get();
$pode = Auth::can(['admin','moderador','seguranca','administrativo']);
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pode) {
    Csrf::verify();
    $act = $_POST['act'] ?? '';

    if ($act === 'criar') {
        $nome  = trim($_POST['nome']  ?? '');
        $cpf   = trim($_POST['cpf']   ?? '');
        $cargo = trim($_POST['cargo'] ?? '');
        $emp   = (int)($_POST['empresa_id'] ?? 0);
        if (!$nome || !$cpf || !$emp) { $err = 'Preencha todos os campos.'; }
        else {
            $chk = $db->prepare('SELECT id FROM colaboradores WHERE cpf=?');
            $chk->execute([$cpf]);
            if ($chk->fetch()) { $err = 'CPF já cadastrado.'; }
            else {
                $db->prepare('INSERT INTO colaboradores (empresa_id,nome,cpf,cargo) VALUES (?,?,?,?)')->execute([$emp,$nome,$cpf,$cargo]);
                Log::add('Cadastro Colaborador', "Cadastrou: $nome");
                $msg = "Colaborador <strong>$nome</strong> cadastrado!";
            }
        }
    }
    if ($act === 'editar') {
        $id    = (int)$_POST['id'];
        $nome  = trim($_POST['nome']  ?? '');
        $cpf   = trim($_POST['cpf']   ?? '');
        $cargo = trim($_POST['cargo'] ?? '');
        $emp   = (int)$_POST['empresa_id'];
        $status= $_POST['status'] === 'inativo' ? 'inativo' : 'ativo';
        $chk   = $db->prepare('SELECT id FROM colaboradores WHERE cpf=? AND id!=?');
        $chk->execute([$cpf,$id]);
        if ($chk->fetch()) { $err = 'CPF já pertence a outro colaborador.'; }
        else {
            $db->prepare('UPDATE colaboradores SET empresa_id=?,nome=?,cpf=?,cargo=?,status=? WHERE id=?')->execute([$emp,$nome,$cpf,$cargo,$status,$id]);
            Log::add('Edição Colaborador', "Editou ID $id: $nome");
            $msg = 'Colaborador atualizado!';
        }
    }
}

$busca = trim($_GET['q'] ?? '');
$filtro_integracao = $_GET['sem_integracao'] ?? '';
if ($filtro_integracao === '1') {
    $cols = $db->query("
        SELECT c.*, e.nome as emp_nome FROM colaboradores c
        LEFT JOIN empresas e ON c.empresa_id=e.id
        WHERE c.status='ativo' AND c.id NOT IN (
            SELECT t.colaborador_id FROM treinamentos t
            JOIN tipos_treinamentos tt ON t.tipo_id=tt.id
            WHERE tt.nome='Integração' AND t.data_validade >= CURDATE()
        ) ORDER BY c.nome")->fetchAll();
} elseif ($busca) {
    $like = "%$busca%";
    $stmt = $db->prepare("SELECT c.*, e.nome as emp_nome FROM colaboradores c LEFT JOIN empresas e ON c.empresa_id=e.id WHERE c.nome LIKE ? OR c.cpf LIKE ? OR e.nome LIKE ? OR c.cargo LIKE ? ORDER BY c.nome");
    $stmt->execute([$like,$like,$like,$like]);
    $cols = $stmt->fetchAll();
} else {
    $cols = $db->query("SELECT c.*, e.nome as emp_nome FROM colaboradores c LEFT JOIN empresas e ON c.empresa_id=e.id ORDER BY c.nome")->fetchAll();
}
$empresas = $db->query("SELECT * FROM empresas ORDER BY nome")->fetchAll();
$csrf = Csrf::field();

pageHead('Colaboradores');
?>
<body><div class="container-fluid"><div class="row">
<?php sidebar('colaboradores'); ?>
<div class="col-md-10 p-4">
    <?php topAlerts(); ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0">Colaboradores</h4>
        <?php if($pode): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalCol">
            <i class="bi bi-plus-lg me-1"></i>Novo Colaborador
        </button>
        <?php endif; ?>
    </div>
    <?php flash('success',$msg); flash('danger',$err); ?>

    <!-- Filtros -->
    <div class="card mb-3">
        <div class="card-body py-2">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-6">
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Buscar por nome, CPF, empresa ou cargo..." value="<?= htmlspecialchars($busca) ?>">
                </div>
                <div class="col-auto">
                    <button class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Buscar</button>
                    <a href="colaboradores.php" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x"></i>Limpar</a>
                </div>
                <div class="col-auto">
                    <a href="colaboradores.php?sem_integracao=1" class="btn btn-sm <?= $filtro_integracao?'btn-warning':'btn-outline-warning' ?>">
                        <i class="bi bi-exclamation-triangle me-1"></i>Sem Integração
                    </a>
                </div>
            </form>
        </div>
    </div>

    <?php if($filtro_integracao): ?>
    <div class="alert alert-warning py-2"><i class="bi bi-funnel me-1"></i><strong>Filtro ativo:</strong> colaboradores sem treinamento de Integração válido.</div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr>
                        <th class="ps-4">Nome</th><th>CPF</th><th>Empresa</th><th>Cargo</th><th>Status</th><th class="text-end pe-4">Ações</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach($cols as $c): ?>
                    <tr>
                        <td class="ps-4 fw-semibold"><?= htmlspecialchars($c['nome']) ?></td>
                        <td><?= htmlspecialchars($c['cpf']) ?></td>
                        <td><?= htmlspecialchars($c['emp_nome'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($c['cargo'] ?? '—') ?></td>
                        <td><span class="badge rounded-pill <?= $c['status']==='ativo'?'bg-success':'bg-secondary' ?>"><?= ucfirst($c['status']) ?></span></td>
                        <td class="text-end pe-4">
                            <a href="treinamentos.php?col=<?= $c['id'] ?>" class="btn btn-sm btn-outline-info me-1" title="Ver Treinamentos">
                                <i class="bi bi-journal-check"></i>
                            </a>
                            <?php if($pode): ?>
                            <button class="btn btn-sm btn-outline-primary" onclick='abrirEditar(<?= json_encode($c) ?>)'>
                                <i class="bi bi-pencil"></i>
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($cols)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">Nenhum colaborador encontrado.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <footer class="text-center mt-5 py-3"><p class="mb-0">Bahiafarma · v1.0 · © COTIC 2026</p></footer>
</div></div></div>

<?php if($pode): ?>
<div class="modal fade" id="modalCol" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
    <form method="POST">
        <?= $csrf ?>
        <input type="hidden" name="act" id="col-act" value="criar">
        <input type="hidden" name="id"  id="col-id">
        <div class="modal-header">
            <h5 class="modal-title" id="col-titulo">Novo Colaborador</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label">Nome Completo</label>
                <input type="text" name="nome" id="col-nome" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">CPF</label>
                <input type="text" name="cpf" id="col-cpf" class="form-control" data-mask="cpf" required></div>
            <div class="mb-3"><label class="form-label">Empresa</label>
                <select name="empresa_id" id="col-emp" class="form-select" required>
                    <option value="">Selecione...</option>
                    <?php foreach($empresas as $e): ?>
                    <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['nome']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="mb-3"><label class="form-label">Cargo</label>
                <input type="text" name="cargo" id="col-cargo" class="form-control"></div>
            <div class="mb-3" id="div-status" style="display:none"><label class="form-label">Status</label>
                <select name="status" id="col-status" class="form-select">
                    <option value="ativo">Ativo</option><option value="inativo">Inativo</option>
                </select></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">Salvar</button>
        </div>
    </form></div></div>
</div>
<script>
function abrirEditar(c){
    document.getElementById('col-titulo').textContent='Editar Colaborador';
    document.getElementById('col-act').value='editar';
    document.getElementById('col-id').value=c.id;
    document.getElementById('col-nome').value=c.nome;
    document.getElementById('col-cpf').value=c.cpf;
    document.getElementById('col-emp').value=c.empresa_id;
    document.getElementById('col-cargo').value=c.cargo||'';
    document.getElementById('col-status').value=c.status;
    document.getElementById('div-status').style.display='block';
    new bootstrap.Modal(document.getElementById('modalCol')).show();
}
document.getElementById('modalCol').addEventListener('hidden.bs.modal',function(){
    document.getElementById('col-titulo').textContent='Novo Colaborador';
    document.getElementById('col-act').value='criar';
    document.getElementById('col-id').value='';
    document.getElementById('col-nome').value='';
    document.getElementById('col-cpf').value='';
    document.getElementById('col-emp').value='';
    document.getElementById('col-cargo').value='';
    document.getElementById('div-status').style.display='none';
});
</script>
<?php endif; ?>
<?php pageScripts(); ?>
