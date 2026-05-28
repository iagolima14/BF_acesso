<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/layout.php';
use App\{Auth, DB};
Auth::requireLevel(['admin']);
$db = DB::get();

$pagina  = max(1, (int)($_GET['p']    ?? 1));
$por_pag = 20;
$offset  = ($pagina - 1) * $por_pag;
$busca   = trim($_GET['q']    ?? '');
$filtro  = trim($_GET['tipo'] ?? '');

// ── WHERE dinâmico ───────────────────────────────────────────
$where  = '1=1';
$params = [];

if ($busca) {
    $like    = "%$busca%";
    $where  .= ' AND (l.acao LIKE ? OR l.detalhes LIKE ? OR u.nome LIKE ?)';
    $params  = array_merge($params, [$like, $like, $like]);
}
if ($filtro) {
    $where  .= ' AND l.acao LIKE ?';
    $params[] = "%$filtro%";
}

$sql_base = "FROM logs l LEFT JOIN usuarios u ON l.usuario_id=u.id WHERE $where";

$st_cnt = $db->prepare("SELECT COUNT(*) $sql_base");
$st_cnt->execute($params);
$total = (int)$st_cnt->fetchColumn();

$st = $db->prepare("SELECT l.*, u.nome as usr_nome $sql_base ORDER BY l.criado_em DESC LIMIT $por_pag OFFSET $offset");
$st->execute($params);
$logs = $st->fetchAll();

// ── Tipos de ação para filtro rápido ────────────────────────
$tipos_acao = $db->query("SELECT DISTINCT acao FROM logs ORDER BY acao")->fetchAll(\PDO::FETCH_COLUMN);

// ── Caches para humanizar IDs ────────────────────────────────
$cache_col  = [];
$cache_tipo = [];
$cache_aut  = [];

foreach ($db->query("SELECT id, nome FROM colaboradores")->fetchAll() as $r)
    $cache_col[(int)$r['id']] = $r['nome'];

foreach ($db->query("SELECT id, nome FROM tipos_treinamentos")->fetchAll() as $r)
    $cache_tipo[(int)$r['id']] = $r['nome'];

foreach ($db->query("SELECT a.id, c.nome FROM autorizacoes a JOIN colaboradores c ON a.colaborador_id=c.id")->fetchAll() as $r)
    $cache_aut[(int)$r['id']] = $r['nome'];

/**
 * Substitui IDs por nomes nos detalhes do log para leitura humana.
 * Não altera os dados gravados — só a exibição.
 */
function humanizarDetalhes(string $texto, array $cCol, array $cTipo, array $cAut): string {

    // "Colaborador ID 7" → nome (várias grafias possíveis)
    $texto = preg_replace_callback(
        '/colaborador ID[:\s]+(\d+)/i',
        function($m) use ($cCol) {
            $id   = (int)$m[1];
            $nome = $cCol[$id] ?? null;
            return $nome
                ? '<strong>' . htmlspecialchars($nome) . '</strong> <span class="text-muted">(ID ' . $id . ')</span>'
                : $m[0];
        },
        $texto
    );

    // "tipo ID 1" → nome do tipo de treinamento
    $texto = preg_replace_callback(
        '/tipo ID[:\s]+(\d+)/i',
        function($m) use ($cTipo) {
            $id   = (int)$m[1];
            $nome = $cTipo[$id] ?? null;
            return $nome
                ? 'treinamento <strong>' . htmlspecialchars($nome) . '</strong> <span class="text-muted">(ID ' . $id . ')</span>'
                : $m[0];
        },
        $texto
    );

    // "ID 12 → concluido" (status autorização) → nome via cache_aut
    $texto = preg_replace_callback(
        '/^ID (\d+) → (.+)$/i',
        function($m) use ($cAut) {
            $id   = (int)$m[1];
            $rest = $m[2];
            $nome = $cAut[$id] ?? null;
            return $nome
                ? 'Autorização de <strong>' . htmlspecialchars($nome) . '</strong> <span class="text-muted">(ID ' . $id . ')</span> → ' . htmlspecialchars($rest)
                : $m[0];
        },
        $texto
    );

    // "Editou treinamento ID 5"
    $texto = preg_replace_callback(
        '/Editou treinamento ID (\d+)/i',
        function($m) { return 'Editou treinamento <span class="text-muted">(ID ' . $m[1] . ')</span>'; },
        $texto
    );

    // "Excluiu treinamento ID 5"
    $texto = preg_replace_callback(
        '/Excluiu treinamento ID (\d+)/i',
        function($m) { return 'Excluiu treinamento <span class="text-muted">(ID ' . $m[1] . ')</span>'; },
        $texto
    );

    // "Editou ID 3: Nome Completo" — realça o nome
    $texto = preg_replace(
        '/Editou ID (\d+): (.+)/i',
        'Editou <strong>$2</strong> <span class="text-muted">(ID $1)</span>',
        $texto
    );

    // "Editou ID 3 (email@exemplo.com)"
    $texto = preg_replace(
        '/Editou ID (\d+) \((.+?)\)/i',
        'Editou <strong>$2</strong> <span class="text-muted">(ID $1)</span>',
        $texto
    );

    return $texto;
}

$url_pag = '?q=' . urlencode($busca) . '&tipo=' . urlencode($filtro);
pageHead('Logs de Acesso');
?>
<body>
<div class="container-fluid"><div class="row">
<?php sidebar('logs'); ?>
<div class="col-md-10 p-4">
    <?php topAlerts(); ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0">
            Logs de Acesso
            <span class="text-muted fw-normal fs-6">(<?= $total ?> registros)</span>
        </h4>
        <?php if ($filtro || $busca): ?>
        <a href="logs.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-x me-1"></i>Limpar filtros
        </a>
        <?php endif; ?>
    </div>

    <!-- Filtros -->
    <div class="card mb-3"><div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="q" class="form-control form-control-sm"
                       placeholder="Buscar por ação, detalhes ou usuário..."
                       value="<?= htmlspecialchars($busca) ?>">
            </div>
            <div class="col-md-3">
                <select name="tipo" class="form-select form-select-sm">
                    <option value="">Todos os tipos</option>
                    <?php foreach ($tipos_acao as $t): ?>
                    <option value="<?= htmlspecialchars($t) ?>" <?= $filtro === $t ? 'selected' : '' ?>>
                        <?= htmlspecialchars($t) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary btn-sm">
                    <i class="bi bi-search me-1"></i>Filtrar
                </button>
            </div>
            <div class="col-auto ms-auto">
                <span class="text-muted small">
                    Página <?= $pagina ?> de <?= max(1, (int)ceil($total / $por_pag)) ?>
                    · <?= $por_pag ?> por página
                </span>
            </div>
        </form>
    </div></div>

    <!-- Chips de filtro rápido por tipo -->
    <?php if (!empty($tipos_acao)): ?>
    <div class="mb-3 d-flex flex-wrap gap-1">
        <a href="logs.php?q=<?= urlencode($busca) ?>"
           class="badge text-decoration-none <?= !$filtro ? 'bg-primary' : 'bg-secondary' ?>">
            Todos
        </a>
        <?php foreach ($tipos_acao as $t): ?>
        <a href="logs.php?q=<?= urlencode($busca) ?>&tipo=<?= urlencode($t) ?>"
           class="badge text-decoration-none <?= $filtro === $t ? 'bg-primary' : 'bg-secondary' ?>"
           style="cursor:pointer;">
            <?= htmlspecialchars($t) ?>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="card"><div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:.82rem;">
                <thead><tr>
                    <th class="ps-4">Data/Hora</th>
                    <th>Usuário</th>
                    <th>Ação</th>
                    <th>Detalhes</th>
                    <th class="pe-4">IP</th>
                </tr></thead>
                <tbody>
                <?php foreach ($logs as $l):
                    $badge_cor = match(true) {
                        str_contains($l['acao'], 'Login')    => 'bg-primary',
                        str_contains($l['acao'], 'Entrada')  => 'bg-success',
                        str_contains($l['acao'], 'Saída')    => 'bg-warning text-dark',
                        str_contains($l['acao'], 'Negada') ||
                        str_contains($l['acao'], 'Negado')   => 'bg-danger',
                        str_contains($l['acao'], 'Cadastro') => 'bg-info text-dark',
                        str_contains($l['acao'], 'Edição')   => 'bg-secondary',
                        str_contains($l['acao'], 'Exclusão') => 'bg-dark',
                        default                              => 'bg-secondary',
                    };
                    $detalhes_humanizados = humanizarDetalhes(
                        $l['detalhes'] ?? '',
                        $cache_col,
                        $cache_tipo,
                        $cache_aut
                    );
                ?>
                <tr>
                    <td class="ps-4 text-muted"><?= date('d/m/Y H:i:s', strtotime($l['criado_em'])) ?></td>
                    <td class="fw-semibold"><?= htmlspecialchars($l['usr_nome'] ?? 'Sistema') ?></td>
                    <td>
                        <span class="badge <?= $badge_cor ?>" style="font-size:.72rem;">
                            <?= htmlspecialchars($l['acao']) ?>
                        </span>
                    </td>
                    <td><?= $detalhes_humanizados ?></td>
                    <td class="pe-4 text-muted"><?= htmlspecialchars($l['ip_address'] ?? '') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($logs)): ?>
                <tr><td colspan="5" class="text-center py-4 text-muted">Nenhum log encontrado.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div></div>

    <?php paginacao($total, $pagina, $por_pag, $url_pag); ?>

    <footer class="text-center mt-4 py-3">
        <p class="mb-0">Bahiafarma · v4.0 · © Iago Lima 2026</p>
    </footer>
</div></div></div>
<?php pageScripts(); ?>
