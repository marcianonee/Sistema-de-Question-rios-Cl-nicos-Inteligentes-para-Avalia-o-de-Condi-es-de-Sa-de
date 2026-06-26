<?php
include('conexao.php');
include('proteger.php');

$id_logado = $_SESSION['id'] ?? null;
$tipo_logado = $_SESSION['tipo'] ?? '';
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$ip_usuario = $_SERVER['REMOTE_ADDR'];

// Apenas perfis operacionais/gestão podem editar (Admin Global e Pacientes não)
if ($tipo_logado === 'Root' || $tipo_logado === 'Administrador_Global' || $tipo_logado === 'Paciente') {
    header("Location: painel.php");
    exit();
}

$mensagem_feedback = "";

$id_paciente = $_POST['id_paciente'] ?? $_GET['id'] ?? null;

if (!$id_paciente) {
    header("Location: gerenciar_pacientes.php");
    exit();
}


// PROCESSAMENTO: ATUALIZAR DADOS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'atualizar') {
    $nome = $conn->real_escape_string($_POST['nome']);
    $email = $conn->real_escape_string($_POST['email']);
    $cpf = $conn->real_escape_string($_POST['cpf']);
    $telefone = $conn->real_escape_string($_POST['telefone']);
    $doenca = $conn->real_escape_string($_POST['doenca']);
    $endereco = $conn->real_escape_string($_POST['endereco']);
    $cidade = $conn->real_escape_string($_POST['cidade']);

    $sql_update = "UPDATE usuarios SET 
                    nome='$nome', 
                    email='$email', 
                    cpf='$cpf', 
                    telefone='$telefone', 
                    doenca='$doenca', 
                    endereco='$endereco',
                    cidade='$cidade'
                   WHERE id='$id_paciente' AND tipo='Paciente'";

    if ($conn->query($sql_update)) {
        $conn->query("INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES ('$id_logado', 'Edição de Paciente', 'Atualizou os dados cadastrais do paciente $nome', '$ip_usuario')");
        $mensagem_feedback = "<div class='bg-emerald-50 text-emerald-700 p-4 rounded-xl font-bold mb-6 border border-emerald-200'><i class='fa-solid fa-check-circle mr-2'></i> Dados do paciente atualizados com sucesso!</div>";
    } else {
        $mensagem_feedback = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6'>Erro ao atualizar: " . $conn->error . "</div>";
    }
}

// Busca os dados atuais do paciente
$res = $conn->query("SELECT * FROM usuarios WHERE id='$id_paciente' AND tipo='Paciente' AND deleted_at IS NULL");
if ($res->num_rows === 0) {
    header("Location: gerenciar_pacientes.php");
    exit();
}
$paciente = $res->fetch_assoc();


// CORREÇÃO: BUSCA DA FOTO DO UTILIZADOR LOGADO
$foto_atual = 'img/default-avatar.png';
$res_pic = $conn->query("SELECT foto FROM usuarios WHERE id = '$id_logado'");
if ($res_pic && $res_pic->num_rows > 0) {
    $dados_p = $res_pic->fetch_assoc();
    if (!empty($dados_p['foto']) && file_exists($dados_p['foto'])) {
        $foto_atual = $dados_p['foto'];
    }
}

$qtd_nao_lidas = $conn->query("SELECT COUNT(id) as total FROM notificacoes WHERE destinatario_id = '$id_logado' AND lida = 0")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Paciente</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
        }

        .input-clinico {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            outline: none;
            width: 100%;
            transition: 0.2s;
        }

        .input-clinico:focus {
            border-color: #6366f1;
            background-color: #ffffff;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
    </style>
</head>

<body class="flex min-h-screen bg-slate-50 text-slate-800 relative">

    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/50 z-40 hidden md:hidden backdrop-blur-sm transition-opacity"></div>

    <aside id="sidebar" class="w-[280px] bg-slate-900 text-slate-300 flex flex-col justify-between h-screen shadow-2xl fixed md:relative z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out shrink-0">
        <div class="overflow-y-auto h-full flex flex-col custom-scrollbar">

            <!-- REMOVIDO: O cabeçalho com Saúde+ e o coração -->
            <div class="p-4 flex justify-end md:hidden">
                <button id="btn-close-menu" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-2xl"></i></button>
            </div>

            <!-- FOTO DE PERFIL CORRIGIDA -->
            <div class="text-center mt-8 mb-4 px-4">
                <img src="<?php echo $foto_atual; ?>" class="w-20 h-20 mx-auto rounded-full border-2 border-slate-500 object-cover mb-3 shadow-lg">
                <h4 class="text-white text-sm font-semibold"><?php echo htmlspecialchars($nome_logado); ?></h4>
                <span class="text-[10px] bg-blue-600 text-white px-3 py-1 rounded-full font-bold uppercase mt-1 inline-block tracking-wider">
                    <?php echo htmlspecialchars($tipo_logado); ?>
                </span>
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
                <button id="btn-open-menu" class="md:hidden text-slate-700 hover:text-indigo-600 focus:outline-none bg-slate-100 p-2 rounded-lg">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <div>
                    <h1 class="text-2xl md:text-3xl font-black text-slate-800 tracking-tight">Editar Paciente</h1>
                    <p class="text-slate-500 font-medium mt-1">Atualize as informações cadastrais e de contato.</p>
                </div>
            </div>
            <a href="gerenciar_pacientes.php" class="bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold py-2 px-4 rounded-lg transition text-sm flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Voltar
            </a>
        </header>

        <?php echo $mensagem_feedback; ?>

        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm max-w-4xl">
            <h2 class="font-bold text-slate-700 mb-5 border-b border-slate-100 pb-3"><i class="fa-solid fa-user-pen text-indigo-500 mr-2"></i> Dados do Cadastro</h2>

            <form method="POST" action="" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <input type="hidden" name="acao" value="atualizar">
                <input type="hidden" name="id_paciente" value="<?php echo $paciente['id']; ?>">

                <div class="col-span-1 md:col-span-2">
                    <label class="block text-xs font-bold text-slate-500 mb-1">Nome Completo</label>
                    <input type="text" name="nome" value="<?php echo htmlspecialchars($paciente['nome']); ?>" required class="input-clinico">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 mb-1">CPF</label>
                    <input type="text" name="cpf" value="<?php echo htmlspecialchars($paciente['cpf']); ?>" required class="input-clinico">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 mb-1">E-mail</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($paciente['email']); ?>" required class="input-clinico">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 mb-1">Telefone / Celular</label>
                    <input type="text" name="telefone" value="<?php echo htmlspecialchars($paciente['telefone'] ?? ''); ?>" class="input-clinico">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 mb-1">Doença de Base / Diagnóstico</label>
                    <input type="text" name="doenca" value="<?php echo htmlspecialchars($paciente['doenca'] ?? ''); ?>" class="input-clinico">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 mb-1">Cidade</label>
                    <input type="text" name="cidade" value="<?php echo htmlspecialchars($paciente['cidade'] ?? ''); ?>" class="input-clinico">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 mb-1">Endereço Completo</label>
                    <input type="text" name="endereco" value="<?php echo htmlspecialchars($paciente['endereco'] ?? ''); ?>" class="input-clinico">
                </div>

                <div class="col-span-1 md:col-span-2 flex justify-end mt-4 pt-4 border-t border-slate-100">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 px-8 rounded-lg transition shadow-md flex items-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i> Salvar Alterações
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script>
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