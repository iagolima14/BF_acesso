<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/layout.php';
use App\{Auth, DB, Csrf, Log};
Auth::require();
$pode = Auth::can(['admin','moderador','seguranca','administrativo']);
$db   = DB::get();
$msg  = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pode) {
    Csrf::verify();
    $act  = $_POST['act'] ?? '';
    $nome = trim($_POST['nome']    ?? '');
    $cnpj = trim($_POST['cnpj']    ?? '');
    $cont = trim($_POST['contato'] ?? '');

    if ($act === 'criar') {
        if (!$nome) { $err = 'Nome obrigatório.'; }
        else {
            $db->prepare('INSERT INTO empresas (nome,cnpj,contato) VALUES (?,?,?)')->execute([$nome,$cnpj,$cont]);
            Log::add('Cadastro Empresa', "Cadastrou: $nome");
            $msg = "Empresa <strong>" . htmlspecialchars($nome) . "</strong> cadastrada!";
        }
    }
    if ($act === 'editar') {
        $id = (int)$_POST['id'];
        $db->prepare('UPDATE empresas SET nome=?,cnpj=?,contato=? WHERE id=?')->execute([$nome,$cnpj,$cont,$id]);
        Log::add('Edição Empresa', "Editou ID $id: $nome");
        $msg = 'Empresa atualizada!';
    }
}

// Filtro e paginação
$busca   = trim($_GET['q'] ?? '');
$pagina  = max(1, (int)($_GET['p'] ?? 1));
$por_pag = 15;
$offset  = ($pagina - 1) * $por_pag;

if ($busca) {
    $like  = "%$busca%";
    $total = (int)$db->prepare("SELECT COUNT(*) FROM empresas WHERE nome LIKE ? OR cnpj LIKE ? OR contato LIKE ?")->execute([$like,$like,$like]) ? $db->query("SELECT COUNT(*) FROM empresas WHERE nome LIKE '$like' OR cnpj LIKE '$like' OR contato LIKE '$like'")->fetchColumn() : 0;
    $stT   = $db->prepare("SELECT COUNT(*) FROM empresas WHERE nome LIKE ? OR cnpj LIKE ? OR contato LIKE ?");
    $stT->execute([$like,$like,$like]);
    $total = (int)$stT->fetchColumn();
    $st    = $db->prepare("SELECT e.*, COUNT(c.id) as total_col FROM empresas e LEFT JOIN colaboradores c ON e.id=c.empresa_id WHERE e.nome LIKE ? OR e.cnpj LIKE ? OR e.contato LIKE ? GROUP BY e.id ORDER BY e.nome LIMIT $por_pag OFFSET $offset");
    $st->execute([$like,$like,$like]);
} else {
    $stT   = $db->query("SELECT COUNT(*) FROM empresas");
    $total = (int)$stT->fetchColumn();
    $st    = $db->prepare("SELECT e.*, COUNT(c.id) as total_col FROM empresas e LEFT JOIN colaboradores c ON e.id=c.empresa_id GROUP BY e.id ORDER BY e.nome LIMIT $por_pag OFFSET $offset");
    $st->execute();
}
$empresas = $st->fetchAll();
$csrf     = Csrf::field();
$url_base = '?q=' . urlencode($busca);

pageHead('Empresas');
?>
<body><div class="container-fluid"><div class="row">
<?php sidebar('empresas'); ?>
<div class="col-md-10 p-4">
    <?php topAlerts(); ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0">Empresas <span class="text-muted fw-normal fs-6">(<?= $total ?>)</span></h4>
        <?php if($pode): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalEmp">
            <i class="bi bi-plus-lg me-1"></i>Nova Empresa
        </button>
        <?php endif; ?>
    </div>
    <?php flash('success',$msg); flash('danger',$err); ?>

    <!-- Filtro -->
    <div class="card mb-3"><div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-6">
                <input type="text" name="q" class="form-control form-control-sm"
                       placeholder="Buscar por nome, CNPJ ou contato..."
                       value="<?= htmlspecialchars($busca) ?>">
            </div>
            <div class="col-auto">
                <button class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Buscar</button>
                <?php if($busca): ?><a href="empresas.php" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x"></i>Limpar</a><?php endif; ?>
            </div>
        </form>
    </div></div>

    <div class="card"><div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr>
                    <th class="ps-4">Nome</th><th>CNPJ</th><th>Contato</th>
                    <th class="text-center">Colaboradores</th>
                    <?php if($pode): ?><th class="text-end pe-4">Ações</th><?php endif; ?>
                </tr></thead>
                <tbody>
                <?php foreach($empresas as $e):
                    $dados_json = htmlspecialchars(json_encode($e), ENT_QUOTES, 'UTF-8');
                ?>
                <tr>
                    <td class="ps-4 fw-semibold"><?= htmlspecialchars($e['nome']) ?></td>
                    <td><?= htmlspecialchars($e['cnpj'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($e['contato'] ?? '—') ?></td>
                    <td class="text-center"><span class="badge bg-primary"><?= $e['total_col'] ?></span></td>
                    <?php if($pode): ?>
                    <td class="text-end pe-4">
                        <button class="btn btn-sm btn-outline-primary"
                                data-emp="<?= $dados_json ?>" onclick="abrirEditar(this)">
                            <i class="bi bi-pencil"></i>
                        </button>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($empresas)): ?>
                <tr><td colspan="5" class="text-center py-4 text-muted">Nenhuma empresa encontrada.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div></div>

    <?php paginacao($total, $pagina, $por_pag, $url_base); ?>
    <footer class="text-center mt-5 py-3">
        <p class="mb-0">Bahiafarma · v1.0 · © COTIC 2026</p>
    </footer>
</div></div></div>

<?php if($pode): ?>
<div class="modal fade" id="modalEmp" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form method="POST">
    <?= $csrf ?>
    <input type="hidden" name="act" id="emp-act" value="criar">
    <input type="hidden" name="id"  id="emp-id">
    <div class="modal-header">
        <h5 class="modal-title" id="emp-titulo">Nova Empresa</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
        <div class="mb-3"><label class="form-label">Nome <span class="text-danger">*</span></label>
            <input type="text" name="nome" id="emp-nome" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">CNPJ</label>
            <input type="text" name="cnpj" id="emp-cnpj" class="form-control" data-mask="cnpj"></div>
        <div class="mb-3"><label class="form-label">Contato</label>
            <input type="text" name="contato" id="emp-cont" class="form-control" placeholder="Telefone ou e-mail"></div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary">Salvar</button>
    </div>
</form>
</div></div></div>
<script>
function abrirEditar(btn) {
    const e = JSON.parse(btn.dataset.emp);
    document.getElementById('emp-titulo').textContent = 'Editar Empresa';
    document.getElementById('emp-act').value   = 'editar';
    document.getElementById('emp-id').value    = e.id;
    document.getElementById('emp-nome').value  = e.nome;
    document.getElementById('emp-cnpj').value  = e.cnpj || '';
    document.getElementById('emp-cont').value  = e.contato || '';
    new bootstrap.Modal(document.getElementById('modalEmp')).show();
}
document.getElementById('modalEmp').addEventListener('hidden.bs.modal', function() {
    document.getElementById('emp-titulo').textContent = 'Nova Empresa';
    document.getElementById('emp-act').value = 'criar';
    document.getElementById('emp-id').value  = '';
    document.getElementById('emp-nome').value = '';
    document.getElementById('emp-cnpj').value = '';
    document.getElementById('emp-cont').value = '';
});
</script>
<?php endif; ?>
<?php pageScripts(); ?>
