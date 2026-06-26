<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');

$id_logado = $_SESSION['id'] ?? null;
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? '';

// Trava de segurança: apenas Super Usuários e Coordenadores podem editar colaboradores
$is_super = ($tipo_logado === 'Super_Usuario' || $tipo_logado === 'Super');
$is_coord = (!empty($tipo_logado) && strpos($tipo_logado, 'Coordenador') !== false);

if (!$is_super && !$is_coord) {
    header("Location: painel.php");
    exit();
}

$funcao_exibicao = $is_super ? "Super Usuário" : "Coordenador";

// Recupera o ID do colaborador que será editado vindo da URL (Ex: editar_colaborador.php?id=12)
$id_edicao = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_edicao === 0) {
    header("Location: gerenciar_colaboradores.php");
    exit();
}

$mensagem_sucesso = "";
$mensagem_erro = "";


// PROCESSAMENTO DO FORMULÁRIO DE ATUALIZAÇÃO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar'])) {
    $nome = $conn->real_escape_string($_POST['nome']);
    $email = $conn->real_escape_string($_POST['email']);
    $cpf = $conn->real_escape_string($_POST['cpf']);
    $telefone = $conn->real_escape_string($_POST['telefone']);

    // Atualização base
    $sql_update = "UPDATE usuarios SET 
                    nome = '$nome', 
                    email = '$email', 
                    cpf = '$cpf', 
                    telefone = '$telefone'";

    // Verifica se a coluna formação existe para evitar erro
    $check_formacao = $conn->query("SHOW COLUMNS FROM `usuarios` LIKE 'formacao'");
    if ($check_formacao && $check_formacao->num_rows > 0) {
        $formacao = $conn->real_escape_string($_POST['formacao'] ?? '');
        $sql_update .= ", formacao = '$formacao'";
    }

    // Se foi digitada uma nova senha, atualiza-a
    if (!empty($_POST['senha'])) {
        $senha_nova = password_hash($_POST['senha'], PASSWORD_DEFAULT);
        $sql_update .= ", senha = '$senha_nova'";
    }

    $sql_update .= " WHERE id = '$id_edicao'";

    if ($conn->query($sql_update)) {
        $mensagem_sucesso = "Cadastro do colaborador atualizado com sucesso!";
    } else {
        $mensagem_erro = "Erro ao atualizar dados: " . $conn->error;
    }
}

// BUSCA DOS DADOS ATUAIS DO COLABORADOR
$sql_user_edit = "SELECT * FROM usuarios WHERE id = '$id_edicao'";
$res_user_edit = $conn->query($sql_user_edit);
if (!$res_user_edit || $res_user_edit->num_rows === 0) {
    header("Location: gerenciar_colaboradores.php");
    exit();
}
$monitor = $res_user_edit->fetch_assoc();

// Foto do cabeçalho do painel
$foto_atual = 'img/default-avatar.png';
$res_pic = $conn->query("SELECT foto FROM usuarios WHERE id = '$id_logado'");
if ($res_pic && $res_pic->num_rows > 0) {
    $dados_p = $res_pic->fetch_assoc();
    if (!empty($dados_p['foto']) && file_exists($dados_p['foto'])) {
        $foto_atual = $dados_p['foto'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Monitor - Saúde+</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }

        .sidebar-sistema {
            background-color: #0f172a;
        }

        .input-clinico {
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            outline: none;
            transition: all 0.2s ease-in-out;
            width: 100%;
        }

        .input-clinico:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        }
    </style>
</head>

<body class="flex min-h-screen text-slate-700 overflow-x-hidden">

    <aside id="sidebar" class="sidebar-sistema w-[260px] text-white p-5 flex flex-col shrink-0 hidden md:flex">
        <div class="text-center mb-8 border-b border-slate-700 pb-4">
            <div class="w-20 h-20 mx-auto mb-2 rounded-full overflow-hidden border-2 border-indigo-500">
                <img src="<?php echo $foto_atual; ?>?v=<?php echo time(); ?>" class="w-full h-full object-cover">
            </div>
            <h4 class="font-semibold text-sm"><?php echo htmlspecialchars(ucwords(strtolower($nome_logado))); ?></h4>
            <span class="text-[10px] bg-indigo-900 text-indigo-300 px-3 py-1 rounded-full font-bold uppercase tracking-wider"><?php echo $funcao_exibicao; ?></span>
        </div>
        <nav class="flex flex-col gap-2 grow">
            <a href="painel.php" class="flex items-center gap-3 text-slate-300 p-3 rounded-lg hover:bg-slate-800 transition"><i class="fa-solid fa-chart-pie w-5"></i> <span>Painel Principal</span></a>
            <a href="relatorios_recebidos.php" class="flex items-center gap-3 text-slate-300 p-3 rounded-lg hover:bg-slate-800 transition"><i class="fa-solid fa-inbox w-5"></i> <span>Caixa de Entrada</span></a>
            <a href="cadastrar_colaborador.php" class="flex items-center gap-3 text-slate-300 p-3 rounded-lg hover:bg-slate-800 transition"><i class="fa-solid fa-user-plus w-5"></i> <span>Cadastrar Novo</span></a>
            <a href="gerenciar_pacientes.php" class="flex items-center gap-3 text-slate-300 p-3 rounded-lg hover:bg-slate-800 transition"><i class="fa-solid fa-user-injured w-5"></i> <span>Gerenciar Pacientes</span></a>
            <a href="gerenciar_colaboradores.php" class="flex items-center gap-3 text-white bg-indigo-600 p-3 rounded-lg font-bold shadow-lg shadow-indigo-900/50"><i class="fa-solid fa-user-md w-5"></i> <span>Gerenciar Monitores</span></a>
            <a href="relatorios.php" class="flex items-center gap-3 text-slate-300 p-3 rounded-lg hover:bg-slate-800 transition"><i class="fa-solid fa-magnifying-glass-chart w-5"></i> <span>Auditoria & Relatórios</span></a>
        </nav>
        <div class="border-t border-slate-700 pt-4 mt-auto">
            <a href="sair.php" class="flex items-center gap-3 text-red-400 p-3 rounded-lg hover:bg-red-950 font-bold"><i class="fa-solid fa-right-from-bracket w-5"></i> <span>Sair</span></a>
        </div>
    </aside>

    <main class="flex-1 p-4 sm:p-8 lg:p-10 overflow-y-auto">

        <div class="max-w-3xl mx-auto w-full mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200 pb-5">
            <div>
                <span class="text-xs font-black text-indigo-600 uppercase tracking-widest">Equipe Clínica</span>
                <h2 class="text-3xl font-black text-slate-900 tracking-tight mt-1">Editar Colaborador</h2>
                <p class="text-sm text-slate-500 mt-0.5">Mantenha os dados da sua equipe sempre atualizados.</p>
            </div>
            <a href="gerenciar_colaboradores.php" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-xl font-bold text-xs transition-all shadow-sm">
                <i class="fa-solid fa-arrow-left"></i> Voltar para a lista
            </a>
        </div>

        <?php if (!empty($mensagem_sucesso)): ?>
            <div class="max-w-3xl mx-auto bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl mb-6 font-bold flex items-center gap-3 shadow-sm">
                <i class="fa-solid fa-circle-check text-xl text-emerald-600"></i> <?php echo $mensagem_sucesso; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($mensagem_erro)): ?>
            <div class="max-w-3xl mx-auto bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-xl mb-6 font-bold flex items-center gap-3 shadow-sm">
                <i class="fa-solid fa-triangle-exclamation text-xl text-rose-600"></i> <?php echo $mensagem_erro; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="max-w-3xl mx-auto w-full bg-white rounded-2xl border border-slate-200 shadow-xl shadow-slate-100 overflow-hidden">

            <div class="p-6 bg-slate-900 text-white flex items-center gap-4 border-b border-slate-800">
                <div class="w-12 h-12 rounded-xl bg-indigo-600/20 text-indigo-400 flex items-center justify-center text-xl shadow-inner border border-indigo-500/30">
                    <i class="fa-solid fa-user-pen"></i>
                </div>
                <div>
                    <h3 class="font-bold text-base text-white">Ficha de Edição</h3>
                    <p class="text-xs text-slate-400">ID do Profissional: <span class="font-mono text-indigo-400 font-bold">#<?php echo $monitor['id']; ?></span></p>
                </div>
            </div>

            <div class="p-6 sm:p-8 flex flex-col gap-6 bg-slate-50/50">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="flex flex-col">
                        <label class="text-xs font-bold text-slate-600 mb-1.5">Nome Completo *</label>
                        <input type="text" name="nome" required value="<?php echo htmlspecialchars($monitor['nome'] ?? ''); ?>" class="input-clinico">
                    </div>
                    <div class="flex flex-col">
                        <label class="text-xs font-bold text-slate-600 mb-1.5">CPF *</label>
                        <input type="text" name="cpf" required value="<?php echo htmlspecialchars($monitor['cpf'] ?? ''); ?>" class="input-clinico" placeholder="000.000.000-00">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="flex flex-col">
                        <label class="text-xs font-bold text-slate-600 mb-1.5">E-mail Corporativo (Login) *</label>
                        <input type="email" name="email" required value="<?php echo htmlspecialchars($monitor['email'] ?? ''); ?>" class="input-clinico">
                    </div>
                    <div class="flex flex-col">
                        <label class="text-xs font-bold text-slate-600 mb-1.5">Telefone</label>
                        <input type="text" name="telefone" value="<?php echo htmlspecialchars($monitor['telefone'] ?? ''); ?>" class="input-clinico" placeholder="(00) 00000-0000">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="flex flex-col">
                        <label class="text-xs font-bold text-slate-600 mb-1.5">Formação Profissional</label>
                        <input type="text" name="formacao" value="<?php echo htmlspecialchars($monitor['formacao'] ?? ''); ?>" class="input-clinico text-indigo-700 font-semibold" placeholder="Ex: Psicologia Clínica">
                    </div>
                    <div class="flex flex-col">
                        <label class="text-xs font-bold text-slate-600 mb-1.5">Nova Senha</label>
                        <input type="password" name="senha" placeholder="Deixe em branco para não alterar..." class="input-clinico">
                    </div>
                </div>
            </div>

            <div class="p-4 bg-slate-100 border-t border-slate-200 flex justify-end gap-3 items-center">
                <a href="gerenciar_colaboradores.php" class="text-sm font-bold text-slate-500 hover:text-slate-800 transition-all mr-auto ml-2">Cancelar</a>

                <button type="submit" name="atualizar" class="px-8 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl transition-all shadow-md flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i> Atualizar Cadastro
                </button>
            </div>
        </form>

        <footer class="text-center text-xs text-slate-400 mt-12 mb-4">
            <p>&copy; 2026 <strong>Saúde+. Todos os direitos reservados.</strong></p>
        </footer>
    </main>

</body>

</html>