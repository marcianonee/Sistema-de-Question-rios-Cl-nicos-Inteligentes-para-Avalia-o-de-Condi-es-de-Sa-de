<?php

declare(strict_types=1);

include('conexao.php');
include('proteger.php');

/*
|--------------------------------------------------------------------------
| AUDITORIA DO SISTEMA
|--------------------------------------------------------------------------
| Acesso permitido somente ao Administrador_Global.
| Esta tela permite consultar, filtrar e limpar registros de auditoria
| com CSRF, confirmação e registro da própria limpeza.
*/

exigirPerfis(['Administrador_Global']);

date_default_timezone_set('America/Sao_Paulo');

$id_logado = (int)($_SESSION['id'] ?? 0);
$tipo_logado = $_SESSION['tipo'] ?? '';
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$ip_usuario = $_SERVER['REMOTE_ADDR'] ?? 'IP não identificado';
$mensagem = '';

$perfis_validos = [
    'Administrador_Global',
    'Super_Usuario',
    'Coordenador',
    'Monitor',
    'Paciente'
];

function h(?string $valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function validarDataAuditoria(?string $data, string $padrao): string
{
    if (!$data || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
        return $padrao;
    }

    $partes = explode('-', $data);
    if (!checkdate((int)$partes[1], (int)$partes[2], (int)$partes[0])) {
        return $padrao;
    }

    return $data;
}

function colunaExisteAuditoria(mysqli $conn, string $coluna): bool
{
    $sql = "SELECT COUNT(*) AS total
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'auditoria'
              AND COLUMN_NAME = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('s', $coluna);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    return ((int)($row['total'] ?? 0)) > 0;
}

function executarPreparado(mysqli $conn, string $sql, string $types = '', array $params = []): mysqli_stmt|false
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }

    if ($types !== '' && count($params) > 0) {
        $bindParams = [$types];
        foreach ($params as $key => $value) {
            $bindParams[] = &$params[$key];
        }
        call_user_func_array([$stmt, 'bind_param'], $bindParams);
    }

    if (!$stmt->execute()) {
        $stmt->close();
        return false;
    }

    return $stmt;
}

function registrarAuditoriaLocal(mysqli $conn, int $usuario_id, string $acao, string $detalhes, string $ip): void
{
    $sql = "INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem, data_registro)
            VALUES (?, ?, ?, ?, NOW())";

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('isss', $usuario_id, $acao, $detalhes, $ip);
        $stmt->execute();
        $stmt->close();
    }
}

function gerarCsrfAuditoria(): string
{
    if (empty($_SESSION['csrf_auditoria'])) {
        $_SESSION['csrf_auditoria'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_auditoria'];
}

function validarCsrfAuditoria(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf_auditoria'])
        && hash_equals($_SESSION['csrf_auditoria'], (string)$_POST['csrf_token']);
}

/*
|--------------------------------------------------------------------------
| Garante estrutura mínima da tabela
|--------------------------------------------------------------------------
*/
$conn->query("CREATE TABLE IF NOT EXISTS auditoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    acao VARCHAR(255) NOT NULL,
    detalhes TEXT NULL,
    ip_origem VARCHAR(45) NULL,
    data_registro DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

if (!colunaExisteAuditoria($conn, 'detalhes')) {
    $conn->query("ALTER TABLE auditoria ADD COLUMN detalhes TEXT NULL AFTER acao");
}

if (!colunaExisteAuditoria($conn, 'ip_origem')) {
    $conn->query("ALTER TABLE auditoria ADD COLUMN ip_origem VARCHAR(45) NULL AFTER detalhes");
}

if (!colunaExisteAuditoria($conn, 'data_registro')) {
    $conn->query("ALTER TABLE auditoria ADD COLUMN data_registro DATETIME DEFAULT CURRENT_TIMESTAMP");
}

$csrf_token = gerarCsrfAuditoria();

/*
|--------------------------------------------------------------------------
| Ações administrativas de limpeza
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarCsrfAuditoria()) {
        $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6 border border-rose-200'><i class='fa-solid fa-triangle-exclamation mr-2'></i> Requisição inválida. Atualize a página e tente novamente.</div>";
    } else {
        if (isset($_POST['limpar_tudo'])) {
            $confirmacao = trim((string)($_POST['confirmacao_limpar_tudo'] ?? ''));

            if ($confirmacao !== 'LIMPAR TUDO') {
                $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6 border border-rose-200'>Confirmação inválida. Digite LIMPAR TUDO para executar a limpeza geral.</div>";
            } else {
                if ($conn->query("DELETE FROM auditoria")) {
                    registrarAuditoriaLocal(
                        $conn,
                        $id_logado,
                        'Limpeza Geral de Auditoria',
                        'O Administrador Global realizou limpeza geral dos registros de auditoria. Um novo registro foi criado para rastreabilidade.',
                        $ip_usuario
                    );

                    $mensagem = "<div class='bg-emerald-50 text-emerald-700 p-4 rounded-xl font-bold mb-6 border border-emerald-200'><i class='fa-solid fa-check-circle mr-2'></i> Limpeza geral concluída. A ação foi registrada novamente na auditoria.</div>";
                } else {
                    $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6 border border-rose-200'>Não foi possível limpar os registros.</div>";
                }
            }
        }

        if (isset($_POST['limpar_data'])) {
            $data_especifica = validarDataAuditoria($_POST['data_especifica'] ?? null, '');
            $confirmacao = trim((string)($_POST['confirmacao_limpar_data'] ?? ''));

            if ($data_especifica === '') {
                $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6 border border-rose-200'>Data inválida para limpeza.</div>";
            } elseif ($confirmacao !== 'LIMPAR DATA') {
                $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6 border border-rose-200'>Confirmação inválida. Digite LIMPAR DATA para executar a limpeza por data.</div>";
            } else {
                $stmt = executarPreparado($conn, "DELETE FROM auditoria WHERE DATE(data_registro) = ?", 's', [$data_especifica]);

                if ($stmt) {
                    $linhas = $stmt->affected_rows;
                    $stmt->close();

                    registrarAuditoriaLocal(
                        $conn,
                        $id_logado,
                        'Limpeza de Auditoria por Data',
                        'Foram removidos ' . $linhas . ' registro(s) da data ' . date('d/m/Y', strtotime($data_especifica)) . '.',
                        $ip_usuario
                    );

                    $mensagem = "<div class='bg-emerald-50 text-emerald-700 p-4 rounded-xl font-bold mb-6 border border-emerald-200'><i class='fa-solid fa-check-circle mr-2'></i> Limpeza por data concluída: " . (int)$linhas . " registro(s) removido(s).</div>";
                } else {
                    $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6 border border-rose-200'>Não foi possível limpar os registros da data selecionada.</div>";
                }
            }
        }

        if (isset($_POST['excluir_individual'])) {
            $id_registro = (int)($_POST['id_registro'] ?? 0);

            if ($id_registro <= 0) {
                $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6 border border-rose-200'>Registro inválido.</div>";
            } else {
                $stmt = executarPreparado($conn, "DELETE FROM auditoria WHERE id = ?", 'i', [$id_registro]);

                if ($stmt) {
                    $linhas = $stmt->affected_rows;
                    $stmt->close();

                    registrarAuditoriaLocal(
                        $conn,
                        $id_logado,
                        'Exclusão Individual de Auditoria',
                        'Removeu individualmente o registro de auditoria ID #' . $id_registro . '. Registros removidos: ' . $linhas . '.',
                        $ip_usuario
                    );

                    $mensagem = "<div class='bg-emerald-50 text-emerald-700 p-4 rounded-xl font-bold mb-6 border border-emerald-200'><i class='fa-solid fa-check-circle mr-2'></i> Registro excluído e ação registrada.</div>";
                } else {
                    $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6 border border-rose-200'>Não foi possível excluir o registro.</div>";
                }
            }
        }
    }

    $_SESSION['csrf_auditoria'] = bin2hex(random_bytes(32));
    $csrf_token = $_SESSION['csrf_auditoria'];
}

/*
|--------------------------------------------------------------------------
| Filtros
|--------------------------------------------------------------------------
*/
$data_inicio_padrao = date('Y-m-d', strtotime('-7 days'));
$data_fim_padrao = date('Y-m-d');

$data_inicio = validarDataAuditoria($_GET['data_inicio'] ?? null, $data_inicio_padrao);
$data_fim = validarDataAuditoria($_GET['data_fim'] ?? null, $data_fim_padrao);

if ($data_inicio > $data_fim) {
    $tmp = $data_inicio;
    $data_inicio = $data_fim;
    $data_fim = $tmp;
}

$busca = trim((string)($_GET['busca'] ?? ''));
$filtro_perfil = (string)($_GET['perfil'] ?? 'TODOS');
$filtro_acao = trim((string)($_GET['filtro_acao'] ?? ''));
$filtro_ip = trim((string)($_GET['ip'] ?? ''));

if (!in_array($filtro_perfil, array_merge(['TODOS'], $perfis_validos), true)) {
    $filtro_perfil = 'TODOS';
}

$sql = "SELECT a.id, a.usuario_id, a.acao, a.detalhes, a.ip_origem, a.data_registro,
               COALESCE(u.nome, 'Usuário removido') AS nome,
               COALESCE(u.tipo, 'N/I') AS tipo
        FROM auditoria a
        LEFT JOIN usuarios u ON a.usuario_id = u.id
        WHERE DATE(a.data_registro) BETWEEN ? AND ?";
$types = 'ss';
$params = [$data_inicio, $data_fim];

if ($busca !== '') {
    $like = '%' . $busca . '%';
    $sql .= " AND (u.nome LIKE ? OR a.acao LIKE ? OR a.detalhes LIKE ?)";
    $types .= 'sss';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($filtro_perfil !== 'TODOS') {
    $sql .= " AND u.tipo = ?";
    $types .= 's';
    $params[] = $filtro_perfil;
}

if ($filtro_acao !== '') {
    $likeAcao = '%' . $filtro_acao . '%';
    $sql .= " AND a.acao LIKE ?";
    $types .= 's';
    $params[] = $likeAcao;
}

if ($filtro_ip !== '') {
    $likeIp = '%' . $filtro_ip . '%';
    $sql .= " AND a.ip_origem LIKE ?";
    $types .= 's';
    $params[] = $likeIp;
}

$sql .= " ORDER BY a.data_registro DESC, a.id DESC LIMIT 500";

$registros = [];
$stmt = executarPreparado($conn, $sql, $types, $params);
if ($stmt) {
    $resultado = $stmt->get_result();
    while ($row = $resultado->fetch_assoc()) {
        $registros[] = $row;
    }
    $stmt->close();
}

/*
|--------------------------------------------------------------------------
| Exportação CSV dos registros filtrados
|--------------------------------------------------------------------------
*/
if (isset($_GET['exportar']) && $_GET['exportar'] === 'csv') {
    registrarAuditoriaLocal(
        $conn,
        $id_logado,
        'Exportação de Auditoria',
        'Exportou registros de auditoria em CSV com filtros aplicados.',
        $ip_usuario
    );

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=auditoria_' . date('Y-m-d_H-i') . '.csv');

    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($output, ['Data/Hora', 'Usuário', 'Perfil', 'Ação', 'Detalhes', 'IP']);

    foreach ($registros as $r) {
        fputcsv($output, [
            date('d/m/Y H:i:s', strtotime($r['data_registro'])),
            $r['nome'],
            $r['tipo'],
            $r['acao'],
            $r['detalhes'],
            $r['ip_origem']
        ]);
    }

    fclose($output);
    exit();
}

$foto_atual = 'img/default-avatar.png';
$stmt_foto = executarPreparado($conn, "SELECT foto FROM usuarios WHERE id = ?", 'i', [$id_logado]);
if ($stmt_foto) {
    $res_foto = $stmt_foto->get_result();
    $dados_user = $res_foto->fetch_assoc();
    if (!empty($dados_user['foto']) && file_exists($dados_user['foto'])) {
        $foto_atual = $dados_user['foto'];
    }
    $stmt_foto->close();
}

$total_registros = count($registros);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auditoria do Sistema</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 10px;
        }
    </style>
</head>

<body class="flex min-h-screen text-slate-800">

    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden backdrop-blur-sm"></div>

    <aside id="sidebar" class="w-[280px] bg-[#0f172a] text-slate-300 flex flex-col h-screen fixed left-0 top-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 shadow-2xl">
        <div class="shrink-0 p-6 border-b border-slate-800 text-center relative">
            <button id="btn-close-menu" class="absolute top-4 right-4 text-slate-400 hover:text-white md:hidden"><i class="fa-solid fa-xmark text-2xl"></i></button>
            <img src="<?php echo h($foto_atual); ?>?v=<?php echo time(); ?>" class="w-16 h-16 mx-auto rounded-full object-cover mb-2 border-2 border-slate-600 shadow-lg">
            <h4 class="text-white font-bold text-sm"><?php echo h($nome_logado); ?></h4>
            <span class="text-[10px] bg-purple-600 text-white px-3 py-1 rounded-full uppercase font-bold mt-1 inline-block tracking-wider">Administrador Global</span>
        </div>

        <nav class="flex-1 overflow-y-auto p-4 flex flex-col gap-1.5 custom-scrollbar">
            <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-house w-5 text-center"></i> <span>Dashboard</span></a>
            <a href="auditoria.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-indigo-600 text-white font-bold shadow-md"><i class="fa-solid fa-list-check w-5 text-center"></i> <span>Auditoria Nacional</span></a>
            <a href="relatorios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-magnifying-glass-chart w-5 text-center"></i> <span>Relatórios</span></a>
            <a href="gerenciar_pacientes.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-bed-pulse w-5 text-center"></i> <span>Pacientes</span></a>
        </nav>

        <div class="shrink-0 p-4 border-t border-slate-800">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-rose-500 hover:bg-rose-500/10 transition font-bold"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> <span>Sair com Segurança</span></a>
        </div>
    </aside>

    <main class="flex-1 w-full min-h-screen p-4 md:p-8 md:ml-[280px]">
        <header class="flex items-center gap-4 mb-6 md:hidden">
            <button id="btn-open-menu" class="text-slate-700 bg-white p-2.5 rounded-lg shadow-sm border"><i class="fa-solid fa-bars text-xl"></i></button>
            <h1 class="text-2xl font-black text-slate-800">Auditoria</h1>
        </header>

        <div class="mb-6 flex flex-col xl:flex-row xl:justify-between xl:items-end gap-4">
            <div>
                <h1 class="text-2xl md:text-3xl font-black text-slate-900">Auditoria Nacional</h1>
                <p class="text-sm text-slate-500 mt-1">Rastreamento de acessos, alterações e ações sensíveis do sistema.</p>
            </div>

            <div class="flex flex-col sm:flex-row gap-2">
                <a href="?<?php echo h(http_build_query(array_merge($_GET, ['exportar' => 'csv']))); ?>" class="bg-white border border-slate-200 text-slate-700 px-4 py-2.5 rounded-xl font-bold text-sm shadow-sm hover:bg-slate-50 transition text-center">
                    <i class="fa-solid fa-file-csv text-blue-600 mr-2"></i> Exportar CSV
                </a>
                <button onclick="abrirModalData()" class="bg-amber-100 text-amber-700 px-4 py-2.5 rounded-xl font-bold text-sm shadow-sm hover:bg-amber-200 transition">
                    <i class="fa-solid fa-calendar-xmark mr-2"></i> Limpar por Data
                </button>
                <button onclick="abrirModalGeralEtapa1()" class="bg-rose-100 text-rose-700 px-4 py-2.5 rounded-xl font-bold text-sm shadow-sm hover:bg-rose-200 transition">
                    <i class="fa-solid fa-trash-can mr-2"></i> Limpeza Geral
                </button>
            </div>
        </div>

        <?php echo $mensagem; ?>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Registros encontrados</p>
                <h3 class="text-3xl font-black text-slate-800 mt-1"><?php echo (int)$total_registros; ?></h3>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Período</p>
                <h3 class="text-sm font-bold text-slate-700 mt-2"><?php echo date('d/m/Y', strtotime($data_inicio)); ?> até <?php echo date('d/m/Y', strtotime($data_fim)); ?></h3>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Acesso</p>
                <h3 class="text-sm font-bold text-purple-700 mt-2"><i class="fa-solid fa-lock mr-1"></i> Somente Administrador Global</h3>
            </div>
        </div>

        <form method="GET" class="bg-white p-4 md:p-6 rounded-2xl border border-slate-200 shadow-sm mb-6 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-6 gap-4 items-end">
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Data início</label>
                <input type="date" name="data_inicio" value="<?php echo h($data_inicio); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-2.5 text-sm outline-none focus:border-indigo-500">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Data fim</label>
                <input type="date" name="data_fim" value="<?php echo h($data_fim); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-2.5 text-sm outline-none focus:border-indigo-500">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Perfil</label>
                <select name="perfil" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-2.5 text-sm outline-none focus:border-indigo-500">
                    <option value="TODOS" <?php echo $filtro_perfil === 'TODOS' ? 'selected' : ''; ?>>Todos</option>
                    <?php foreach ($perfis_validos as $perfil): ?>
                        <option value="<?php echo h($perfil); ?>" <?php echo $filtro_perfil === $perfil ? 'selected' : ''; ?>><?php echo h(str_replace('_', ' ', $perfil)); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Ação</label>
                <input type="text" name="filtro_acao" value="<?php echo h($filtro_acao); ?>" placeholder="Ex: Login" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-2.5 text-sm outline-none focus:border-indigo-500">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">IP</label>
                <input type="text" name="ip" value="<?php echo h($filtro_ip); ?>" placeholder="127.0.0.1" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-2.5 text-sm outline-none focus:border-indigo-500">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Busca geral</label>
                <input type="text" name="busca" value="<?php echo h($busca); ?>" placeholder="Usuário, ação ou detalhe" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-2.5 text-sm outline-none focus:border-indigo-500">
            </div>
            <div class="md:col-span-2 xl:col-span-6 flex flex-col sm:flex-row gap-2 justify-end border-t border-slate-100 pt-4">
                <a href="auditoria.php" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg font-bold text-sm transition text-center">Limpar filtros</a>
                <button type="submit" class="px-6 py-2.5 bg-slate-800 hover:bg-slate-900 text-white rounded-lg font-bold text-sm shadow transition"><i class="fa-solid fa-magnifying-glass mr-1"></i> Buscar</button>
            </div>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto w-full custom-scrollbar">
                <table class="w-full text-sm text-left whitespace-nowrap min-w-[1050px]">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold border-b border-slate-200">
                        <tr>
                            <th class="p-4">Data/Hora</th>
                            <th class="p-4">Usuário</th>
                            <th class="p-4">Perfil</th>
                            <th class="p-4">Ação</th>
                            <th class="p-4">Detalhes</th>
                            <th class="p-4">IP</th>
                            <th class="p-4 text-center">Excluir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if ($total_registros > 0): ?>
                            <?php foreach ($registros as $row): ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="p-4 font-bold text-indigo-600"><?php echo date('d/m/Y H:i:s', strtotime($row['data_registro'])); ?></td>
                                    <td class="p-4 font-bold text-slate-800"><?php echo h($row['nome']); ?></td>
                                    <td class="p-4"><span class="text-[10px] bg-slate-100 border border-slate-200 text-slate-600 px-2 py-1 rounded-md font-bold uppercase"><?php echo h(str_replace('_', ' ', $row['tipo'])); ?></span></td>
                                    <td class="p-4 font-bold text-slate-700"><?php echo h($row['acao']); ?></td>
                                    <td class="p-4 text-slate-500 max-w-[360px] truncate" title="<?php echo h($row['detalhes']); ?>"><?php echo h($row['detalhes'] ?: '-'); ?></td>
                                    <td class="p-4 text-slate-400 font-mono text-xs"><?php echo h($row['ip_origem'] ?: '-'); ?></td>
                                    <td class="p-4 text-center">
                                        <button onclick="abrirModalIndividual(<?php echo (int)$row['id']; ?>)" class="text-rose-500 hover:text-rose-700 bg-rose-50 hover:bg-rose-100 p-2 rounded-lg transition" title="Excluir este registro">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="p-10 text-center text-slate-500">Sem registros encontrados para os filtros selecionados.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div id="modalGeralEtapa1" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl p-6 text-center">
            <div class="w-16 h-16 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center text-2xl mx-auto mb-4"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <h3 class="text-xl font-black text-slate-800 mb-2">Limpeza Geral</h3>
            <p class="text-slate-600 font-medium mb-8">Deseja realizar a limpeza geral dos registros? Recomenda-se exportar CSV antes.</p>
            <div class="flex flex-col sm:flex-row justify-center gap-3">
                <button type="button" onclick="fecharModal('modalGeralEtapa1')" class="px-6 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg font-bold transition">Cancelar</button>
                <button type="button" onclick="avancarParaEtapa2()" class="px-6 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg font-bold shadow transition">Sim, continuar</button>
            </div>
        </div>
    </div>

    <div id="modalGeralEtapa2" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl p-6 text-center border-2 border-rose-500">
            <div class="w-16 h-16 bg-rose-600 text-white rounded-full flex items-center justify-center text-2xl mx-auto mb-4 shadow-lg"><i class="fa-solid fa-skull-crossbones"></i></div>
            <h3 class="text-xl font-black text-rose-600 mb-2">Ação Irreversível</h3>
            <p class="text-slate-700 font-bold mb-4">Digite <span class="text-rose-600">LIMPAR TUDO</span> para confirmar.</p>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo h($csrf_token); ?>">
                <input type="text" name="confirmacao_limpar_tudo" class="w-full border border-rose-200 rounded-lg px-4 py-3 text-center font-black text-rose-600 mb-6 outline-none focus:border-rose-500" placeholder="LIMPAR TUDO" autocomplete="off">
                <div class="flex flex-col sm:flex-row justify-center gap-3">
                    <button type="button" onclick="fecharModal('modalGeralEtapa2')" class="px-6 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg font-bold transition">Cancelar</button>
                    <button type="submit" name="limpar_tudo" class="px-6 py-2.5 bg-red-700 hover:bg-red-800 text-white rounded-lg font-bold shadow transition">Limpar Tudo</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalLimpezaData" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center"><i class="fa-solid fa-calendar-xmark"></i></div>
                <h3 class="text-lg font-black text-slate-800">Excluir por Data</h3>
            </div>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo h($csrf_token); ?>">
                <div id="blocoDataSelecao">
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Selecione a data dos registros:</label>
                    <input type="date" name="data_especifica" id="inputDataEspec" required class="w-full bg-slate-50 border border-slate-300 rounded-lg px-4 py-3 text-sm outline-none mb-4">
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Digite LIMPAR DATA para confirmar:</label>
                    <input type="text" name="confirmacao_limpar_data" required class="w-full bg-slate-50 border border-amber-200 rounded-lg px-4 py-3 text-sm outline-none mb-6 font-bold text-amber-700" placeholder="LIMPAR DATA" autocomplete="off">
                    <div class="flex flex-col sm:flex-row justify-end gap-3">
                        <button type="button" onclick="fecharModal('modalLimpezaData')" class="px-5 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg font-bold transition">Cancelar</button>
                        <button type="submit" name="limpar_data" class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-bold shadow transition">Limpar Data</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="modalExcluirIndividual" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-sm rounded-2xl shadow-2xl p-6 text-center">
            <div class="w-12 h-12 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center text-xl mx-auto mb-4"><i class="fa-solid fa-trash"></i></div>
            <h3 class="text-lg font-black text-slate-800 mb-2">Excluir Registro</h3>
            <p class="text-slate-600 text-sm mb-6">Tem certeza de que deseja excluir este registro? A exclusão será registrada novamente na auditoria.</p>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo h($csrf_token); ?>">
                <input type="hidden" name="id_registro" id="inputRegistroIndividual">
                <div class="flex flex-col sm:flex-row justify-center gap-3">
                    <button type="button" onclick="fecharModal('modalExcluirIndividual')" class="px-5 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg font-bold transition">Cancelar</button>
                    <button type="submit" name="excluir_individual" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg font-bold shadow transition">Excluir</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');

        document.getElementById('btn-open-menu')?.addEventListener('click', () => {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        });

        document.getElementById('btn-close-menu')?.addEventListener('click', fecharMenuMobile);
        overlay?.addEventListener('click', fecharMenuMobile);

        function fecharMenuMobile() {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        function fecharModal(id) {
            document.getElementById(id).classList.add('hidden');
        }

        function abrirModalGeralEtapa1() {
            document.getElementById('modalGeralEtapa1').classList.remove('hidden');
        }

        function avancarParaEtapa2() {
            document.getElementById('modalGeralEtapa1').classList.add('hidden');
            document.getElementById('modalGeralEtapa2').classList.remove('hidden');
        }

        function abrirModalData() {
            document.getElementById('inputDataEspec').value = '';
            document.getElementById('modalLimpezaData').classList.remove('hidden');
        }

        function abrirModalIndividual(id) {
            document.getElementById('inputRegistroIndividual').value = id;
            document.getElementById('modalExcluirIndividual').classList.remove('hidden');
        }
    </script>
</body>

</html>