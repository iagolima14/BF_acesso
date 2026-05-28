<?php
// ============================================================
// Layout compartilhado - Bahiafarma v4.0
// ============================================================

// Tema salvo em cookie (clean = padrão, dark = escuro)
function getTema(): string {
    return ($_COOKIE['bf_tema'] ?? 'clean');
}

function sidebar(string $ativa = ''): void {
    $u     = \App\Auth::user();
    $nivel = $u['nivel'];
    $db    = \App\DB::get();
    $tema  = getTema();

    $alertas_tre  = (int)$db->query("SELECT COUNT(*) FROM treinamentos WHERE data_validade <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetchColumn();
    $sem_integ    = (int)$db->query("SELECT COUNT(*) FROM colaboradores WHERE status='ativo' AND id NOT IN (SELECT colaborador_id FROM treinamentos t JOIN tipos_treinamentos tt ON t.tipo_id=tt.id WHERE tt.nome='Integração' AND t.data_validade >= CURDATE())")->fetchColumn();
    $dentro_agora = (int)$db->query("SELECT COUNT(*) FROM registro_entrada WHERE data_saida IS NULL")->fetchColumn();
    ?>
    <div class="col-md-2 d-none d-md-block sidebar p-0" style="display:flex;flex-direction:column;">
        <!-- Logo -->
        <div class="p-3 text-center sidebar-header">
            <a href="index.php" class="text-decoration-none">
                <div class="fw-bold fs-5 brand-text">BAHIAFARMA</div>
                <div class="brand-sub">Controle de Acesso v1.0</div>
            </a>
        </div>
        <!-- Menu -->
        <nav class="nav flex-column py-2" style="flex:1;">
            <a class="nav-link <?= $ativa==='dashboard'?'active':'' ?>" href="index.php">
                <i class="bi bi-speedometer2 me-2"></i>Dashboard
                <?php if($dentro_agora > 0): ?><span class="badge bg-primary ms-1"><?= $dentro_agora ?></span><?php endif; ?>
            </a>
            <a class="nav-link <?= $ativa==='colaboradores'?'active':'' ?>" href="colaboradores.php">
                <i class="bi bi-people me-2"></i>Colaboradores
            </a>
            <a class="nav-link <?= $ativa==='empresas'?'active':'' ?>" href="empresas.php">
                <i class="bi bi-building me-2"></i>Empresas
            </a>
            <a class="nav-link <?= $ativa==='treinamentos'?'active':'' ?>" href="treinamentos.php">
                <i class="bi bi-journal-check me-2"></i>Treinamentos
                <?php if($alertas_tre > 0): ?><span class="badge bg-warning text-dark ms-1"><?= $alertas_tre ?></span><?php endif; ?>
            </a>
            <?php if(\App\Auth::can(['admin','moderador','seguranca'])): ?>
            <a class="nav-link <?= $ativa==='tipos_treinamentos'?'active':'' ?>" href="tipos_treinamentos.php" style="padding-left:2.5rem;font-size:.82rem;">
                <i class="bi bi-tags me-2"></i>Tipos de Treinamento
            </a>
            <?php endif; ?>
            <a class="nav-link <?= $ativa==='autorizacoes'?'active':'' ?>" href="autorizacoes.php">
                <i class="bi bi-shield-check me-2"></i>Autorizações
            </a>
            <a class="nav-link <?= $ativa==='portaria'?'active':'' ?>" href="portaria.php">
                <i class="bi bi-door-open me-2"></i>Portaria
                <?php if($dentro_agora > 0): ?><span class="badge bg-primary ms-1 pulsando"><?= $dentro_agora ?></span><?php endif; ?>
            </a>
            <a class="nav-link <?= $ativa==='relatorios'?'active':'' ?>" href="relatorios.php">
                <i class="bi bi-bar-chart-line me-2"></i>Relatórios
            </a>
            <?php if(\App\Auth::isMod()): ?>
            <hr class="sidebar-divider">
            <a class="nav-link <?= $ativa==='usuarios'?'active':'' ?>" href="usuarios.php">
                <i class="bi bi-person-gear me-2"></i>Usuários
            </a>
            <?php endif; ?>
            <?php if(\App\Auth::isAdmin()): ?>
            <a class="nav-link <?= $ativa==='logs'?'active':'' ?>" href="logs.php">
                <i class="bi bi-list-ul me-2"></i>Logs
            </a>
            <?php endif; ?>
            <hr class="sidebar-divider">
            <a class="nav-link <?= $ativa==='perfil'?'active':'' ?>" href="perfil.php">
                <i class="bi bi-key me-2"></i>Alterar Senha
            </a>
            <a class="nav-link nav-link-danger" href="logout.php">
                <i class="bi bi-box-arrow-right me-2"></i>Sair
            </a>
        </nav>
        <!-- Rodapé da sidebar: user info + tema -->
        <div class="sidebar-footer px-3 py-2">
            <div style="font-size:.72rem;" class="text-sidebar-muted mb-2">
                <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($u['nome']) ?><br>
                <span class="badge bg-secondary mt-1"><?= htmlspecialchars(ucfirst($nivel)) ?></span>
            </div>
            <!-- Seletor de tema -->
            <div class="d-flex gap-1">
                <button onclick="setTema('clean')" title="Tema Claro"
                    class="btn btn-xs tema-btn <?= $tema==='clean'?'active':'' ?>" id="btn-clean">
                    <i class="bi bi-sun"></i> Claro
                </button>
                <button onclick="setTema('dark')" title="Tema Escuro"
                    class="btn btn-xs tema-btn <?= $tema==='dark'?'active':'' ?>" id="btn-dark">
                    <i class="bi bi-moon-stars"></i> Escuro
                </button>
            </div>
        </div>
    </div>
    <?php
}

function topAlerts(): void {
    $u     = \App\Auth::user();
    $nivel = $u['nivel'];
    $db    = \App\DB::get();

    $vencidos  = (int)$db->query("SELECT COUNT(*) FROM treinamentos WHERE data_validade < CURDATE()")->fetchColumn();
    $vencendo  = (int)$db->query("SELECT COUNT(*) FROM treinamentos WHERE data_validade >= CURDATE() AND data_validade <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetchColumn();
    $sem_integ = (int)$db->query("SELECT COUNT(*) FROM colaboradores WHERE status='ativo' AND id NOT IN (SELECT colaborador_id FROM treinamentos t JOIN tipos_treinamentos tt ON t.tipo_id=tt.id WHERE tt.nome='Integração' AND t.data_validade >= CURDATE())")->fetchColumn();
    $total_sino = $vencidos + $vencendo;
    $alerta_integ = ($nivel === 'seguranca' && $sem_integ > 0);
    ?>
    <div class="d-flex justify-content-end mb-3 gap-2 align-items-center">
        <?php if($alerta_integ): ?>
        <a href="colaboradores.php?sem_integracao=1" class="btn btn-sm btn-warning text-dark fw-semibold">
            <i class="bi bi-person-exclamation me-1"></i>
            <?= $sem_integ ?> colaborador<?= $sem_integ > 1 ? 'es' : '' ?> sem Integração
        </a>
        <?php endif; ?>
        <?php if($total_sino > 0): ?>
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary position-relative" data-bs-toggle="dropdown">
                <i class="bi bi-bell-fill" style="<?= $vencidos > 0 ? 'color:#dc3545' : 'color:#ffc107' ?>"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill <?= $vencidos > 0 ? 'bg-danger' : 'bg-warning text-dark' ?>" style="font-size:.6rem;">
                    <?= $total_sino ?>
                </span>
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow" style="min-width:280px;border-radius:12px;">
                <div class="px-3 py-2 border-bottom"><span class="fw-semibold small">Alertas de Treinamento</span></div>
                <?php if($vencidos > 0): ?>
                <a href="treinamentos.php" class="dropdown-item py-2"><span class="badge bg-danger me-2"><?= $vencidos ?></span>Treinamento<?= $vencidos>1?'s':'' ?> vencido<?= $vencidos>1?'s':'' ?></a>
                <?php endif; ?>
                <?php if($vencendo > 0): ?>
                <a href="treinamentos.php" class="dropdown-item py-2"><span class="badge bg-warning text-dark me-2"><?= $vencendo ?></span>Vencendo em 30 dias</a>
                <?php endif; ?>
                <?php if($sem_integ > 0): ?>
                <a href="colaboradores.php?sem_integracao=1" class="dropdown-item py-2"><span class="badge bg-secondary me-2"><?= $sem_integ ?></span>Sem Integração válida</a>
                <?php endif; ?>
                <div class="px-3 py-2 border-top text-center">
                    <a href="relatorios.php?tipo=treinamentos_vencendo" class="small text-primary">Ver relatório completo</a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php
}

// Helper de paginação
function paginacao(int $total, int $pagina, int $por_pag, string $url_base): void {
    $total_pag = (int)ceil($total / $por_pag);
    if ($total_pag <= 1) return;
    $inicio = max(1, $pagina - 2);
    $fim    = min($total_pag, $pagina + 2);
    echo '<nav class="mt-3"><ul class="pagination pagination-sm justify-content-center mb-0">';
    if ($pagina > 1)
        echo '<li class="page-item"><a class="page-link" href="' . $url_base . '&p=' . ($pagina-1) . '"><i class="bi bi-chevron-left"></i></a></li>';
    if ($inicio > 1) {
        echo '<li class="page-item"><a class="page-link" href="' . $url_base . '&p=1">1</a></li>';
        if ($inicio > 2) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
    }
    for ($i = $inicio; $i <= $fim; $i++)
        echo '<li class="page-item ' . ($i==$pagina?'active':'') . '"><a class="page-link" href="' . $url_base . '&p=' . $i . '">' . $i . '</a></li>';
    if ($fim < $total_pag) {
        if ($fim < $total_pag - 1) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
        echo '<li class="page-item"><a class="page-link" href="' . $url_base . '&p=' . $total_pag . '">' . $total_pag . '</a></li>';
    }
    if ($pagina < $total_pag)
        echo '<li class="page-item"><a class="page-link" href="' . $url_base . '&p=' . ($pagina+1) . '"><i class="bi bi-chevron-right"></i></a></li>';
    echo '</ul></nav>';
}

function pageHead(string $titulo): void {
    $tema = getTema();
    ?>
<!DOCTYPE html>
<html lang="pt-br" data-tema="<?= $tema ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="shortcut icon" href="../favicon.ico" type="image/x-icon">
<title><?= htmlspecialchars($titulo) ?> - Bahiafarma</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<style>
/* ==============================
   VARIÁVEIS DE TEMA
============================== */
:root {
    --primary:       #0056b3;
    --primary-light: #e8f0fe;
    --bg-body:       #f4f6fb;
    --bg-sidebar:    #ffffff;
    --bg-card:       #ffffff;
    --bg-table-head: #f8f9fa;
    --border-color:  #e3e6ea;
    --text-main:     #212529;
    --text-muted:    #6c757d;
    --text-sidebar:  #444444;
    --shadow-card:   0 2px 10px rgba(0,0,0,.06);
    --shadow-modal:  0 10px 40px rgba(0,0,0,.15);
    --nav-hover-bg:  #e8f0fe;
    --nav-hover-txt: #0056b3;
    --input-bg:      #ffffff;
    --input-border:  #dee2e6;
    --input-text:    #212529;
    --footer-color:  #999999;
    --divider:       #e3e6ea;
    --dropdown-hover:#e8f0fe;
}

[data-tema="dark"] {
    --primary:       #4d9fff;
    --primary-light: #1a2a3d;
    --bg-body:       #0f1117;
    --bg-sidebar:    #161b22;
    --bg-card:       #1c2128;
    --bg-table-head: #21262d;
    --border-color:  #30363d;
    --text-main:     #e6edf3;
    --text-muted:    #8b949e;
    --text-sidebar:  #c9d1d9;
    --shadow-card:   0 2px 10px rgba(0,0,0,.4);
    --shadow-modal:  0 10px 40px rgba(0,0,0,.6);
    --nav-hover-bg:  #1a2a3d;
    --nav-hover-txt: #4d9fff;
    --input-bg:      #21262d;
    --input-border:  #30363d;
    --input-text:    #e6edf3;
    --footer-color:  #484f58;
    --divider:       #30363d;
    --dropdown-hover:#1a2a3d;
}

/* ==============================
   BASE
============================== */
* { transition: background-color .2s, color .2s, border-color .2s; }
body { background: var(--bg-body); font-family: 'Segoe UI', sans-serif; color: var(--text-main); }

/* ==============================
   SIDEBAR
============================== */
.sidebar {
    min-height: 100vh;
    background: var(--bg-sidebar);
    border-right: 1px solid var(--border-color);
    display: flex !important;
    flex-direction: column;
}
.sidebar-header { border-bottom: 1px solid var(--border-color); }
.brand-text { color: var(--primary); }
.brand-sub  { font-size: .68rem; color: var(--text-muted); }
.sidebar-footer { border-top: 1px solid var(--border-color); }
.sidebar-divider { margin: 4px 12px; border-color: var(--border-color); }
.text-sidebar-muted { color: var(--text-muted); }

.nav-link { color: var(--text-sidebar); padding: 9px 18px; border-radius: 8px; margin: 2px 8px; font-size: .9rem; }
.nav-link:hover, .nav-link.active { background: var(--nav-hover-bg); color: var(--nav-hover-txt); }
.nav-link.active { font-weight: 600; }
.nav-link-danger { color: #dc3545 !important; }
.nav-link-danger:hover { background: #fff0f0; color: #b02a37 !important; }
[data-tema="dark"] .nav-link-danger:hover { background: #2d1a1a; }

/* ==============================
   TEMA BUTTONS
============================== */
.btn-xs { padding: 3px 8px; font-size: .72rem; border-radius: 6px; border: 1px solid var(--border-color); background: transparent; color: var(--text-muted); cursor: pointer; }
.btn-xs:hover, .btn-xs.active { background: var(--primary); color: #fff; border-color: var(--primary); }

/* ==============================
   CARDS
============================== */
.card {
    background: var(--bg-card);
    border: 1px solid var(--border-color) !important;
    border-radius: 14px !important;
    box-shadow: var(--shadow-card);
}
.card-stat { border-left: 4px solid var(--primary) !important; }

/* ==============================
   TABELAS
============================== */
.table { color: var(--text-main); }
.table thead th { background: var(--bg-table-head); font-size: .83rem; font-weight: 600; color: var(--text-muted); border-color: var(--border-color); }
.table-hover tbody tr:hover > td { background: var(--nav-hover-bg); }
.table > :not(caption) > * > * { border-color: var(--border-color); }

/* ==============================
   FORMULÁRIOS
============================== */
.form-control, .form-select {
    border-radius: 8px;
    background: var(--input-bg);
    border-color: var(--input-border);
    color: var(--input-text);
}
.form-control:focus, .form-select:focus {
    background: var(--input-bg);
    color: var(--input-text);
    border-color: var(--primary);
    box-shadow: 0 0 0 .2rem rgba(77,159,255,.15);
}
.form-control::placeholder { color: var(--text-muted); }
.form-label { color: var(--text-main); }
.input-group .btn { border-radius: 0 8px 8px 0 !important; }
.input-group .form-control:not(:last-child) { border-radius: 8px 0 0 8px !important; }

/* ==============================
   BOTÕES
============================== */
.btn { border-radius: 8px; }
.btn-primary { background: var(--primary); border-color: var(--primary); }
.btn-outline-secondary { border-color: var(--border-color); color: var(--text-muted); }
.btn-outline-secondary:hover { background: var(--nav-hover-bg); color: var(--nav-hover-txt); border-color: var(--primary); }

/* ==============================
   MODAL
============================== */
.modal-content {
    border-radius: 14px;
    border: 1px solid var(--border-color) !important;
    box-shadow: var(--shadow-modal);
    background: var(--bg-card);
    color: var(--text-main);
}
.modal-header, .modal-footer { border-color: var(--border-color); }
.btn-close { filter: var(--btn-close-filter, none); }
[data-tema="dark"] .btn-close { filter: invert(1); }

/* ==============================
   ALERTAS E DROPDOWN
============================== */
.alert { border-radius: 10px; }
.dropdown-menu {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    color: var(--text-main);
}
.dropdown-item { color: var(--text-main); }
.dropdown-item:hover { background: var(--dropdown-hover); color: var(--nav-hover-txt); }
.dropdown-divider, .border-bottom, .border-top { border-color: var(--border-color) !important; }

/* ==============================
   PAGINAÇÃO
============================== */
.pagination .page-link {
    background: var(--bg-card);
    border-color: var(--border-color);
    color: var(--primary);
    border-radius: 6px !important;
    margin: 0 2px;
}
.pagination .page-item.active .page-link { background: var(--primary); border-color: var(--primary); color: #fff; }
.pagination .page-item.disabled .page-link { color: var(--text-muted); background: var(--bg-card); }

/* ==============================
   MISC
============================== */
footer { font-size: .78rem; color: var(--footer-color); }
.pulsando { animation: pulse 2s infinite; }
@keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.5} }
hr { border-color: var(--border-color); }
small, .text-muted { color: var(--text-muted) !important; }
h4, h5, h6, .fw-bold, .fw-semibold { color: var(--text-main); }

/* Dark: badges e fundo de info */
[data-tema="dark"] .bg-light, [data-tema="dark"] .table-light { background: var(--bg-table-head) !important; }
[data-tema="dark"] .card-header.bg-white { background: var(--bg-card) !important; }
[data-tema="dark"] .list-group-item { background: var(--bg-card); border-color: var(--border-color); color: var(--text-main); }
[data-tema="dark"] .alert-info { background: #1a2a3d; border-color: #2d4a6d; color: #90caf9; }
[data-tema="dark"] .alert-warning { background: #2d2400; border-color: #5c4800; color: #ffd54f; }
[data-tema="dark"] .alert-success { background: #1a2d1a; border-color: #2d5a2d; color: #a5d6a7; }
[data-tema="dark"] .alert-danger  { background: #2d1a1a; border-color: #5a2d2d; color: #ef9a9a; }
</style>
<?php }

function pageScripts(): void { ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ==============================
// TEMA
// ==============================
function setTema(tema) {
    document.cookie = 'bf_tema=' + tema + ';path=/;max-age=31536000';
    document.documentElement.setAttribute('data-tema', tema);
    document.querySelectorAll('.tema-btn').forEach(b => b.classList.remove('active'));
    const btn = document.getElementById('btn-' + tema);
    if (btn) btn.classList.add('active');
}

// ==============================
// MÁSCARAS
// ==============================
function mascaraCPF(v) {
    v = v.replace(/\D/g,'').substring(0,11);
    v = v.replace(/(\d{3})(\d)/,'$1.$2');
    v = v.replace(/(\d{3})(\d)/,'$1.$2');
    v = v.replace(/(\d{3})(\d{1,2})$/,'$1-$2');
    return v;
}
function mascaraCNPJ(v) {
    v = v.replace(/\D/g,'').substring(0,14);
    v = v.replace(/(\d{2})(\d)/,'$1.$2');
    v = v.replace(/(\d{3})(\d)/,'$1.$2');
    v = v.replace(/(\d{3})(\d)/,'$1/$2');
    v = v.replace(/(\d{4})(\d{1,2})$/,'$1-$2');
    return v;
}

document.addEventListener('DOMContentLoaded', function() {
    // Máscaras
    document.querySelectorAll('input[data-mask="cpf"]').forEach(function(el) {
        el.addEventListener('input', function() { this.value = mascaraCPF(this.value); });
        el.setAttribute('maxlength','14');
        el.setAttribute('placeholder','000.000.000-00');
    });
    document.querySelectorAll('input[data-mask="cnpj"]').forEach(function(el) {
        el.addEventListener('input', function() { this.value = mascaraCNPJ(this.value); });
        el.setAttribute('maxlength','18');
        el.setAttribute('placeholder','00.000.000/0001-00');
    });

    // Toggle senha via data-toggle-senha
    document.querySelectorAll('[data-toggle-senha]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const inp = document.getElementById(this.dataset.toggleSenha);
            const ico = this.querySelector('i');
            if (!inp) return;
            const show = inp.type === 'password';
            inp.type = show ? 'text' : 'password';
            if (ico) ico.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });

    // Pré-preencher CPF/CNPJ com máscara ao abrir modal (edição)
    document.querySelectorAll('input[data-mask="cpf"]').forEach(function(el) {
        if (el.value) el.value = mascaraCPF(el.value);
    });
    document.querySelectorAll('input[data-mask="cnpj"]').forEach(function(el) {
        if (el.value) el.value = mascaraCNPJ(el.value);
    });
});
</script>
</body></html>
<?php }

function flash(string $tipo, string $msg): void {
    if (!$msg) return;
    $icon = $tipo === 'success' ? 'check-circle' : 'exclamation-circle';
    echo "<div class='alert alert-{$tipo} alert-dismissible fade show' role='alert'>
        <i class='bi bi-{$icon} me-2'></i>{$msg}
        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
    </div>";
}
