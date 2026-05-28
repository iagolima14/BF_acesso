<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/layout.php';
use App\Auth; use App\DB;
Auth::require();
$u  = Auth::user();
$db = DB::get();

// ── Contadores dos cards de topo ─────────────────────────────
$total_col     = (int)$db->query("SELECT COUNT(*) FROM colaboradores WHERE status='ativo'")->fetchColumn();
$total_aut     = (int)$db->query("SELECT COUNT(*) FROM autorizacoes WHERE status='autorizado' AND (data_expiracao IS NULL OR data_expiracao > NOW())")->fetchColumn();
$total_dentro  = (int)$db->query("SELECT COUNT(*) FROM registro_entrada WHERE data_saida IS NULL")->fetchColumn();
$total_alertas = (int)$db->query("SELECT COUNT(*) FROM treinamentos WHERE data_validade <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetchColumn();
$total_negadas = (int)$db->query("SELECT COUNT(*) FROM autorizacoes WHERE status='negado'")->fetchColumn();

// ── Dados das três listas (busca todos, paginação no JS) ─────
// Dentro agora — sem limite, JS pagina
$dentro = $db->query("
    SELECT re.*, c.nome as col_nome, c.cargo, e.nome as emp_nome
    FROM registro_entrada re
    JOIN colaboradores c ON re.colaborador_id = c.id
    JOIN empresas e      ON re.empresa_id     = e.id
    WHERE re.data_saida IS NULL
    ORDER BY re.data_entrada DESC
")->fetchAll();

// Autorizações ativas — sem limite, JS pagina
$ultimas = $db->query("
    SELECT a.*, c.nome as col_nome, e.nome as emp_nome
    FROM autorizacoes a
    JOIN colaboradores c ON a.colaborador_id = c.id
    JOIN empresas e      ON c.empresa_id     = e.id
    JOIN usuarios u      ON a.autorizado_por = u.id
    WHERE a.status = 'autorizado'
    ORDER BY a.data_autorizacao DESC
")->fetchAll();

// Negadas — sem limite, JS pagina
$negadas = $db->query("
    SELECT a.*, c.nome as col_nome, e.nome as emp_nome
    FROM autorizacoes a
    JOIN colaboradores c ON a.colaborador_id = c.id
    JOIN empresas e      ON c.empresa_id     = e.id
    WHERE a.status = 'negado'
    ORDER BY a.data_autorizacao DESC
")->fetchAll();

pageHead('Dashboard');
?>
<body>
<div class="container-fluid">
<div class="row">
<?php sidebar('dashboard'); ?>
<div class="col-md-10 p-4">
    <?php topAlerts(); ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0">Dashboard</h4>
            <div class="text-muted small">Bem-vindo, <?= htmlspecialchars($u['nome']) ?></div>
        </div>
        <div class="text-muted small"><?= date('d/m/Y H:i') ?></div>
    </div>

    <!-- Cards de estatísticas -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-2">
            <div class="card card-stat p-3">
                <div class="text-muted small mb-1"><i class="bi bi-people me-1"></i>Colaboradores</div>
                <div class="fs-2 fw-bold text-primary"><?= $total_col ?></div>
                <div class="text-muted" style="font-size:.72rem;">ativos</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card card-stat p-3" style="border-left-color:#198754;">
                <div class="text-muted small mb-1"><i class="bi bi-shield-check me-1"></i>Autorizações</div>
                <div class="fs-2 fw-bold text-success"><?= $total_aut ?></div>
                <div class="text-muted" style="font-size:.72rem;">ativas agora</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card card-stat p-3" style="border-left-color:#0d6efd;">
                <div class="text-muted small mb-1"><i class="bi bi-building-fill-check me-1"></i>Dentro Agora</div>
                <div class="fs-2 fw-bold pulsando" style="color:#0d6efd;"><?= $total_dentro ?></div>
                <div class="text-muted" style="font-size:.72rem;">nas dependências</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card card-stat p-3" style="border-left-color:#dc3545;">
                <div class="text-muted small mb-1"><i class="bi bi-shield-x me-1"></i>Negadas</div>
                <div class="fs-2 fw-bold text-danger"><?= $total_negadas ?></div>
                <div class="text-muted" style="font-size:.72rem;">total registrado</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card card-stat p-3" style="border-left-color:#ffc107;">
                <div class="text-muted small mb-1"><i class="bi bi-exclamation-triangle me-1"></i>Alertas</div>
                <div class="fs-2 fw-bold text-warning"><?= $total_alertas ?></div>
                <div class="text-muted" style="font-size:.72rem;">treinamentos</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <a href="portaria.php" class="text-decoration-none">
                <div class="card card-stat p-3" style="border-left-color:#6c757d;cursor:pointer;">
                    <div class="text-muted small mb-1"><i class="bi bi-door-open me-1"></i>Portaria</div>
                    <div class="fs-2 fw-bold text-secondary"><i class="bi bi-arrow-right-circle" style="font-size:1.6rem;"></i></div>
                    <div class="text-muted" style="font-size:.72rem;">acessar agora</div>
                </div>
            </a>
        </div>
    </div>

    <!-- Linha 2: Dentro Agora + Autorizações Ativas -->
    <div class="row g-4 mb-4">

        <!-- DENTRO AGORA -->
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header border-0 pt-3 pb-2" style="background:transparent;">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-building-fill-check text-primary me-2"></i>Dentro Agora
                            <span class="badge bg-primary ms-1 pulsando" id="cnt-dentro"><?= count($dentro) ?></span>
                        </h6>
                        <span class="text-muted small" id="info-dentro"></span>
                    </div>
                </div>
                <div class="card-body p-0" id="lista-dentro">
                    <?php if (empty($dentro)): ?>
                    <div class="text-center py-4 text-muted small">Nenhum colaborador nas dependências</div>
                    <?php endif; ?>
                </div>
                <div class="card-footer border-0 py-2" style="background:transparent;" id="pag-dentro"></div>
            </div>
        </div>

        <!-- AUTORIZAÇÕES ATIVAS -->
        <div class="col-md-8">
            <div class="card h-100">
                <div class="card-header border-0 pt-3 pb-2" style="background:transparent;">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-shield-check text-success me-2"></i>Autorizações Ativas
                            <span class="badge bg-success ms-1" id="cnt-aut"><?= count($ultimas) ?></span>
                        </h6>
                        <span class="text-muted small" id="info-aut"></span>
                    </div>
                </div>
                <div class="card-body p-0" id="lista-aut"></div>
                <div class="card-footer border-0 py-2" style="background:transparent;" id="pag-aut"></div>
            </div>
        </div>
    </div>

    <!-- Linha 3: Negadas -->
    <div class="row g-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header border-0 pt-3 pb-2" style="background:transparent;">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-shield-x text-danger me-2"></i>Últimas Autorizações Negadas
                            <span class="badge bg-danger ms-1"><?= $total_negadas ?></span>
                        </h6>
                        <span class="text-muted small" id="info-neg"></span>
                    </div>
                </div>
                <div class="card-body p-0" id="lista-neg"></div>
                <div class="card-footer border-0 py-2" style="background:transparent;" id="pag-neg"></div>
            </div>
        </div>
    </div>

    <footer class="text-center mt-5 py-3">
        <p class="mb-0">Bahiafarma · Sistema de Controle de Acesso v4.0 · © Iago Lima 2026</p>
    </footer>
</div></div></div>

<!-- Dados PHP → JSON para o JS paginar sem recarregar -->
<script>
const POR_PAG = 10;

// ── Dados vindos do PHP ───────────────────────────────────────
const dadosDentro = <?= json_encode(array_map(fn($d) => [
    'nome'    => $d['col_nome'],
    'empresa' => $d['emp_nome'],
    'cargo'   => $d['cargo'] ?? '',
    'hora'    => date('H:i', strtotime($d['data_entrada'])),
], $dentro), JSON_UNESCAPED_UNICODE) ?>;

const dadosAut = <?= json_encode(array_map(fn($a) => [
    'nome'    => $a['col_nome'],
    'empresa' => $a['emp_nome'],
    'expira'  => $a['data_expiracao'] ? date('d/m H:i', strtotime($a['data_expiracao'])) : null,
], $ultimas), JSON_UNESCAPED_UNICODE) ?>;

const dadosNeg = <?= json_encode(array_map(fn($n) => [
    'nome'    => $n['col_nome'],
    'empresa' => $n['emp_nome'],
    'data'    => date('d/m/Y H:i', strtotime($n['data_autorizacao'])),
], $negadas), JSON_UNESCAPED_UNICODE) ?>;

// ── Motor de paginação genérico ───────────────────────────────
function paginar(dados, pagina, containerId, pagId, infoId, renderFn) {
    const total    = dados.length;
    const totalPag = Math.ceil(total / POR_PAG);
    const inicio   = (pagina - 1) * POR_PAG;
    const fatia    = dados.slice(inicio, inicio + POR_PAG);

    // Conteúdo
    const cont = document.getElementById(containerId);
    if (total === 0) {
        cont.innerHTML = '<div class="text-center py-4 text-muted small">Nenhum registro.</div>';
    } else {
        cont.innerHTML = renderFn(fatia);
    }

    // Info "1–10 de 34"
    if (infoId && total > 0) {
        const fim = Math.min(inicio + POR_PAG, total);
        document.getElementById(infoId).textContent = `${inicio + 1}–${fim} de ${total}`;
    }

    // Paginação
    const pagEl = document.getElementById(pagId);
    if (totalPag <= 1) { pagEl.innerHTML = ''; return; }

    let html = '<div class="d-flex justify-content-center"><ul class="pagination pagination-sm mb-0">';
    // Anterior
    html += `<li class="page-item ${pagina===1?'disabled':''}">
        <a class="page-link" href="#" onclick="return ir('${containerId}',${pagina-1})">&lsaquo;</a></li>`;
    // Páginas
    for (let i = 1; i <= totalPag; i++) {
        if (totalPag > 7 && i > 2 && i < totalPag - 1 && Math.abs(i - pagina) > 1) {
            if (i === 3 || i === totalPag - 2) html += '<li class="page-item disabled"><span class="page-link">…</span></li>';
            continue;
        }
        html += `<li class="page-item ${i===pagina?'active':''}">
            <a class="page-link" href="#" onclick="return ir('${containerId}',${i})">${i}</a></li>`;
    }
    // Próximo
    html += `<li class="page-item ${pagina===totalPag?'disabled':''}">
        <a class="page-link" href="#" onclick="return ir('${containerId}',${pagina+1})">&rsaquo;</a></li>`;
    html += '</ul></div>';
    pagEl.innerHTML = html;
}

// Mapa containerId → configuração
const config = {
    'lista-dentro': {
        dados: dadosDentro,
        pagId: 'pag-dentro',
        infoId: 'info-dentro',
        render: function(fatia) {
            return '<div class="list-group list-group-flush">' +
                fatia.map(d =>
                    `<div class="list-group-item border-0 py-2">
                        <div class="fw-semibold small">${esc(d.nome)}</div>
                        <div class="text-muted" style="font-size:.77rem;">
                            ${esc(d.empresa)} · Entrou: ${d.hora}
                        </div>
                    </div>`
                ).join('') + '</div>';
        }
    },
    'lista-aut': {
        dados: dadosAut,
        pagId: 'pag-aut',
        infoId: 'info-aut',
        render: function(fatia) {
            return `<div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size:.83rem;">
                <thead><tr>
                    <th class="ps-3">Colaborador</th>
                    <th>Empresa</th>
                    <th>Expira</th>
                </tr></thead><tbody>` +
                fatia.map(a =>
                    `<tr>
                        <td class="ps-3 fw-semibold">${esc(a.nome)}</td>
                        <td>${esc(a.empresa)}</td>
                        <td>${a.expira ? a.expira : '<span class="text-muted">Sem exp.</span>'}</td>
                    </tr>`
                ).join('') +
                '</tbody></table></div>';
        }
    },
    'lista-neg': {
        dados: dadosNeg,
        pagId: 'pag-neg',
        infoId: 'info-neg',
        render: function(fatia) {
            if (fatia.length === 0)
                return '<div class="text-center py-3 text-muted small">Nenhuma autorização negada registrada</div>';
            return `<div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size:.83rem;">
                <thead><tr>
                    <th class="ps-3">Colaborador</th>
                    <th>Empresa</th>
                    <th>Data/Hora</th>
                </tr></thead><tbody>` +
                fatia.map(n =>
                    `<tr>
                        <td class="ps-3 fw-semibold">${esc(n.nome)}</td>
                        <td>${esc(n.empresa)}</td>
                        <td class="text-muted">${n.data}</td>
                    </tr>`
                ).join('') +
                '</tbody></table></div>';
        }
    }
};

// Páginas atuais por card
const paginas = { 'lista-dentro': 1, 'lista-aut': 1, 'lista-neg': 1 };

function ir(containerId, pag) {
    const c = config[containerId];
    const total = c.dados.length;
    const totalPag = Math.max(1, Math.ceil(total / POR_PAG));
    pag = Math.max(1, Math.min(pag, totalPag));
    paginas[containerId] = pag;
    paginar(c.dados, pag, containerId, c.pagId, c.infoId, c.render);
    return false; // previne scroll para o topo
}

function esc(s) {
    const d = document.createElement('div');
    d.textContent = s || '';
    return d.innerHTML;
}

// Inicializar os três cards na página 1
document.addEventListener('DOMContentLoaded', function() {
    ir('lista-dentro', 1);
    ir('lista-aut', 1);
    ir('lista-neg', 1);
});
</script>
<?php pageScripts(); ?>
