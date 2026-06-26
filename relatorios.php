<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');

$id_logado = $_SESSION['id'] ?? null;
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? '';
$aba_ativa = $_GET['aba'] ?? 'dossies';

// TRAVA DE SEGURANÇA E HIERARQUIA
$is_admin = ($tipo_logado === 'Administrador_Global' || $tipo_logado === 'Root');
$is_super = ($tipo_logado === 'Super_Usuario');
$is_coord = (!empty($tipo_logado) && strpos($tipo_logado, 'Coordenador') !== false);
$is_monitor = ($tipo_logado === 'Profissional' || $tipo_logado === 'Monitor');

if (!$is_admin && !$is_super && !$is_coord && !$is_monitor) {
    header("Location: painel.php");
    exit();
}

if ($is_admin) $funcao_exibicao = "Administrador Global";
elseif ($is_super) $funcao_exibicao = "Super Usuário";
elseif ($is_coord) $funcao_exibicao = "Coordenador";
else $funcao_exibicao = "Monitor";

$dados_user_logado = [];
$res_user_logado = $conn->query("SELECT superior_id, foto, estado FROM usuarios WHERE id = '$id_logado'");
if ($res_user_logado && $res_user_logado->num_rows > 0) {
    $dados_user_logado = $res_user_logado->fetch_assoc();
}
$meu_superior_id = $dados_user_logado['superior_id'] ?? 0;
$meu_estado = $dados_user_logado['estado'] ?? '';

$res_badge = $conn->query("SELECT COUNT(*) as nao_lidos FROM relatorios_compartilhados WHERE destinatario_id = '$id_logado' AND lido = 0");
$total_nao_lidos = ($res_badge && $res_badge->num_rows > 0) ? $res_badge->fetch_assoc()['nao_lidos'] : 0;

$filtro_estado = $_GET['filtro_estado'] ?? 'TODOS';
$sql_filtro_estado = ($is_admin && $filtro_estado !== 'TODOS') ? " AND p.estado = '" . $conn->real_escape_string($filtro_estado) . "' " : "";
if ($is_super) {
    $sql_filtro_estado = " AND p.estado = '$meu_estado' ";
}


// LÓGICA DE PARTILHA (DOSSIÊS)
$mensagem_compartilhar = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_compartilhar'])) {
    $destinatarios_ids = $_POST['destinatarios'] ?? [];
    $paciente_id = !empty($_POST['paciente_id']) ? (int)$_POST['paciente_id'] : 'NULL';
    $tipo_rel = $paciente_id !== 'NULL' ? 'Individual' : 'Geral';

    if (!empty($destinatarios_ids) && is_array($destinatarios_ids)) {
        $envios_sucesso = 0;
        foreach ($destinatarios_ids as $dest_id) {
            $dest_id = (int)$dest_id;
            $sql_share = "INSERT INTO relatorios_compartilhados (remetente_id, destinatario_id, paciente_id, tipo_relatorio, data_envio, lido) VALUES ('$id_logado', '$dest_id', $paciente_id, '$tipo_rel', NOW(), 0)";
            if ($conn->query($sql_share)) {
                $envios_sucesso++;
            }
        }
        $mensagem_compartilhar = ($envios_sucesso > 0) ? "Sucesso! Relatório partilhado com $envios_sucesso colaborador(es)." : "Falha ao enviar.";
    } else {
        $mensagem_compartilhar = "Selecione pelo menos um destinatário.";
    }
}

$destinatarios = [];
$sql_dest = "";
if ($is_admin) {
    $sql_dest = "SELECT id, nome, tipo, estado FROM usuarios WHERE id != '$id_logado' AND tipo != 'Paciente' ORDER BY estado ASC, nome ASC";
} elseif ($is_super) {
    $sql_dest = "SELECT id, nome, tipo FROM usuarios WHERE id != '$id_logado' AND tipo != 'Paciente' AND (superior_id = '$id_logado' OR superior_id IN (SELECT id FROM usuarios WHERE superior_id = '$id_logado')) ORDER BY nome ASC";
} elseif ($is_coord) {
    $sql_dest = "SELECT id, nome, tipo FROM usuarios WHERE id != '$id_logado' AND ( (tipo IN ('Profissional', 'Monitor') AND superior_id = '$id_logado') OR (tipo LIKE 'Coordenador%' AND superior_id = '$meu_superior_id') ) ORDER BY nome ASC";
} elseif ($is_monitor) {
    $sql_super_do_coord = $conn->query("SELECT superior_id FROM usuarios WHERE id = '$meu_superior_id'");
    $id_do_super = $sql_super_do_coord->fetch_assoc()['superior_id'] ?? 0;
    $sql_dest = "SELECT id, nome, tipo FROM usuarios WHERE id != '$id_logado' AND ( (tipo IN ('Profissional', 'Monitor') AND superior_id = '$meu_superior_id') OR (tipo LIKE 'Coordenador%' AND superior_id = '$id_do_super') ) ORDER BY nome ASC";
}

if (!empty($sql_dest)) {
    $res_dest = $conn->query($sql_dest);
    if ($res_dest) {
        while ($row = $res_dest->fetch_assoc()) {
            $destinatarios[] = $row;
        }
    }
}

$busca_tipo = $_GET['busca_tipo'] ?? '';
$busca_termo = trim($_GET['busca_termo'] ?? '');
$acao = $_GET['acao'] ?? 'visualizar';
$condicao_hierarquia = "";

if ($is_admin) {
    if ($busca_tipo === 'Super_Usuario') $condicao_hierarquia = " AND p.tipo = 'Super_Usuario' ";
    elseif ($busca_tipo === 'Coordenador') $condicao_hierarquia = " AND p.tipo LIKE 'Coordenador%' ";
    elseif ($busca_tipo === 'Monitor') $condicao_hierarquia = " AND (p.tipo = 'Profissional' OR p.tipo = 'Monitor') ";
    elseif ($busca_tipo === 'Paciente') $condicao_hierarquia = " AND p.tipo = 'Paciente' ";
} elseif ($is_super) {
    if ($busca_tipo === 'Coordenador') $condicao_hierarquia = " AND p.tipo LIKE 'Coordenador%' AND p.superior_id = '$id_logado' ";
    elseif ($busca_tipo === 'Monitor') $condicao_hierarquia = " AND (p.tipo = 'Profissional' OR p.tipo = 'Monitor') AND (p.superior_id = '$id_logado' OR p.superior_id IN (SELECT id FROM usuarios WHERE superior_id = '$id_logado' AND tipo LIKE 'Coordenador%')) ";
    elseif ($busca_tipo === 'Paciente') $condicao_hierarquia = " AND p.tipo = 'Paciente' AND (p.superior_id = '$id_logado' OR p.superior_id IN (SELECT id FROM usuarios WHERE superior_id = '$id_logado') OR p.superior_id IN (SELECT id FROM usuarios WHERE superior_id IN (SELECT id FROM usuarios WHERE superior_id = '$id_logado'))) ";
} elseif ($is_coord) {
    if ($busca_tipo === 'Monitor') $condicao_hierarquia = " AND (p.tipo = 'Profissional' OR p.tipo = 'Monitor') AND p.superior_id = '$id_logado' ";
    elseif ($busca_tipo === 'Paciente') $condicao_hierarquia = " AND p.tipo = 'Paciente' AND (p.superior_id = '$id_logado' OR p.superior_id IN (SELECT id FROM usuarios WHERE superior_id = '$id_logado' AND (tipo = 'Profissional' OR tipo = 'Monitor'))) ";
    else $condicao_hierarquia = " AND 1=0 ";
} elseif ($is_monitor) {
    if ($busca_tipo === 'Paciente') $condicao_hierarquia = " AND p.tipo = 'Paciente' AND p.superior_id = '$id_logado' ";
    else $condicao_hierarquia = " AND 1=0 ";
}

$resultados = [];
if (!empty($busca_tipo) && !empty($condicao_hierarquia)) {
    $sql_busca = "SELECT p.*, TIMESTAMPDIFF(YEAR, p.data_nascimento, CURDATE()) as idade, m.nome as nome_monitor FROM usuarios p LEFT JOIN usuarios m ON p.superior_id = m.id WHERE 1=1 " . $condicao_hierarquia . $sql_filtro_estado;
    if (!empty($busca_termo)) {
        $sql_busca .= is_numeric($busca_termo) ? " AND p.id = '$busca_termo' " : " AND p.nome LIKE '%" . $conn->real_escape_string($busca_termo) . "%' ";
    }
    $res_busca = $conn->query($sql_busca . " ORDER BY p.nome ASC LIMIT 200");
    if ($res_busca) {
        while ($row = $res_busca->fetch_assoc()) {
            $resultados[] = $row;
        }
    }
}

if ($acao === 'csv' && !empty($busca_tipo) && count($resultados) > 0) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Relatorio_Geral.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Tipo', 'Nome', 'Idade', 'Cidade', 'Estado', 'Doenca', 'Supervisor']);
    foreach ($resultados as $r) {
        fputcsv($output, [$r['id'], $r['tipo'], $r['nome'], $r['idade'] ?? 'N/I', $r['cidade'] ?? 'N/I', $r['estado'] ?? 'N/I', $r['doenca'] ?? '-', !empty($r['nome_monitor']) ? $r['nome_monitor'] : 'Sistema']);
    }
    fclose($output);
    exit();
}

// LÓGICA DE PRODUTIVIDADE
$data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-t');
$resultados_produtividade = [];
$total_concluidos = 0;
$total_agendados = 0;

if ($aba_ativa === 'produtividade') {
    if ($is_admin) {
        $sql_prod = "SELECT a.*, p.nome as paciente_nome, p.estado as paciente_estado, prof.nome as profissional_nome FROM agenda a JOIN usuarios p ON a.paciente_id = p.id JOIN usuarios prof ON a.profissional_id = prof.id WHERE a.data_compromisso BETWEEN '$data_inicio' AND '$data_fim' " . $sql_filtro_estado;
    } elseif ($is_super) {
        $sql_prod = "SELECT a.*, p.nome as paciente_nome, prof.nome as profissional_nome FROM agenda a JOIN usuarios p ON a.paciente_id = p.id JOIN usuarios prof ON a.profissional_id = prof.id WHERE p.estado = '$meu_estado' AND a.data_compromisso BETWEEN '$data_inicio' AND '$data_fim'";
    } elseif ($is_coord) {
        $sql_prod = "SELECT a.*, p.nome as paciente_nome, prof.nome as profissional_nome FROM agenda a JOIN usuarios p ON a.paciente_id = p.id JOIN usuarios prof ON a.profissional_id = prof.id WHERE a.profissional_id IN (SELECT id FROM usuarios WHERE superior_id = '$id_logado') AND a.data_compromisso BETWEEN '$data_inicio' AND '$data_fim'";
    } elseif ($is_monitor) {
        $sql_prod = "SELECT a.*, p.nome as paciente_nome, prof.nome as profissional_nome FROM agenda a JOIN usuarios p ON a.paciente_id = p.id JOIN usuarios prof ON a.profissional_id = prof.id WHERE a.profissional_id = '$id_logado' AND a.data_compromisso BETWEEN '$data_inicio' AND '$data_fim'";
    } else {
        $sql_prod = "SELECT a.*, p.nome as paciente_nome FROM agenda a JOIN usuarios p ON a.paciente_id = p.id WHERE 1=0";
    }

    $sql_prod .= " ORDER BY a.data_compromisso DESC, a.horario_compromisso DESC LIMIT 300";
    $res_prod = $conn->query($sql_prod);

    if ($res_prod) {
        while ($row = $res_prod->fetch_assoc()) {
            $resultados_produtividade[] = $row;
            if ($row['status'] === 'Concluido') $total_concluidos++;
            if ($row['status'] === 'Agendado') $total_agendados++;
        }
    }
}

$foto_atual = (!empty($dados_user_logado['foto']) && file_exists($dados_user_logado['foto'])) ? $dados_user_logado['foto'] : 'img/default-avatar.png';
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Gerador de Relatórios</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
        }

        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .select2-container--default .select2-selection--single,
        .select2-container--default .select2-selection--multiple {
            border: 1px solid #e2e8f0 !important;
            border-radius: 0.5rem !important;
            padding: 0.25rem;
            min-height: 42px;
        }

        .select2-container--default.select2-container--focus .select2-selection--multiple,
        .select2-container--default.select2-container--focus .select2-selection--single {
            border-color: #4f46e5 !important;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #e0e7ff !important;
            border: 1px solid #c7d2fe !important;
            color: #3730a3 !important;
        }
    </style>
</head>

<body class="flex min-h-screen text-slate-800">

    <aside class="w-[280px] bg-slate-900 text-slate-300 p-6 flex flex-col shrink-0 h-screen fixed md:relative z-50">
        <div class="text-center mb-8 pb-4 border-b border-slate-800">
            <img src="<?php echo $foto_atual; ?>?v=<?php echo time(); ?>" class="w-16 h-16 mx-auto rounded-full object-cover mb-3 border-2 border-slate-700">
            <h4 class="text-white font-bold text-sm"><?php echo htmlspecialchars(ucwords(strtolower($nome_logado))); ?></h4>
            <span class="text-[10px] bg-indigo-600 text-white px-2 py-0.5 rounded uppercase font-bold mt-1 inline-block"><?php echo $funcao_exibicao; ?></span>
        </div>
        <nav class="flex flex-col gap-2">
            <a href="painel.php" class="p-3 rounded-lg hover:bg-slate-800 transition"><i class="fa-solid fa-chart-line w-6"></i> Dashboard</a>

            <?php if ($is_admin): ?>
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mt-4 mb-1 px-3">Gestão Nacional</div>
                <a href="gerenciar_usuarios.php" class="p-3 rounded-lg hover:bg-slate-800 transition"><i class="fa-solid fa-users-gear w-6"></i> Gerenciar Usuários</a>
                <a href="auditoria.php" class="p-3 rounded-lg hover:bg-slate-800 transition"><i class="fa-solid fa-list-check w-6"></i> Auditoria</a>

            <?php endif; ?>

            <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mt-4 mb-1 px-3">Clínico</div>
            <a href="gerenciar_pacientes.php" class="p-3 rounded-lg hover:bg-slate-800 transition"><i class="fa-solid fa-bed-pulse w-6"></i> Pacientes</a>
            <a href="agenda.php" class="p-3 rounded-lg hover:bg-slate-800 transition"><i class="fa-solid fa-calendar-check w-6"></i> Agenda</a>
            <a href="relatorios_recebidos.php" class="p-3 rounded-lg hover:bg-slate-800 transition flex justify-between items-center">
                <div><i class="fa-solid fa-inbox w-6"></i> Caixa de Entrada</div>
                <?php if ($total_nao_lidos > 0): ?><span class="bg-rose-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full"><?php echo $total_nao_lidos; ?></span><?php endif; ?>
            </a>
            <a href="relatorios.php" class="p-3 rounded-lg bg-indigo-600 text-white font-bold"><i class="fa-solid fa-magnifying-glass-chart w-6"></i> Relatórios</a>

            <div class="mt-auto border-t border-slate-800 pt-4">
                <a href="sair.php" class="text-rose-400 p-3 font-bold hover:bg-slate-800 rounded-lg"><i class="fa-solid fa-right-from-bracket w-6"></i> Sair</a>
            </div>
        </nav>
    </aside>

    <main class="flex-1 p-8 overflow-y-auto ml-0 md:ml-0">
        <div class="mb-6 flex flex-col xl:flex-row xl:justify-between xl:items-end gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-900">Centro de Relatórios</h1>
                <p class="text-sm text-slate-500 mt-1">Gere dossiês ou analise a produtividade da sua hierarquia.</p>
            </div>
            <div class="bg-slate-200 p-1 rounded-xl inline-flex overflow-x-auto">
                <button onclick="mudarAba('dossies')" class="px-4 py-2 rounded-lg text-sm font-bold whitespace-nowrap <?php echo $aba_ativa === 'dossies' ? 'bg-indigo-600 text-white shadow' : 'text-slate-600 hover:text-slate-900'; ?> transition-all">Dossiês & Partilha</button>
                <button onclick="mudarAba('produtividade')" class="px-4 py-2 rounded-lg text-sm font-bold whitespace-nowrap <?php echo $aba_ativa === 'produtividade' ? 'bg-indigo-600 text-white shadow' : 'text-slate-600 hover:text-slate-900'; ?> transition-all">Produtividade Clínica</button>
            </div>
        </div>

        <?php if (!empty($mensagem_compartilhar)): ?>
            <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl mb-6 font-bold border border-emerald-200 shadow-sm"><i class="fa-solid fa-circle-check mr-2"></i> <?php echo $mensagem_compartilhar; ?></div>
        <?php endif; ?>

        <div id="tab_dossies" class="<?php echo $aba_ativa === 'dossies' ? '' : 'hidden'; ?>">
            <div class="flex justify-end mb-4">
                <button onclick="abrirModalCompartilharGeral()" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2 rounded-xl font-bold text-sm shadow-md transition-all flex items-center gap-2"><i class="fa-solid fa-share-nodes"></i> Partilhar Relatório</button>
            </div>

            <form method="GET" id="formRelatorio" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm mb-6 flex flex-wrap gap-4 items-end">
                <input type="hidden" name="aba" value="dossies">
                <input type="hidden" name="acao" id="acao_input" value="visualizar">

                <?php if ($is_admin): ?>
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-[10px] font-bold text-indigo-500 uppercase mb-2">Área de Visualização</label>
                        <select name="filtro_estado" class="select2-estados w-full">
                            <option value="TODOS" <?php if ($filtro_estado == 'TODOS') echo 'selected'; ?>>Selecione o estado</option>
                            <option value="AC" <?php if ($filtro_estado == 'AC') echo 'selected'; ?>>Acre (AC)</option>
                            <option value="AL" <?php if ($filtro_estado == 'AL') echo 'selected'; ?>>Alagoas (AL)</option>
                            <option value="AP" <?php if ($filtro_estado == 'AP') echo 'selected'; ?>>Amapá (AP)</option>
                            <option value="AM" <?php if ($filtro_estado == 'AM') echo 'selected'; ?>>Amazonas (AM)</option>
                            <option value="BA" <?php if ($filtro_estado == 'BA') echo 'selected'; ?>>Bahia (BA)</option>
                            <option value="CE" <?php if ($filtro_estado == 'CE') echo 'selected'; ?>>Ceará (CE)</option>
                            <option value="DF" <?php if ($filtro_estado == 'DF') echo 'selected'; ?>>Distrito Federal (DF)</option>
                            <option value="ES" <?php if ($filtro_estado == 'ES') echo 'selected'; ?>>Espírito Santo (ES)</option>
                            <option value="GO" <?php if ($filtro_estado == 'GO') echo 'selected'; ?>>Goiás (GO)</option>
                            <option value="MA" <?php if ($filtro_estado == 'MA') echo 'selected'; ?>>Maranhão (MA)</option>
                            <option value="MT" <?php if ($filtro_estado == 'MT') echo 'selected'; ?>>Mato Grosso (MT)</option>
                            <option value="MS" <?php if ($filtro_estado == 'MS') echo 'selected'; ?>>Mato Grosso do Sul (MS)</option>
                            <option value="MG" <?php if ($filtro_estado == 'MG') echo 'selected'; ?>>Minas Gerais (MG)</option>
                            <option value="PA" <?php if ($filtro_estado == 'PA') echo 'selected'; ?>>Pará (PA)</option>
                            <option value="PB" <?php if ($filtro_estado == 'PB') echo 'selected'; ?>>Paraíba (PB)</option>
                            <option value="PR" <?php if ($filtro_estado == 'PR') echo 'selected'; ?>>Paraná (PR)</option>
                            <option value="PE" <?php if ($filtro_estado == 'PE') echo 'selected'; ?>>Pernambuco (PE)</option>
                            <option value="PI" <?php if ($filtro_estado == 'PI') echo 'selected'; ?>>Piauí (PI)</option>
                            <option value="RJ" <?php if ($filtro_estado == 'RJ') echo 'selected'; ?>>Rio de Janeiro (RJ)</option>
                            <option value="RN" <?php if ($filtro_estado == 'RN') echo 'selected'; ?>>Rio Grande do Norte (RN)</option>
                            <option value="RS" <?php if ($filtro_estado == 'RS') echo 'selected'; ?>>Rio Grande do Sul (RS)</option>
                            <option value="RO" <?php if ($filtro_estado == 'RO') echo 'selected'; ?>>Rondônia (RO)</option>
                            <option value="RR" <?php if ($filtro_estado == 'RR') echo 'selected'; ?>>Roraima (RR)</option>
                            <option value="SC" <?php if ($filtro_estado == 'SC') echo 'selected'; ?>>Santa Catarina (SC)</option>
                            <option value="SP" <?php if ($filtro_estado == 'SP') echo 'selected'; ?>>São Paulo (SP)</option>
                            <option value="SE" <?php if ($filtro_estado == 'SE') echo 'selected'; ?>>Sergipe (SE)</option>
                            <option value="TO" <?php if ($filtro_estado == 'TO') echo 'selected'; ?>>Tocantins (TO)</option>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="flex-1 min-w-[150px]">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Categoria *</label>
                    <select name="busca_tipo" required class="w-full p-2 bg-slate-50 border border-slate-200 rounded-lg text-sm outline-none h-[42px]">
                        <option value="" disabled <?php if (empty($busca_tipo)) echo 'selected'; ?>> Selecione o Perfil</option>
                        <?php if ($is_admin): ?><option value="Super_Usuario" <?php if ($busca_tipo == 'Super_Usuario') echo 'selected'; ?>>Super Usuários</option><?php endif; ?>
                        <?php if ($is_admin || $is_super): ?><option value="Coordenador" <?php if ($busca_tipo == 'Coordenador') echo 'selected'; ?>>Coordenadores</option><?php endif; ?>
                        <?php if ($is_admin || $is_super || $is_coord): ?><option value="Monitor" <?php if ($busca_tipo == 'Monitor') echo 'selected'; ?>>Monitores</option><?php endif; ?>
                        <option value="Paciente" <?php if ($busca_tipo == 'Paciente') echo 'selected'; ?>>Pacientes</option>
                    </select>
                </div>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Procurar por Nome ou ID</label>
                    <input type="text" name="busca_termo" value="<?php echo htmlspecialchars($busca_termo); ?>" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm outline-none h-[42px]">
                </div>
                <button type="button" onclick="submeterForm('visualizar')" class="bg-slate-800 hover:bg-slate-900 text-white px-6 py-2.5 rounded-lg font-bold text-sm shadow-md transition-all whitespace-nowrap h-[42px]"><i class="fa-solid fa-eye mr-2"></i> Exibir</button>
            </form>

            <?php if (!empty($busca_tipo)): ?>
                <div class="flex justify-between items-end mb-4">
                    <h3 class="font-bold text-slate-800">Resultados: <span class="text-slate-500 font-medium"><?php echo count($resultados); ?> registos</span></h3>
                    <?php if (count($resultados) > 0): ?>
                        <div class="flex gap-2">
                            <button type="button" onclick="submeterForm('csv')" class="px-4 py-2 bg-white border border-slate-200 text-slate-700 text-sm font-bold rounded-lg shadow-sm hover:bg-slate-50"><i class="fa-solid fa-file-csv text-blue-600 mr-1"></i> CSV</button>
                            <button type="button" onclick="gerarPDFReal()" class="px-4 py-2 bg-emerald-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-emerald-700"><i class="fa-solid fa-file-pdf mr-1"></i> PDF</button>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left whitespace-nowrap" id="tabela-dados-relatorio">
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
                                <?php if (count($resultados) > 0): ?>
                                    <?php foreach ($resultados as $row): ?>
                                        <tr class="hover:bg-slate-50">
                                            <td class="p-4 font-bold text-slate-400">#<?php echo $row['id']; ?></td>
                                            <td class="p-4 text-slate-600 font-medium"><?php echo htmlspecialchars($row['tipo']); ?></td>
                                            <td class="p-4 font-bold text-slate-800"><?php echo htmlspecialchars($row['nome']); ?></td>
                                            <td class="p-4 text-slate-600 font-bold"><?php echo htmlspecialchars($row['estado'] ?? 'N/I'); ?></td>
                                            <td class="p-4 text-indigo-600 font-medium"><?php echo htmlspecialchars($row['nome_monitor'] ?? 'Matriz/Global'); ?></td>
                                            <td class="p-4 text-center" data-html2canvas-ignore="true">
                                                <button onclick="abrirModal(<?php echo htmlspecialchars(json_encode($row)); ?>)" class="bg-slate-100 hover:bg-slate-200 text-indigo-600 px-3 py-1.5 rounded-lg text-xs font-bold transition"><i class="fa-solid fa-folder-open"></i></button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="p-8 text-center text-slate-400">Nenhum registo encontrado nesta hierarquia.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div id="tab_produtividade" class="<?php echo $aba_ativa === 'produtividade' ? '' : 'hidden'; ?>">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 flex justify-center items-center text-xl"><i class="fa-solid fa-check"></i></div>
                    <div>
                        <p class="text-[10px] font-bold text-slate-400 uppercase">Atendimentos Concluídos</p>
                        <h3 class="text-2xl font-black text-slate-800"><?php echo $total_concluidos; ?></h3>
                    </div>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-blue-100 text-blue-600 flex justify-center items-center text-xl"><i class="fa-solid fa-calendar-check"></i></div>
                    <div>
                        <p class="text-[10px] font-bold text-slate-400 uppercase">Agendados</p>
                        <h3 class="text-2xl font-black text-slate-800"><?php echo $total_agendados; ?></h3>
                    </div>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-indigo-100 text-indigo-600 flex justify-center items-center text-xl"><i class="fa-solid fa-notes-medical"></i></div>
                    <div>
                        <p class="text-[10px] font-bold text-slate-400 uppercase">Total do Período</p>
                        <h3 class="text-2xl font-black text-slate-800"><?php echo count($resultados_produtividade); ?></h3>
                    </div>
                </div>
            </div>

            <form method="GET" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm mb-6 flex flex-wrap gap-4 items-end">
                <input type="hidden" name="aba" value="produtividade">
                <?php if ($is_admin): ?>
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-[10px] font-bold text-indigo-500 uppercase mb-2">Área de Visualização</label>
                        <select name="filtro_estado" class="select2-estados w-full">
                            <option value="TODOS" <?php if ($filtro_estado == 'TODOS') echo 'selected'; ?>>Selecione o estado</option>
                            <option value="AC" <?php if ($filtro_estado == 'AC') echo 'selected'; ?>>Acre (AC)</option>
                            <option value="AL" <?php if ($filtro_estado == 'AL') echo 'selected'; ?>>Alagoas (AL)</option>
                            <option value="AP" <?php if ($filtro_estado == 'AP') echo 'selected'; ?>>Amapá (AP)</option>
                            <option value="AM" <?php if ($filtro_estado == 'AM') echo 'selected'; ?>>Amazonas (AM)</option>
                            <option value="BA" <?php if ($filtro_estado == 'BA') echo 'selected'; ?>>Bahia (BA)</option>
                            <option value="CE" <?php if ($filtro_estado == 'CE') echo 'selected'; ?>>Ceará (CE)</option>
                            <option value="DF" <?php if ($filtro_estado == 'DF') echo 'selected'; ?>>Distrito Federal (DF)</option>
                            <option value="ES" <?php if ($filtro_estado == 'ES') echo 'selected'; ?>>Espírito Santo (ES)</option>
                            <option value="GO" <?php if ($filtro_estado == 'GO') echo 'selected'; ?>>Goiás (GO)</option>
                            <option value="MA" <?php if ($filtro_estado == 'MA') echo 'selected'; ?>>Maranhão (MA)</option>
                            <option value="MT" <?php if ($filtro_estado == 'MT') echo 'selected'; ?>>Mato Grosso (MT)</option>
                            <option value="MS" <?php if ($filtro_estado == 'MS') echo 'selected'; ?>>Mato Grosso do Sul (MS)</option>
                            <option value="MG" <?php if ($filtro_estado == 'MG') echo 'selected'; ?>>Minas Gerais (MG)</option>
                            <option value="PA" <?php if ($filtro_estado == 'PA') echo 'selected'; ?>>Pará (PA)</option>
                            <option value="PB" <?php if ($filtro_estado == 'PB') echo 'selected'; ?>>Paraíba (PB)</option>
                            <option value="PR" <?php if ($filtro_estado == 'PR') echo 'selected'; ?>>Paraná (PR)</option>
                            <option value="PE" <?php if ($filtro_estado == 'PE') echo 'selected'; ?>>Pernambuco (PE)</option>
                            <option value="PI" <?php if ($filtro_estado == 'PI') echo 'selected'; ?>>Piauí (PI)</option>
                            <option value="RJ" <?php if ($filtro_estado == 'RJ') echo 'selected'; ?>>Rio de Janeiro (RJ)</option>
                            <option value="RN" <?php if ($filtro_estado == 'RN') echo 'selected'; ?>>Rio Grande do Norte (RN)</option>
                            <option value="RS" <?php if ($filtro_estado == 'RS') echo 'selected'; ?>>Rio Grande do Sul (RS)</option>
                            <option value="RO" <?php if ($filtro_estado == 'RO') echo 'selected'; ?>>Rondônia (RO)</option>
                            <option value="RR" <?php if ($filtro_estado == 'RR') echo 'selected'; ?>>Roraima (RR)</option>
                            <option value="SC" <?php if ($filtro_estado == 'SC') echo 'selected'; ?>>Santa Catarina (SC)</option>
                            <option value="SP" <?php if ($filtro_estado == 'SP') echo 'selected'; ?>>São Paulo (SP)</option>
                            <option value="SE" <?php if ($filtro_estado == 'SE') echo 'selected'; ?>>Sergipe (SE)</option>
                            <option value="TO" <?php if ($filtro_estado == 'TO') echo 'selected'; ?>>Tocantins (TO)</option>
                        </select>
                    </div>
                <?php endif; ?>

                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Data Início</label>
                    <input type="date" name="data_inicio" value="<?php echo $data_inicio; ?>" class="bg-slate-50 border border-slate-200 rounded-lg px-4 py-2 text-sm outline-none h-[42px]">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Data Fim</label>
                    <input type="date" name="data_fim" value="<?php echo $data_fim; ?>" class="bg-slate-50 border border-slate-200 rounded-lg px-4 py-2 text-sm outline-none h-[42px]">
                </div>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2.5 rounded-lg font-bold text-sm shadow-md transition-all whitespace-nowrap h-[42px]">Filtrar</button>
                <button type="button" onclick="gerarCSVProdutividade()" class="bg-slate-200 hover:bg-slate-300 text-slate-700 px-4 py-2.5 rounded-lg font-bold text-sm transition-all ml-auto whitespace-nowrap h-[42px]"><i class="fa-solid fa-file-csv mr-2 text-blue-600"></i> Exportar</button>
            </form>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden overflow-x-auto">
                <table class="w-full text-sm text-left whitespace-nowrap" id="tabela-produtividade">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold border-b border-slate-200">
                        <tr>
                            <th class="p-4">Data/Hora</th>
                            <th class="p-4">Profissional (Monitor)</th>
                            <th class="p-4">Paciente</th>
                            <th class="p-4">Estado (UF)</th>
                            <th class="p-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (count($resultados_produtividade) > 0): ?>
                            <?php foreach ($resultados_produtividade as $row): ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="p-4 font-bold text-indigo-600"><?php echo date('d/m/Y H:i', strtotime($row['data_compromisso'] . ' ' . $row['horario_compromisso'])); ?></td>
                                    <td class="p-4 text-slate-700 font-medium"><?php echo htmlspecialchars($row['profissional_nome']); ?></td>
                                    <td class="p-4 font-bold text-slate-800"><?php echo htmlspecialchars($row['paciente_nome']); ?></td>
                                    <td class="p-4 text-slate-500 font-bold"><?php echo htmlspecialchars($row['paciente_estado'] ?? 'N/I'); ?></td>
                                    <td class="p-4">
                                        <span class="px-2 py-1 rounded-full text-[10px] font-bold <?php echo $row['status'] === 'Concluido' ? 'bg-emerald-100 text-emerald-700' : ($row['status'] === 'Agendado' ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-600'); ?>">
                                            <?php echo $row['status']; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="p-8 text-center text-slate-400">Nenhum atendimento registado.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div id="modalDetalhes" class="modal">
        <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl overflow-hidden flex flex-col">
            <div class="p-5 bg-slate-900 text-white flex justify-between items-center">
                <h3 class="font-bold text-lg"><i class="fa-regular fa-id-card mr-2 text-indigo-400"></i> Dossiê Clínico</h3>
                <button onclick="fecharModal()" class="text-slate-400 hover:text-white transition"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <div class="p-6 bg-slate-50 text-sm">
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div class="bg-white p-3 border border-slate-200 rounded-lg shadow-sm"><span class="block text-xs font-bold uppercase text-slate-400 mb-1">Nome</span><strong class="text-slate-800 text-base" id="d_nome"></strong></div>
                    <div class="bg-white p-3 border border-slate-200 rounded-lg shadow-sm"><span class="block text-xs font-bold uppercase text-slate-400 mb-1">CPF</span><strong class="text-slate-800 text-base" id="d_cpf"></strong></div>
                    <div class="bg-white p-3 border border-slate-200 rounded-lg shadow-sm"><span class="block text-xs font-bold uppercase text-slate-400 mb-1">Localização</span><strong class="text-slate-800" id="d_local"></strong></div>
                    <div class="bg-white p-3 border border-slate-200 rounded-lg shadow-sm"><span class="block text-xs font-bold uppercase text-slate-400 mb-1">Supervisor</span><strong class="text-indigo-600" id="d_super"></strong></div>
                </div>
            </div>
            <div class="p-4 border-t border-slate-200 bg-white flex justify-between items-center">
                <div class="flex gap-2">
                    <button onclick="gerarCSVDossie()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 text-xs font-bold rounded-lg transition"><i class="fa-solid fa-file-csv text-blue-600 mr-1"></i> CSV</button>
                    <button onclick="gerarPDFDossie()" class="px-4 py-2 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700 text-xs font-bold rounded-lg transition"><i class="fa-solid fa-file-pdf text-red-500 mr-1"></i> PDF</button>
                </div>
                <div class="flex gap-2">
                    <button onclick="abrirModalCompartilharIndividual()" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg shadow-sm transition"><i class="fa-solid fa-share mr-1"></i> Partilhar</button>
                    <button onclick="fecharModal()" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-lg transition">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <div id="modalCompartilhar" class="modal">
        <div class="bg-white w-full max-w-xl rounded-2xl shadow-2xl overflow-hidden flex flex-col">
            <div class="p-5 bg-indigo-600 text-white flex justify-between items-center">
                <h3 class="font-bold text-lg"><i class="fa-solid fa-share-nodes mr-2"></i> Partilhar Relatório</h3>
                <button onclick="fecharModalCompartilhar()" class="text-indigo-200 hover:text-white"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="paciente_id" id="input_paciente_id" value="">
                <div class="p-6 bg-slate-50">
                    <p class="text-xs text-slate-500 mb-4">Selecione os colaboradores autorizados.</p>
                    <label class="block text-xs font-bold text-slate-700 mb-2 uppercase">Destinatários Permitidos</label>
                    <select name="destinatarios[]" id="select_destinatarios" multiple="multiple" required class="w-full text-sm">
                        <?php foreach ($destinatarios as $dest): ?>
                            <option value="<?php echo $dest['id']; ?>">[#<?php echo $dest['id']; ?>] <?php echo htmlspecialchars($dest['nome']); ?> - <?php echo htmlspecialchars($dest['tipo']); ?> (<?php echo htmlspecialchars($dest['estado'] ?? '-'); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="p-4 border-t border-slate-200 bg-white flex justify-end gap-3">
                    <button type="button" onclick="fecharModalCompartilhar()" class="px-5 py-2.5 bg-slate-200 text-slate-700 hover:bg-slate-300 text-sm font-bold rounded-lg transition">Cancelar</button>
                    <button type="submit" name="btn_compartilhar" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-lg shadow transition"><i class="fa-solid fa-paper-plane mr-2"></i> Enviar Dossiê</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function mudarAba(abaDestino) {
            let url = new URL(window.location.href);
            url.searchParams.set('aba', abaDestino);
            window.location.href = url.href;
        }

        $(document).ready(function() {
            $('#select_destinatarios').select2({
                placeholder: "Pesquise por Nome ou Cargo...",
                allowClear: true,
                width: '100%'
            });
            $('.select2-estados').select2({
                placeholder: "Selecione o Estado...",
                width: '100%'
            });
        });

        function submeterForm(acao) {
            document.getElementById('acao_input').value = acao;
            document.getElementById('formRelatorio').submit();
        }

        function gerarPDFReal() {
            const {
                jsPDF
            } = window.jspdf;
            const doc = new jsPDF('l', 'pt', 'a4');
            doc.setFontSize(16);
            doc.text("Relatório Global - Dossiês", 40, 40);
            doc.autoTable({
                html: '#tabela-dados-relatorio',
                startY: 60,
                theme: 'striped',
                headStyles: {
                    fillColor: [79, 70, 229],
                    textColor: 255,
                    fontSize: 8
                },
                bodyStyles: {
                    fontSize: 8,
                    textColor: 50
                }
            });
            doc.save('Relatorio_Dossies.pdf');
        }

        const modal = document.getElementById('modalDetalhes');
        let currentDossier = {};

        function abrirModal(dados) {
            currentDossier = dados;
            document.getElementById('d_nome').textContent = dados.nome || 'N/I';
            document.getElementById('d_cpf').textContent = dados.cpf || 'N/I';
            document.getElementById('d_local').textContent = (dados.cidade || 'N/I') + ' / ' + (dados.estado || 'N/I');
            document.getElementById('d_super').textContent = dados.nome_monitor || 'Matriz';
            modal.classList.add('active');
        }

        function fecharModal() {
            modal.classList.remove('active');
        }

        function gerarPDFDossie() {
            const {
                jsPDF
            } = window.jspdf;
            const doc = new jsPDF('p', 'pt', 'a4');
            doc.setFontSize(18);
            doc.text("Dossiê Clínico", 40, 40);
            doc.setFontSize(12);
            doc.text("Nome: " + currentDossier.nome, 40, 70);
            doc.text("Tipo: " + currentDossier.tipo, 40, 90);
            doc.save('Dossie_' + currentDossier.nome + '.pdf');
        }

        function gerarCSVDossie() {
            let csv = `Nome,${currentDossier.nome}\nTipo,${currentDossier.tipo}`;
            const blob = new Blob([csv], {
                type: 'text/csv'
            });
            const a = document.createElement('a');
            a.setAttribute('href', window.URL.createObjectURL(blob));
            a.setAttribute('download', 'Dossie_' + currentDossier.nome + '.csv');
            a.click();
        }

        function gerarCSVProdutividade() {
            let table = document.getElementById("tabela-produtividade");
            let rows = table.querySelectorAll("tr");
            let csv = [];
            for (let i = 0; i < rows.length; i++) {
                let row = [],
                    cols = rows[i].querySelectorAll("td, th");
                for (let j = 0; j < cols.length; j++) row.push('"' + cols[j].innerText.replace(/"/g, '""') + '"');
                csv.push(row.join(","));
            }
            const blob = new Blob([csv.join("\n")], {
                type: 'text/csv;charset=utf-8;'
            });
            const a = document.createElement("a");
            a.href = URL.createObjectURL(blob);
            a.setAttribute("download", "Produtividade_Clinica.csv");
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        }

        const modalCompartilhar = document.getElementById('modalCompartilhar');

        function abrirModalCompartilharGeral() {
            document.getElementById('input_paciente_id').value = '';
            $('#select_destinatarios').val(null).trigger('change');
            fecharModal();
            modalCompartilhar.classList.add('active');
        }

        function abrirModalCompartilharIndividual() {
            document.getElementById('input_paciente_id').value = currentDossier.id;
            $('#select_destinatarios').val(null).trigger('change');
            fecharModal();
            modalCompartilhar.classList.add('active');
        }

        function fecharModalCompartilhar() {
            modalCompartilhar.classList.remove('active');
        }
    </script>
</body>

</html>