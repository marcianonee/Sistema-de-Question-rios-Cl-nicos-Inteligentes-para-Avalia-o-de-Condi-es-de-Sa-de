<?php

declare(strict_types=1);

include('conexao.php');
include('proteger.php');

exigirPerfis(['Super_Usuario', 'Coordenador', 'Monitor']);

$id_logado = (int)($_SESSION['id'] ?? 0);
$tipo_logado = $_SESSION['tipo'] ?? '';
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$ip_usuario = $_SERVER['REMOTE_ADDR'] ?? '';
$mensagem = '';

if (empty($_SESSION['csrf_token_marcar_agenda'])) {
    $_SESSION['csrf_token_marcar_agenda'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token_marcar_agenda'];

function e($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

function registrarAuditoriaMarcacao(mysqli $conn, int $usuario_id, string $acao, string $detalhes, string $ip): void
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
        if (empty($ids_para_buscar)) break;

        $in = implode(',', $ids_para_buscar);
        $res = $conn->query("SELECT id FROM usuarios WHERE superior_id IN ($in) AND deleted_at IS NULL");
        $fila = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $novo_id = (int)$row['id'];
                if ($novo_id > 0 && !in_array($novo_id, $visitados, true)) $fila[] = $novo_id;
            }
        }
    }

    return array_values(array_filter($visitados, fn($id) => $id > 0));
}

function obterPacientesPermitidosDetalhados(mysqli $conn, int $id_logado): array
{
    $responsaveis = buscarIdsDescendentes($conn, [$id_logado]);
    if (empty($responsaveis)) return [];

    $in = implode(',', array_map('intval', $responsaveis));
    $pacientes = [];
    $sql = "SELECT id, nome, cpf, estado, cidade FROM usuarios
            WHERE tipo = 'Paciente'
              AND deleted_at IS NULL
              AND status = 'ATIVO'
              AND superior_id IN ($in)
            ORDER BY nome ASC";
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) $pacientes[] = $row;
    }
    return $pacientes;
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

$conn->query("CREATE TABLE IF NOT EXISTS notificacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    destinatario_id INT NOT NULL,
    remetente_id INT DEFAULT NULL,
    titulo VARCHAR(100) NOT NULL,
    mensagem TEXT NOT NULL,
    lida TINYINT(1) DEFAULT 0,
    data_hora DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_destinatario_id (destinatario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

$pacientes_permitidos = obterPacientesPermitidosDetalhados($conn, $id_logado);
$ids_permitidos = array_map(fn($p) => (int)$p['id'], $pacientes_permitidos);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agendar'])) {
    $csrf_recebido = $_POST['csrf_token'] ?? '';
    $data_compromisso = trim($_POST['data_compromisso'] ?? '');
    $horario_compromisso = trim($_POST['horario_compromisso'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $pacientes = $_POST['pacientes'] ?? [];

    if (!hash_equals($csrf_token, $csrf_recebido)) {
        $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl mb-6 font-bold border border-rose-200'>Requisição inválida. Atualize a página e tente novamente.</div>";
    } elseif ($data_compromisso === '' || $horario_compromisso === '' || $descricao === '') {
        $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl mb-6 font-bold border border-rose-200'>Preencha data, horário e descrição.</div>";
    } elseif (empty($pacientes) || !is_array($pacientes)) {
        $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl mb-6 font-bold border border-rose-200'>Selecione pelo menos um paciente.</div>";
    } else {
        $data_hora = DateTime::createFromFormat('Y-m-d H:i', $data_compromisso . ' ' . $horario_compromisso);
        $agora = new DateTime();

        if (!$data_hora) {
            $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl mb-6 font-bold border border-rose-200'>Data ou horário inválido.</div>";
        } elseif ($data_hora < $agora) {
            $mensagem = "<div class='bg-amber-50 text-amber-700 p-4 rounded-xl mb-6 font-bold border border-amber-200'>Não é permitido criar agendamento em data ou horário passado.</div>";
        } else {
            $pacientes_selecionados = array_values(array_unique(array_map('intval', $pacientes)));
            $pacientes_validos = array_values(array_intersect($pacientes_selecionados, $ids_permitidos));

            if (empty($pacientes_validos) || count($pacientes_validos) !== count($pacientes_selecionados)) {
                $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl mb-6 font-bold border border-rose-200'>Um ou mais pacientes selecionados não pertencem à sua estrutura.</div>";
            } else {
                $conn->begin_transaction();
                try {
                    $stmt_agenda = $conn->prepare("INSERT INTO agenda (paciente_id, profissional_id, data_compromisso, horario_compromisso, descricao, status) VALUES (?, ?, ?, ?, ?, 'Agendado')");
                    $stmt_notificacao = $conn->prepare("INSERT INTO notificacoes (destinatario_id, remetente_id, titulo, mensagem, lida) VALUES (?, ?, ?, ?, 0)");

                    if (!$stmt_agenda || !$stmt_notificacao) {
                        throw new Exception('Falha ao preparar consulta.');
                    }

                    $sucesso = 0;
                    foreach ($pacientes_validos as $pac_id) {
                        $stmt_agenda->bind_param("iisss", $pac_id, $id_logado, $data_compromisso, $horario_compromisso, $descricao);
                        if (!$stmt_agenda->execute()) {
                            throw new Exception('Falha ao criar agendamento.');
                        }

                        $titulo = 'Novo agendamento clínico';
                        $mensagem_notificacao = "Você possui um novo agendamento para " . $data_hora->format('d/m/Y') . " às " . $data_hora->format('H:i') . ". Motivo: " . $descricao;
                        $stmt_notificacao->bind_param("iiss", $pac_id, $id_logado, $titulo, $mensagem_notificacao);
                        $stmt_notificacao->execute();
                        $sucesso++;
                    }

                    $stmt_agenda->close();
                    $stmt_notificacao->close();
                    $conn->commit();

                    registrarAuditoriaMarcacao($conn, $id_logado, 'Criação de Agendamento', "Criou $sucesso agendamento(s) para " . $data_hora->format('d/m/Y H:i'), $ip_usuario);
                    $mensagem = "<div class='bg-emerald-50 text-emerald-700 p-4 rounded-xl mb-6 font-bold border border-emerald-200'><i class='fa-solid fa-check-circle mr-2'></i>$sucesso agendamento(s) criado(s) com sucesso. Os pacientes foram notificados.</div>";
                } catch (Exception $e) {
                    $conn->rollback();
                    $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl mb-6 font-bold border border-rose-200'>Não foi possível criar o agendamento. Tente novamente.</div>";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Agendamento</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }

        .select2-container {
            width: 100% !important;
        }

        .select2-container--default .select2-selection--multiple {
            border: 1px solid #e2e8f0;
            border-radius: .75rem;
            padding: .25rem .5rem;
            min-height: 48px;
            background-color: #f8fafc;
        }

        .select2-container--default.select2-container--focus .select2-selection--multiple {
            border-color: #0891b2;
            box-shadow: 0 0 0 3px rgba(8, 145, 178, .12);
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #cffafe;
            border: 1px solid #a5f3fc;
            color: #155e75;
            border-radius: .5rem;
            padding: 4px 8px;
            font-weight: 700;
            font-size: 13px;
            margin-top: 6px;
        }

        .select2-dropdown {
            border-color: #e2e8f0;
            border-radius: .75rem;
            overflow: hidden;
        }
    </style>
</head>

<body class="flex min-h-screen text-slate-800">
    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden backdrop-blur-sm"></div>

    <aside id="sidebar" class="w-[280px] bg-[#0f172a] text-slate-300 p-6 flex flex-col h-screen fixed left-0 top-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 shadow-2xl">
        <button id="btn-close-menu" class="absolute top-4 right-4 text-slate-400 hover:text-white md:hidden"><i class="fa-solid fa-xmark text-2xl"></i></button>
        <h4 class="text-white font-bold text-center mb-8 mt-4 md:mt-0"><?php echo e($nome_logado); ?></h4>
        <nav class="flex flex-col gap-1.5 flex-1">
            <a href="agenda.php" class="p-3 rounded-lg bg-cyan-600 text-white font-bold flex items-center gap-2 transition hover:bg-cyan-700 shadow-md"><i class="fa-solid fa-arrow-left"></i> Voltar à Agenda</a>
            <a href="painel.php" class="p-3 rounded-lg hover:bg-slate-800 text-slate-300 hover:text-white font-bold flex items-center gap-2 transition"><i class="fa-solid fa-house"></i> Dashboard</a>
        </nav>
    </aside>

    <main class="flex-1 w-full min-h-screen p-4 md:p-8 md:ml-[280px] bg-slate-50">
        <header class="flex items-center gap-4 mb-8">
            <button id="btn-open-menu" class="md:hidden text-slate-700 bg-white p-2.5 rounded-lg shadow-sm border"><i class="fa-solid fa-bars text-xl"></i></button>
            <div>
                <h1 class="text-2xl md:text-3xl font-black text-slate-900 tracking-tight">Criar Agendamento</h1>
                <p class="text-sm md:text-base text-slate-500 font-medium mt-1">Selecione pacientes da sua estrutura e registre o motivo do compromisso.</p>
            </div>
        </header>

        <?php echo $mensagem; ?>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm max-w-4xl p-4 md:p-8">
            <?php if (empty($pacientes_permitidos)): ?>
                <div class="bg-amber-50 text-amber-700 border border-amber-200 p-5 rounded-xl font-bold">
                    <i class="fa-solid fa-circle-info mr-2"></i>Nenhum paciente ativo foi encontrado dentro da sua estrutura. Cadastre ou vincule pacientes antes de criar agendamentos.
                </div>
            <?php endif; ?>

            <form method="POST" class="mt-2">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrf_token); ?>">

                <div class="mb-8">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Selecione os Pacientes *</label>
                    <select name="pacientes[]" id="selecao_pacientes" multiple="multiple" required class="w-full">
                        <?php foreach ($pacientes_permitidos as $row): ?>
                            <option value="<?php echo (int)$row['id']; ?>">
                                <?php echo e($row['nome']); ?><?php echo !empty($row['cpf']) ? ' (CPF: ' . e($row['cpf']) . ')' : ''; ?><?php echo !empty($row['cidade']) || !empty($row['estado']) ? ' - ' . e(($row['cidade'] ?: '-') . '/' . ($row['estado'] ?: '-')) : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-xs text-slate-400 mt-2">O sistema só mostra pacientes permitidos para o seu perfil.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Data do Compromisso *</label>
                        <input type="date" name="data_compromisso" required min="<?php echo date('Y-m-d'); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-cyan-600 focus:bg-white transition shadow-inner">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Horário *</label>
                        <input type="time" name="horario_compromisso" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-cyan-600 focus:bg-white transition shadow-inner">
                    </div>
                </div>

                <div class="mb-8">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Descrição/Motivo do Agendamento *</label>
                    <textarea name="descricao" rows="4" required maxlength="1000" placeholder="Ex: Avaliação de rotina, retorno clínico, orientação sobre questionário de sono..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-cyan-600 focus:bg-white transition shadow-inner resize-none"></textarea>
                </div>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 border-t border-slate-100 pt-6">
                    <a href="agenda.php" class="w-full sm:w-auto text-center px-6 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold transition">Cancelar</a>
                    <button type="submit" name="agendar" class="w-full sm:w-auto justify-center px-6 py-3 bg-cyan-600 hover:bg-cyan-700 text-white rounded-xl font-bold shadow-lg shadow-cyan-100 transition flex items-center gap-2" <?php echo empty($pacientes_permitidos) ? 'disabled' : ''; ?>><i class="fa-solid fa-calendar-plus"></i> Confirmar Agendamento</button>
                </div>
            </form>
        </div>
    </main>

    <script>
        $(document).ready(function() {
            $('#selecao_pacientes').select2({
                placeholder: "Clique ou digite para procurar pacientes...",
                allowClear: true,
                language: {
                    noResults: function() {
                        return "Nenhum paciente encontrado na sua estrutura.";
                    }
                }
            });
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