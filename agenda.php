<?php

declare(strict_types=1);

include('conexao.php');
include('proteger.php');

exigirPerfis(['Paciente', 'Monitor', 'Coordenador', 'Super_Usuario', 'Administrador_Global']);

$id_logado = (int)($_SESSION['id'] ?? 0);
$tipo_logado = $_SESSION['tipo'] ?? '';
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$ip_usuario = $_SERVER['REMOTE_ADDR'] ?? '';
$mensagem = '';

if (empty($_SESSION['csrf_token_agenda'])) {
    $_SESSION['csrf_token_agenda'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token_agenda'];

function e($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

function registrarAuditoriaAgenda(mysqli $conn, int $usuario_id, string $acao, string $detalhes, string $ip): void
{
    $stmt = $conn->prepare("INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("isss", $usuario_id, $acao, $detalhes, $ip);
        $stmt->execute();
        $stmt->close();
    }
}

function buscarIdsDescendentes(mysqli $conn, array $ids_iniciais): array
{
    $visitados = [];
    $fila = array_values(array_unique(array_map('intval', $ids_iniciais)));

    while (!empty($fila)) {
        $ids_para_buscar = [];
        foreach ($fila as $id) {
            if ($id > 0 && !in_array($id, $visitados, true)) {
                $visitados[] = $id;
                $ids_para_buscar[] = $id;
            }
        }

        if (empty($ids_para_buscar)) {
            break;
        }

        $in = implode(',', $ids_para_buscar);
        $sql = "SELECT id FROM usuarios WHERE superior_id IN ($in) AND deleted_at IS NULL";
        $res = $conn->query($sql);
        $fila = [];

        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $novo_id = (int)$row['id'];
                if ($novo_id > 0 && !in_array($novo_id, $visitados, true)) {
                    $fila[] = $novo_id;
                }
            }
        }
    }

    return array_values(array_filter($visitados, fn($id) => $id > 0));
}

function obterPacientesPermitidos(mysqli $conn, int $id_logado, string $tipo_logado): array
{
    if ($tipo_logado === 'Administrador_Global') {
        $ids = [];
        $res = $conn->query("SELECT id FROM usuarios WHERE tipo = 'Paciente' AND deleted_at IS NULL");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $ids[] = (int)$row['id'];
            }
        }
        return $ids;
    }

    if ($tipo_logado === 'Paciente') {
        return [$id_logado];
    }

    $responsaveis = buscarIdsDescendentes($conn, [$id_logado]);
    if (empty($responsaveis)) {
        return [];
    }

    $in = implode(',', array_map('intval', $responsaveis));
    $ids = [];
    $sql = "SELECT id FROM usuarios WHERE tipo = 'Paciente' AND deleted_at IS NULL AND superior_id IN ($in)";
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $ids[] = (int)$row['id'];
        }
    }

    return $ids;
}

function statusClasseAgenda(string $status): string
{
    return match ($status) {
        'Concluido' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
        'Cancelado' => 'bg-rose-100 text-rose-700 border-rose-200',
        default => 'bg-blue-100 text-blue-700 border-blue-200',
    };
}

$conn->query("CREATE TABLE IF NOT EXISTS agenda (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    profissional_id INT NOT NULL,
    data_compromisso DATE NOT NULL,
    horario_compromisso TIME NOT NULL,
    descricao TEXT NULL,
    status VARCHAR(20) DEFAULT 'Agendado',
    data_criacao DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_paciente_id (paciente_id),
    INDEX idx_profissional_id (profissional_id),
    INDEX idx_data_hora (data_compromisso, horario_compromisso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

$check_status = $conn->query("SHOW COLUMNS FROM agenda LIKE 'status'");
if ($check_status && $check_status->num_rows === 0) {
    $conn->query("ALTER TABLE agenda ADD COLUMN status VARCHAR(20) DEFAULT 'Agendado'");
}

$check_descricao = $conn->query("SHOW COLUMNS FROM agenda LIKE 'descricao'");
if ($check_descricao && $check_descricao->num_rows === 0) {
    $conn->query("ALTER TABLE agenda ADD COLUMN descricao TEXT NULL");
}

$pacientes_permitidos = obterPacientesPermitidos($conn, $id_logado, $tipo_logado);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_agenda'], $_POST['acao']) && $tipo_logado !== 'Paciente' && $tipo_logado !== 'Administrador_Global') {
    $csrf_recebido = $_POST['csrf_token'] ?? '';
    if (!hash_equals($csrf_token, $csrf_recebido)) {
        $mensagem = "<div class='bg-rose-50 text-rose-700 border border-rose-200 p-4 rounded-xl mb-6 font-bold'>Requisição inválida. Atualize a página e tente novamente.</div>";
    } else {
        $id_agenda = (int)$_POST['id_agenda'];
        $acao = $_POST['acao'] ?? '';
        $acoes_validas = ['Concluido', 'Cancelado'];

        if ($id_agenda > 0 && in_array($acao, $acoes_validas, true) && !empty($pacientes_permitidos)) {
            $in_pacientes = implode(',', array_map('intval', $pacientes_permitidos));
            $sql_update = "UPDATE agenda SET status = ? WHERE id = ? AND paciente_id IN ($in_pacientes)";
            $stmt = $conn->prepare($sql_update);
            if ($stmt) {
                $stmt->bind_param("si", $acao, $id_agenda);
                $stmt->execute();
                if ($stmt->affected_rows > 0) {
                    registrarAuditoriaAgenda($conn, $id_logado, 'Atualização de Agendamento', "Alterou status do agendamento #$id_agenda para $acao", $ip_usuario);
                    $mensagem = "<div class='bg-emerald-50 text-emerald-700 border border-emerald-200 p-4 rounded-xl mb-6 font-bold'>Status do agendamento atualizado com sucesso.</div>";
                } else {
                    $mensagem = "<div class='bg-amber-50 text-amber-700 border border-amber-200 p-4 rounded-xl mb-6 font-bold'>Agendamento não encontrado dentro da sua estrutura.</div>";
                }
                $stmt->close();
            }
        }
    }
}

$agenda = [];
if (!empty($pacientes_permitidos)) {
    $in_pacientes = implode(',', array_map('intval', $pacientes_permitidos));
    $sql = "SELECT a.*, p.nome AS paciente_nome, p.cpf AS paciente_cpf, p.estado AS paciente_estado, p.cidade AS paciente_cidade,
                   prof.nome AS profissional_nome, prof.tipo AS profissional_tipo
            FROM agenda a
            JOIN usuarios p ON a.paciente_id = p.id
            JOIN usuarios prof ON a.profissional_id = prof.id
            WHERE a.paciente_id IN ($in_pacientes)
              AND p.deleted_at IS NULL
            ORDER BY a.data_compromisso ASC, a.horario_compromisso ASC";
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $agenda[] = $row;
        }
    }
}

$foto_atual = 'img/default-avatar.png';
$stmt_foto = $conn->prepare("SELECT foto FROM usuarios WHERE id = ? LIMIT 1");
if ($stmt_foto) {
    $stmt_foto->bind_param("i", $id_logado);
    $stmt_foto->execute();
    $res_foto = $stmt_foto->get_result();
    if ($res_foto && $row = $res_foto->fetch_assoc()) {
        if (!empty($row['foto']) && file_exists($row['foto'])) {
            $foto_atual = $row['foto'];
        }
    }
    $stmt_foto->close();
}

$qtd_nao_lidas = 0;
$stmt_notif = $conn->prepare("SELECT COUNT(id) AS total FROM notificacoes WHERE destinatario_id = ? AND lida = 0");
if ($stmt_notif) {
    $stmt_notif->bind_param("i", $id_logado);
    $stmt_notif->execute();
    $res_notif = $stmt_notif->get_result();
    if ($res_notif && $row = $res_notif->fetch_assoc()) {
        $qtd_nao_lidas = (int)$row['total'];
    }
    $stmt_notif->close();
}

$pode_criar_agendamento = in_array($tipo_logado, ['Super_Usuario', 'Coordenador', 'Monitor'], true);
$pode_alterar_status = in_array($tipo_logado, ['Super_Usuario', 'Coordenador', 'Monitor'], true);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda Clínica</title>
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

        .modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 60;
            background: rgba(15, 23, 42, .65);
            backdrop-filter: blur(4px);
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .modal.active {
            display: flex;
        }
    </style>
</head>

<body class="flex min-h-screen text-slate-800">
    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden backdrop-blur-sm"></div>

    <aside id="sidebar" class="w-[280px] bg-[#0f172a] text-slate-300 flex flex-col h-screen fixed left-0 top-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 shadow-2xl">
        <div class="p-6 text-center border-b border-slate-800 relative">
            <button id="btn-close-menu" class="absolute top-4 right-4 text-slate-400 hover:text-white md:hidden"><i class="fa-solid fa-xmark text-2xl"></i></button>
            <img src="<?php echo e($foto_atual); ?>" class="w-16 h-16 mx-auto rounded-full object-cover mb-2 border-2 border-slate-600">
            <h4 class="text-white text-sm font-bold"><?php echo e($nome_logado); ?></h4>
            <span class="text-[10px] bg-cyan-600 text-white px-3 py-1 rounded-full uppercase font-bold inline-block mt-1"><?php echo e(str_replace('_', ' ', $tipo_logado)); ?></span>
        </div>

        <nav class="flex-1 overflow-y-auto p-4 flex flex-col gap-1.5 custom-scrollbar">
            <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-house w-5 text-center"></i> <span>Dashboard</span></a>
            <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-cyan-600 text-white font-bold shadow-md"><i class="fa-solid fa-calendar-check w-5 text-center"></i> <span>Agenda</span></a>
            <?php if ($tipo_logado !== 'Paciente'): ?>
                <a href="gerenciar_pacientes.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-bed-pulse w-5 text-center"></i> <span>Pacientes</span></a>
                <a href="relatorios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-chart-pie w-5 text-center"></i> <span>Relatórios</span></a>
            <?php else: ?>
                <a href="notificacoes.php" class="flex items-center justify-between px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                    <div class="flex items-center gap-3"><i class="fa-solid fa-bell w-5 text-center"></i> <span>Notificações</span></div>
                    <?php if ($qtd_nao_lidas > 0): ?><span class="bg-rose-500 text-white text-[10px] px-2 rounded-full font-bold"><?php echo $qtd_nao_lidas; ?></span><?php endif; ?>
                </a>
                <a href="meus_questionarios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-file-medical w-5 text-center"></i> <span>Meus Resultados</span></a>
            <?php endif; ?>
            <a href="perfil.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-gear w-5 text-center"></i> <span>Configurações</span></a>
        </nav>

        <div class="p-4 border-t border-slate-800">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-rose-500 hover:bg-rose-500/10 transition font-bold"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> <span>Sair</span></a>
        </div>
    </aside>

    <main class="flex-1 w-full min-h-screen p-4 md:p-8 md:ml-[280px]">
        <header class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
            <div class="flex items-center gap-4">
                <button id="btn-open-menu" class="md:hidden text-slate-700 bg-white p-2.5 rounded-lg shadow-sm border"><i class="fa-solid fa-bars text-xl"></i></button>
                <div>
                    <h1 class="text-2xl md:text-3xl font-black text-slate-900">Agenda Clínica</h1>
                    <?php if ($tipo_logado === 'Paciente'): ?>
                        <p class="text-sm text-slate-500 mt-1">Veja seus compromissos, profissional responsável e motivo do atendimento.</p>
                    <?php elseif ($tipo_logado === 'Administrador_Global'): ?>
                        <p class="text-sm text-slate-500 mt-1">Visualização geral dos agendamentos do sistema.</p>
                    <?php else: ?>
                        <p class="text-sm text-slate-500 mt-1">Gerencie os agendamentos dos pacientes dentro da sua estrutura.</p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($pode_criar_agendamento): ?>
                <a href="marcar_compromisso.php" class="w-full md:w-auto justify-center bg-cyan-600 hover:bg-cyan-700 text-white font-bold py-3 px-5 rounded-xl shadow flex items-center gap-2 transition"><i class="fa-solid fa-plus"></i> Novo Agendamento</a>
            <?php endif; ?>
        </header>

        <?php echo $mensagem; ?>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs font-black text-slate-400 uppercase tracking-wider">Total</p>
                <h2 class="text-3xl font-black text-slate-800 mt-1"><?php echo count($agenda); ?></h2>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs font-black text-slate-400 uppercase tracking-wider">Agendados</p>
                <h2 class="text-3xl font-black text-blue-700 mt-1"><?php echo count(array_filter($agenda, fn($a) => ($a['status'] ?? '') === 'Agendado')); ?></h2>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs font-black text-slate-400 uppercase tracking-wider">Concluídos</p>
                <h2 class="text-3xl font-black text-emerald-700 mt-1"><?php echo count(array_filter($agenda, fn($a) => ($a['status'] ?? '') === 'Concluido')); ?></h2>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 md:p-6 border-b border-slate-100 bg-slate-50/60 flex items-center justify-between">
                <h3 class="font-bold text-slate-800">Lista de Agendamentos</h3>
            </div>

            <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full text-sm text-left whitespace-nowrap min-w-[980px]">
                    <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[10px] font-bold text-slate-500">
                        <tr>
                            <th class="p-4 pl-6">Data/Hora</th>
                            <th class="p-4">Profissional</th>
                            <th class="p-4">Paciente</th>
                            <th class="p-4">Local</th>
                            <th class="p-4">Status</th>
                            <th class="p-4">Descrição/Motivo</th>
                            <th class="p-4 text-center pr-6">Ação</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (!empty($agenda)): ?>
                            <?php foreach ($agenda as $row): ?>
                                <?php
                                $descricao_limpa = trim((string)($row['descricao'] ?? ''));
                                $descricao_modal = $descricao_limpa !== '' ? $descricao_limpa : 'Nenhuma descrição foi registrada.';
                                $data_formatada = date('d/m/Y', strtotime($row['data_compromisso']));
                                $hora_formatada = date('H:i', strtotime($row['horario_compromisso']));
                                ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="p-4 pl-6 font-bold text-cyan-700"><?php echo $data_formatada . ' ' . $hora_formatada; ?></td>
                                    <td class="p-4 text-slate-700 font-medium"><?php echo e($row['profissional_nome']); ?></td>
                                    <td class="p-4 font-bold text-slate-800"><?php echo e($row['paciente_nome']); ?></td>
                                    <td class="p-4 text-slate-600"><?php echo e(($row['paciente_cidade'] ?: '-') . ' / ' . ($row['paciente_estado'] ?: '-')); ?></td>
                                    <td class="p-4"><span class="px-2.5 py-1 rounded-full text-[10px] font-bold border <?php echo statusClasseAgenda((string)$row['status']); ?>"><?php echo e($row['status']); ?></span></td>
                                    <td class="p-4 text-slate-600 max-w-[280px] truncate" title="<?php echo e($descricao_modal); ?>"><?php echo e($descricao_modal); ?></td>
                                    <td class="p-4 text-center pr-6">
                                        <div class="flex items-center justify-center gap-2">
                                            <button type="button"
                                                onclick="abrirModalDetalhes(this)"
                                                data-data="<?php echo e($data_formatada); ?>"
                                                data-hora="<?php echo e($hora_formatada); ?>"
                                                data-profissional="<?php echo e($row['profissional_nome']); ?>"
                                                data-paciente="<?php echo e($row['paciente_nome']); ?>"
                                                data-status="<?php echo e($row['status']); ?>"
                                                data-descricao="<?php echo e($descricao_modal); ?>"
                                                class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold transition inline-flex items-center gap-1.5 border border-slate-200">
                                                <i class="fa-solid fa-eye"></i> Detalhes
                                            </button>

                                            <?php if ($pode_alterar_status && ($row['status'] ?? '') === 'Agendado'): ?>
                                                <form method="POST" class="inline-flex gap-1" onsubmit="return confirm('Confirmar alteração do status deste agendamento?');">
                                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrf_token); ?>">
                                                    <input type="hidden" name="id_agenda" value="<?php echo (int)$row['id']; ?>">
                                                    <button name="acao" value="Concluido" class="text-emerald-600 hover:text-white border border-emerald-200 hover:bg-emerald-600 w-8 h-8 rounded-md transition" title="Concluir"><i class="fa-solid fa-check text-xs"></i></button>
                                                    <button name="acao" value="Cancelado" class="text-rose-600 hover:text-white border border-rose-200 hover:bg-rose-600 w-8 h-8 rounded-md transition" title="Cancelar"><i class="fa-solid fa-xmark text-xs"></i></button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="p-10 text-center text-slate-400">Nenhum agendamento encontrado para este perfil.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div id="modalDetalhes" class="modal">
        <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl p-6 relative max-h-[90vh] overflow-y-auto custom-scrollbar">
            <button onclick="fecharModalDetalhes()" class="absolute top-4 right-4 w-8 h-8 flex items-center justify-center bg-slate-100 hover:bg-rose-100 text-slate-500 hover:text-rose-600 rounded-full transition"><i class="fa-solid fa-xmark"></i></button>
            <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100 pr-10">
                <div class="w-12 h-12 bg-cyan-100 text-cyan-700 rounded-full flex items-center justify-center text-xl"><i class="fa-solid fa-calendar-day"></i></div>
                <div>
                    <h2 class="text-xl font-black text-slate-800">Detalhes do Agendamento</h2>
                    <p class="text-sm text-slate-500">Informações completas do compromisso</p>
                </div>
            </div>
            <div class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                        <p class="text-xs font-bold text-slate-400 uppercase mb-1">Data</p>
                        <p id="modalData" class="font-bold text-slate-700"></p>
                    </div>
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                        <p class="text-xs font-bold text-slate-400 uppercase mb-1">Horário</p>
                        <p id="modalHora" class="font-bold text-slate-700"></p>
                    </div>
                </div>
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                    <p class="text-xs font-bold text-slate-400 uppercase mb-1">Profissional</p>
                    <p id="modalProfissional" class="font-bold text-slate-700"></p>
                </div>
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                    <p class="text-xs font-bold text-slate-400 uppercase mb-1">Paciente</p>
                    <p id="modalPaciente" class="font-bold text-slate-700"></p>
                </div>
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                    <p class="text-xs font-bold text-slate-400 uppercase mb-1">Status</p>
                    <p id="modalStatus" class="font-bold text-slate-700"></p>
                </div>
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase mb-2">Descrição/Motivo</p>
                    <div id="modalDescricao" class="bg-cyan-50/60 p-4 rounded-xl border border-cyan-100 text-sm text-slate-700 leading-relaxed min-h-[90px] whitespace-pre-wrap"></div>
                </div>
            </div>
            <div class="mt-6 pt-4 border-t border-slate-100 flex justify-end"><button onclick="fecharModalDetalhes()" class="px-6 py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-lg transition shadow-md">Fechar</button></div>
        </div>
    </div>

    <script>
        function abrirModalDetalhes(botao) {
            document.getElementById('modalData').innerText = botao.dataset.data || '-';
            document.getElementById('modalHora').innerText = botao.dataset.hora || '-';
            document.getElementById('modalProfissional').innerText = botao.dataset.profissional || '-';
            document.getElementById('modalPaciente').innerText = botao.dataset.paciente || '-';
            document.getElementById('modalStatus').innerText = botao.dataset.status || '-';
            document.getElementById('modalDescricao').innerText = botao.dataset.descricao || 'Nenhuma descrição foi registrada.';
            document.getElementById('modalDetalhes').classList.add('active');
            document.body.classList.add('overflow-hidden');
        }

        function fecharModalDetalhes() {
            document.getElementById('modalDetalhes').classList.remove('active');
            document.body.classList.remove('overflow-hidden');
        }
        document.getElementById('modalDetalhes')?.addEventListener('click', function(e) {
            if (e.target === this) fecharModalDetalhes();
        });

        document.getElementById('btn-open-menu')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.remove('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        });
        document.getElementById('btn-close-menu')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        });
        document.getElementById('sidebar-overlay')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        });
    </script>
</body>

</html>