<?php
include('conexao.php');
include('proteger.php');

$id_logado = $_SESSION['id'] ?? null;
$tipo_logado = $_SESSION['tipo'] ?? '';
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$ip_usuario = $_SERVER['REMOTE_ADDR'];


// CRIAÇÃO AUTOMÁTICA DA TABELA (Caso ainda não exista)
$sql_tabela = "CREATE TABLE IF NOT EXISTS prontuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    profissional_id INT NOT NULL,
    anotacao TEXT NOT NULL,
    data_registro DATETIME DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql_tabela);

// PROTEÇÃO DE ROTA
// O Admin Global não faz atendimento clínico. O Paciente terá um ecrã próprio
if ($tipo_logado === 'Root' || $tipo_logado === 'Administrador_Global' || $tipo_logado === 'Paciente') {
    header("Location: painel.php");
    exit();
}

$id_paciente = $conn->real_escape_string($_GET['id'] ?? 0);
$mensagem_feedback = "";

// Verifica se o paciente existe
$res_paciente = $conn->query("SELECT * FROM usuarios WHERE id = '$id_paciente' AND tipo = 'Paciente' AND deleted_at IS NULL");
if ($res_paciente->num_rows === 0) {
    header("Location: gerenciar_pacientes.php");
    exit();
}
$paciente = $res_paciente->fetch_assoc();

// PROCESSAMENTO: GUARDAR NOVA ANOTAÇÃO CLÍNICA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'salvar_nota') {
    $anotacao = $conn->real_escape_string($_POST['anotacao']);

    if (!empty($anotacao)) {
        $sql_insert = "INSERT INTO prontuarios (paciente_id, profissional_id, anotacao) VALUES ('$id_paciente', '$id_logado', '$anotacao')";
        if ($conn->query($sql_insert)) {
            // Auditoria
            $conn->query("INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES ('$id_logado', 'Registo Clínico', 'Adicionou uma nota no prontuário do paciente {$paciente['nome']}', '$ip_usuario')");
            $mensagem_feedback = "<div class='bg-emerald-50 text-emerald-700 p-4 rounded-xl font-bold mb-6 border border-emerald-200'><i class='fa-solid fa-check-circle mr-2'></i> Evolução clínica registada com sucesso!</div>";
        } else {
            $mensagem_feedback = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6'>Erro interno: " . $conn->error . "</div>";
        }
    }
}

// Busca o histórico do prontuário
$sql_historico = "SELECT p.*, u.nome as profissional_nome, u.tipo as profissional_tipo 
                  FROM prontuarios p 
                  JOIN usuarios u ON p.profissional_id = u.id 
                  WHERE p.paciente_id = '$id_paciente' 
                  ORDER BY p.data_registro DESC";
$query_historico = $conn->query($sql_historico);

// Notificações do menu
$qtd_nao_lidas = $conn->query("SELECT COUNT(id) as total FROM notificacoes WHERE destinatario_id = '$id_logado' AND lida = 0")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prontuário - <?php echo htmlspecialchars($paciente['nome']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>

<body class="flex min-h-screen bg-slate-50 text-slate-800 relative">

    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/50 z-40 hidden md:hidden backdrop-blur-sm transition-opacity"></div>

    <aside id="sidebar" class="w-[280px] bg-slate-900 text-slate-300 flex flex-col justify-between h-screen shadow-2xl fixed md:relative z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out shrink-0">
        <div class="overflow-y-auto h-full flex flex-col custom-scrollbar">
            <div class="p-6 text-white border-b border-slate-800 font-black text-xl flex justify-between items-center">
                <div><i class="fa-solid fa-heart-pulse text-indigo-500 mr-2"></i> Saúde</div>
                <button id="btn-close-menu" class="md:hidden text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-2xl"></i></button>
            </div>

            <nav class="p-4 flex flex-col gap-2 flex-1 mt-4">
                <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-chart-line w-5"></i> <span>Dashboard</span></a>

                <a href="notificacoes.php" class="flex items-center justify-between px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                    <div class="flex items-center gap-3"><i class="fa-solid fa-bell w-5"></i> <span>Notificações</span></div>
                    <?php if ($qtd_nao_lidas > 0): ?>
                        <span class="bg-rose-500 text-white text-[10px] font-black px-2 py-0.5 rounded-full shadow-sm"><?php echo $qtd_nao_lidas; ?></span>
                    <?php endif; ?>
                </a>

                <div class="text-xs font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Operacional Clínico</div>
                <a href="gerenciar_pacientes.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-indigo-600 text-white font-bold shadow-md"><i class="fa-solid fa-users w-5"></i> <span>Pacientes</span></a>
                <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-calendar-check w-5"></i> <span>Agenda</span></a>
            </nav>

            <div class="p-4 border-t border-slate-800 mt-auto">
                <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 transition"><i class="fa-solid fa-arrow-right-from-bracket w-5"></i> <span>Sair com Segurança</span></a>
            </div>
        </div>
    </aside>

    <main class="flex-1 p-4 md:p-8 overflow-y-auto w-full">
        <header class="flex justify-between items-center mb-6">
            <div class="flex items-center gap-4">
                <button id="btn-open-menu" class="md:hidden text-slate-700 hover:text-indigo-600 focus:outline-none bg-slate-100 p-2 rounded-lg"><i class="fa-solid fa-bars text-xl"></i></button>
                <div>
                    <h1 class="text-2xl md:text-3xl font-black text-slate-800 tracking-tight">Prontuário Clínico</h1>
                    <p class="text-slate-500 font-medium mt-1">Registo de evoluções e acompanhamento de saúde.</p>
                </div>
            </div>
            <a href="gerenciar_pacientes.php" class="bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold py-2 px-4 rounded-lg transition text-sm flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Voltar
            </a>
        </header>

        <?php echo $mensagem_feedback; ?>

        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm mb-6 flex flex-col md:flex-row gap-6 items-start md:items-center">
            <div class="w-16 h-16 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center text-3xl font-black shrink-0 border-2 border-indigo-200">
                <?php echo substr($paciente['nome'], 0, 1); ?>
            </div>
            <div class="flex-1 grid grid-cols-1 md:grid-cols-3 gap-4 w-full">
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Paciente</p>
                    <h3 class="text-lg font-black text-slate-800"><?php echo htmlspecialchars($paciente['nome']); ?></h3>
                    <p class="text-sm text-slate-500">CPF: <?php echo htmlspecialchars($paciente['cpf']); ?></p>
                </div>
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Diagnóstico / Doença Base</p>
                    <p class="text-sm font-bold text-rose-600 bg-rose-50 px-3 py-1 rounded-full inline-block border border-rose-100">
                        <i class="fa-solid fa-notes-medical mr-1"></i> <?php echo htmlspecialchars($paciente['doenca'] ?: 'Não especificado'); ?>
                    </p>
                </div>
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Contacto</p>
                    <p class="text-sm text-slate-700 font-medium"><i class="fa-solid fa-phone text-slate-400 mr-1"></i> <?php echo htmlspecialchars($paciente['telefone'] ?: '-'); ?></p>
                    <p class="text-sm text-slate-700 font-medium"><i class="fa-solid fa-envelope text-slate-400 mr-1"></i> <?php echo htmlspecialchars($paciente['email']); ?></p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-1">
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm sticky top-6">
                    <h2 class="font-bold text-slate-700 mb-4 border-b border-slate-100 pb-2"><i class="fa-solid fa-plus-circle text-indigo-500 mr-2"></i> Nova Evolução Clínica</h2>
                    <form method="POST" action="">
                        <input type="hidden" name="acao" value="salvar_nota">
                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-500 mb-2">Descreva o atendimento, sintomas ou evolução do quadro de saúde do paciente.</label>
                            <textarea name="anotacao" required rows="6" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-sm focus:border-indigo-500 focus:ring focus:ring-indigo-200 transition outline-none resize-none" placeholder="O paciente apresentou..."></textarea>
                        </div>
                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-4 rounded-xl transition shadow-md flex justify-center items-center gap-2">
                            <i class="fa-solid fa-file-signature"></i> Guardar Registo
                        </button>
                    </form>
                </div>
            </div>

            <div class="lg:col-span-2">
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                    <h2 class="font-bold text-slate-700 mb-6 border-b border-slate-100 pb-2"><i class="fa-solid fa-clock-rotate-left text-indigo-500 mr-2"></i> Histórico do Prontuário</h2>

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
                                                <h4 class="font-bold text-slate-800 text-sm"><?php echo htmlspecialchars($nota['profissional_nome']); ?></h4>
                                                <span class="text-[10px] font-black bg-blue-100 text-blue-700 px-2 py-0.5 rounded uppercase"><?php echo htmlspecialchars($nota['profissional_tipo']); ?></span>
                                            </div>
                                            <div class="text-xs font-bold text-slate-400 bg-white px-2 py-1 rounded border border-slate-200">
                                                <i class="fa-regular fa-calendar mr-1"></i> <?php echo date('d/m/Y \à\s H:i', strtotime($nota['data_registro'])); ?>
                                            </div>
                                        </div>
                                        <p class="text-slate-600 text-sm leading-relaxed whitespace-pre-wrap"><?php echo htmlspecialchars($nota['anotacao']); ?></p>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="text-center py-10">
                                <div class="w-16 h-16 bg-slate-100 text-slate-300 rounded-full flex items-center justify-center text-2xl mx-auto mb-3">
                                    <i class="fa-solid fa-file-medical"></i>
                                </div>
                                <h3 class="text-slate-600 font-bold">Nenhum registo clínico.</h3>
                                <p class="text-sm text-slate-400">Este prontuário ainda está vazio.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Menu Responsivo
        document.addEventListener('DOMContentLoaded', function() {
            const btnOpen = document.getElementById('btn-open-menu');
            const btnClose = document.getElementById('btn-close-menu');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');

            function toggleMenu() {
                sidebar.classList.toggle('-translate-x-full');
                overlay.classList.toggle('hidden');
                document.body.classList.toggle('overflow-hidden');
            }

            if (btnOpen) btnOpen.addEventListener('click', toggleMenu);
            if (btnClose) btnClose.addEventListener('click', toggleMenu);
            if (overlay) overlay.addEventListener('click', toggleMenu);
        });
    </script>
</body>

</html>