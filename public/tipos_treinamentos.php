<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/layout.php';
use App\{Auth, DB, Csrf, Log};
Auth::requireLevel(['admin','moderador','seguranca']);
$db  = DB::get();
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    $act  = $_POST['act']  ?? '';
    $nome = trim($_POST['nome'] ?? '');

    if ($act === 'criar') {
        if (!$nome) {
            $err = 'Nome obrigatório.';
        } else {
            try {
                $db->prepare('INSERT INTO tipos_treinamentos (nome) VALUES (?)')->execute([$nome]);
                Log::add('Cadastro Tipo Treinamento', "Criou: $nome");
                $msg = "Tipo <strong>" . htmlspecialchars($nome) . "</strong> criado!";
            } catch (\Exception $e) {
                $err = "Já existe um tipo com esse nome.";
            }
        }
    }

    if ($act === 'editar') {
        $id = (int)$_POST['id'];
        if (!$nome) {
            $err = 'Nome obrigatório.';
        } else {
            try {
                $db->prepare('UPDATE tipos_treinamentos SET nome=? WHERE id=?')->execute([$nome, $id]);
                Log::add('Edição Tipo Treinamento', "ID $id → $nome");
                $msg = 'Tipo atualizado!';
            } catch (\Exception $e) {
                $err = "Já existe um tipo com esse nome.";
            }
        }
    }

    if ($act === 'excluir') {
        $id = (int)$_POST['id'];
        // Verificar se há treinamentos vinculados
        $uso = $db->prepare('SELECT COUNT(*) FROM treinamentos WHERE tipo_id=?');
        $uso->execute([$id]);
        if ((int)$uso->fetchColumn() > 0) {
            $err = 'Não é possível excluir: há treinamentos vinculados a este tipo.';
        } else {
            $db->prepare('DELETE FROM tipos_treinamentos WHERE id=?')->execute([$id]);
            Log::add('Exclusão Tipo Treinamento', "ID $id");
            $msg = 'Tipo removido.';
        }
    }
}

$tipos = $db->query('SELECT tt.*, COUNT(t.id) as total_uso FROM tipos_treinamentos tt LEFT JOIN treinamentos t ON tt.id=t.tipo_id GROUP BY tt.id ORDER BY tt.nome')->fetchAll();
$csrf  = Csrf::field();

pageHead('Tipos de Treinamento');
?>
<body>
<div class="container-fluid"><div class="row">
<?php sidebar('tipos_treinamentos'); ?>
<div class="col-md-10 p-4">
    <?php topAlerts(); ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0">Tipos de Treinamento</h4>
            <div class="text-muted small">
                <a href="treinamentos.php" class="text-muted"><i class="bi bi-arrow-left me-1"></i>Voltar para Treinamentos</a>
            </div>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTipo">
            <i class="bi bi-plus-lg me-1"></i>Novo Tipo
        </button>
    </div>
    <?php flash('success', $msg); flash('danger', $err); ?>

    <div class="card" style="max-width:620px;">
        <div class="card-body p-0">
            <table class="table table-hover align-middle mb-0">
                <thead><tr>
                    <th class="ps-4">Nome do Tipo</th>
                    <th class="text-center">Treinamentos Vinculados</th>
                    <th class="text-end pe-4">Ações</th>
                </tr></thead>
                <tbody>
                <?php foreach ($tipos as $t):
                    $dados_json = htmlspecialchars(json_encode(['id'=>$t['id'],'nome'=>$t['nome']]), ENT_QUOTES, 'UTF-8');
                ?>
                <tr>
                    <td class="ps-4 fw-semibold">
                        <?= htmlspecialchars($t['nome']) ?>
                        <?php if ($t['nome'] === 'Integração'): ?>
                        <span class="badge bg-warning text-dark ms-1" title="Obrigatório para autorização de entrada">Obrigatório</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-secondary"><?= $t['total_uso'] ?></span>
                    </td>
                    <td class="text-end pe-4">
                        <button class="btn btn-sm btn-outline-primary me-1"
                                data-tipo="<?= $dados_json ?>"
                                onclick="abrirEditar(this)">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <?php if ($t['total_uso'] == 0): ?>
                        <form class="d-inline" method="POST"
                              onsubmit="return confirm('Excluir o tipo &quot;<?= htmlspecialchars($t['nome'], ENT_QUOTES) ?>&quot;?')">
                            <?= $csrf ?>
                            <input type="hidden" name="act" value="excluir">
                            <input type="hidden" name="id"  value="<?= $t['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php else: ?>
                        <button class="btn btn-sm btn-outline-danger" disabled title="Possui treinamentos vinculados">
                            <i class="bi bi-trash"></i>
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($tipos)): ?>
                <tr><td colspan="3" class="text-center py-4 text-muted">Nenhum tipo cadastrado.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="alert alert-info mt-3" style="max-width:620px;font-size:.85rem;">
        <i class="bi bi-info-circle me-2"></i>
        O tipo <strong>Integração</strong> é obrigatório para que um colaborador possa receber autorização de entrada.
        Tipos com treinamentos vinculados não podem ser excluídos.
    </div>

    <footer class="text-center mt-5 py-3">
        <p class="mb-0">Bahiafarma · v1.0 · © COTIC 2026</p>
    </footer>
</div></div></div>

<!-- Modal criar/editar -->
<div class="modal fade" id="modalTipo" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
    <form method="POST">
        <?= $csrf ?>
        <input type="hidden" name="act" id="tp-act" value="criar">
        <input type="hidden" name="id"  id="tp-id">
        <div class="modal-header">
            <h5 class="modal-title" id="tp-titulo">Novo Tipo de Treinamento</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="mb-3">
                <label class="form-label">Nome do Tipo</label>
                <input type="text" name="nome" id="tp-nome" class="form-control" required
                       placeholder="Ex: NR-10, NR-35, Integração...">
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">Salvar</button>
        </div>
    </form>
    </div></div>
</div>

<script>
function abrirEditar(btn) {
    const t = JSON.parse(btn.dataset.tipo);
    document.getElementById('tp-titulo').textContent = 'Editar Tipo de Treinamento';
    document.getElementById('tp-act').value  = 'editar';
    document.getElementById('tp-id').value   = t.id;
    document.getElementById('tp-nome').value = t.nome;
    new bootstrap.Modal(document.getElementById('modalTipo')).show();
}

document.getElementById('modalTipo').addEventListener('hidden.bs.modal', function() {
    document.getElementById('tp-titulo').textContent = 'Novo Tipo de Treinamento';
    document.getElementById('tp-act').value  = 'criar';
    document.getElementById('tp-id').value   = '';
    document.getElementById('tp-nome').value = '';
});
</script>
<?php pageScripts(); ?>
