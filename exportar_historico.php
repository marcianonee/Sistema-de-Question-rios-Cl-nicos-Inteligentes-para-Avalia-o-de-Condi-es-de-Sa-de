<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');

$id_logado = (int)($_SESSION['id'] ?? 0);
$tipo_logado = $_SESSION['tipo'] ?? '';
$id_relatorio = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$formato = strtolower(trim($_GET['formato'] ?? 'pdf'));

if (!in_array($formato, ['pdf', 'csv'], true)) {
    $formato = 'pdf';
}

function e($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

function bindDinamicoExport(mysqli_stmt $stmt, string $tipos, array &$valores): bool
{
    $refs = [];
    foreach ($valores as $chave => &$valor) {
        $refs[$chave] = &$valor;
    }
    return $stmt->bind_param($tipos, ...$refs);
}

function obterIdsHierarquiaExport(mysqli $conn, int $usuario_id): array
{
    $ids = [$usuario_id];
    $fila = [$usuario_id];
    $visitados = [];

    $stmt = $conn->prepare("SELECT id FROM usuarios WHERE superior_id = ? AND deleted_at IS NULL");
    if (!$stmt) {
        return $ids;
    }

    while (!empty($fila)) {
        $atual = array_shift($fila);
        if (isset($visitados[$atual])) {
            continue;
        }
        $visitados[$atual] = true;

        $stmt->bind_param('i', $atual);
        $stmt->execute();
        $resultado = $stmt->get_result();

        while ($row = $resultado->fetch_assoc()) {
            $id_encontrado = (int)$row['id'];
            if (!in_array($id_encontrado, $ids, true)) {
                $ids[] = $id_encontrado;
                $fila[] = $id_encontrado;
            }
        }
    }

    $stmt->close();
    return $ids;
}

function pacientePertenceAoEscopoExport(mysqli $conn, int $paciente_id, int $usuario_logado_id, string $tipo_logado): bool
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

    if ($tipo_logado === 'Paciente') {
        return $paciente_id === $usuario_logado_id;
    }

    if (!in_array($tipo_logado, ['Super_Usuario', 'Coordenador', 'Monitor'], true)) {
        return false;
    }

    $ids_permitidos = obterIdsHierarquiaExport($conn, $usuario_logado_id);
    if (empty($ids_permitidos)) {
        return false;
    }

    $placeholders = implode(',', array_fill(0, count($ids_permitidos), '?'));
    $tipos = 'i' . str_repeat('i', count($ids_permitidos));
    $valores = array_merge([$paciente_id], $ids_permitidos);

    $sql = "SELECT id FROM usuarios 
            WHERE id = ? 
              AND tipo = 'Paciente' 
              AND deleted_at IS NULL 
              AND superior_id IN ($placeholders)
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;

    bindDinamicoExport($stmt, $tipos, $valores);
    $stmt->execute();
    $ok = $stmt->get_result()->num_rows === 1;
    $stmt->close();
    return $ok;
}

function registrarAuditoriaExport(mysqli $conn, int $usuario_id, string $acao, string $detalhes): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $stmt = $conn->prepare("INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param('isss', $usuario_id, $acao, $detalhes, $ip);
        $stmt->execute();
        $stmt->close();
    }
}

function telaAcessoNegado(string $mensagem): void
{
    http_response_code(403);
    echo "<!DOCTYPE html><html lang='pt-br'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'><title>Acesso negado</title><script src='https://cdn.tailwindcss.com'></script></head><body class='min-h-screen bg-slate-50 flex items-center justify-center p-4'><div class='max-w-md w-full bg-white border border-slate-200 rounded-2xl shadow p-8 text-center'><div class='w-14 h-14 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl'><i class='fa-solid fa-lock'></i></div><h1 class='text-xl font-black text-slate-800 mb-2'>Acesso negado</h1><p class='text-slate-500 mb-6'>" . e($mensagem) . "</p><a href='painel.php' class='inline-block bg-slate-800 text-white px-5 py-3 rounded-xl font-bold'>Voltar ao Painel</a></div><link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'></body></html>";
    exit();
}

if ($id_relatorio <= 0) {
    telaAcessoNegado('Relatório inválido ou não informado.');
}

$sql = "SELECT r.*, u.nome, u.cpf, u.data_nascimento, u.estado, u.cidade, u.email
        FROM respostas_questionarios r
        JOIN usuarios u ON r.usuario_id = u.id
        WHERE r.id = ? AND u.tipo = 'Paciente' AND u.deleted_at IS NULL
        LIMIT 1";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    telaAcessoNegado('Não foi possível carregar o relatório neste momento.');
}
$stmt->bind_param('i', $id_relatorio);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows !== 1) {
    $stmt->close();
    telaAcessoNegado('Relatório não encontrado.');
}
$d = $res->fetch_assoc();
$stmt->close();

$paciente_id = (int)$d['usuario_id'];
if (!pacientePertenceAoEscopoExport($conn, $paciente_id, $id_logado, $tipo_logado)) {
    registrarAuditoriaExport($conn, $id_logado, 'Tentativa de acesso negado', 'Tentou exportar relatório de questionário sem permissão. ID: ' . $id_relatorio);
    telaAcessoNegado('Você não tem permissão para exportar este relatório.');
}

$categorias = [
    ['nome' => 'Início e Manutenção do Sono (DIMS)', 'valor' => (int)$d['escore_dims'], 'limite' => 21],
    ['nome' => 'Distúrbios Respiratórios do Sono (DRS)', 'valor' => (int)$d['escore_drs'], 'limite' => 6],
    ['nome' => 'Distúrbios do Despertar (DD)', 'valor' => (int)$d['escore_dd'], 'limite' => 11],
    ['nome' => 'Transição Sono-Vigília (DTSV)', 'valor' => (int)$d['escore_dtsv'], 'limite' => 23],
    ['nome' => 'Sonolência Excessiva Diurna (SED)', 'valor' => (int)$d['escore_sed'], 'limite' => 19],
    ['nome' => 'Hiperhidrose do Sono (HS)', 'valor' => (int)$d['escore_hs'], 'limite' => 7],
];

$alertas = [];
foreach ($categorias as $cat) {
    if ($cat['valor'] > $cat['limite']) {
        $alertas[] = $cat['nome'];
    }
}
$status = count($alertas) > 0 ? 'ALTO RISCO' : 'BAIXO RISCO (Aceitável)';
$data_avaliacao = date('d/m/Y', strtotime($d['data_envio']));
$hora_avaliacao = !empty($d['horario']) ? substr($d['horario'], 0, 5) : date('H:i', strtotime($d['data_envio']));

registrarAuditoriaExport($conn, $id_logado, 'Exportação de relatório', 'Exportou relatório de questionário ID ' . $id_relatorio . ' em formato ' . strtoupper($formato));

if ($formato === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Historico_Sono_' . date('d-m-Y', strtotime($d['data_envio'])) . '.csv');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($output, ['Relatório de Avaliação Clínica - Escala de Distúrbios do Sono em Crianças']);
    fputcsv($output, ['Paciente', $d['nome']]);
    fputcsv($output, ['CPF', $d['cpf'] ?? '']);
    fputcsv($output, ['E-mail', $d['email'] ?? '']);
    fputcsv($output, ['Cidade/Estado', trim(($d['cidade'] ?? '') . '/' . ($d['estado'] ?? ''), '/')]);
    fputcsv($output, ['Data da avaliação', $data_avaliacao]);
    fputcsv($output, ['Horário', $hora_avaliacao]);
    fputcsv($output, ['Status global', $status]);
    fputcsv($output, ['Escore total', $d['escore_total'], 'Limite global de referência', '87']);
    fputcsv($output, []);
    fputcsv($output, ['Categoria', 'Pontuação obtida', 'Limite aceitável', 'Resultado']);
    foreach ($categorias as $cat) {
        fputcsv($output, [$cat['nome'], $cat['valor'], $cat['limite'], $cat['valor'] > $cat['limite'] ? 'Acima do limite' : 'Aceitável']);
    }
    fclose($output);
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório Clínico - <?php echo e($d['nome']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #1f2937;
            padding: 36px;
            background: #ffffff;
        }

        .no-print {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 24px;
            color: #1d4ed8;
            font-weight: bold;
        }

        .header {
            border-bottom: 3px solid #0f766e;
            padding-bottom: 14px;
            margin-bottom: 28px;
        }

        .title {
            color: #0f766e;
            font-size: 24px;
            font-weight: bold;
        }

        .subtitle {
            color: #64748b;
            margin-top: 6px;
        }

        .box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px;
            margin-bottom: 22px;
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .label {
            font-size: 11px;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
        }

        .value {
            font-size: 14px;
            font-weight: bold;
            margin-top: 3px;
        }

        .status {
            display: inline-block;
            padding: 10px 18px;
            border-radius: 999px;
            font-weight: bold;
            margin-top: 12px;
        }

        .alto {
            background: #fee2e2;
            color: #991b1b;
        }

        .baixo {
            background: #dcfce7;
            color: #166534;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }

        th {
            background: #134e4a;
            color: #fff;
            text-align: left;
            padding: 11px;
            font-size: 12px;
        }

        td {
            border-bottom: 1px solid #e5e7eb;
            padding: 11px;
            font-size: 13px;
        }

        .alerta {
            color: #b91c1c;
            font-weight: bold;
        }

        .normal {
            color: #047857;
            font-weight: bold;
        }

        .footer {
            margin-top: 40px;
            color: #64748b;
            font-size: 11px;
            text-align: center;
        }

        @media print {
            .no-print {
                display: none;
            }

            body {
                padding: 20px;
            }
        }
    </style>
</head>

<body onload="window.print()">
    <div class="no-print">Dica: na janela de impressão, escolha “Salvar como PDF” para guardar o relatório.</div>

    <div class="header">
        <div class="title">Relatório de Avaliação Clínica</div>
        <div class="subtitle">Escala de Distúrbios do Sono em Crianças - SDSC</div>
    </div>

    <div class="box">
        <div class="grid">
            <div>
                <div class="label">Paciente</div>
                <div class="value"><?php echo e($d['nome']); ?></div>
            </div>
            <div>
                <div class="label">CPF</div>
                <div class="value"><?php echo e($d['cpf'] ?: 'Não informado'); ?></div>
            </div>
            <div>
                <div class="label">Data da avaliação</div>
                <div class="value"><?php echo e($data_avaliacao); ?> às <?php echo e($hora_avaliacao); ?></div>
            </div>
            <div>
                <div class="label">Cidade/Estado</div>
                <div class="value"><?php echo e(($d['cidade'] ?? '-') . ' / ' . ($d['estado'] ?? '-')); ?></div>
            </div>
        </div>
        <div class="status <?php echo count($alertas) > 0 ? 'alto' : 'baixo'; ?>">Classificação do sistema: <?php echo e($status); ?></div>
    </div>

    <div class="box">
        <div class="label">Escore global calculado</div>
        <div class="value" style="font-size: 26px; color: #0f766e;"><?php echo (int)$d['escore_total']; ?> pontos</div>
    </div>

    <h3>Detalhamento clínico por categoria</h3>
    <table>
        <thead>
            <tr>
                <th>Categoria</th>
                <th>Pontuação</th>
                <th>Limite aceitável</th>
                <th>Resultado</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categorias as $cat): ?>
                <tr>
                    <td><?php echo e($cat['nome']); ?></td>
                    <td><?php echo (int)$cat['valor']; ?></td>
                    <td>Até <?php echo (int)$cat['limite']; ?></td>
                    <td class="<?php echo $cat['valor'] > $cat['limite'] ? 'alerta' : 'normal'; ?>">
                        <?php echo $cat['valor'] > $cat['limite'] ? 'Acima do limite' : 'Aceitável'; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="box" style="margin-top: 24px;">
        <div class="label">Interpretação automática</div>
        <?php if (count($alertas) > 0): ?>
            <p>O sistema identificou pontuação acima do limite em: <strong><?php echo e(implode(', ', $alertas)); ?></strong>.</p>
        <?php else: ?>
            <p>Nenhuma categoria ultrapassou o limite de referência configurado no sistema.</p>
        <?php endif; ?>
        <p style="font-size: 12px; color: #64748b;">Este relatório é uma triagem automatizada e não substitui avaliação profissional.</p>
    </div>

    <div class="footer">Relatório gerado em <?php echo date('d/m/Y H:i'); ?> pelo sistema de questionários clínicos.</div>
</body>

</html>