<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/layout.php';
use App\{Auth, DB, Csrf, Log};
Auth::requireLevel(['admin','moderador']);
$db  = DB::get();
$u   = Auth::user();
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    $act    = $_POST['act']   ?? '';
    $nome   = trim($_POST['nome']  ?? '');
    $email  = trim($_POST['email'] ?? '');
    $nivel  = $_POST['nivel']  ?? 'vigilancia';
    $status = $_POST['status'] ?? 'ativo';

    $niveis_validos = Auth::isAdmin()
        ? ['admin','moderador','seguranca','administrativo','vigilancia']
        : ['seguranca','administrativo','vigilancia'];
    if (!in_array($nivel, $niveis_validos)) $nivel = 'vigilancia';
    if (!in_array($status, ['ativo','inativo'])) $status = 'ativo';

    if ($act === 'criar') {
        $senha = trim($_POST['senha'] ?? '');
        if (!$nome || !$email || !$senha) { $err = 'Preencha todos os campos obrigatórios.'; }
        else {
            $chk = $db->prepare('SELECT id FROM usuarios WHERE email=?'); $chk->execute([$email]);
            if ($chk->fetch()) { $err = 'E-mail já cadastrado no sistema.'; }
            else {
                $db->prepare('INSERT INTO usuarios (nome,email,senha,nivel) VALUES (?,?,?,?)')
                   ->execute([$nome,$email,password_hash($senha,PASSWORD_DEFAULT),$nivel]);
                Log::add('Cadastro Usuário', "Cadastrou: $email (nível: $nivel)");
                $msg = "Usuário <strong>".htmlspecialchars($nome)."</strong> criado!";
            }
        }
    }
    if ($act === 'editar') {
        $id = (int)$_POST['id'];
        $alvo = $db->prepare('SELECT nivel FROM usuarios WHERE id=?'); $alvo->execute([$id]);
        $alvo_nivel = $alvo->fetchColumn();
        if (!Auth::isAdmin() && in_array($alvo_nivel, ['admin','moderador'])) {
            $err = 'Sem permissão para editar este usuário.';
        } else {
            $senha_nova = trim($_POST['senha'] ?? '');
            if ($senha_nova) {
                $db->prepare('UPDATE usuarios SET nome=?,email=?,nivel=?,status=?,senha=? WHERE id=?')
                   ->execute([$nome,$email,$nivel,$status,password_hash($senha_nova,PASSWORD_DEFAULT),$id]);
            } else {
                $db->prepare('UPDATE usuarios SET nome=?,email=?,nivel=?,status=? WHERE id=?')
                   ->execute([$nome,$email,$nivel,$status,$id]);
            }
            Log::add('Edição Usuário', "Editou ID $id ($email)");
            $msg = 'Usuário atualizado!';
        }
    }
}

// Filtro + paginação
$busca   = trim($_GET['q'] ?? '');
$pagina  = max(1, (int)($_GET['p'] ?? 1));
$por_pag = 10;
$offset  = ($pagina - 1) * $por_pag;

if ($busca) {
    $like = "%$busca%";
    $stT  = $db->prepare("SELECT COUNT(*) FROM usuarios WHERE nome LIKE ? OR email LIKE ? OR nivel LIKE ?");
    $stT->execute([$like,$like,$like]);
    $total = (int)$stT->fetchColumn();
    $st = $db->prepare("SELECT * FROM usuarios WHERE nome LIKE ? OR email LIKE ? OR nivel LIKE ? ORDER BY nome LIMIT $por_pag OFFSET $offset");
    $st->execute([$like,$like,$like]);
} else {
    $total = (int)$db->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
    $st    = $db->prepare("SELECT * FROM usuarios ORDER BY nome LIMIT $por_pag OFFSET $offset");
    $st->execute();
}
$usuarios = $st->fetchAll();
$csrf     = Csrf::field();
$url_base = '?q=' . urlencode($busca);
$niveis_opcoes = Auth::isAdmin()
    ? ['admin'=>'Administrador','moderador'=>'Moderador','seguranca'=>'Segurança do Trabalho','administrativo'=>'Administrativo','vigilancia'=>'Vigilância']
    : ['seguranca'=>'Segurança do Trabalho','administrativo'=>'Administrativo','vigilancia'=>'Vigilância'];

pageHead('Usuários');
?>
<body><div class="container-fluid"><div class="row">
<?php sidebar('usuarios'); ?>
<div class="col-md-10 p-4">
    <?php topAlerts(); ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0">Gestão de Usuários <span class="text-muted fw-normal fs-6">(<?= $total ?>)</span></h4>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalUsr">
            <i class="bi bi-person-plus me-1"></i>Novo Usuário
        </button>
    </div>
    <?php flash('success',$msg); flash('danger',$err); ?>

    <!-- Informativo de níveis (só admin vê) -->
    <?php if (Auth::isAdmin()): ?>
    <div class="card mb-4" style="border-left:4px solid var(--primary)!important;">
        <div class="card-body py-3">
            <div class="d-flex align-items-center mb-2">
                <i class="bi bi-info-circle-fill me-2 fs-5" style="color:var(--primary)"></i>
                <span class="fw-semibold">Guia de Níveis de Acesso</span>
            </div>
            <div class="row g-2">
                <div class="col-md-6"><div class="p-2 rounded" style="background:rgba(220,53,69,.08);border:1px solid rgba(220,53,69,.2);">
                    <div class="d-flex align-items-center mb-1"><span class="badge bg-danger me-2">Administrador</span><small class="fw-semibold" style="color:var(--text-main)">Acesso irrestrito</small></div>
                    <ul class="mb-0 ps-3" style="font-size:.8rem;color:var(--text-main);"><li>Gerencia todos os usuários e níveis</li><li>Acessa logs completos do sistema</li><li>Todas as permissões abaixo incluídas</li></ul>
                </div></div>
                <div class="col-md-6"><div class="p-2 rounded" style="background:rgba(13,110,253,.08);border:1px solid rgba(13,110,253,.2);">
                    <div class="d-flex align-items-center mb-1"><span class="badge bg-primary me-2">Moderador</span><small class="fw-semibold" style="color:var(--text-main)">Gestão operacional</small></div>
                    <ul class="mb-0 ps-3" style="font-size:.8rem;color:var(--text-main);"><li>Cadastra e edita colaboradores e empresas</li><li>Gerencia autorizações e treinamentos</li><li>Cria usuários (exceto admin/moderador)</li><li><em>Não acessa: logs do sistema</em></li></ul>
                </div></div>
                <div class="col-md-6"><div class="p-2 rounded" style="background:rgba(25,135,84,.08);border:1px solid rgba(25,135,84,.2);">
                    <div class="d-flex align-items-center mb-1"><span class="badge bg-success me-2">Segurança do Trabalho</span><small class="fw-semibold" style="color:var(--text-main)">Foco em treinamentos</small></div>
                    <ul class="mb-0 ps-3" style="font-size:.8rem;color:var(--text-main);"><li>Cadastra colaboradores, empresas, treinamentos</li><li>Cria e altera autorizações</li><li>Recebe alerta de colaboradores sem integração</li></ul>
                </div></div>
                <div class="col-md-6"><div class="p-2 rounded" style="background:rgba(13,202,240,.08);border:1px solid rgba(13,202,240,.2);">
                    <div class="d-flex align-items-center mb-1"><span class="badge bg-info text-dark me-2">Administrativo</span><small class="fw-semibold" style="color:var(--text-main)">Apoio administrativo</small></div>
                    <ul class="mb-0 ps-3" style="font-size:.8rem;color:var(--text-main);"><li>Cadastra e edita colaboradores e empresas</li><li>Cria e altera autorizações</li><li><em>Sem acesso: treinamentos, usuários, logs</em></li></ul>
                </div></div>
                <div class="col-md-6"><div class="p-2 rounded" style="background:rgba(108,117,125,.08);border:1px solid rgba(108,117,125,.2);">
                    <div class="d-flex align-items-center mb-1"><span class="badge bg-secondary me-2">Vigilância</span><small class="fw-semibold" style="color:var(--text-main)">Portaria / acesso físico</small></div>
                    <ul class="mb-0 ps-3" style="font-size:.8rem;color:var(--text-main);"><li>Acessa apenas a tela de Portaria</li><li>Registra entrada e saída de colaboradores</li><li><em>Sem acesso a dados administrativos</em></li></ul>
                </div></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filtro -->
    <div class="card mb-3"><div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-6">
                <input type="text" name="q" class="form-control form-control-sm"
                       placeholder="Buscar por nome, e-mail ou nível..."
                       value="<?= htmlspecialchars($busca) ?>">
            </div>
            <div class="col-auto">
                <button class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Buscar</button>
                <?php if($busca): ?><a href="usuarios.php" class="btn btn-outline-secondary btn-sm ms-1"><i class="bi bi-x"></i>Limpar</a><?php endif; ?>
            </div>
        </form>
    </div></div>

    <div class="card"><div class="card-body p-0">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th class="ps-4">Nome</th><th>E-mail</th><th>Nível</th>
                <th>Status</th><th>Criado em</th><th class="text-end pe-4">Ações</th>
            </tr></thead>
            <tbody>
            <?php foreach($usuarios as $usr):
                $badge_color = match($usr['nivel']) {
                    'admin'=>'bg-danger','moderador'=>'bg-primary','seguranca'=>'bg-success',
                    'administrativo'=>'bg-info text-dark', default=>'bg-secondary'
                };
                $label = match($usr['nivel']) {
                    'admin'=>'Administrador','moderador'=>'Moderador','seguranca'=>'Segurança',
                    'administrativo'=>'Administrativo','vigilancia'=>'Vigilância', default=>ucfirst($usr['nivel'])
                };
                $dados_json = htmlspecialchars(json_encode($usr), ENT_QUOTES, 'UTF-8');
            ?>
            <tr>
                <td class="ps-4 fw-semibold"><?= htmlspecialchars($usr['nome']) ?></td>
                <td><?= htmlspecialchars($usr['email']) ?></td>
                <td><span class="badge <?= $badge_color ?>"><?= $label ?></span></td>
                <td><span class="badge <?= $usr['status']==='ativo'?'bg-success':'bg-secondary' ?>"><?= ucfirst($usr['status']) ?></span></td>
                <td class="text-muted small"><?= date('d/m/Y', strtotime($usr['criado_em'])) ?></td>
                <td class="text-end pe-4">
                    <button class="btn btn-sm btn-outline-primary" data-usr="<?= $dados_json ?>" onclick="abrirEditar(this)">
                        <i class="bi bi-pencil"></i>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($usuarios)): ?>
            <tr><td colspan="6" class="text-center py-4 text-muted">Nenhum usuário encontrado.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div></div>

    <?php paginacao($total, $pagina, $por_pag, $url_base); ?>
    <footer class="text-center mt-5 py-3">
        <p class="mb-0">Bahiafarma · v1.0 · © COTIC 2026</p>
    </footer>
</div></div></div>

<!-- Modal -->
<div class="modal fade" id="modalUsr" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
    <form method="POST">
        <?= $csrf ?>
        <input type="hidden" name="act" id="usr-act" value="criar">
        <input type="hidden" name="id"  id="usr-id">
        <div class="modal-header">
            <h5 class="modal-title" id="usr-titulo">Novo Usuário</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nome Completo <span class="text-danger">*</span></label>
                    <input type="text" name="nome" id="usr-nome" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">E-mail (login) <span class="text-danger">*</span></label>
                    <input type="email" name="email" id="usr-email" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Senha <span class="text-danger" id="lbl-obrig">*</span></label>
                    <div class="input-group">
                        <input type="password" name="senha" id="usr-senha" class="form-control" placeholder="Mínimo 6 caracteres">
                        <button type="button" class="btn btn-outline-secondary" data-toggle-senha="usr-senha" tabindex="-1">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <small id="hint-senha">Mínimo 6 caracteres</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nível de Acesso <span class="text-danger">*</span></label>
                    <select name="nivel" id="usr-nivel" class="form-select" onchange="mostrarDesc(this.value)">
                        <?php foreach($niveis_opcoes as $k=>$v): ?>
                        <option value="<?= $k ?>"><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <div id="desc-nivel" class="p-2 rounded small" style="display:none;border:1px solid var(--border-color);background:var(--bg-table-head);"></div>
                </div>
                <div class="col-md-6" id="div-status" style="display:none">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" id="usr-status" class="form-select">
                        <option value="ativo">Ativo</option>
                        <option value="inativo">Inativo</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Salvar</button>
        </div>
    </form>
    </div></div>
</div>

<script>
const descs = {
    admin:          '<i class="bi bi-shield-fill-exclamation text-danger me-1"></i><strong>Administrador:</strong> Acesso total, incluindo logs e gestão de todos os usuários.',
    moderador:      '<i class="bi bi-shield-fill-check text-primary me-1"></i><strong>Moderador:</strong> Colaboradores, empresas, treinamentos e autorizações. Não acessa logs.',
    seguranca:      '<i class="bi bi-journal-check text-success me-1"></i><strong>Segurança do Trabalho:</strong> Treinamentos, colaboradores, autorizações e alerta de integração.',
    administrativo: '<i class="bi bi-person-workspace text-info me-1"></i><strong>Administrativo:</strong> Colaboradores, empresas e autorizações. Sem treinamentos.',
    vigilancia:     '<i class="bi bi-door-open text-secondary me-1"></i><strong>Vigilância:</strong> Apenas Portaria. Registra entradas e saídas.',
};
function mostrarDesc(nivel) {
    const d = document.getElementById('desc-nivel');
    d.innerHTML = descs[nivel] || '';
    d.style.display = descs[nivel] ? 'block' : 'none';
}
function abrirEditar(btn) {
    const u = JSON.parse(btn.dataset.usr);
    document.getElementById('usr-titulo').textContent   = 'Editar Usuário';
    document.getElementById('usr-act').value            = 'editar';
    document.getElementById('usr-id').value             = u.id;
    document.getElementById('usr-nome').value           = u.nome;
    document.getElementById('usr-email').value          = u.email;
    document.getElementById('usr-senha').value          = '';
    document.getElementById('usr-senha').required       = false;
    document.getElementById('lbl-obrig').style.display  = 'none';
    document.getElementById('hint-senha').textContent   = 'Deixe em branco para manter a senha atual';
    document.getElementById('usr-status').value         = u.status;
    document.getElementById('div-status').style.display = 'block';
    const sel = document.getElementById('usr-nivel');
    for (let o of sel.options) o.selected = (o.value === u.nivel);
    mostrarDesc(u.nivel);
    new bootstrap.Modal(document.getElementById('modalUsr')).show();
}
document.getElementById('modalUsr').addEventListener('hidden.bs.modal', function() {
    document.getElementById('usr-titulo').textContent   = 'Novo Usuário';
    document.getElementById('usr-act').value            = 'criar';
    document.getElementById('usr-id').value             = '';
    document.getElementById('usr-nome').value           = '';
    document.getElementById('usr-email').value          = '';
    document.getElementById('usr-senha').value          = '';
    document.getElementById('usr-senha').required       = true;
    document.getElementById('lbl-obrig').style.display  = 'inline';
    document.getElementById('hint-senha').textContent   = 'Mínimo 6 caracteres';
    document.getElementById('div-status').style.display = 'none';
    document.getElementById('desc-nivel').style.display = 'none';
    document.getElementById('usr-nivel').selectedIndex  = 0;
    // Resetar toggle senha
    document.getElementById('usr-senha').type = 'password';
    const ico = document.querySelector('[data-toggle-senha="usr-senha"] i');
    if (ico) ico.className = 'bi bi-eye';
});
document.getElementById('modalUsr').addEventListener('shown.bs.modal', function() {
    if (document.getElementById('usr-act').value === 'criar')
        mostrarDesc(document.getElementById('usr-nivel').value);
});
</script>
<?php pageScripts(); ?>
