<?php
include('conexao.php');
include('proteger.php');

$id_logado = $_SESSION['id'] ?? null;
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? 'Paciente';

$cor_tema = 'bg-slate-600';
$titulo_cargo = $tipo_logado;

$is_admin = ($tipo_logado === 'Root' || $tipo_logado === 'Administrador_Global');
$is_super = ($tipo_logado === 'Super_Usuario');
$is_coord = (strpos($tipo_logado, 'Coordenador') !== false);
$is_monitor = ($tipo_logado === 'Monitor' || $tipo_logado === 'Profissional');

if ($is_admin) {
    $cor_tema = 'bg-purple-600';
    $titulo_cargo = 'Administrador Global';
} elseif ($is_super) {
    $cor_tema = 'bg-rose-600';
    $titulo_cargo = 'Super Usuário Regional';
} elseif ($is_coord) {
    $cor_tema = 'bg-amber-600';
} elseif ($is_monitor) {
    $cor_tema = 'bg-blue-600';
} elseif ($tipo_logado === 'Paciente') {
    $cor_tema = 'bg-emerald-500';
}

$foto_atual = 'img/default-avatar.png';
$res_pic = $conn->query("SELECT foto FROM usuarios WHERE id = '$id_logado'");
if ($res_pic && $res_pic->num_rows > 0) {
    $dados_p = $res_pic->fetch_assoc();
    if (!empty($dados_p['foto']) && file_exists($dados_p['foto'])) {
        $foto_atual = $dados_p['foto'];
    }
}

$total_super = $total_coord = $total_monitores = $total_pacientes = $pendentes = 0;

if ($is_admin) {
    $total_super = $conn->query("SELECT COUNT(id) as total FROM usuarios WHERE tipo = 'Super_Usuario' AND deleted_at IS NULL")->fetch_assoc()['total'] ?? 0;
    $total_coord = $conn->query("SELECT COUNT(id) as total FROM usuarios WHERE tipo LIKE 'Coordenador%' AND deleted_at IS NULL")->fetch_assoc()['total'] ?? 0;
    $total_monitores = $conn->query("SELECT COUNT(id) as total FROM usuarios WHERE (tipo = 'Monitor' OR tipo = 'Profissional') AND deleted_at IS NULL")->fetch_assoc()['total'] ?? 0;
    $total_pacientes = $conn->query("SELECT COUNT(id) as total FROM usuarios WHERE tipo = 'Paciente' AND deleted_at IS NULL")->fetch_assoc()['total'] ?? 0;
    $pendentes = $conn->query("SELECT COUNT(id) as total FROM usuarios WHERE status = 'PENDENTE' AND deleted_at IS NULL")->fetch_assoc()['total'] ?? 0;
}
$qtd_nao_lidas = $conn->query("SELECT COUNT(id) as total FROM notificacoes WHERE destinatario_id = '$id_logado' AND lida = 0")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Principal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #334155;
            border-radius: 10px;
        }

        .submenu {
            overflow: hidden;
            transition: max-height 0.3s ease-in-out;
            max-height: 0;
        }

        .submenu.open {
            max-height: 300px;
        }
    </style>
</head>

<body class="flex min-h-screen text-slate-800">

    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden backdrop-blur-sm transition-opacity"></div>

    <aside id="sidebar" class="w-[280px] bg-[#0f172a] text-slate-300 flex flex-col h-screen fixed left-0 top-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 shadow-2xl">
        <div class="shrink-0 p-6 border-b border-slate-800 text-center relative">
            <button id="btn-close-menu" class="absolute top-4 right-4 text-slate-400 hover:text-white md:hidden"><i class="fa-solid fa-xmark text-2xl"></i></button>
            <img src="<?php echo $foto_atual; ?>" class="w-16 h-16 mx-auto rounded-full border-2 border-slate-500 object-cover mb-2 shadow-lg">
            <h4 class="text-white text-sm font-semibold"><?php echo htmlspecialchars($nome_logado); ?></h4>
            <span class="text-[10px] <?php echo $cor_tema; ?> text-white px-3 py-1 rounded-full font-bold uppercase mt-1 inline-block tracking-wider"><?php echo htmlspecialchars($titulo_cargo); ?></span>
        </div>

        <div class="flex-1 overflow-y-auto p-4 custom-scrollbar">
            <nav class="flex flex-col gap-1.5">
                <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-blue-600 text-white font-bold shadow-md"><i class="fa-solid fa-house w-5 text-center"></i> <span>Dashboard</span></a>

                <?php if ($tipo_logado === 'Paciente'): ?>

                    <a href="notificacoes.php" class="flex items-center justify-between px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition mt-2">
                        <div class="flex items-center gap-3"><i class="fa-solid fa-bell w-5 text-center"></i> <span>Notificações</span></div>
                        <?php if ($qtd_nao_lidas > 0): ?><span class="bg-rose-500 text-white text-[10px] px-2 rounded-full font-bold"><?php echo $qtd_nao_lidas; ?></span><?php endif; ?>
                    </a>

                    <a href="meu_prontuario.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                        <i class="fa-solid fa-notes-medical w-5 text-center"></i> <span>Meu Prontuário</span>
                    </a>

                    <a href="meus_questionarios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                        <i class="fa-solid fa-file-medical w-5 text-center"></i> <span>Meus Resultados</span>
                    </a>

                    <a href="meus_questionarios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                        <i class="fa-solid fa-clock-rotate-left w-5 text-center"></i> <span>Meu Histórico</span>
                    </a>

                    <a href="responder_sono.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                        <i class="fa-solid fa-bed w-5 text-center"></i> <span>Questionários de Sono</span>
                    </a>

                    <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                        <i class="fa-solid fa-calendar-check w-5 text-center"></i> <span>Minha Agenda</span>
                    </a>

                    <a href="perfil.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                        <i class="fa-solid fa-user-gear w-5 text-center"></i> <span>Configurações de Perfil</span>
                    </a>

                <?php else: ?>

                    <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Gestão de Usuários</div>

                    <?php if ($is_admin): ?>
                        <div>
                            <button onclick="toggleMenu('menu-super', 'icon-super')" class="w-full flex items-center justify-between px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition focus:outline-none">
                                <div class="flex items-center gap-3"><i class="fa-solid fa-user-shield w-5 text-center"></i> <span>Super Usuários</span></div>
                                <i class="fa-solid fa-chevron-down text-xs transition-transform duration-300" id="icon-super"></i>
                            </button>
                            <div id="menu-super" class="submenu flex flex-col pl-12 pr-4 bg-slate-800/30 rounded-b-lg">
                                <a href="gerenciar_usuarios.php?tipo=Super_Usuario" class="text-sm text-slate-400 hover:text-white py-2 block border-l-2 border-transparent hover:border-indigo-500 pl-2 transition">Gerenciar Super Usuários</a>
                                <a href="gerenciar_usuarios.php?tipo=Super_Usuario&abrir_modal=true" class="text-sm text-slate-400 hover:text-white py-2 block border-l-2 border-transparent hover:border-indigo-500 pl-2 transition">Cadastrar Super Usuário</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($is_admin || $is_super): ?>
                        <div>
                            <button onclick="toggleMenu('menu-coord', 'icon-coord')" class="w-full flex items-center justify-between px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition focus:outline-none">
                                <div class="flex items-center gap-3"><i class="fa-solid fa-sitemap w-5 text-center"></i> <span>Coordenadores</span></div>
                                <i class="fa-solid fa-chevron-down text-xs transition-transform duration-300" id="icon-coord"></i>
                            </button>
                            <div id="menu-coord" class="submenu flex flex-col pl-12 pr-4 bg-slate-800/30 rounded-b-lg">
                                <a href="gerenciar_usuarios.php?tipo=Coordenador" class="text-sm text-slate-400 hover:text-white py-2 block border-l-2 border-transparent hover:border-indigo-500 pl-2 transition">Gerenciar Coordenadores</a>
                                <a href="gerenciar_usuarios.php?tipo=Coordenador&abrir_modal=true" class="text-sm text-slate-400 hover:text-white py-2 block border-l-2 border-transparent hover:border-indigo-500 pl-2 transition">Cadastrar Coordenador</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($is_admin || $is_super || $is_coord): ?>
                        <div>
                            <button onclick="toggleMenu('menu-monitor', 'icon-monitor')" class="w-full flex items-center justify-between px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition focus:outline-none">
                                <div class="flex items-center gap-3"><i class="fa-solid fa-users-gear w-5 text-center"></i> <span>Monitores</span></div>
                                <i class="fa-solid fa-chevron-down text-xs transition-transform duration-300" id="icon-monitor"></i>
                            </button>
                            <div id="menu-monitor" class="submenu flex flex-col pl-12 pr-4 bg-slate-800/30 rounded-b-lg">
                                <a href="gerenciar_usuarios.php?tipo=Monitor" class="text-sm text-slate-400 hover:text-white py-2 block border-l-2 border-transparent hover:border-indigo-500 pl-2 transition">Gerenciar Monitores</a>
                                <a href="gerenciar_usuarios.php?tipo=Monitor&abrir_modal=true" class="text-sm text-slate-400 hover:text-white py-2 block border-l-2 border-transparent hover:border-indigo-500 pl-2 transition">Cadastrar Monitor</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($is_admin || $is_super || $is_coord || $is_monitor): ?>
                        <div>
                            <button onclick="toggleMenu('menu-pacientes', 'icon-pacientes')" class="w-full flex items-center justify-between px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition focus:outline-none">
                                <div class="flex items-center gap-3"><i class="fa-solid fa-bed-pulse w-5 text-center"></i> <span>Pacientes</span></div>
                                <i class="fa-solid fa-chevron-down text-xs transition-transform duration-300" id="icon-pacientes"></i>
                            </button>
                            <div id="menu-pacientes" class="submenu flex flex-col pl-12 pr-4 bg-slate-800/30 rounded-b-lg">
                                <a href="gerenciar_pacientes.php" class="text-sm text-slate-400 hover:text-white py-2 block border-l-2 border-transparent hover:border-indigo-500 pl-2 transition">Gerenciar Pacientes</a>
                                <a href="gerenciar_pacientes.php?abrir_modal=true" class="text-sm text-slate-400 hover:text-white py-2 block border-l-2 border-transparent hover:border-indigo-500 pl-2 transition">Cadastrar Paciente</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Relatórios & Dossiês</div>

                    <?php if ($is_admin): ?>
                        <a href="auditoria.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-list-check w-5 text-center"></i> <span>Auditoria Nacional</span></a>
                    <?php endif; ?>

                    <a href="relatorios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-magnifying-glass-chart w-5 text-center"></i> <span>Relatórios</span></a>
                    <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-calendar-check w-5 text-center"></i> <span>Agenda</span></a>
                    <a href="relatorios_recebidos.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition flex justify-between">
                        <div class="flex items-center gap-3"><i class="fa-solid fa-inbox w-5 text-center"></i> <span>Caixa de Entrada</span></div><?php if ($qtd_nao_lidas > 0): ?><span class="bg-rose-500 text-white text-[10px] px-2 rounded-full"><?php echo $qtd_nao_lidas; ?></span><?php endif; ?>
                    </a>

                    <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Configurações</div>
                    <a href="perfil.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-gear w-5 text-center"></i> <span>Configurações da Conta</span></a>
                <?php endif; ?>
            </nav>
        </div>

        <div class="shrink-0 p-4 border-t border-slate-800 bg-[#0f172a]">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-rose-500 hover:bg-rose-500/10 transition font-bold"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> <span>Sair com Segurança</span></a>
        </div>
    </aside>

    <main class="flex-1 w-full min-h-screen p-4 md:p-8 md:ml-[280px]">
        <header class="flex items-center gap-4 mb-8 md:hidden">
            <button id="btn-open-menu" class="text-slate-700 bg-white p-2.5 rounded-lg shadow-sm border"><i class="fa-solid fa-bars text-xl"></i></button>
            <h1 class="text-2xl font-black text-slate-800">Dashboard</h1>
        </header>

        <div class="hidden md:block mb-8">
            <h1 class="text-3xl font-black text-slate-800">Dashboard</h1>
            <?php if ($tipo_logado === 'Paciente'): ?>
                <p class="text-slate-500 font-medium mt-1">Bem-vindo(a) ao seu painel de acompanhamento de saúde.</p>
            <?php else: ?>
                <p class="text-slate-500 font-medium mt-1">Acompanhe as métricas e acessos da plataforma.</p>
            <?php endif; ?>
        </div>

        <?php if ($is_admin): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6 mb-8">
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Super Usuários</p>
                            <h3 class="text-3xl font-black text-slate-800"><?php echo $total_super; ?></h3>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-lg"><i class="fa-solid fa-user-shield"></i></div>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Coordenadores</p>
                            <h3 class="text-3xl font-black text-slate-800"><?php echo $total_coord; ?></h3>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-lg"><i class="fa-solid fa-sitemap"></i></div>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Monitores</p>
                            <h3 class="text-3xl font-black text-slate-800"><?php echo $total_monitores; ?></h3>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center text-lg"><i class="fa-solid fa-users-gear"></i></div>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Pacientes</p>
                            <h3 class="text-3xl font-black text-slate-800"><?php echo $total_pacientes; ?></h3>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-lg"><i class="fa-solid fa-bed-pulse"></i></div>
                    </div>
                </div>
            </div>
        <?php elseif ($tipo_logado === 'Paciente'): ?>
            <div class="bg-white p-8 rounded-2xl border border-slate-200 shadow-sm text-center max-w-2xl mx-auto mt-10">
                <div class="w-20 h-20 bg-emerald-50 text-emerald-500 rounded-full flex items-center justify-center text-3xl mx-auto mb-4"><i class="fa-solid fa-heart-pulse"></i></div>
                <h2 class="text-xl font-black text-slate-800 mb-2">Painel do Paciente</h2>
                <p class="text-slate-500 mb-6">Utilize o menu à esquerda para aceder aos seus questionários, resultados e histórico clínico.</p>
            </div>
        <?php else: ?>
            <div class="bg-white p-8 rounded-2xl border border-slate-200 shadow-sm text-center max-w-2xl mx-auto mt-10">
                <div class="w-20 h-20 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center text-3xl mx-auto mb-4"><i class="fa-solid fa-house-medical"></i></div>
                <h2 class="text-xl font-black text-slate-800 mb-2">Painel Operacional Ativo</h2>
                <p class="text-slate-500 mb-6">Utilize o menu à esquerda para gerir a sua estrutura.</p>
            </div>
        <?php endif; ?>
    </main>

    <script>
        function toggleMenu(menuId, iconId) {
            const menu = document.getElementById(menuId);
            const icon = document.getElementById(iconId);
            if (menu.classList.contains('open')) {
                menu.classList.remove('open');
                icon.style.transform = 'rotate(0deg)';
            } else {
                document.querySelectorAll('.submenu').forEach(el => el.classList.remove('open'));
                document.querySelectorAll('.fa-chevron-down').forEach(el => el.style.transform = 'rotate(0deg)');
                menu.classList.add('open');
                icon.style.transform = 'rotate(180deg)';
            }
        }

        document.getElementById('btn-open-menu')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.remove('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.remove('hidden');
        });
        document.getElementById('btn-close-menu')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
        });
        document.getElementById('sidebar-overlay')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
        });
    </script>
</body>

</html>