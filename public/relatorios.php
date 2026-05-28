<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/layout.php';
use App\{Auth, DB};
Auth::require();
$db = DB::get();

$tipo       = $_GET['tipo']       ?? 'acessos_dia';
$data_ini   = $_GET['data_ini']   ?? date('Y-m-01');
$data_fim   = $_GET['data_fim']   ?? date('Y-m-d');
$empresa_id = (int)($_GET['empresa_id'] ?? 0);

$empresas = $db->query("SELECT * FROM empresas ORDER BY nome")->fetchAll();
$dados    = [];
$colunas  = [];
$titulo   = '';

$emp_filter       = $empresa_id ? " AND c.empresa_id = $empresa_id" : '';
$emp_filter_bare  = $empresa_id ? " AND empresa_id = $empresa_id"   : '';

switch ($tipo) {

    case 'acessos_dia':
        $titulo  = 'Acessos por Dia';
        $colunas = ['Data','Total Autorizações','Colaboradores Únicos'];
        $stmt = $db->prepare("
            SELECT DATE(a.data_autorizacao) as data,
                   COUNT(*) as total,
                   COUNT(DISTINCT a.colaborador_id) as unicos
            FROM autorizacoes a
            JOIN colaboradores c ON a.colaborador_id = c.id
            WHERE DATE(a.data_autorizacao) BETWEEN ? AND ? $emp_filter
            GROUP BY DATE(a.data_autorizacao)
            ORDER BY data DESC");
        $stmt->execute([$data_ini, $data_fim]);
        foreach ($stmt->fetchAll() as $r) {
            $dados[] = [date('d/m/Y',strtotime($r['data'])), $r['total'], $r['unicos']];
        }
        break;

    case 'acessos_hora':
        $titulo  = 'Acessos por Hora';
        $colunas = ['Hora','Total Autorizações','Colaboradores'];
        $stmt = $db->prepare("
            SELECT HOUR(a.data_autorizacao) as hora,
                   COUNT(*) as total,
                   COUNT(DISTINCT a.colaborador_id) as unicos
            FROM autorizacoes a
            JOIN colaboradores c ON a.colaborador_id = c.id
            WHERE DATE(a.data_autorizacao) BETWEEN ? AND ? $emp_filter
            GROUP BY hora ORDER BY hora ASC");
        $stmt->execute([$data_ini, $data_fim]);
        foreach ($stmt->fetchAll() as $r) {
            $dados[] = [str_pad($r['hora'],2,'0',STR_PAD_LEFT).':00', $r['total'], $r['unicos']];
        }
        break;

    case 'entradas_saidas':
        $titulo  = 'Entradas e Saídas Registradas';
        $colunas = ['Colaborador','Empresa','Entrada','Saída','Duração'];
        $stmt = $db->prepare("
            SELECT c.nome as col_nome, e.nome as emp_nome,
                   re.data_entrada, re.data_saida
            FROM registro_entrada re
            JOIN colaboradores c ON re.colaborador_id = c.id
            JOIN empresas e ON re.empresa_id = e.id
            WHERE DATE(re.data_entrada) BETWEEN ? AND ? $emp_filter
            ORDER BY re.data_entrada DESC");
        $stmt->execute([$data_ini, $data_fim]);
        foreach ($stmt->fetchAll() as $r) {
            $duracao = '—';
            if ($r['data_saida']) {
                $mins = round((strtotime($r['data_saida']) - strtotime($r['data_entrada'])) / 60);
                $duracao = $mins >= 60 ? floor($mins/60).'h '.($mins%60).'min' : $mins.'min';
            }
            $dados[] = [
                $r['col_nome'], $r['emp_nome'],
                date('d/m/Y H:i', strtotime($r['data_entrada'])),
                $r['data_saida'] ? date('d/m/Y H:i', strtotime($r['data_saida'])) : '<span class="badge bg-primary pulsando">Dentro</span>',
                $duracao
            ];
        }
        break;

    case 'colaboradores':
        $titulo  = 'Colaboradores';
        $colunas = ['Nome','CPF','Empresa','Total Autorizações','Ativas'];
        $stmt = $db->prepare("
            SELECT c.nome, c.cpf, e.nome as emp_nome,
                   COUNT(a.id) as total,
                   SUM(CASE WHEN a.status='autorizado' AND (a.data_expiracao IS NULL OR a.data_expiracao > NOW()) THEN 1 ELSE 0 END) as ativas
            FROM colaboradores c
            LEFT JOIN empresas e ON c.empresa_id = e.id
            LEFT JOIN autorizacoes a ON c.id = a.colaborador_id
            WHERE 1=1 $emp_filter_bare
            GROUP BY c.id ORDER BY c.nome");
        $stmt->execute();
        foreach ($stmt->fetchAll() as $r) {
            $dados[] = [$r['nome'], $r['cpf'], $r['emp_nome'] ?? '—', $r['total'], $r['ativas']];
        }
        break;

    case 'empresas':
        $titulo  = 'Empresas';
        $colunas = ['Empresa','CNPJ','Colaboradores','Total Autorizações'];
        $stmt = $db->query("
            SELECT e.nome, e.cnpj,
                   COUNT(DISTINCT c.id) as cols,
                   COUNT(DISTINCT a.id) as auts
            FROM empresas e
            LEFT JOIN colaboradores c ON e.id = c.empresa_id
            LEFT JOIN autorizacoes a ON c.id = a.colaborador_id
            GROUP BY e.id ORDER BY e.nome");
        foreach ($stmt->fetchAll() as $r) {
            $dados[] = [$r['nome'], $r['cnpj'] ?? '—', $r['cols'], $r['auts']];
        }
        break;

    case 'treinamentos_vencendo':
        $titulo  = 'Treinamentos Vencidos ou Vencendo (30 dias)';
        $colunas = ['Colaborador','Empresa','Treinamento','Validade','Status'];
        $stmt = $db->prepare("
            SELECT c.nome as col_nome, e.nome as emp_nome, tt.nome as tipo_nome, t.data_validade
            FROM treinamentos t
            JOIN colaboradores c ON t.colaborador_id = c.id
            JOIN empresas e ON c.empresa_id = e.id
            LEFT JOIN tipos_treinamentos tt ON t.tipo_id = tt.id
            WHERE t.data_validade <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) $emp_filter
            ORDER BY t.data_validade ASC");
        $stmt->execute();
        foreach ($stmt->fetchAll() as $r) {
            $vencido  = $r['data_validade'] < date('Y-m-d');
            $badge    = $vencido ? '<span class="badge bg-danger">Vencido</span>' : '<span class="badge bg-warning text-dark">Vencendo</span>';
            $dados[]  = [$r['col_nome'], $r['emp_nome'], $r['tipo_nome'] ?? '—', date('d/m/Y',strtotime($r['data_validade'])), $badge];
        }
        break;

    case 'sem_integracao':
        $titulo  = 'Colaboradores sem Integração Válida';
        $colunas = ['Colaborador','CPF','Empresa','Cargo'];
        $stmt = $db->query("
            SELECT c.nome, c.cpf, e.nome as emp_nome, c.cargo
            FROM colaboradores c
            LEFT JOIN empresas e ON c.empresa_id = e.id
            WHERE c.status = 'ativo'
            AND c.id NOT IN (
                SELECT t.colaborador_id FROM treinamentos t
                JOIN tipos_treinamentos tt ON t.tipo_id = tt.id
                WHERE tt.nome = 'Integração' AND t.data_validade >= CURDATE()
            ) ORDER BY c.nome");
        foreach ($stmt->fetchAll() as $r) {
            $dados[] = [$r['nome'], $r['cpf'], $r['emp_nome'] ?? '—', $r['cargo'] ?? '—'];
        }
        break;
}

$tipos_rel = [
    'acessos_dia'          => 'Acessos por Dia',
    'acessos_hora'         => 'Acessos por Hora',
    'entradas_saidas'      => 'Entradas e Saídas',
    'colaboradores'        => 'Colaboradores',
    'empresas'             => 'Empresas',
    'treinamentos_vencendo'=> 'Treinamentos Vencendo',
    'sem_integracao'       => 'Sem Integração',
];
pageHead('Relatórios');
?>
<body><div class="container-fluid"><div class="row">
<?php sidebar('relatorios'); ?>
<div class="col-md-10 p-4">
    <?php topAlerts(); ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0">Relatórios</h4>
        <button class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Imprimir</button>
    </div>

    <!-- Filtros -->
    <div class="card mb-4"><div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Tipo de Relatório</label>
                <select name="tipo" class="form-select" onchange="this.form.submit()">
                    <?php foreach($tipos_rel as $k=>$v): ?>
                    <option value="<?=$k?>" <?=$tipo===$k?'selected':''?>><?=$v?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Data Início</label>
                <input type="date" name="data_ini" class="form-control" value="<?=htmlspecialchars($data_ini)?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Data Fim</label>
                <input type="date" name="data_fim" class="form-control" value="<?=htmlspecialchars($data_fim)?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Empresa</label>
                <select name="empresa_id" class="form-select">
                    <option value="">Todas</option>
                    <?php foreach($empresas as $e): ?>
                    <option value="<?=$e['id']?>" <?=$empresa_id==$e['id']?'selected':''?>><?=htmlspecialchars($e['nome'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i>Filtrar</button>
            </div>
        </form>
    </div></div>

    <!-- Resultado -->
    <div class="card"><div class="card-header bg-white">
        <h6 class="mb-0 fw-bold"><?=htmlspecialchars($titulo)?> <span class="text-muted fw-normal">(<?=count($dados)?> registros)</span></h6>
    </div><div class="card-body p-0">
        <?php if(empty($dados)): ?>
        <div class="alert alert-info m-3">Nenhum dado encontrado para os filtros selecionados.</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:.84rem;">
                <thead><tr>
                    <?php foreach($colunas as $c): ?><th class="ps-3"><?=htmlspecialchars($c)?></th><?php endforeach; ?>
                </tr></thead>
                <tbody>
                <?php foreach($dados as $linha): ?>
                <tr><?php foreach($linha as $cel): ?><td class="ps-3"><?=$cel?></td><?php endforeach; ?></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div></div>

    <footer class="text-center mt-5 py-3">
        <p class="mb-0">Bahiafarma · v1.0 · © COTIC 2026</p>
    </footer>
</div></div></div>
<?php pageScripts(); ?>
