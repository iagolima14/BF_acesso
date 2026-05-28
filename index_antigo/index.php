<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/layout.php';
use App\Auth; use App\DB;
Auth::require();
$u  = Auth::user();
$db = DB::get();

$total_col     = (int)$db->query("SELECT COUNT(*) FROM colaboradores WHERE status='ativo'")->fetchColumn();
$total_aut     = (int)$db->query("SELECT COUNT(*) FROM autorizacoes WHERE status='autorizado' AND (data_expiracao IS NULL OR data_expiracao > NOW())")->fetchColumn();
$total_dentro  = (int)$db->query("SELECT COUNT(*) FROM registro_entrada WHERE data_saida IS NULL")->fetchColumn();
$total_alertas = (int)$db->query("SELECT COUNT(*) FROM treinamentos WHERE data_validade <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetchColumn();
$total_negadas = (int)$db->query("SELECT COUNT(*) FROM autorizacoes WHERE status='negado'")->fetchColumn();

$ultimas = $db->query("
    SELECT a.*, c.nome as col_nome, e.nome as emp_nome, u.nome as aut_nome
    FROM autorizacoes a
    JOIN colaboradores c ON a.colaborador_id=c.id
    JOIN empresas e ON c.empresa_id=e.id
    JOIN usuarios u ON a.autorizado_por=u.id
    WHERE a.status='autorizado'
    ORDER BY a.data_autorizacao DESC LIMIT 8
")->fetchAll();

$dentro = $db->query("
    SELECT re.*, c.nome as col_nome, c.cargo, e.nome as emp_nome
    FROM registro_entrada re
    JOIN colaboradores c ON re.colaborador_id=c.id
    JOIN empresas e ON re.empresa_id=e.id
    WHERE re.data_saida IS NULL
    ORDER BY re.data_entrada DESC
")->fetchAll();

// Últimas negadas (para o card)
$negadas = $db->query("
    SELECT a.*, c.nome as col_nome, e.nome as emp_nome
    FROM autorizacoes a
    JOIN colaboradores c ON a.colaborador_id=c.id
    JOIN empresas e ON c.empresa_id=e.id
    WHERE a.status='negado'
    ORDER BY a.data_autorizacao DESC LIMIT 5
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

    <!-- Linha 2: Dentro agora + Autorizações ativas -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header border-0 pt-3 pb-0" style="background:transparent;">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-building-fill-check text-primary me-2"></i>Dentro Agora
                        <span class="badge bg-primary ms-1 pulsando"><?= count($dentro) ?></span>
                    </h6>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($dentro)): ?>
                    <div class="text-center py-4 text-muted small">Nenhum colaborador nas dependências</div>
                    <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($dentro as $d): ?>
                        <div class="list-group-item border-0 py-2">
                            <div class="fw-semibold small"><?= htmlspecialchars($d['col_nome']) ?></div>
                            <div class="text-muted" style="font-size:.77rem;">
                                <?= htmlspecialchars($d['emp_nome']) ?>
                                · Entrou: <?= date('H:i', strtotime($d['data_entrada'])) ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card h-100">
                <div class="card-header border-0 pt-3 pb-0" style="background:transparent;">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-shield-check text-success me-2"></i>Autorizações Ativas
                    </h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size:.83rem;">
                            <thead><tr>
                                <th class="ps-3">Colaborador</th>
                                <th>Empresa</th>
                                <th>Expira</th>
                            </tr></thead>
                            <tbody>
                            <?php foreach ($ultimas as $a): ?>
                            <tr>
                                <td class="ps-3 fw-semibold"><?= htmlspecialchars($a['col_nome']) ?></td>
                                <td><?= htmlspecialchars($a['emp_nome']) ?></td>
                                <td><?= $a['data_expiracao'] ? date('d/m H:i', strtotime($a['data_expiracao'])) : '<span class="text-muted">Sem exp.</span>' ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($ultimas)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">Nenhuma autorização ativa</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php if ($total_aut > 8): ?>
                <div class="card-footer border-0 text-end py-2" style="background:transparent;">
                    <a href="autorizacoes.php" class="small text-primary">Ver todas (<?= $total_aut ?>) →</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Linha 3: Autorizações Negadas -->
    <div class="row g-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header border-0 pt-3 pb-0" style="background:transparent;">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-shield-x text-danger me-2"></i>Últimas Autorizações Negadas
                            <span class="badge bg-danger ms-1"><?= $total_negadas ?></span>
                        </h6>
                        <?php if ($total_negadas > 5): ?>
                        <a href="autorizacoes.php" class="small text-danger">Ver no módulo →</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($negadas)): ?>
                    <div class="text-center py-3 text-muted small">Nenhuma autorização negada registrada</div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size:.83rem;">
                            <thead><tr>
                                <th class="ps-3">Colaborador</th>
                                <th>Empresa</th>
                                <th>Data/Hora</th>
                            </tr></thead>
                            <tbody>
                            <?php foreach ($negadas as $n): ?>
                            <tr>
                                <td class="ps-3 fw-semibold"><?= htmlspecialchars($n['col_nome']) ?></td>
                                <td><?= htmlspecialchars($n['emp_nome']) ?></td>
                                <td class="text-muted"><?= date('d/m/Y H:i', strtotime($n['data_autorizacao'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <footer class="text-center mt-5 py-3">
        <p class="mb-0">Bahiafarma · Sistema de Controle de Acesso v1.0 · © COTIC 2026</p>
    </footer>
</div></div></div>
<?php pageScripts(); ?>
