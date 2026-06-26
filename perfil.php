<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');
$id_logado = $_SESSION['id'] ?? null;
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? '';

$mensagem_sucesso = "";
$mensagem_erro = "";

// PROCESSAMENTO DO FORMULÁRIO DE ATUALIZAÇÃO COMPLETA (SALVAMENTO)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_salvar_perfil'])) {
    $nome = trim($conn->real_escape_string($_POST['nome']));
    $email = trim($conn->real_escape_string($_POST['email']));
    $cpf = trim($conn->real_escape_string($_POST['cpf']));
    $telefone = trim($conn->real_escape_string($_POST['telefone']));
    $data_nascimento = trim($conn->real_escape_string($_POST['data_nascimento']));
    $estado = trim($conn->real_escape_string($_POST['estado']));
    $cidade = trim($conn->real_escape_string($_POST['cidade']));
    $endereco = trim($conn->real_escape_string($_POST['endereco']));
    $senha_nova = $_POST['senha'];

    if (empty($nome) || empty($email)) {
        $mensagem_erro = "Nome e E-mail são campos obrigatórios.";
    } else {
        $sql_update = "UPDATE usuarios SET 
                        nome = '$nome', 
                        email = '$email', 
                        cpf = '$cpf', 
                        telefone = '$telefone', 
                        estado = '$estado', 
                        cidade = '$cidade', 
                        endereco = '$endereco'";

        if (!empty($data_nascimento)) {
            $sql_update .= ", data_nascimento = '$data_nascimento'";
        } else {
            $sql_update .= ", data_nascimento = NULL";
        }

        if (isset($_POST['formacao'])) {
            $formacao = trim($conn->real_escape_string($_POST['formacao']));
            $sql_update .= ", formacao = '$formacao'";
        }

        if (!empty($senha_nova)) {
            $sql_update .= ", senha = '$senha_nova'";
        }

        $sql_update .= " WHERE id = '$id_logado'";

        if ($conn->query($sql_update)) {
            $mensagem_sucesso = "Os seus dados cadastrais foram atualizados com sucesso!";
            $_SESSION['nome'] = $nome;
            $nome_logado = $nome;
        } else {
            $mensagem_erro = "Erro ao atualizar dados: " . $conn->error;
        }
    }
}

// LÓGICA DE UPLOAD DE FOTO DE PERFIL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto'])) {
    $arquivo = $_FILES['foto'];
    if ($arquivo['error'] === UPLOAD_ERR_OK) {
        $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
        if (in_array($extensao, ['jpg', 'jpeg', 'png'])) {
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            $novo_nome = "perfil_" . $id_logado . "_" . time() . "." . $extensao;
            $destino = "uploads/" . $novo_nome;
            if (move_uploaded_file($arquivo['tmp_name'], $destino)) {
                $conn->query("UPDATE usuarios SET foto = '$destino' WHERE id = '$id_logado'");
                header("Location: perfil.php");
                exit();
            }
        }
    }
}

// BUSCA DADOS ATUALIZADOS DO USUÁRIO LOGADO E HIERARQUIA RIGOROSA
$sql = "SELECT * FROM usuarios WHERE id = '$id_logado'";
$res = $conn->query($sql);
$dados = $res->fetch_assoc();

// Nomenclatura e Cores baseadas na Hierarquia Oficial
$is_admin = ($tipo_logado === 'Administrador_Global' || $tipo_logado === 'Root');
$is_super = ($tipo_logado === 'Super_Usuario' || $tipo_logado === 'Super');
$is_coord = (!empty($tipo_logado) && strpos($tipo_logado, 'Coordenador') !== false);
$is_monitor = ($tipo_logado === 'Profissional' || $tipo_logado === 'Monitor');
$is_paciente = ($tipo_logado === 'Paciente');

$cor_tema = 'bg-slate-600';

if ($is_admin) {
    $funcao_exibicao = "Administrador Global";
    $cor_tema = "bg-purple-600";
} elseif ($is_super) {
    $funcao_exibicao = "Super Usuário Regional";
    $cor_tema = "bg-rose-600";
} elseif ($is_coord) {
    $funcao_exibicao = "Coordenador";
    $cor_tema = "bg-amber-600";
} elseif ($is_monitor) {
    $funcao_exibicao = "Monitor";
    $cor_tema = "bg-blue-600";
} else {
    $funcao_exibicao = "Paciente";
    $cor_tema = "bg-emerald-500";
}

$foto_atual = 'img/default-avatar.png';
if (!empty($dados['foto']) && file_exists($dados['foto'])) {
    $foto_atual = $dados['foto'];
}


// DADOS PARA O MENU LATERAL (Notificações e Pendências)
$qtd_nao_lidas = $conn->query("SELECT COUNT(id) as total FROM notificacoes WHERE destinatario_id = '$id_logado' AND lida = 0")->fetch_assoc()['total'] ?? 0;
$pendentes = 0;
if ($is_admin) {
    $pendentes = $conn->query("SELECT COUNT(id) as total FROM usuarios WHERE status = 'PENDENTE' AND deleted_at IS NULL")->fetch_assoc()['total'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
        }

        /* Estilos para transição suave dos campos de formulário */
        .input-perfil:disabled {
            background-color: #f1f5f9;
            /* bg-slate-100 */
            color: #64748b;
            /* text-slate-500 */
            border-color: #e2e8f0;
            /* border-slate-200 */
            cursor: not-allowed;
        }

        .input-perfil:not(:disabled) {
            background-color: #ffffff;
            color: #0f172a;
            /* text-slate-900 */
            border-color: #6366f1;
            /* border-indigo-500 */
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
    </style>
</head>

<body class="flex min-h-screen bg-slate-50 text-slate-800 relative">

    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/50 z-40 hidden md:hidden backdrop-blur-sm transition-opacity"></div>

    <aside id="sidebar" class="w-[280px] bg-slate-900 text-slate-300 flex flex-col justify-between h-screen shadow-2xl fixed md:relative z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out shrink-0">
        <div class="overflow-y-auto h-full flex flex-col custom-scrollbar">

            <div class="p-4 flex justify-end md:hidden">
                <button id="btn-close-menu" class="text-slate-400 hover:text-white">
                    <i class="fa-solid fa-xmark text-2xl"></i>
                </button>
            </div>

            <div class="text-center mt-8 mb-4 px-4">
                <img src="<?php echo $foto_atual; ?>?v=<?php echo time(); ?>" class="w-16 h-16 mx-auto rounded-full border-2 border-slate-500 object-cover mb-2 shadow-lg">
                <h4 class="text-white text-sm font-semibold"><?php echo htmlspecialchars(ucwords(strtolower($nome_logado))); ?></h4>
                <span class="text-[10px] <?php echo $cor_tema; ?> text-white px-3 py-1 rounded-full font-bold uppercase mt-1 inline-block tracking-wider">
                    <?php echo htmlspecialchars($funcao_exibicao); ?>
                </span>
            </div>

            <nav class="p-4 flex flex-col gap-2 flex-1 mt-2">
                <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-chart-line w-5"></i> <span>Dashboard</span></a>

                <a href="notificacoes.php" class="flex items-center justify-between px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                    <div class="flex items-center gap-3"><i class="fa-solid fa-bell w-5"></i> <span>Notificações</span></div>
                    <?php if ($qtd_nao_lidas > 0): ?>
                        <span class="bg-rose-500 text-white text-[10px] font-black px-2 py-0.5 rounded-full shadow-sm"><?php echo $qtd_nao_lidas; ?></span>
                    <?php endif; ?>
                </a>

                <?php if ($is_admin): ?>
                    <div class="text-xs font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Gestão Nacional</div>
                    <a href="gerenciar_usuarios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-user-shield w-5"></i> <span>Super Usuários</span></a>
                    <a href="aprovacoes.php" class="flex items-center justify-between px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                        <div class="flex items-center gap-3"><i class="fa-solid fa-check-to-slot w-5"></i> <span>Aprovações</span></div>
                        <?php if ($pendentes > 0): ?>
                            <span class="bg-amber-500 text-white text-[10px] font-black px-2 py-0.5 rounded-full shadow-sm"><?php echo $pendentes; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="auditoria.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-list-check w-5"></i> <span>Auditoria Nacional</span></a>
                    <a href="relatorios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-file-invoice w-5"></i> <span>Relatórios & Dossiês</span></a>
                <?php endif; ?>

                <?php if ($is_super || $is_coord || $is_monitor): ?>
                    <div class="text-xs font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Operacional Clínico</div>
                    <a href="gerenciar_pacientes.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-users w-5"></i> <span>Pacientes</span></a>
                    <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-calendar-check w-5"></i> <span>Agenda</span></a>
                    <a href="relatorios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-file-invoice w-5"></i> <span>Relatórios & Dossiês</span></a>
                <?php endif; ?>

                <?php if ($is_paciente): ?>
                    <div class="text-xs font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Saúde Pessoal</div>
                    <a href="responder_sono.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-clipboard-list w-5"></i> <span>Responder Escala</span></a>
                    <a href="meus_questionarios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-clock-rotate-left w-5"></i> <span>Meus Resultados</span></a>
                <?php endif; ?>

                <div class="text-xs font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Conta</div>
                <a href="perfil.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-indigo-600 text-white font-bold shadow-md"><i class="fa-solid fa-user-pen w-5"></i> <span>Meu Perfil</span></a>
            </nav>

            <div class="p-4 border-t border-slate-800 mt-auto">
                <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 transition"><i class="fa-solid fa-arrow-right-from-bracket w-5"></i> <span>Sair com Segurança</span></a>
            </div>
        </div>
    </aside>

    <main class="flex-1 p-4 md:p-8 overflow-y-auto w-full">
        <header class="flex justify-between items-center mb-8 bg-white md:bg-transparent p-4 md:p-0 rounded-2xl md:rounded-none shadow-sm md:shadow-none border border-slate-200 md:border-none">
            <div class="flex items-center gap-4">
                <button id="btn-open-menu" class="md:hidden text-slate-700 hover:text-indigo-600 focus:outline-none bg-slate-100 p-2 rounded-lg">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <div>
                    <h1 class="text-2xl md:text-3xl font-black text-slate-800 tracking-tight">Configurações de Perfil</h1>
                    <p class="text-slate-500 font-medium mt-1 hidden sm:block">Visualize e edite as informações da sua conta.</p>
                </div>
            </div>
        </header>

        <?php if (!empty($mensagem_sucesso)): ?>
            <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl font-bold mb-6 border border-emerald-200 flex items-start gap-3 shadow-sm">
                <i class="fa-solid fa-circle-check text-xl mt-0.5"></i>
                <span><?php echo $mensagem_sucesso; ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($mensagem_erro)): ?>
            <div class="bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6 border border-rose-200 flex items-start gap-3 shadow-sm">
                <i class="fa-solid fa-triangle-exclamation text-xl mt-0.5"></i>
                <span><?php echo $mensagem_erro; ?></span>
            </div>
        <?php endif; ?>

        <div class="bg-white p-6 md:p-8 rounded-2xl border border-slate-200 shadow-sm max-w-5xl">

            <div class="flex flex-col sm:flex-row items-center gap-6 border-b border-slate-200 pb-8 mb-8">
                <div class="relative w-32 h-32 rounded-full overflow-hidden border-4 border-slate-100 shadow-lg group shrink-0">
                    <img src="<?php echo $foto_atual; ?>?v=<?php echo time(); ?>" alt="Avatar" class="w-full h-full object-cover">
                    <form method="POST" enctype="multipart/form-data" class="absolute inset-0 bg-slate-900/60 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300 cursor-pointer">
                        <label class="w-full h-full flex flex-col items-center justify-center text-white text-xs font-bold cursor-pointer gap-1">
                            <i class="fa-solid fa-camera text-xl"></i>
                            <span class="text-center px-2">Alterar Foto</span>
                            <input type="file" name="foto" accept="image/jpeg, image/jpg, image/png" class="hidden" onchange="this.form.submit()">
                        </label>
                    </form>
                </div>

                <div class="text-center sm:text-left">
                    <h3 class="text-2xl font-black text-slate-800 mb-1"><?php echo htmlspecialchars(ucwords(strtolower($dados['nome']))); ?></h3>
                    <p class="text-slate-500 font-medium mb-3"><i class="fa-regular fa-envelope mr-1"></i> <?php echo htmlspecialchars($dados['email']); ?></p>
                    <span class="text-xs <?php echo $cor_tema; ?> text-white px-4 py-1.5 rounded-full font-bold uppercase tracking-widest shadow-sm">
                        <i class="fa-solid fa-shield-halved mr-1"></i> <?php echo $funcao_exibicao; ?>
                    </span>
                </div>
            </div>

            <form action="" method="POST" class="space-y-6">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Nome Completo *</label>
                        <input type="text" name="nome" value="<?php echo htmlspecialchars($dados['nome']); ?>" required disabled class="input-perfil w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">E-mail / Login *</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($dados['email']); ?>" required disabled class="input-perfil w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">CPF</label>
                        <input type="text" name="cpf" value="<?php echo htmlspecialchars($dados['cpf'] ?? ''); ?>" placeholder="000.000.000-00" disabled class="input-perfil w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Telefone / WhatsApp</label>
                        <input type="text" name="telefone" value="<?php echo htmlspecialchars($dados['telefone'] ?? ''); ?>" placeholder="(00) 00000-0000" disabled class="input-perfil w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Data de Nascimento</label>
                        <input type="date" name="data_nascimento" value="<?php echo htmlspecialchars($dados['data_nascimento'] ?? ''); ?>" disabled class="input-perfil w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Nova Senha</label>
                        <input type="password" name="senha" placeholder="Deixe em branco para não alterar" disabled class="input-perfil w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Estado (UF)</label>
                        <input type="text" name="estado" value="<?php echo htmlspecialchars($dados['estado'] ?? ''); ?>" placeholder="Ex: SP" disabled class="input-perfil w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Cidade</label>
                        <input type="text" name="cidade" value="<?php echo htmlspecialchars($dados['cidade'] ?? ''); ?>" placeholder="Ex: São Paulo" disabled class="input-perfil w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                    </div>

                    <?php if (!$is_paciente): ?>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Formação Profissional / Especialidade</label>
                            <input type="text" name="formacao" value="<?php echo htmlspecialchars($dados['formacao'] ?? ''); ?>" placeholder="Ex: Gestor de Saúde" disabled class="input-perfil w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                        </div>
                    <?php endif; ?>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Endereço Residencial Completo</label>
                        <textarea name="endereco" rows="2" placeholder="Rua, Número, Bairro..." disabled class="input-perfil w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none resize-none"><?php echo htmlspecialchars($dados['endereco'] ?? ''); ?></textarea>
                    </div>

                </div>

                <div class="border-t border-slate-200 pt-6 mt-8 flex justify-end">
                    <button type="button" id="btn-editar-dados" class="bg-slate-800 hover:bg-slate-900 text-white font-bold py-3 px-8 rounded-xl transition shadow-md flex items-center gap-2">
                        <i class="fa-solid fa-user-pen"></i> Editar Meus Dados
                    </button>

                    <div id="container-botao-salvar" class="hidden">
                        <button type="submit" name="btn_salvar_perfil" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-8 rounded-xl transition shadow-md shadow-indigo-200 flex items-center gap-2">
                            <i class="fa-solid fa-floppy-disk"></i> Salvar Alterações
                        </button>
                    </div>
                </div>

            </form>
        </div>

        <footer class="text-center mt-12 pt-6 border-t border-slate-200 text-xs text-slate-500">
            <p>&copy; 2026 <strong>Todos os direitos reservados.</strong></p>
            <div class="mt-2 text-slate-400">
                <strong>Desenvolvido por:</strong>
                <a href="https://github.com/cyntialara-star" target="_blank" class="text-indigo-500 hover:text-indigo-700 font-bold transition">Lara Cyntia Nanque</a>,
                <a href="https://github.com/marcianonee" target="_blank" class="text-indigo-500 hover:text-indigo-700 font-bold transition">Marciano Bifa Có</a> e
                <a href="https://www.linkedin.com/in/tuian-lemos-indami-3215b8299/" target="_blank" class="text-indigo-500 hover:text-indigo-700 font-bold transition">Tuian Indami</a>
            </div>
        </footer>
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

        // Lógica de Edição de Perfil
        document.getElementById('btn-editar-dados').addEventListener('click', function() {
            const campos = document.querySelectorAll('.input-perfil');
            const containerSalvar = document.getElementById('container-botao-salvar');

            campos.forEach(campo => {
                if (campo.hasAttribute('disabled')) {
                    campo.removeAttribute('disabled');
                }
            });

            containerSalvar.classList.remove('hidden');
            containerSalvar.classList.add('flex');
            this.classList.add('hidden');
        });
    </script>
</body>

</html>