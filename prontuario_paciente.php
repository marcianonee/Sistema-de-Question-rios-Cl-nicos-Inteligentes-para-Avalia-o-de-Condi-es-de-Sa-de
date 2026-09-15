<?php

declare(strict_types=1);

include('conexao.php');
include('proteger.php');

exigirPerfis([
    'Administrador_Global',
    'Super_Usuario',
    'Coordenador',
    'Monitor'
]);

$id_logado = (int)($_SESSION['id'] ?? 0);
$tipo_logado = $_SESSION['tipo'] ?? '';
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$ip_usuario = $_SERVER['REMOTE_ADDR'] ?? 'IP não identificado';

$mensagem_feedback = "";

/*
|--------------------------------------------------------------------------
| Funções auxiliares
|--------------------------------------------------------------------------
*/
function e(?string $valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function redirecionar(string $destino): void
{
    header("Location: {$destino}");
    exit();
}

function criarTokenCsrfProntuario(): string
{
    if (empty($_SESSION['csrf_prontuario'])) {
        $_SESSION['csrf_prontuario'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_prontuario'];
}

function validarTokenCsrfProntuario(): bool
{
    $token_post = $_POST['csrf_token'] ?? '';
    $token_sessao = $_SESSION['csrf_prontuario'] ?? '';

    return is_string($token_post)
        && is_string($token_sessao)
        && $token_post !== ''
        && hash_equals($token_sessao, $token_post);
}

function registrarAuditoriaProntuario(mysqli $conn, int $usuario_id, string $acao, string $detalhes, string $ip): void
{
    $sql = "INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("isss", $usuario_id, $acao, $detalhes, $ip);
        $stmt->execute();
        $stmt->close();
    }
}

/*
|--------------------------------------------------------------------------
| Verifica se o usuário logado pode acessar este paciente
|--------------------------------------------------------------------------
| Administrador_Global: pode visualizar qualquer prontuário.
| Super_Usuario: pacientes diretos, de coordenadores e de monitores da estrutura.
| Coordenador: pacientes diretos e dos monitores vinculados.
| Monitor: apenas pacientes vinculados diretamente a ele.
*/
function podeAcessarPaciente(mysqli $conn, int $paciente_id, int $usuario_id, string $tipo_usuario): bool
{
    if ($tipo_usuario === 'Administrador_Global') {
        $sql = "SELECT id FROM usuarios WHERE id = ? AND tipo = 'Paciente' AND deleted_at IS NULL LIMIT 1";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("i", $paciente_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $permitido = $resultado->num_rows === 1;
        $stmt->close();

        return $permitido;
    }

    if ($tipo_usuario === 'Monitor') {
        $sql = "SELECT id
                FROM usuarios
                WHERE id = ?
                  AND tipo = 'Paciente'
                  AND deleted_at IS NULL
                  AND superior_id = ?
                LIMIT 1";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("ii", $paciente_id, $usuario_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $permitido = $resultado->num_rows === 1;
        $stmt->close();

        return $permitido;
    }

    if ($tipo_usuario === 'Coordenador') {
        $sql = "SELECT p.id
                FROM usuarios p
                WHERE p.id = ?
                  AND p.tipo = 'Paciente'
                  AND p.deleted_at IS NULL
                  AND (
                        p.superior_id = ?
                        OR p.superior_id IN (
                            SELECT m.id
                            FROM usuarios m
                            WHERE m.tipo = 'Monitor'
                              AND m.deleted_at IS NULL
                              AND m.superior_id = ?
                        )
                  )
                LIMIT 1";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("iii", $paciente_id, $usuario_id, $usuario_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $permitido = $resultado->num_rows === 1;
        $stmt->close();

        return $permitido;
    }

    if ($tipo_usuario === 'Super_Usuario') {
        $sql = "SELECT p.id
                FROM usuarios p
                WHERE p.id = ?
                  AND p.tipo = 'Paciente'
                  AND p.deleted_at IS NULL
                  AND (
                        p.superior_id = ?
                        OR p.superior_id IN (
                            SELECT u1.id
                            FROM usuarios u1
                            WHERE u1.deleted_at IS NULL
                              AND (
                                    u1.superior_id = ?
                                    OR u1.superior_id IN (
                                        SELECT u2.id
                                        FROM usuarios u2
                                        WHERE u2.deleted_at IS NULL
                                          AND u2.superior_id = ?
                                    )
                              )
                        )
                  )
                LIMIT 1";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("iiii", $paciente_id, $usuario_id, $usuario_id, $usuario_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $permitido = $resultado->num_rows === 1;
        $stmt->close();

        return $permitido;
    }

    return false;
}

/*
|--------------------------------------------------------------------------
| Criação automática da tabela, caso ainda não exista
|--------------------------------------------------------------------------
| Mantida para não quebrar o projeto atual.
| Em uma versão real, o ideal é mover isso para o db_clinica.sql.
*/
$sql_tabela = "CREATE TABLE IF NOT EXISTS prontuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    profissional_id INT NOT NULL,
    anotacao TEXT NOT NULL,
    data_registro DATETIME DEFAULT CURRENT_TIMESTAMP
)";

$conn->query($sql_tabela);

/*
|--------------------------------------------------------------------------
| Captura e valida o paciente da URL
|--------------------------------------------------------------------------
*/
$id_paciente = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id_paciente || $id_paciente <= 0) {
    redirecionar('gerenciar_pacientes.php');
}

/*
|--------------------------------------------------------------------------
| Proteção de escopo/hierarquia
|--------------------------------------------------------------------------
*/
if (!podeAcessarPaciente($conn, $id_paciente, $id_logado, $tipo_logado)) {
    registrarAuditoriaProntuario(
        $conn,
        $id_logado,
        'Tentativa de acesso negado ao prontuário',
        "Tentou acessar o prontuário do paciente ID {$id_paciente} sem permissão",
        $ip_usuario
    );

    redirecionar('painel.php');
}

/*
|--------------------------------------------------------------------------
| Busca dados do paciente
|--------------------------------------------------------------------------
*/
$sql_paciente = "SELECT id, nome, email, cpf, telefone, data_nascimento, estado, cidade, endereco, doenca, superior_id
                 FROM usuarios
                 WHERE id = ?
                   AND tipo = 'Paciente'
                   AND deleted_at IS NULL
                 LIMIT 1";

$stmt_paciente = $conn->prepare($sql_paciente);

if (!$stmt_paciente) {
    redirecionar('gerenciar_pacientes.php');
}

$stmt_paciente->bind_param("i", $id_paciente);
$stmt_paciente->execute();

$res_paciente = $stmt_paciente->get_result();

if ($res_paciente->num_rows !== 1) {
    $stmt_paciente->close();
    redirecionar('gerenciar_pacientes.php');
}

$paciente = $res_paciente->fetch_assoc();
$stmt_paciente->close();

$csrf_token = criarTokenCsrfProntuario();

/*
|--------------------------------------------------------------------------
| Regras de escrita no prontuário
|--------------------------------------------------------------------------
| Administrador_Global pode visualizar, mas não registra evolução clínica.
| Super_Usuario, Coordenador e Monitor podem registrar se tiverem acesso ao paciente.
*/
$pode_registrar_evolucao = in_array($tipo_logado, ['Super_Usuario', 'Coordenador', 'Monitor'], true);

/*
|--------------------------------------------------------------------------
| Processamento: guardar nova anotação clínica
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'salvar_nota') {
    if (!$pode_registrar_evolucao) {
        $mensagem_feedback = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6 border border-rose-200'><i class='fa-solid fa-ban mr-2'></i>Seu perfil não possui permissão para registrar evolução clínica.</div>";
    } elseif (!validarTokenCsrfProntuario()) {
        $mensagem_feedback = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6 border border-rose-200'><i class='fa-solid fa-triangle-exclamation mr-2'></i>Requisição inválida. Atualize a página e tente novamente.</div>";
    } else {
        $anotacao = trim((string)($_POST['anotacao'] ?? ''));

        if ($anotacao === '') {
            $mensagem_feedback = "<div class='bg-amber-50 text-amber-700 p-4 rounded-xl font-bold mb-6 border border-amber-200'><i class='fa-solid fa-circle-exclamation mr-2'></i>Digite a evolução clínica antes de salvar.</div>";
        } elseif (mb_strlen($anotacao) > 5000) {
            $mensagem_feedback = "<div class='bg-amber-50 text-amber-700 p-4 rounded-xl font-bold mb-6 border border-amber-200'><i class='fa-solid fa-circle-exclamation mr-2'></i>A anotação é muito longa. Use no máximo 5000 caracteres.</div>";
        } else {
            $sql_insert = "INSERT INTO prontuarios (paciente_id, profissional_id, anotacao) VALUES (?, ?, ?)";
            $stmt_insert = $conn->prepare($sql_insert);

            if ($stmt_insert) {
                $stmt_insert->bind_param("iis", $id_paciente, $id_logado, $anotacao);

                if ($stmt_insert->execute()) {
                    registrarAuditoriaProntuario(
                        $conn,
                        $id_logado,
                        'Registro Clínico',
                        "Adicionou uma nota no prontuário do paciente " . $paciente['nome'],
                        $ip_usuario
                    );

                    $_SESSION['csrf_prontuario'] = bin2hex(random_bytes(32));
                    $csrf_token = $_SESSION['csrf_prontuario'];

                    $mensagem_feedback = "<div class='bg-emerald-50 text-emerald-700 p-4 rounded-xl font-bold mb-6 border border-emerald-200'><i class='fa-solid fa-check-circle mr-2'></i>Evolução clínica registrada com sucesso!</div>";
                } else {
                    $mensagem_feedback = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6 border border-rose-200'><i class='fa-solid fa-triangle-exclamation mr-2'></i>Não foi possível salvar a evolução clínica.</div>";
                }

                $stmt_insert->close();
            } else {
                $mensagem_feedback = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6 border border-rose-200'><i class='fa-solid fa-triangle-exclamation mr-2'></i>Não foi possível preparar o registro clínico.</div>";
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| Busca histórico do prontuário
|--------------------------------------------------------------------------
*/
$sql_historico = "SELECT p.id,
                         p.paciente_id,
                         p.profissional_id,
                         p.anotacao,
                         p.data_registro,
                         u.nome AS profissional_nome,
                         u.tipo AS profissional_tipo
                  FROM prontuarios p
                  JOIN usuarios u ON p.profissional_id = u.id
                  WHERE p.paciente_id = ?
                  ORDER BY p.data_registro DESC";

$stmt_historico = $conn->prepare($sql_historico);
$query_historico = null;

if ($stmt_historico) {
    $stmt_historico->bind_param("i", $id_paciente);
    $stmt_historico->execute();
    $query_historico = $stmt_historico->get_result();
}

/*
|--------------------------------------------------------------------------
| Notificações do menu
|--------------------------------------------------------------------------
*/
$qtd_nao_lidas = 0;

$sql_notificacoes = "SELECT COUNT(id) AS total FROM notificacoes WHERE destinatario_id = ? AND lida = 0";
$stmt_notificacoes = $conn->prepare($sql_notificacoes);

if ($stmt_notificacoes) {
    $stmt_notificacoes->bind_param("i", $id_logado);
    $stmt_notificacoes->execute();
    $res_notificacoes = $stmt_notificacoes->get_result();
    $qtd_nao_lidas = (int)($res_notificacoes->fetch_assoc()['total'] ?? 0);
    $stmt_notificacoes->close();
}

$primeira_letra = mb_substr((string)$paciente['nome'], 0, 1, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prontuário - <?php echo e($paciente['nome']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #94a3b8;
            border-radius: 10px;
        }
    </style>
</head>

<body class="flex min-h-screen bg-slate-50 text-slate-800 relative">

    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden backdrop-blur-sm transition-opacity"></div>

    <aside id="sidebar" class="w-[280px] bg-[#0f172a] text-slate-300 flex flex-col justify-between h-screen shadow-2xl fixed left-0 top-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out shrink-0">
        <div class="overflow-y-auto h-full flex flex-col custom-scrollbar">
            <div class="p-6 text-white border-b border-slate-800 font-black text-xl flex justify-between items-center">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 bg-cyan-500/15 text-cyan-300 rounded-xl flex items-center justify-center">
                        <i class="fa-solid fa-notes-medical"></i>
                    </div>
                    <span>Prontuário</span>
                </div>
                <button id="btn-close-menu" class="md:hidden text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-2xl"></i></button>
            </div>

            <nav class="p-4 flex flex-col gap-2 flex-1 mt-4">
                <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition">
                    <i class="fa-solid fa-chart-line w-5"></i>
                    <span>Dashboard</span>
                </a>

                <a href="notificacoes.php" class="flex items-center justify-between px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-bell w-5"></i>
                        <span>Notificações</span>
                    </div>
                    <?php if ($qtd_nao_lidas > 0): ?>
                        <span class="bg-rose-500 text-white text-[10px] font-black px-2 py-0.5 rounded-full shadow-sm"><?php echo (int)$qtd_nao_lidas; ?></span>
                    <?php endif; ?>
                </a>

                <div class="text-xs font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Operacional Clínico</div>

                <a href="gerenciar_pacientes.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-cyan-600 text-white font-bold shadow-md">
                    <i class="fa-solid fa-users w-5"></i>
                    <span>Pacientes</span>
                </a>

                <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition">
                    <i class="fa-solid fa-calendar-check w-5"></i>
                    <span>Agenda</span>
                </a>

                <a href="relatorios.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-300 hover:bg-slate-800 hover:text-white transition">
                    <i class="fa-solid fa-magnifying-glass-chart w-5"></i>
                    <span>Relatórios</span>
                </a>
            </nav>

            <div class="p-4 border-t border-slate-800 mt-auto">
                <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 transition">
                    <i class="fa-solid fa-arrow-right-from-bracket w-5"></i>
                    <span>Sair com Segurança</span>
                </a>
            </div>
        </div>
    </aside>

    <main class="flex-1 p-4 md:p-8 overflow-y-auto w-full md:ml-[280px]">
        <header class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-6">
            <div class="flex items-start gap-4">
                <button id="btn-open-menu" class="md:hidden text-slate-700 hover:text-cyan-600 focus:outline-none bg-white border border-slate-200 p-2.5 rounded-xl shadow-sm">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <div>
                    <h1 class="text-2xl md:text-3xl font-black text-slate-900 tracking-tight">Prontuário Clínico</h1>
                    <p class="text-slate-500 font-medium mt-1">Registro de evoluções e acompanhamento de saúde.</p>
                </div>
            </div>

            <a href="gerenciar_pacientes.php" class="w-full sm:w-auto bg-white hover:bg-slate-100 text-slate-700 font-bold py-2.5 px-4 rounded-xl transition text-sm flex items-center justify-center gap-2 border border-slate-200 shadow-sm">
                <i class="fa-solid fa-arrow-left"></i>
                Voltar
            </a>
        </header>

        <?php echo $mensagem_feedback; ?>

        <?php if ($tipo_logado === 'Administrador_Global'): ?>
            <div class="bg-blue-50 text-blue-700 border border-blue-200 p-4 rounded-2xl font-semibold mb-6 text-sm">
                <i class="fa-solid fa-circle-info mr-2"></i>
                Você está visualizando este prontuário como Administrador Global. Por segurança, este perfil tem acesso de consulta, mas não registra evolução clínica.
            </div>
        <?php endif; ?>

        <div class="bg-white p-4 md:p-6 rounded-2xl border border-slate-200 shadow-sm mb-6 flex flex-col lg:flex-row gap-6 items-start lg:items-center">
            <div class="w-16 h-16 rounded-2xl bg-cyan-50 text-cyan-600 flex items-center justify-center text-3xl font-black shrink-0 border border-cyan-100">
                <?php echo e($primeira_letra); ?>
            </div>

            <div class="flex-1 grid grid-cols-1 md:grid-cols-3 gap-4 w-full">
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Paciente</p>
                    <h3 class="text-lg font-black text-slate-800 break-words"><?php echo e($paciente['nome']); ?></h3>
                    <p class="text-sm text-slate-500">CPF: <?php echo e($paciente['cpf'] ?: 'Não informado'); ?></p>
                </div>

                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Diagnóstico / Doença Base</p>
                    <p class="text-sm font-bold text-rose-600 bg-rose-50 px-3 py-1 rounded-full inline-block border border-rose-100 break-words">
                        <i class="fa-solid fa-notes-medical mr-1"></i>
                        <?php echo e($paciente['doenca'] ?: 'Não especificado'); ?>
                    </p>
                </div>

                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Contato</p>
                    <p class="text-sm text-slate-700 font-medium break-words"><i class="fa-solid fa-phone text-slate-400 mr-1"></i> <?php echo e($paciente['telefone'] ?: '-'); ?></p>
                    <p class="text-sm text-slate-700 font-medium break-all"><i class="fa-solid fa-envelope text-slate-400 mr-1"></i> <?php echo e($paciente['email']); ?></p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            <?php if ($pode_registrar_evolucao): ?>
                <div class="xl:col-span-1">
                    <div class="bg-white p-4 md:p-6 rounded-2xl border border-slate-200 shadow-sm xl:sticky xl:top-6">
                        <h2 class="font-bold text-slate-700 mb-4 border-b border-slate-100 pb-3">
                            <i class="fa-solid fa-plus-circle text-cyan-500 mr-2"></i>
                            Nova Evolução Clínica
                        </h2>

                        <form method="POST" action="">
                            <input type="hidden" name="acao" value="salvar_nota">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrf_token); ?>">

                            <div class="mb-4">
                                <label class="block text-xs font-bold text-slate-500 mb-2">
                                    Descreva o atendimento, sintomas ou evolução do quadro de saúde do paciente.
                                </label>
                                <textarea name="anotacao" required rows="7" maxlength="5000" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-sm focus:border-cyan-500 focus:ring focus:ring-cyan-200 transition outline-none resize-none" placeholder="O paciente apresentou..."></textarea>
                                <p class="text-[11px] text-slate-400 mt-2">Máximo de 5000 caracteres.</p>
                            </div>

                            <button type="submit" class="w-full bg-cyan-600 hover:bg-cyan-700 text-white font-bold py-3 px-4 rounded-xl transition shadow-md flex justify-center items-center gap-2">
                                <i class="fa-solid fa-file-signature"></i>
                                Guardar Registro
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <div class="<?php echo $pode_registrar_evolucao ? 'xl:col-span-2' : 'xl:col-span-3'; ?>">
                <div class="bg-white p-4 md:p-6 rounded-2xl border border-slate-200 shadow-sm">
                    <h2 class="font-bold text-slate-700 mb-6 border-b border-slate-100 pb-3">
                        <i class="fa-solid fa-clock-rotate-left text-cyan-500 mr-2"></i>
                        Histórico do Prontuário
                    </h2>

                    <div class="relative border-l-2 border-slate-100 ml-3 md:ml-4 pl-6 md:pl-8 space-y-8">
                        <?php if ($query_historico && $query_historico->num_rows > 0): ?>
                            <?php while ($nota = $query_historico->fetch_assoc()): ?>
                                <div class="relative">
                                    <div class="absolute -left-[35px] md:-left-[43px] top-0 w-6 h-6 md:w-8 md:h-8 rounded-full bg-emerald-100 text-emerald-600 border-4 border-white flex items-center justify-center shadow-sm">
                                        <i class="fa-solid fa-stethoscope text-[10px] md:text-xs"></i>
                                    </div>

                                    <div class="bg-slate-50 p-4 md:p-5 rounded-xl border border-slate-100">
                                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-3 gap-2">
                                            <div>
                                                <h4 class="font-bold text-slate-800 text-sm"><?php echo e($nota['profissional_nome']); ?></h4>
                                                <span class="text-[10px] font-black bg-blue-100 text-blue-700 px-2 py-0.5 rounded uppercase"><?php echo e($nota['profissional_tipo']); ?></span>
                                            </div>

                                            <div class="text-xs font-bold text-slate-400 bg-white px-2 py-1 rounded border border-slate-200">
                                                <i class="fa-regular fa-calendar mr-1"></i>
                                                <?php echo date('d/m/Y \à\s H:i', strtotime((string)$nota['data_registro'])); ?>
                                            </div>
                                        </div>

                                        <p class="text-slate-600 text-sm leading-relaxed whitespace-pre-wrap break-words"><?php echo e($nota['anotacao']); ?></p>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="text-center py-10">
                                <div class="w-16 h-16 bg-slate-100 text-slate-300 rounded-full flex items-center justify-center text-2xl mx-auto mb-3">
                                    <i class="fa-solid fa-file-medical"></i>
                                </div>
                                <h3 class="text-slate-600 font-bold">Nenhum registro clínico.</h3>
                                <p class="text-sm text-slate-400">Este prontuário ainda está vazio.</p>
                            </div>
                        <?php endif; ?>

                        <?php if ($stmt_historico) {
                            $stmt_historico->close();
                        } ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const btnOpen = document.getElementById('btn-open-menu');
            const btnClose = document.getElementById('btn-close-menu');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');

            function abrirMenu() {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            }

            function fecharMenu() {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }

            if (btnOpen) btnOpen.addEventListener('click', abrirMenu);
            if (btnClose) btnClose.addEventListener('click', fecharMenu);
            if (overlay) overlay.addEventListener('click', fecharMenu);
        });
    </script>
</body>

</html>