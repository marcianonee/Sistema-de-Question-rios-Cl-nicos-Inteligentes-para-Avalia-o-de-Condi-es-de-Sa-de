<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');

$id_logado = $_SESSION['id'] ?? null;
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? '';

// Trava de segurança: Perfis permitidos a interagir com exclusões hierárquicas
$is_super = ($tipo_logado === 'Super_Usuario' || $tipo_logado === 'Super');
$is_coord = (!empty($tipo_logado) && strpos($tipo_logado, 'Coordenador') !== false);
$is_monitor = ($tipo_logado === 'Profissional' || $tipo_logado === 'Monitor');

if (!$is_super && !$is_coord && !$is_monitor) {
    header("Location: painel.php");
    exit();
}

$funcao_exibicao = $is_super ? "Super Usuário" : ($is_coord ? "Coordenador" : "Monitor");

// Recupera o ID que será excluído
$id_exclusao = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Segurança: Não permite ID nulo e impede que o usuário tente se autoexcluir
if ($id_exclusao === 0 || $id_exclusao === (int)$id_logado) {
    header("Location: painel.php");
    exit();
}

// BUSCA O USUÁRIO ALVO PRIMEIRO PARA MAPEAR SUA POSIÇÃO NA ÁRVORE
$sql_alvo = "SELECT id, nome, cpf, email, tipo, superior_id FROM usuarios WHERE id = '$id_exclusao'";
$res_alvo = $conn->query($sql_alvo);

if (!$res_alvo || $res_alvo->num_rows === 0) {
    header("Location: painel.php");
    exit();
}

$alvo = $res_alvo->fetch_assoc();

// Define para qual tela o sistema deve retornar após a conclusão da exclusão
$redirecionar_para = ($alvo['tipo'] === 'Paciente') ? 'gerenciar_pacientes.php' : 'gerenciar_colaboradores.php';

// VALIDAÇÃO AVANÇADA DE HIERARQUIA ADMINISTRATIVA (MÁXIMA GOVERNANÇA)
$permitido = false;

if ($is_super) {
    $target_sup_id = $alvo['superior_id'];

    if ($target_sup_id == $id_logado || empty($target_sup_id)) {
        // Subordinado direto do Super Usuário (Ex: Coordenador dele)
        $permitido = true;
    } else {
        // Verifica se o criador do alvo responde a este Super Usuário (Ex: Monitor de um Coordenador dele)
        $check_tree = $conn->query("SELECT superior_id FROM usuarios WHERE id = '$target_sup_id'");
        if ($check_tree && $check_tree->num_rows > 0) {
            $parent = $check_tree->fetch_assoc();
            if ($parent['superior_id'] == $id_logado) {
                $permitido = true;
            } else {
                // Varredura profunda (Ex: Paciente cadastrado por um Monitor que pertence a um Coordenador deste Super)
                $check_tree2 = $conn->query("SELECT superior_id FROM usuarios WHERE id = '{$parent['superior_id']}'");
                if ($check_tree2 && $check_tree2->num_rows > 0) {
                    $grandparent = $check_tree2->fetch_assoc();
                    if ($grandparent['superior_id'] == $id_logado) {
                        $permitido = true;
                    }
                }
            }
        }
    }
} elseif ($is_coord) {
    // Coordenadores gerenciam apenas sua sub-árvore local de Monitores e Pacientes
    $target_sup_id = $alvo['superior_id'];
    if ($target_sup_id == $id_logado) {
        $permitido = true;
    } else {
        $check_tree = $conn->query("SELECT superior_id FROM usuarios WHERE id = '$target_sup_id'");
        if ($check_tree && $check_tree->num_rows > 0) {
            $parent = $check_tree->fetch_assoc();
            if ($parent['superior_id'] == $id_logado) {
                $permitido = true;
            }
        }
    }
} elseif ($is_monitor) {
    // Monitores possuem permissão restrita para remover apenas pacientes criados diretamente por eles
    if ($alvo['tipo'] === 'Paciente' && $alvo['superior_id'] == $id_logado) {
        $permitido = true;
    }
}

// Bloqueio de segurança caso o usuário tente invadir ou apagar um registro fora de sua árvore administrativa
if (!$permitido) {
    header("Location: $redirecionar_para");
    exit();
}

$mensagem_erro = "";

// PROCESSAMENTO DA EXCLUSÃO APÓS CONFIRMAÇÃO

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar_exclusao'])) {
    $sql_delete = "DELETE FROM usuarios WHERE id = '$id_exclusao'";
    if ($conn->query($sql_delete)) {
        header("Location: $redirecionar_para");
        exit();
    } else {
        $mensagem_erro = "Erro operacional ao remover registro do banco de dados: " . $conn->error;
    }
}

// Foto de Perfil do Painel Lateral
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
    <title>Excluir Perfil - Saúde+</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }

        #sidebar {
            background-color: #0f172a;
            width: 260px;
            z-index: 50;
            transition: transform 0.3s ease;
        }

        @media (max-width: 768px) {
            #sidebar {
                position: fixed;
                transform: translateX(-100%);
                min-height: 100vh;
            }

            #sidebar.open {
                transform: translateX(0);
            }
        }
    </style>
</head>

<body class="flex min-h-screen text-slate-700 overflow-x-hidden">

    <div id="overlay" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden"></div>

    <aside id="sidebar" class="text-slate-300 flex flex-col justify-between min-h-screen shrink-0 md:fixed md:top-0 md:bottom-0 md:left-0 shadow-xl">
        <div>
            <div class="p-6 flex items-center justify-between border-b border-slate-800">
                <div class="flex items-center gap-3 text-white">
                    <i class="fa-solid fa-heart-pulse text-2xl text-rose-500"></i>
                    <span class="font-bold text-lg tracking-wide">Saúde+</span>
                </div>
                <button id="btnCloseMobile" class="md:hidden text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <nav class="p-4 flex flex-col gap-2 mt-2">
                <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-house w-5 text-center"></i> <span>Painel Principal</span></a>
                <a href="relatorios_recebidos.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-inbox w-5 text-center"></i> <span>Caixa de Entrada</span></a>
                <a href="cadastrar_colaborador.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-user-plus w-5 text-center"></i> <span>Cadastrar Novo</span></a>
                <a href="gerenciar_pacientes.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-user-injured w-5 text-center"></i> <span>Gerenciar Pacientes</span></a>
                <?php if (!$is_monitor): ?>
                    <a href="gerenciar_colaboradores.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-user-md w-5 text-center"></i> <span>Gerenciar Monitores</span></a>
                <?php endif; ?>
                <a href="relatorios.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-magnifying-glass-chart w-5 text-center"></i> <span>Auditoria & Relatórios</span></a>
                <a href="perfil.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-gears w-5 text-center"></i> <span>Configurações</span></a>
            </nav>
        </div>
        <div class="p-4 border-t border-slate-800">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:bg-red-500/20 hover:text-red-400 transition-all"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> <span>Sair</span></a>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-h-screen md:ml-[260px]">
        <header class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-30 shadow-sm">
            <div class="flex items-center gap-4">
                <button id="btnMenuMobile" class="md:hidden text-slate-500 hover:text-rose-600 p-2"><i class="fa-solid fa-bars text-2xl"></i></button>
                <h1 class="text-xl font-black text-slate-800 tracking-tight">Zona de Segurança</h1>
            </div>
            <div class="flex items-center gap-3 bg-slate-50 border border-slate-200 rounded-2xl p-2 px-4">
                <div class="hidden sm:flex flex-col text-right">
                    <span class="text-sm font-bold text-slate-900"><?php echo htmlspecialchars(ucwords(strtolower($nome_logado))); ?></span>
                    <span class="text-[10px] font-black text-rose-600 uppercase tracking-widest"><?php echo $funcao_exibicao; ?></span>
                </div>
                <img src="<?php echo $foto_atual; ?>?v=<?php echo time(); ?>" class="w-10 h-10 rounded-full object-cover border-2 border-white shadow-sm">
            </div>
        </header>

        <main class="p-4 sm:p-6 lg:p-8 flex-1 flex flex-col justify-between">
            <div class="flex-1 flex flex-col items-center justify-center py-6">

                <?php if (!empty($mensagem_erro)): ?>
                    <div class="max-w-xl w-full bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-xl mb-6 font-bold flex items-center gap-3 shadow-sm">
                        <i class="fa-solid fa-triangle-exclamation text-xl text-rose-600"></i> <?php echo $mensagem_erro; ?>
                    </div>
                <?php endif; ?>

                <div class="max-w-xl w-full bg-white rounded-3xl border border-rose-200 shadow-2xl shadow-rose-950/5 overflow-hidden transition-all">
                    <div class="bg-rose-50 p-6 sm:p-8 flex flex-col items-center text-center border-b border-rose-100">
                        <div class="w-16 h-16 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center text-3xl mb-4 shadow-inner">
                            <i class="fa-solid fa-user-xmark"></i>
                        </div>
                        <h2 class="text-2xl font-black text-rose-900 tracking-tight">Garantia de Exclusão</h2>
                        <p class="text-sm text-rose-700 mt-2 font-medium">Você está prestes a remover permanentemente este cadastro do sistema de auditoria clínica.</p>
                    </div>

                    <div class="p-6 sm:p-8">
                        <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">Identificação do Registro Selecionado:</h3>

                        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 sm:p-5 mb-6">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                                <div>
                                    <span class="block text-xs text-slate-400 mb-0.5">Nome Completo</span>
                                    <strong class="text-slate-800 font-bold"><?php echo htmlspecialchars($alvo['nome']); ?></strong>
                                </div>
                                <div>
                                    <span class="block text-xs text-slate-400 mb-0.5">CPF de Registro</span>
                                    <strong class="text-slate-800"><?php echo htmlspecialchars($alvo['cpf']); ?></strong>
                                </div>
                                <div>
                                    <span class="block text-xs text-slate-400 mb-0.5">Categoria de Acesso</span>
                                    <span class="inline-block bg-rose-100 text-rose-800 px-2.5 py-0.5 rounded-md text-xs font-black uppercase mt-0.5"><?php echo htmlspecialchars($alvo['tipo']); ?></span>
                                </div>
                                <div>
                                    <span class="block text-xs text-slate-400 mb-0.5">E-mail de Login</span>
                                    <strong class="text-slate-700 truncate block"><?php echo htmlspecialchars($alvo['email']); ?></strong>
                                </div>
                            </div>
                        </div>

                        <form method="POST" action="" class="flex flex-col sm:flex-row gap-3">
                            <a href="<?php echo $redirecionar_para; ?>" class="flex-1 text-center py-3 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition-all border border-slate-200 text-sm">
                                Abortar Operação
                            </a>
                            <button type="submit" name="confirmar_exclusao" class="flex-1 py-3 px-4 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl transition-all shadow-md shadow-rose-600/10 flex items-center justify-center gap-2 text-sm">
                                <i class="fa-solid fa-trash-can"></i> Confirmar Exclusão
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <footer class="text-center border-t border-slate-200 pt-6 text-xs text-slate-400 w-full">
                <p>&copy; 2026 <strong>Saúde+. Todos os direitos reservados.</strong></p>
                <div class="mt-2">
                    <strong>Desenvolvido por:</strong>
                    <a href="https://github.com/cyntialara-star" target="_blank" class="text-blue-600 hover:underline font-bold">Lara Cyntia Nanque</a>,
                    <a href="https://github.com/marcianonee" target="_blank" class="text-blue-600 hover:underline font-bold">Marciano Bifa Có</a> e
                    <a href="https://www.linkedin.com/in/tuian-lemos-indami-3215b8298" target="_blank" class="text-blue-600 hover:underline font-bold">Tuian Lemos Indami</a>
                </div>
            </footer>
        </main>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const btnMenuMobile = document.getElementById('btnMenuMobile');
        const btnCloseMobile = document.getElementById('btnCloseMobile');
        const overlay = document.getElementById('overlay');

        function toggleMenu() {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('hidden');
        }
        btnMenuMobile?.addEventListener('click', toggleMenu);
        btnCloseMobile?.addEventListener('click', toggleMenu);
        overlay?.addEventListener('click', toggleMenu);
    </script>
</body>

</html>