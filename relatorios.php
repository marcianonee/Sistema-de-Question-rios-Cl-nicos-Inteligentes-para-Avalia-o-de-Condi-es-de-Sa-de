<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');
exigirPerfis(['Administrador_Global', 'Super_Usuario', 'Coordenador', 'Monitor']);

$id_logado = (int)($_SESSION['id'] ?? 0);
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? '';
$aba_ativa = $_GET['aba'] ?? 'dossies';
if (!in_array($aba_ativa, ['dossies', 'produtividade'], true)) {
    $aba_ativa = 'dossies';
}

if (empty($_SESSION['csrf_relatorios'])) {
    $_SESSION['csrf_relatorios'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_relatorios'];

function e($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

function registrarAuditoriaRel(mysqli $conn, int $usuario_id, string $acao, string $detalhes): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $stmt = $conn->prepare("INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param('isss', $usuario_id, $acao, $detalhes, $ip);
        $stmt->execute();
        $stmt->close();
    }
}

function obterUsuarioRel(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare("SELECT id, nome, tipo, superior_id, foto, estado, cidade FROM usuarios WHERE id = ? AND deleted_at IS NULL LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $usuario = $res->fetch_assoc() ?: null;
    $stmt->close();
    return $usuario;
}

function obterIdsHierarquiaRel(mysqli $conn, int $usuario_id): array
{
    $ids = [$usuario_id];
    $fila = [$usuario_id];
    $visitados = [];

    $stmt = $conn->prepare("SELECT id FROM usuarios WHERE superior_id = ? AND deleted_at IS NULL");
    if (!$stmt) return $ids;

    while (!empty($fila)) {
        $atual = array_shift($fila);
        if (isset($visitados[$atual])) continue;
        $visitados[$atual] = true;

        $stmt->bind_param('i', $atual);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $encontrado = (int)$row['id'];
            if (!in_array($encontrado, $ids, true)) {
                $ids[] = $encontrado;
                $fila[] = $encontrado;
            }
        }
    }
    $stmt->close();
    return $ids;
}

function idsSql(array $ids): string
{
    $ids = array_values(array_unique(array_map('intval', $ids)));
    return empty($ids) ? '0' : implode(',', $ids);
}

function pacientePertenceAoEscopoRel(mysqli $conn, int $paciente_id, int $id_logado, string $tipo_logado): bool
{
    if ($tipo_logado === 'Administrador_Global') {
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE id = ? AND tipo = 'Paciente' AND deleted_at IS NULL LIMIT 1");
        if (!$stmt) return false;
        $stmt->bind_param('i', $paciente_id);
        $stmt->execute();
        $ok = $stmt->get_result()->num_rows === 1;
        $stmt->close();
        return $ok;
    }

    $ids = obterIdsHierarquiaRel($conn, $id_logado);
    $ids_list = idsSql($ids);
    $paciente_id = (int)$paciente_id;
    $sql = "SELECT id FROM usuarios WHERE id = $paciente_id AND tipo = 'Paciente' AND deleted_at IS NULL AND superior_id IN ($ids_list) LIMIT 1";
    $res = $conn->query($sql);
    return $res && $res->num_rows === 1;
}

function tiposPermitidosBusca(string $tipo_logado): array
{
    if ($tipo_logado === 'Administrador_Global') return ['Super_Usuario', 'Coordenador', 'Monitor', 'Paciente'];
    if ($tipo_logado === 'Super_Usuario') return ['Coordenador', 'Monitor', 'Paciente'];
    if ($tipo_logado === 'Coordenador') return ['Monitor', 'Paciente'];
    if ($tipo_logado === 'Monitor') return ['Paciente'];
    return [];
}

function carregarDestinatariosRel(mysqli $conn, int $id_logado, string $tipo_logado): array
{
    if ($tipo_logado === 'Administrador_Global') {
        $sql = "SELECT id, nome, tipo, estado FROM usuarios WHERE id <> $id_logado AND tipo IN ('Super_Usuario','Coordenador','Monitor') AND deleted_at IS NULL ORDER BY tipo, nome";
    } else {
        $ids = obterIdsHierarquiaRel($conn, $id_logado);
        $ids[] = (int)(obterUsuarioRel($conn, $id_logado)['superior_id'] ?? 0); // permite partilhar com superior direto, quando existir
        $ids = array_values(array_filter(array_unique(array_map('intval', $ids)), fn($v) => $v > 0 && $v !== $id_logado));
        $ids_list = idsSql($ids);
        $sql = "SELECT id, nome, tipo, estado FROM usuarios WHERE id IN ($ids_list) AND tipo IN ('Super_Usuario','Coordenador','Monitor') AND deleted_at IS NULL ORDER BY tipo, nome";
    }

    $dest = [];
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $dest[] = $row;
        }
    }
    return $dest;
}

$usuario_logado = obterUsuarioRel($conn, $id_logado);
$foto_atual = (!empty($usuario_logado['foto']) && file_exists($usuario_logado['foto'])) ? $usuario_logado['foto'] : 'img/default-avatar.png';
$funcao_exibicao = str_replace('_', ' ', $tipo_logado);

$stmt_badge = $conn->prepare("SELECT COUNT(*) AS total FROM relatorios_compartilhados WHERE destinatario_id = ? AND lido = 0");
$total_nao_lidos = 0;
if ($stmt_badge) {
    $stmt_badge->bind_param('i', $id_logado);
    $stmt_badge->execute();
    $total_nao_lidos = (int)($stmt_badge->get_result()->fetch_assoc()['total'] ?? 0);
    $stmt_badge->close();
}

$mensagem_compartilhar = '';
$tipo_mensagem = 'emerald';
$destinatarios = carregarDestinatariosRel($conn, $id_logado, $tipo_logado);
$ids_dest_permitidos = array_map('intval', array_column($destinatarios, 'id'));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_compartilhar'])) {
    $token_recebido = $_POST['csrf_token'] ?? '';
    if (!hash_equals($csrf_token, $token_recebido)) {
        $mensagem_compartilhar = 'Requisição inválida. Atualize a página e tente novamente.';
        $tipo_mensagem = 'rose';
    } else {
        $destinatarios_ids = $_POST['destinatarios'] ?? [];
        $paciente_id = !empty($_POST['paciente_id']) ? (int)$_POST['paciente_id'] : null;
        $tipo_rel = $paciente_id ? 'Individual' : 'Geral';

        if ($paciente_id !== null && !pacientePertenceAoEscopoRel($conn, $paciente_id, $id_logado, $tipo_logado)) {
            $mensagem_compartilhar = 'Você não tem permissão para compartilhar dados deste paciente.';
            $tipo_mensagem = 'rose';
        } elseif (empty($destinatarios_ids) || !is_array($destinatarios_ids)) {
            $mensagem_compartilhar = 'Selecione pelo menos um destinatário.';
            $tipo_mensagem = 'amber';
        } else {
            $stmt_share = $conn->prepare("INSERT INTO relatorios_compartilhados (remetente_id, destinatario_id, paciente_id, tipo_relatorio, data_envio, lido) VALUES (?, ?, ?, ?, NOW(), 0)");
            $stmt_notif = $conn->prepare("INSERT INTO notificacoes (destinatario_id, remetente_id, titulo, mensagem, lida) VALUES (?, ?, ?, ?, 0)");
            $envios = 0;

            foreach ($destinatarios_ids as $dest_id_raw) {
                $dest_id = (int)$dest_id_raw;
                if (!in_array($dest_id, $ids_dest_permitidos, true)) {
                    continue;
                }
                if ($stmt_share) {
                    $paciente_param = $paciente_id;
                    $stmt_share->bind_param('iiis', $id_logado, $dest_id, $paciente_param, $tipo_rel);
                    if ($stmt_share->execute()) {
                        $envios++;
                        if ($stmt_notif) {
                            $titulo_notif = 'Novo relatório compartilhado';
                            $msg_notif = $tipo_rel === 'Individual' ? 'Um dossiê individual foi compartilhado com você.' : 'Um relatório geral foi compartilhado com você.';
                            $stmt_notif->bind_param('iiss', $dest_id, $id_logado, $titulo_notif, $msg_notif);
                            $stmt_notif->execute();
                        }
                    }
                }
            }
            if ($stmt_share) $stmt_share->close();
            if ($stmt_notif) $stmt_notif->close();

            if ($envios > 0) {
                $mensagem_compartilhar = "Relatório compartilhado com $envios colaborador(es).";
                registrarAuditoriaRel($conn, $id_logado, 'Compartilhamento de relatório', "Compartilhou relatório $tipo_rel com $envios destinatário(s).");
            } else {
                $mensagem_compartilhar = 'Nenhum destinatário válido foi selecionado.';
                $tipo_mensagem = 'rose';
            }
        }
    }
}

$estados_validos = ['TODOS', 'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];
$filtro_estado = strtoupper($_GET['filtro_estado'] ?? 'TODOS');
if (!in_array($filtro_estado, $estados_validos, true)) $filtro_estado = 'TODOS';

$busca_tipo = $_GET['busca_tipo'] ?? '';
$busca_termo = trim($_GET['busca_termo'] ?? '');
$acao = $_GET['acao'] ?? 'visualizar';
$tipos_permitidos = tiposPermitidosBusca($tipo_logado);
if (!in_array($busca_tipo, $tipos_permitidos, true)) {
    $busca_tipo = '';
}

$resultados = [];
if ($busca_tipo !== '') {
    $tipo_cond = $busca_tipo === 'Coordenador' ? "p.tipo = 'Coordenador'" : "p.tipo = '" . $conn->real_escape_string($busca_tipo) . "'";
    $where = ["$tipo_cond", "p.deleted_at IS NULL"];

    if ($tipo_logado !== 'Administrador_Global') {
        $ids = obterIdsHierarquiaRel($conn, $id_logado);
        $ids = array_values(array_filter($ids, fn($v) => (int)$v !== $id_logado));
        $where[] = 'p.id IN (' . idsSql($ids) . ')';
    }

    if ($tipo_logado === 'Administrador_Global' && $filtro_estado !== 'TODOS') {
        $where[] = "p.estado = '" . $conn->real_escape_string($filtro_estado) . "'";
    }

    if ($busca_termo !== '') {
        if (ctype_digit($busca_termo)) {
            $where[] = 'p.id = ' . (int)$busca_termo;
        } else {
            $termo = '%' . $conn->real_escape_string($busca_termo) . '%';
            $where[] = "p.nome LIKE '$termo'";
        }
    }

    $sql_busca = "SELECT p.*, TIMESTAMPDIFF(YEAR, p.data_nascimento, CURDATE()) AS idade, m.nome AS nome_responsavel
                  FROM usuarios p
                  LEFT JOIN usuarios m ON p.superior_id = m.id
                  WHERE " . implode(' AND ', $where) . "
                  ORDER BY p.nome ASC
                  LIMIT 300";
    $res_busca = $conn->query($sql_busca);
    if ($res_busca) {
        while ($row = $res_busca->fetch_assoc()) {
            $resultados[] = $row;
        }
    }
}

if ($acao === 'csv' && $busca_tipo !== '' && count($resultados) > 0) {
    registrarAuditoriaRel($conn, $id_logado, 'Exportação CSV', 'Exportou relatório geral da categoria ' . $busca_tipo);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Relatorio_Geral_' . date('d-m-Y') . '.csv');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($output, ['ID', 'Tipo', 'Nome', 'Idade', 'Cidade', 'Estado', 'Doença', 'Responsável']);
    foreach ($resultados as $r) {
        fputcsv($output, [$r['id'], $r['tipo'], $r['nome'], $r['idade'] ?? 'N/I', $r['cidade'] ?? 'N/I', $r['estado'] ?? 'N/I', $r['doenca'] ?? '-', $r['nome_responsavel'] ?? 'Matriz/Global']);
    }
    fclose($output);
    exit();
}

$data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-t');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_inicio)) $data_inicio = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_fim)) $data_fim = date('Y-m-t');

$resultados_produtividade = [];
$total_concluidos = 0;
$total_agendados = 0;
$total_cancelados = 0;

if ($aba_ativa === 'produtividade') {
    $where_prod = ["a.data_compromisso BETWEEN '" . $conn->real_escape_string($data_inicio) . "' AND '" . $conn->real_escape_string($data_fim) . "'"];
    if ($tipo_logado !== 'Administrador_Global') {
        $ids = obterIdsHierarquiaRel($conn, $id_logado);
        $where_prod[] = '(a.profissional_id IN (' . idsSql($ids) . ') OR a.paciente_id IN (' . idsSql($ids) . '))';
    } elseif ($filtro_estado !== 'TODOS') {
        $where_prod[] = "p.estado = '" . $conn->real_escape_string($filtro_estado) . "'";
    }

    $sql_prod = "SELECT a.*, p.nome AS paciente_nome, p.estado AS paciente_estado, prof.nome AS profissional_nome
                 FROM agenda a
                 JOIN usuarios p ON a.paciente_id = p.id
                 JOIN usuarios prof ON a.profissional_id = prof.id
                 WHERE " . implode(' AND ', $where_prod) . "
                 ORDER BY a.data_compromisso DESC, a.horario_compromisso DESC
                 LIMIT 500";
    $res_prod = $conn->query($sql_prod);
    if ($res_prod) {
        while ($row = $res_prod->fetch_assoc()) {
            $resultados_produtividade[] = $row;
            if ($row['status'] === 'Concluido') $total_concluidos++;
            elseif ($row['status'] === 'Agendado') $total_agendados++;
            elseif ($row['status'] === 'Cancelado') $total_cancelados++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Centro de Relatórios</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
        }

        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .65);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            backdrop-filter: blur(4px);
        }

        .modal.active {
            display: flex;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 999px;
        }
    </style>
</head>

<body class="flex min-h-screen text-slate-800">
    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden"></div>

    <aside id="sidebar" class="w-[280px] bg-slate-900 text-slate-300 p-6 flex flex-col h-screen fixed left-0 top-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 shadow-2xl">
        <button id="btn-close-menu" class="absolute top-4 right-4 md:hidden text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-2xl"></i></button>
        <div class="text-center mb-8 pb-4 border-b border-slate-800">
            <img src="<?php echo e($foto_atual); ?>?v=<?php echo time(); ?>" class="w-16 h-16 mx-auto rounded-full object-cover mb-3 border-2 border-slate-700">
            <h4 class="text-white font-bold text-sm"><?php echo e(ucwords(strtolower($nome_logado))); ?></h4>
            <span class="text-[10px] bg-indigo-600 text-white px-2 py-0.5 rounded uppercase font-bold mt-1 inline-block"><?php echo e($funcao_exibicao); ?></span>
        </div>
        <nav class="flex flex-col gap-2 flex-1 overflow-y-auto custom-scrollbar">
            <a href="painel.php" class="p-3 rounded-lg hover:bg-slate-800 transition"><i class="fa-solid fa-house w-6"></i> Dashboard</a>
            <?php if ($tipo_logado === 'Administrador_Global'): ?>
                <a href="gerenciar_usuarios.php" class="p-3 rounded-lg hover:bg-slate-800 transition"><i class="fa-solid fa-users-gear w-6"></i> Usuários</a>
                <a href="auditoria.php" class="p-3 rounded-lg hover:bg-slate-800 transition"><i class="fa-solid fa-list-check w-6"></i> Auditoria</a>
            <?php endif; ?>
            <a href="gerenciar_pacientes.php" class="p-3 rounded-lg hover:bg-slate-800 transition"><i class="fa-solid fa-bed-pulse w-6"></i> Pacientes</a>
            <a href="agenda.php" class="p-3 rounded-lg hover:bg-slate-800 transition"><i class="fa-solid fa-calendar-check w-6"></i> Agenda</a>
            <a href="relatorios_recebidos.php" class="p-3 rounded-lg hover:bg-slate-800 transition flex justify-between items-center"><span><i class="fa-solid fa-inbox w-6"></i> Caixa</span><?php if ($total_nao_lidos > 0): ?><span class="bg-rose-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full"><?php echo $total_nao_lidos; ?></span><?php endif; ?></a>
            <a href="relatorios.php" class="p-3 rounded-lg bg-indigo-600 text-white font-bold"><i class="fa-solid fa-chart-simple w-6"></i> Relatórios</a>
        </nav>
        <a href="sair.php" class="mt-4 p-3 rounded-lg text-rose-400 hover:bg-rose-500/10 font-bold"><i class="fa-solid fa-right-from-bracket w-6"></i> Sair</a>
    </aside>

    <main class="flex-1 w-full min-h-screen p-4 md:p-8 md:ml-[280px]">
        <header class="flex items-center gap-4 mb-6 md:hidden">
            <button id="btn-open-menu" class="bg-white border p-2.5 rounded-lg shadow-sm"><i class="fa-solid fa-bars text-xl"></i></button>
            <h1 class="text-2xl font-black text-slate-800">Relatórios</h1>
        </header>

        <div class="mb-6 flex flex-col xl:flex-row xl:justify-between xl:items-end gap-4">
            <div>
                <h1 class="hidden md:block text-3xl font-black text-slate-900">Centro de Relatórios</h1>
                <p class="text-sm text-slate-500 mt-1">Gere dossiês, compartilhe informações e acompanhe produtividade da sua hierarquia.</p>
            </div>
            <div class="bg-slate-200 p-1 rounded-xl inline-flex overflow-x-auto max-w-full">
                <button onclick="mudarAba('dossies')" class="px-4 py-2 rounded-lg text-sm font-bold whitespace-nowrap <?php echo $aba_ativa === 'dossies' ? 'bg-indigo-600 text-white shadow' : 'text-slate-600'; ?>">Dossiês & Partilha</button>
                <button onclick="mudarAba('produtividade')" class="px-4 py-2 rounded-lg text-sm font-bold whitespace-nowrap <?php echo $aba_ativa === 'produtividade' ? 'bg-indigo-600 text-white shadow' : 'text-slate-600'; ?>">Produtividade Clínica</button>
            </div>
        </div>

        <?php if (!empty($mensagem_compartilhar)): ?>
            <div class="bg-<?php echo $tipo_mensagem; ?>-50 text-<?php echo $tipo_mensagem; ?>-700 p-4 rounded-xl mb-6 font-bold border border-<?php echo $tipo_mensagem; ?>-200"><i class="fa-solid fa-circle-info mr-2"></i><?php echo e($mensagem_compartilhar); ?></div>
        <?php endif; ?>

        <section id="tab_dossies" class="<?php echo $aba_ativa === 'dossies' ? '' : 'hidden'; ?>">
            <div class="flex justify-end mb-4">
                <button onclick="abrirModalCompartilharGeral()" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl font-bold text-sm shadow-md flex items-center gap-2"><i class="fa-solid fa-share-nodes"></i> Compartilhar Relatório</button>
            </div>

            <form method="GET" id="formRelatorio" class="bg-white p-4 md:p-6 rounded-2xl border border-slate-200 shadow-sm mb-6 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-4 items-end">
                <input type="hidden" name="aba" value="dossies">
                <input type="hidden" name="acao" id="acao_input" value="visualizar">
                <?php if ($tipo_logado === 'Administrador_Global'): ?>
                    <div>
                        <label class="block text-[10px] font-bold text-indigo-500 uppercase mb-2">Estado</label>
                        <select name="filtro_estado" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm">
                            <?php foreach ($estados_validos as $uf): ?><option value="<?php echo e($uf); ?>" <?php echo $filtro_estado === $uf ? 'selected' : ''; ?>><?php echo $uf === 'TODOS' ? 'Todos os estados' : $uf; ?></option><?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Categoria</label>
                    <select name="busca_tipo" required class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm">
                        <option value="" disabled <?php echo empty($busca_tipo) ? 'selected' : ''; ?>>Selecione</option>
                        <?php foreach ($tipos_permitidos as $tipo): ?><option value="<?php echo e($tipo); ?>" <?php echo $busca_tipo === $tipo ? 'selected' : ''; ?>><?php echo e(str_replace('_', ' ', $tipo)); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="xl:col-span-2">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Nome ou ID</label>
                    <input type="text" name="busca_termo" value="<?php echo e($busca_termo); ?>" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm">
                </div>
                <div class="flex gap-2">
                    <button type="button" onclick="submeterForm('visualizar')" class="flex-1 bg-slate-800 hover:bg-slate-900 text-white px-4 py-2.5 rounded-lg font-bold text-sm"><i class="fa-solid fa-eye mr-1"></i> Exibir</button>
                </div>
            </form>

            <?php if ($busca_tipo !== ''): ?>
                <div class="flex flex-col sm:flex-row justify-between sm:items-end gap-3 mb-4">
                    <h3 class="font-bold text-slate-800">Resultados: <span class="text-slate-500 font-medium"><?php echo count($resultados); ?> registros</span></h3>
                    <?php if (count($resultados) > 0): ?>
                        <div class="flex gap-2">
                            <button type="button" onclick="submeterForm('csv')" class="px-4 py-2 bg-white border border-slate-200 text-slate-700 text-sm font-bold rounded-lg"><i class="fa-solid fa-file-csv text-blue-600 mr-1"></i> CSV</button>
                            <button type="button" onclick="gerarPDFTabela()" class="px-4 py-2 bg-emerald-600 text-white text-sm font-bold rounded-lg"><i class="fa-solid fa-file-pdf mr-1"></i> PDF</button>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-sm text-left whitespace-nowrap min-w-[760px]" id="tabela-dados-relatorio">
                            <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold border-b border-slate-200">
                                <tr>
                                    <th class="p-4">ID</th>
                                    <th class="p-4">Tipo</th>
                                    <th class="p-4">Nome</th>
                                    <th class="p-4">Estado</th>
                                    <th class="p-4">Responsável</th>
                                    <th class="p-4 text-center" data-html2canvas-ignore="true">Dossiê</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php if (count($resultados) > 0): foreach ($resultados as $row): ?>
                                        <tr class="hover:bg-slate-50">
                                            <td class="p-4 font-bold text-slate-400">#<?php echo (int)$row['id']; ?></td>
                                            <td class="p-4 text-slate-600"><?php echo e(str_replace('_', ' ', $row['tipo'])); ?></td>
                                            <td class="p-4 font-bold text-slate-800"><?php echo e($row['nome']); ?></td>
                                            <td class="p-4 text-slate-600 font-bold"><?php echo e($row['estado'] ?? 'N/I'); ?></td>
                                            <td class="p-4 text-indigo-600 font-medium"><?php echo e($row['nome_responsavel'] ?? 'Matriz/Global'); ?></td>
                                            <td class="p-4 text-center" data-html2canvas-ignore="true"><button onclick='abrirModal(<?php echo json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>)' class="bg-slate-100 hover:bg-slate-200 text-indigo-600 px-3 py-1.5 rounded-lg text-xs font-bold"><i class="fa-solid fa-folder-open"></i></button></td>
                                        </tr>
                                    <?php endforeach;
                                else: ?>
                                    <tr>
                                        <td colspan="6" class="p-8 text-center text-slate-400">Nenhum registro encontrado nesta hierarquia.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <section id="tab_produtividade" class="<?php echo $aba_ativa === 'produtividade' ? '' : 'hidden'; ?>">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Concluídos</p>
                    <h3 class="text-3xl font-black text-emerald-600"><?php echo $total_concluidos; ?></h3>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Agendados</p>
                    <h3 class="text-3xl font-black text-blue-600"><?php echo $total_agendados; ?></h3>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Cancelados</p>
                    <h3 class="text-3xl font-black text-rose-600"><?php echo $total_cancelados; ?></h3>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Total</p>
                    <h3 class="text-3xl font-black text-slate-800"><?php echo count($resultados_produtividade); ?></h3>
                </div>
            </div>
            <form method="GET" class="bg-white p-4 md:p-6 rounded-2xl border border-slate-200 shadow-sm mb-6 grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <input type="hidden" name="aba" value="produtividade">
                <?php if ($tipo_logado === 'Administrador_Global'): ?><div><label class="block text-[10px] font-bold text-indigo-500 uppercase mb-2">Estado</label><select name="filtro_estado" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm"><?php foreach ($estados_validos as $uf): ?><option value="<?php echo e($uf); ?>" <?php echo $filtro_estado === $uf ? 'selected' : ''; ?>><?php echo $uf === 'TODOS' ? 'Todos os estados' : $uf; ?></option><?php endforeach; ?></select></div><?php endif; ?>
                <div><label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Data início</label><input type="date" name="data_inicio" value="<?php echo e($data_inicio); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-2.5 text-sm"></div>
                <div><label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Data fim</label><input type="date" name="data_fim" value="<?php echo e($data_fim); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-2.5 text-sm"></div>
                <div class="flex gap-2"><button type="submit" class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2.5 rounded-lg font-bold text-sm">Filtrar</button><button type="button" onclick="gerarCSVProdutividade()" class="bg-slate-200 hover:bg-slate-300 text-slate-700 px-4 py-2.5 rounded-lg font-bold text-sm"><i class="fa-solid fa-file-csv"></i></button></div>
            </form>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto custom-scrollbar">
                    <table class="w-full text-sm text-left whitespace-nowrap min-w-[760px]" id="tabela-produtividade">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold border-b border-slate-200">
                            <tr>
                                <th class="p-4">Data/Hora</th>
                                <th class="p-4">Profissional</th>
                                <th class="p-4">Paciente</th>
                                <th class="p-4">Estado</th>
                                <th class="p-4">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (count($resultados_produtividade) > 0): foreach ($resultados_produtividade as $row): ?><tr class="hover:bg-slate-50">
                                        <td class="p-4 font-bold text-indigo-600"><?php echo date('d/m/Y H:i', strtotime($row['data_compromisso'] . ' ' . $row['horario_compromisso'])); ?></td>
                                        <td class="p-4"><?php echo e($row['profissional_nome']); ?></td>
                                        <td class="p-4 font-bold"><?php echo e($row['paciente_nome']); ?></td>
                                        <td class="p-4"><?php echo e($row['paciente_estado'] ?? 'N/I'); ?></td>
                                        <td class="p-4"><span class="px-2 py-1 rounded-full text-[10px] font-bold <?php echo $row['status'] === 'Concluido' ? 'bg-emerald-100 text-emerald-700' : ($row['status'] === 'Cancelado' ? 'bg-rose-100 text-rose-700' : 'bg-blue-100 text-blue-700'); ?>"><?php echo e($row['status']); ?></span></td>
                                    </tr><?php endforeach;
                                    else: ?><tr>
                                    <td colspan="5" class="p-8 text-center text-slate-400">Nenhum atendimento registrado.</td>
                                </tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    <div id="modalDetalhes" class="modal">
        <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="p-5 bg-slate-900 text-white flex justify-between items-center">
                <h3 class="font-bold text-lg"><i class="fa-regular fa-id-card mr-2 text-indigo-400"></i> Dossiê</h3><button onclick="fecharModal()" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <div class="p-6 bg-slate-50 text-sm overflow-y-auto custom-scrollbar">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                    <div class="bg-white p-3 border rounded-lg"><span class="block text-xs font-bold uppercase text-slate-400 mb-1">Nome</span><strong id="d_nome"></strong></div>
                    <div class="bg-white p-3 border rounded-lg"><span class="block text-xs font-bold uppercase text-slate-400 mb-1">CPF</span><strong id="d_cpf"></strong></div>
                    <div class="bg-white p-3 border rounded-lg"><span class="block text-xs font-bold uppercase text-slate-400 mb-1">Localização</span><strong id="d_local"></strong></div>
                    <div class="bg-white p-3 border rounded-lg"><span class="block text-xs font-bold uppercase text-slate-400 mb-1">Responsável</span><strong class="text-indigo-600" id="d_super"></strong></div>
                </div>
            </div>
            <div class="p-4 border-t bg-white flex flex-col sm:flex-row justify-between gap-3">
                <div class="flex gap-2"><button onclick="gerarCSVDossie()" class="px-4 py-2 bg-slate-100 border text-xs font-bold rounded-lg"><i class="fa-solid fa-file-csv text-blue-600 mr-1"></i> CSV</button><button onclick="gerarPDFDossie()" class="px-4 py-2 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold rounded-lg"><i class="fa-solid fa-file-pdf text-red-500 mr-1"></i> PDF</button></div>
                <div class="flex gap-2"><button onclick="abrirModalCompartilharIndividual()" class="px-4 py-2 bg-indigo-600 text-white text-xs font-bold rounded-lg"><i class="fa-solid fa-share mr-1"></i> Compartilhar</button><button onclick="fecharModal()" class="px-4 py-2 bg-slate-800 text-white text-xs font-bold rounded-lg">Fechar</button></div>
            </div>
        </div>
    </div>

    <div id="modalCompartilhar" class="modal">
        <div class="bg-white w-full max-w-xl rounded-2xl shadow-2xl overflow-hidden">
            <div class="p-5 bg-indigo-600 text-white flex justify-between items-center">
                <h3 class="font-bold text-lg"><i class="fa-solid fa-share-nodes mr-2"></i> Compartilhar Relatório</h3><button onclick="fecharModalCompartilhar()" class="text-indigo-200 hover:text-white"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrf_token); ?>">
                <input type="hidden" name="paciente_id" id="input_paciente_id" value="">
                <div class="p-6 bg-slate-50">
                    <p class="text-xs text-slate-500 mb-4">Selecione os colaboradores autorizados dentro da sua estrutura.</p>
                    <select name="destinatarios[]" id="select_destinatarios" multiple required class="w-full min-h-[160px] bg-white border border-slate-200 rounded-xl p-3 text-sm">
                        <?php foreach ($destinatarios as $dest): ?><option value="<?php echo (int)$dest['id']; ?>">[#<?php echo (int)$dest['id']; ?>] <?php echo e($dest['nome']); ?> - <?php echo e(str_replace('_', ' ', $dest['tipo'])); ?> <?php echo !empty($dest['estado']) ? '(' . e($dest['estado']) . ')' : ''; ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="p-4 border-t bg-white flex justify-end gap-3"><button type="button" onclick="fecharModalCompartilhar()" class="px-5 py-2.5 bg-slate-200 text-slate-700 text-sm font-bold rounded-lg">Cancelar</button><button type="submit" name="btn_compartilhar" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-lg"><i class="fa-solid fa-paper-plane mr-2"></i> Enviar</button></div>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('btn-open-menu')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.remove('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.remove('hidden');
        });
        document.getElementById('btn-close-menu')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
        });
        document.getElementById('sidebar-overlay')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
        });

        function mudarAba(abaDestino) {
            let url = new URL(window.location.href);
            url.searchParams.set('aba', abaDestino);
            window.location.href = url.href;
        }

        function submeterForm(acao) {
            document.getElementById('acao_input').value = acao;
            document.getElementById('formRelatorio').submit();
        }

        function gerarPDFTabela() {
            const {
                jsPDF
            } = window.jspdf;
            const doc = new jsPDF('l', 'pt', 'a4');
            doc.setFontSize(16);
            doc.text('Relatório Geral - Dossiês', 40, 40);
            doc.autoTable({
                html: '#tabela-dados-relatorio',
                startY: 60,
                theme: 'striped',
                headStyles: {
                    fillColor: [79, 70, 229]
                },
                bodyStyles: {
                    fontSize: 8
                }
            });
            doc.save('Relatorio_Dossies.pdf');
        }
        const modal = document.getElementById('modalDetalhes');
        const modalCompartilhar = document.getElementById('modalCompartilhar');
        let currentDossier = {};

        function abrirModal(dados) {
            currentDossier = dados;
            document.getElementById('d_nome').textContent = dados.nome || 'N/I';
            document.getElementById('d_cpf').textContent = dados.cpf || 'N/I';
            document.getElementById('d_local').textContent = (dados.cidade || 'N/I') + ' / ' + (dados.estado || 'N/I');
            document.getElementById('d_super').textContent = dados.nome_responsavel || 'Matriz/Global';
            modal.classList.add('active');
        }

        function fecharModal() {
            modal.classList.remove('active');
        }

        function abrirModalCompartilharGeral() {
            document.getElementById('input_paciente_id').value = '';
            fecharModal();
            modalCompartilhar.classList.add('active');
        }

        function abrirModalCompartilharIndividual() {
            document.getElementById('input_paciente_id').value = currentDossier.id || '';
            fecharModal();
            modalCompartilhar.classList.add('active');
        }

        function fecharModalCompartilhar() {
            modalCompartilhar.classList.remove('active');
        }

        function gerarPDFDossie() {
            const {
                jsPDF
            } = window.jspdf;
            const doc = new jsPDF('p', 'pt', 'a4');
            doc.setFontSize(18);
            doc.text('Dossiê Clínico', 40, 40);
            doc.setFontSize(12);
            doc.text('Nome: ' + (currentDossier.nome || ''), 40, 75);
            doc.text('Tipo: ' + (currentDossier.tipo || ''), 40, 95);
            doc.text('Estado: ' + (currentDossier.estado || ''), 40, 115);
            doc.save('Dossie_' + (currentDossier.nome || 'clinico') + '.pdf');
        }

        function gerarCSVDossie() {
            let csv = 'Nome,Tipo,Cidade,Estado,Responsavel\n' + ['"' + (currentDossier.nome || '') + '"', '"' + (currentDossier.tipo || '') + '"', '"' + (currentDossier.cidade || '') + '"', '"' + (currentDossier.estado || '') + '"', '"' + (currentDossier.nome_responsavel || '') + '"'].join(',');
            const blob = new Blob([csv], {
                type: 'text/csv;charset=utf-8;'
            });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'Dossie_' + (currentDossier.nome || 'clinico') + '.csv';
            a.click();
        }

        function gerarCSVProdutividade() {
            let table = document.getElementById('tabela-produtividade');
            let rows = table.querySelectorAll('tr');
            let csv = [];
            rows.forEach(r => {
                let cols = r.querySelectorAll('td, th');
                let row = [];
                cols.forEach(c => row.push('"' + c.innerText.replace(/"/g, '""') + '"'));
                csv.push(row.join(','));
            });
            const blob = new Blob([csv.join('\n')], {
                type: 'text/csv;charset=utf-8;'
            });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'Produtividade_Clinica.csv';
            a.click();
        }
    </script>
</body>

</html>