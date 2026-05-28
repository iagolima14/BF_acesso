<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/layout.php';
use App\{Auth, DB, Csrf, Log};
Auth::requireLevel(['vigilancia','admin','moderador','seguranca','administrativo']);
$db  = DB::get();
$u   = Auth::user();
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    $act = $_POST['act'] ?? '';

    if ($act === 'entrada') {
        $aut_id = (int)$_POST['autorizacao_id'];
        $col_id = (int)$_POST['colaborador_id'];
        $obs    = trim($_POST['obs'] ?? '');
        $uid    = $u['id'];

        $chk = $db->prepare("SELECT id FROM registro_entrada WHERE autorizacao_id=? AND colaborador_id=? AND data_saida IS NULL");
        $chk->execute([$aut_id, $col_id]);
        if ($chk->fetch()) {
            $err = 'Colaborador já está registrado como presente. Registre a saída primeiro.';
        } else {
            $emp = $db->prepare("SELECT c.empresa_id FROM autorizacoes a JOIN colaboradores c ON a.colaborador_id=c.id WHERE a.id=?");
            $emp->execute([$aut_id]);
            $emp_id = $emp->fetchColumn();
            $db->prepare("INSERT INTO registro_entrada (autorizacao_id,colaborador_id,empresa_id,registrado_por,observacao_entrada,hora_entrada) VALUES (?,?,?,?,?,TIME(NOW()))")
               ->execute([$aut_id,$col_id,$emp_id,$uid,$obs]);
            Log::add('Entrada Registrada (Portaria)', "Colaborador ID $col_id");
            $msg = 'Entrada registrada com sucesso!';
        }
    }

    if ($act === 'saida') {
        $reg_id = (int)$_POST['registro_id'];
        $col_id = (int)$_POST['colaborador_id'];
        $obs    = trim($_POST['obs'] ?? '');
        $uid    = $u['id'];
        $db->prepare("UPDATE registro_entrada SET data_saida=NOW(), hora_saida=TIME(NOW()), registrado_saida_por=?, observacao_saida=? WHERE id=? AND data_saida IS NULL")
           ->execute([$uid,$obs,$reg_id]);
        Log::add('Saída Registrada (Portaria)', "Colaborador ID $col_id");
        $msg = 'Saída registrada com sucesso!';
    }
}

// Autorizações ativas com status de presença
$autorizacoes = $db->query("
    SELECT a.*, c.nome as col_nome, c.cpf, c.cargo, e.nome as emp_nome, u.nome as aut_nome,
           re.id as reg_id, re.data_entrada
    FROM autorizacoes a
    JOIN colaboradores c ON a.colaborador_id=c.id
    JOIN empresas e ON c.empresa_id=e.id
    JOIN usuarios u ON a.autorizado_por=u.id
    LEFT JOIN registro_entrada re ON re.autorizacao_id=a.id AND re.data_saida IS NULL
    WHERE a.status='autorizado' AND (a.data_expiracao IS NULL OR a.data_expiracao > NOW())
    ORDER BY a.data_autorizacao DESC
")->fetchAll();

// Quem está dentro agora
$dentro = $db->query("
    SELECT re.*, c.nome as col_nome, c.cpf, c.cargo, e.nome as emp_nome
    FROM registro_entrada re
    JOIN colaboradores c ON re.colaborador_id=c.id
    JOIN empresas e ON re.empresa_id=e.id
    WHERE re.data_saida IS NULL
    ORDER BY re.data_entrada DESC
")->fetchAll();

// Histórico de hoje por autorizacao_id
$historico_hoje = [];
$hist_rows = $db->query("
    SELECT re.*, c.nome as col_nome
    FROM registro_entrada re
    JOIN colaboradores c ON re.colaborador_id=c.id
    WHERE DATE(re.data_entrada) = CURDATE()
    ORDER BY re.data_entrada ASC
")->fetchAll();
foreach ($hist_rows as $h) {
    $historico_hoje[$h['autorizacao_id']][] = $h;
}

$csrf = Csrf::field();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="shortcut icon" href="../favicon.ico" type="image/x-icon">
<title>Portaria - Bahiafarma</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<style>
body{background:#f0f2f5;font-family:'Segoe UI',sans-serif;}
.navbar-brand{font-weight:700;color:#0056b3!important;}
.card-aut{border-left:5px solid #198754;transition:transform .15s;}
.card-aut:hover{transform:scale(1.01);}
.card-dentro{border-left:5px solid #0d6efd;background:#f0f7ff;transition:transform .15s;}
.card-dentro:hover{transform:scale(1.01);}
.card{border:none;border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,.07);}
.pulsando{animation:pulse 2s infinite;}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.4}}
.hist-linha{display:flex;justify-content:space-between;font-size:.75rem;padding:2px 0;border-bottom:1px dashed #e0e0e0;}
.hist-linha:last-child{border:none;}
.hist-bloco{border-top:1px solid #dee2e6;margin-top:8px;padding-top:6px;}
.nav-tabs .nav-link{color:#555;}
.nav-tabs .nav-link.active{color:#0056b3;font-weight:600;}
footer{font-size:.78rem;color:#aaa;}
</style>
</head>
<body>
<nav class="navbar bg-white shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php">BAHIAFARMA — PORTARIA</a>
        <div class="d-flex align-items-center gap-3">
            <span class="badge bg-primary p-2" id="status-badge"><i class="bi bi-wifi me-1"></i>Ao vivo</span>
            <span class="text-muted small"><i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($u['nome']) ?></span>
            <a href="index.php" class="btn btn-sm btn-outline-secondary">Dashboard</a>
            <a href="logout.php" class="btn btn-sm btn-outline-danger">Sair</a>
        </div>
    </div>
</nav>

<div class="container">
    <?php if($msg): echo "<div class='alert alert-success alert-dismissible fade show'><i class='bi bi-check-circle me-2'></i>".htmlspecialchars($msg)."<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>"; endif; ?>
    <?php if($err): echo "<div class='alert alert-danger alert-dismissible fade show'><i class='bi bi-exclamation-circle me-2'></i>".htmlspecialchars($err)."<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>"; endif; ?>

    <!-- Abas -->
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <button class="nav-link active" id="tab-aut-btn" onclick="trocarAba('autorizacoes')">
                <i class="bi bi-shield-check me-1"></i>Autorizações Ativas
                <span class="badge bg-secondary ms-1" id="cnt-aut"><?= count($autorizacoes) ?></span>
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="tab-den-btn" onclick="trocarAba('dentro')">
                <i class="bi bi-building-fill-check me-1"></i>Dentro Agora
                <span class="badge bg-primary pulsando ms-1" id="cnt-den"><?= count($dentro) ?></span>
            </button>
        </li>
    </ul>

    <!-- Aba Autorizações -->
    <div id="aba-autorizacoes" class="row g-3">
    <?php if(empty($autorizacoes)): ?>
        <div class="col-12 text-center py-5 text-muted"><h5>Nenhuma autorização ativa no momento.</h5></div>
    <?php else: foreach($autorizacoes as $a):
        $esta_dentro = !empty($a['reg_id']);
        $hist        = $historico_hoje[$a['id']] ?? [];
    ?>
        <div class="col-md-6 col-lg-4">
            <div class="card <?= $esta_dentro?'card-dentro':'card-aut' ?> h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <div class="fw-bold text-primary"><?= htmlspecialchars($a['col_nome']) ?></div>
                            <div class="text-muted" style="font-size:.75rem;"><?= htmlspecialchars($a['cpf']) ?></div>
                        </div>
                        <?php if($esta_dentro): ?>
                        <span class="badge bg-primary pulsando"><i class="bi bi-building-fill-check me-1"></i>DENTRO</span>
                        <?php else: ?>
                        <span class="badge bg-success">AUTORIZADO</span>
                        <?php endif; ?>
                    </div>
                    <p class="mb-1 small"><strong>Empresa:</strong> <?= htmlspecialchars($a['emp_nome']) ?></p>
                    <p class="mb-1 small"><strong>Cargo:</strong> <?= htmlspecialchars($a['cargo'] ?? '—') ?></p>
                    <?php if($a['veiculo_placa']): ?>
                    <div class="alert alert-info py-1 px-2 mb-1 small"><i class="bi bi-car-front me-1"></i><?= htmlspecialchars($a['veiculo_modelo'].' ('.$a['veiculo_placa'].')') ?></div>
                    <?php endif; ?>
                    <p class="mb-0 small text-muted"><strong>Autorizado por:</strong> <?= htmlspecialchars($a['aut_nome']) ?></p>
                    <p class="mb-0 small text-muted"><strong>Expira:</strong> <?= $a['data_expiracao'] ? date('d/m/Y H:i',strtotime($a['data_expiracao'])) : 'Sem expiração' ?></p>

                    <!-- Histórico do dia -->
                    <?php if(!empty($hist)): ?>
                    <div class="hist-bloco">
                        <div style="font-size:.72rem;font-weight:600;color:#888;margin-bottom:3px;"><i class="bi bi-calendar-check me-1"></i>Registros de hoje:</div>
                        <?php foreach($hist as $h): ?>
                        <div class="hist-linha">
                            <span><i class="bi bi-box-arrow-in-right text-success me-1"></i><?= date('H:i',strtotime($h['data_entrada'])) ?></span>
                            <span><?php if($h['data_saida']): ?><i class="bi bi-box-arrow-right text-warning me-1"></i><?= date('H:i',strtotime($h['data_saida'])) ?><?php else: ?><span class="badge bg-primary pulsando" style="font-size:.6rem;">DENTRO</span><?php endif; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div style="font-size:.72rem;color:#aaa;margin-top:6px;">Nenhum registro hoje.</div>
                    <?php endif; ?>

                    <hr class="my-2">
                    <?php if($esta_dentro): ?>
                    <button class="btn btn-warning btn-sm w-100"
                        data-bs-toggle="modal" data-bs-target="#modalSaida"
                        data-reg="<?= $a['reg_id'] ?>"
                        data-col="<?= $a['colaborador_id'] ?>"
                        data-nome="<?= htmlspecialchars($a['col_nome']) ?>"
                        data-entrada="<?= htmlspecialchars($a['data_entrada']) ?>">
                        <i class="bi bi-box-arrow-right me-1"></i>Registrar Saída
                    </button>
                    <?php else: ?>
                    <button class="btn btn-success btn-sm w-100"
                        data-bs-toggle="modal" data-bs-target="#modalEntrada"
                        data-aut="<?= $a['id'] ?>"
                        data-col="<?= $a['colaborador_id'] ?>"
                        data-nome="<?= htmlspecialchars($a['col_nome']) ?>">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Registrar Entrada
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; endif; ?>
    </div>

    <!-- Aba Dentro Agora -->
    <div id="aba-dentro" class="row g-3" style="display:none;">
    <?php if(empty($dentro)): ?>
        <div class="col-12 text-center py-5 text-muted"><h5><i class="bi bi-building me-2"></i>Nenhum colaborador dentro no momento.</h5></div>
    <?php else: foreach($dentro as $d): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card card-dentro h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="fw-bold text-primary"><?= htmlspecialchars($d['col_nome']) ?></div>
                        <span class="badge bg-primary pulsando"><i class="bi bi-building-fill-check me-1"></i>DENTRO</span>
                    </div>
                    <p class="mb-1 small"><strong>Empresa:</strong> <?= htmlspecialchars($d['emp_nome']) ?></p>
                    <p class="mb-1 small"><strong>Cargo:</strong> <?= htmlspecialchars($d['cargo'] ?? '—') ?></p>
                    <p class="mb-1 small text-muted"><strong>Entrou:</strong> <?= date('H:i',strtotime($d['data_entrada'])) ?></p>
                    <hr class="my-2">
                    <button class="btn btn-warning btn-sm w-100"
                        data-bs-toggle="modal" data-bs-target="#modalSaida"
                        data-reg="<?= $d['id'] ?>"
                        data-col="<?= $d['colaborador_id'] ?>"
                        data-nome="<?= htmlspecialchars($d['col_nome']) ?>"
                        data-entrada="<?= $d['data_entrada'] ?>">
                        <i class="bi bi-box-arrow-right me-1"></i>Registrar Saída
                    </button>
                </div>
            </div>
        </div>
    <?php endforeach; endif; ?>
    </div>

    <footer class="text-center mt-5 py-3"><p>Bahiafarma · Sistema de Controle de Acesso v1.0 · <strong>© Iago Lima 2026</strong></p></footer>
</div>

<!-- Modal Entrada -->
<div class="modal fade" id="modalEntrada" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
    <form method="POST">
        <?= $csrf ?><input type="hidden" name="act" value="entrada">
        <input type="hidden" name="autorizacao_id" id="ent-aut">
        <input type="hidden" name="colaborador_id" id="ent-col">
        <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-box-arrow-in-right text-success me-2"></i>Registrar Entrada</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <p><strong>Colaborador:</strong> <span id="ent-nome" class="text-primary fw-bold"></span></p>
            <div class="mb-2"><label class="form-label">Observações (opcional)</label>
                <textarea name="obs" class="form-control" rows="2" placeholder="Equipamentos, acompanhante..."></textarea></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i>Confirmar Entrada</button>
        </div>
    </form></div></div>
</div>

<!-- Modal Saída -->
<div class="modal fade" id="modalSaida" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
    <form method="POST">
        <?= $csrf ?><input type="hidden" name="act" value="saida">
        <input type="hidden" name="registro_id"    id="sai-reg">
        <input type="hidden" name="colaborador_id" id="sai-col">
        <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-box-arrow-right text-warning me-2"></i>Registrar Saída</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <p><strong>Colaborador:</strong> <span id="sai-nome" class="text-primary fw-bold"></span></p>
            <p><strong>Entrou às:</strong> <span id="sai-entrada" class="text-muted"></span></p>
            <div class="alert alert-warning py-2"><i class="bi bi-exclamation-triangle me-1"></i>Confirma a saída deste colaborador?</div>
            <div class="mb-2"><label class="form-label">Observações (opcional)</label>
                <textarea name="obs" class="form-control" rows="2"></textarea></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-warning"><i class="bi bi-box-arrow-right me-1"></i>Confirmar Saída</button>
        </div>
    </form></div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function trocarAba(aba){
    document.getElementById('aba-autorizacoes').style.display = aba==='autorizacoes' ? '' : 'none';
    document.getElementById('aba-dentro').style.display       = aba==='dentro'        ? '' : 'none';
    document.getElementById('tab-aut-btn').classList.toggle('active', aba==='autorizacoes');
    document.getElementById('tab-den-btn').classList.toggle('active', aba==='dentro');
}
document.getElementById('modalEntrada').addEventListener('show.bs.modal', function(e){
    const b = e.relatedTarget;
    document.getElementById('ent-aut').value = b.dataset.aut;
    document.getElementById('ent-col').value = b.dataset.col;
    document.getElementById('ent-nome').textContent = b.dataset.nome;
});
document.getElementById('modalSaida').addEventListener('show.bs.modal', function(e){
    const b = e.relatedTarget;
    document.getElementById('sai-reg').value = b.dataset.reg;
    document.getElementById('sai-col').value = b.dataset.col;
    document.getElementById('sai-nome').textContent = b.dataset.nome;
    document.getElementById('sai-entrada').textContent = b.dataset.entrada ? new Date(b.dataset.entrada).toLocaleTimeString('pt-BR',{hour:'2-digit',minute:'2-digit'}) : '—';
});
// Auto-reload a cada 30s
setTimeout(()=>location.reload(), 30000);
</script>
</body></html>
