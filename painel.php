<?php
require_once('conexao.php');
require_once('proteger.php');

exigirPerfis([
    'Administrador_Global',
    'Super_Usuario',
    'Coordenador',
    'Monitor',
    'Paciente'
]);

$id_logado = (int)($_SESSION['id'] ?? 0);
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? 'Paciente';

$perfis_config = [
    'Administrador_Global' => [
        'titulo' => 'Administrador Global',
        'badge' => 'bg-indigo-600',
        'icone' => 'fa-user-shield',
        'cor_card' => 'bg-indigo-50 text-indigo-700 border-indigo-100'
    ],
    'Super_Usuario' => [
        'titulo' => 'Super Usuário',
        'badge' => 'bg-cyan-600',
        'icone' => 'fa-user-tie',
        'cor_card' => 'bg-cyan-50 text-cyan-700 border-cyan-100'
    ],
    'Coordenador' => [
        'titulo' => 'Coordenador',
        'badge' => 'bg-amber-600',
        'icone' => 'fa-sitemap',
        'cor_card' => 'bg-amber-50 text-amber-700 border-amber-100'
    ],
    'Monitor' => [
        'titulo' => 'Monitor',
        'badge' => 'bg-blue-600',
        'icone' => 'fa-user-nurse',
        'cor_card' => 'bg-blue-50 text-blue-700 border-blue-100'
    ],
    'Paciente' => [
        'titulo' => 'Paciente',
        'badge' => 'bg-emerald-600',
        'icone' => 'fa-bed-pulse',
        'cor_card' => 'bg-emerald-50 text-emerald-700 border-emerald-100'
    ]
];

$config_atual = $perfis_config[$tipo_logado] ?? $perfis_config['Paciente'];
$titulo_cargo = $config_atual['titulo'];
$cor_tema = $config_atual['badge'];

$is_admin = ($tipo_logado === 'Administrador_Global');
$is_super = ($tipo_logado === 'Super_Usuario');
$is_coord = ($tipo_logado === 'Coordenador');
$is_monitor = ($tipo_logado === 'Monitor');
$is_paciente = ($tipo_logado === 'Paciente');

function buscarFotoUsuario(mysqli $conn, int $usuario_id): string
{
    $foto_padrao = 'img/default-avatar.png';

    $stmt = $conn->prepare("SELECT foto FROM usuarios WHERE id = ? AND deleted_at IS NULL LIMIT 1");
    if (!$stmt) {
        return $foto_padrao;
    }

    $stmt->bind_param('i', $usuario_id);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado && $resultado->num_rows === 1) {
        $dados = $resultado->fetch_assoc();
        if (!empty($dados['foto']) && file_exists($dados['foto'])) {
            $stmt->close();
            return $dados['foto'];
        }
    }

    $stmt->close();
    return $foto_padrao;
}

function contarUsuariosPorTipo(mysqli $conn, string $tipo): int
{
    $stmt = $conn->prepare("SELECT COUNT(id) AS total FROM usuarios WHERE tipo = ? AND deleted_at IS NULL");
    if (!$stmt) {
        return 0;
    }

    $stmt->bind_param('s', $tipo);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $total = (int)($resultado->fetch_assoc()['total'] ?? 0);
    $stmt->close();

    return $total;
}

function contarPendentes(mysqli $conn): int
{
    $status = 'PENDENTE';
    $stmt = $conn->prepare("SELECT COUNT(id) AS total FROM usuarios WHERE status = ? AND deleted_at IS NULL");
    if (!$stmt) {
        return 0;
    }

    $stmt->bind_param('s', $status);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $total = (int)($resultado->fetch_assoc()['total'] ?? 0);
    $stmt->close();

    return $total;
}

function contarNotificacoesNaoLidas(mysqli $conn, int $usuario_id): int
{
    $lida = 0;
    $stmt = $conn->prepare("SELECT COUNT(id) AS total FROM notificacoes WHERE destinatario_id = ? AND lida = ?");
    if (!$stmt) {
        return 0;
    }

    $stmt->bind_param('ii', $usuario_id, $lida);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $total = (int)($resultado->fetch_assoc()['total'] ?? 0);
    $stmt->close();

    return $total;
}

$foto_atual = buscarFotoUsuario($conn, $id_logado);
$qtd_nao_lidas = contarNotificacoesNaoLidas($conn, $id_logado);

$total_super = 0;
$total_coord = 0;
$total_monitores = 0;
$total_pacientes = 0;
$pendentes = 0;

if ($is_admin) {
    $total_super = contarUsuariosPorTipo($conn, 'Super_Usuario');
    $total_coord = contarUsuariosPorTipo($conn, 'Coordenador');
    $total_monitores = contarUsuariosPorTipo($conn, 'Monitor');
    $total_pacientes = contarUsuariosPorTipo($conn, 'Paciente');
    $pendentes = contarPendentes($conn);
}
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

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #eef6ff 45%, #ecfeff 100%);
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #475569;
            border-radius: 10px;
        }

        .submenu {
            overflow: hidden;
            transition: max-height 0.3s ease-in-out;
            max-height: 0;
        }

        .submenu.open {
            max-height: 320px;
        }
    </style>
</head>

<body class="min-h-screen text-slate-800">

    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-950/60 z-40 hidden md:hidden backdrop-blur-sm transition-opacity"></div>

    <aside id="sidebar" class="w-[280px] bg-[#07111f] text-slate-300 flex flex-col h-screen fixed left-0 top-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 shadow-2xl">
        <div class="shrink-0 p-6 border-b border-slate-800 text-center relative bg-[#0b1628]">
            <button id="btn-close-menu" class="absolute top-4 right-4 text-slate-400 hover:text-white md:hidden" type="button" aria-label="Fechar menu">
                <i class="fa-solid fa-xmark text-2xl"></i>
            </button>

            <img src="<?php echo htmlspecialchars($foto_atual, ENT_QUOTES, 'UTF-8'); ?>" alt="Foto do usuário" class="w-16 h-16 mx-auto rounded-full border-2 border-cyan-500 object-cover mb-3 shadow-lg">

            <h4 class="text-white text-sm font-semibold leading-tight break-words">
                <?php echo htmlspecialchars($nome_logado, ENT_QUOTES, 'UTF-8'); ?>
            </h4>

            <span class="text-[10px] <?php echo $cor_tema; ?> text-white px-3 py-1 rounded-full font-bold uppercase mt-2 inline-flex items-center gap-1 tracking-wider">
                <i class="fa-solid <?php echo htmlspecialchars($config_atual['icone'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                <?php echo htmlspecialchars($titulo_cargo, ENT_QUOTES, 'UTF-8'); ?>
            </span>
        </div>

        <div class="flex-1 overflow-y-auto p-4 custom-scrollbar">
            <nav class="flex flex-col gap-1.5">
                <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-cyan-600 text-white font-bold shadow-md shadow-cyan-950/30">
                    <i class="fa-solid fa-house w-5 text-center"></i>
                    <span>Dashboard</span>
                </a>

                <?php if ($is_paciente): ?>
                    <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Área do Paciente</div>

                    <a href="notificacoes.php" class="flex items-center justify-between px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition mt-1">
                        <div class="flex items-center gap-3"><i class="fa-solid fa-bell w-5 text-center text-cyan-400"></i> <span>Notificações</span></div>
                        <?php if ($qtd_nao_lidas > 0): ?><span class="bg-rose-500 text-white text-[10px] px-2 rounded-full font-bold"><?php echo $qtd_nao_lidas; ?></span><?php endif; ?>
                    </a>

                    <a href="meu_prontuario.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition">
                        <i class="fa-solid fa-notes-medical w-5 text-center text-cyan-400"></i> <span>Meu Prontuário</span>
                    </a>

                    <a href="meus_questionarios.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition">
                        <i class="fa-solid fa-file-medical w-5 text-center text-cyan-400"></i> <span>Meus Resultados</span>
                    </a>

                    <a href="meus_questionarios.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition">
                        <i class="fa-solid fa-clock-rotate-left w-5 text-center text-cyan-400"></i> <span>Meu Histórico</span>
                    </a>

                    <a href="responder_sono.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition">
                        <i class="fa-solid fa-bed w-5 text-center text-cyan-400"></i> <span>Questionários de Sono</span>
                    </a>

                    <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition">
                        <i class="fa-solid fa-calendar-check w-5 text-center text-cyan-400"></i> <span>Minha Agenda</span>
                    </a>

                    <a href="perfil.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition">
                        <i class="fa-solid fa-user-gear w-5 text-center text-cyan-400"></i> <span>Configurações de Perfil</span>
                    </a>

                <?php else: ?>
                    <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Gestão de Usuários</div>

                    <?php if ($is_admin): ?>
                        <div>
                            <button onclick="toggleMenu('menu-super', 'icon-super')" class="w-full flex items-center justify-between px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition focus:outline-none" type="button">
                                <div class="flex items-center gap-3"><i class="fa-solid fa-user-shield w-5 text-center text-cyan-400"></i> <span>Super Usuários</span></div>
                                <i class="fa-solid fa-chevron-down text-xs transition-transform duration-300" id="icon-super"></i>
                            </button>
                            <div id="menu-super" class="submenu flex flex-col pl-12 pr-4 bg-white/5 rounded-b-xl">
                                <a href="gerenciar_usuarios.php?tipo=Super_Usuario" class="text-sm text-slate-400 hover:text-white py-2 block border-l-2 border-transparent hover:border-cyan-500 pl-2 transition">Gerenciar Super Usuários</a>
                                <a href="gerenciar_usuarios.php?tipo=Super_Usuario&abrir_modal=true" class="text-sm text-slate-400 hover:text-white py-2 block border-l-2 border-transparent hover:border-cyan-500 pl-2 transition">Cadastrar Super Usuário</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($is_admin || $is_super): ?>
                        <div>
                            <button onclick="toggleMenu('menu-coord', 'icon-coord')" class="w-full flex items-center justify-between px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition focus:outline-none" type="button">
                                <div class="flex items-center gap-3"><i class="fa-solid fa-sitemap w-5 text-center text-cyan-400"></i> <span>Coordenadores</span></div>
                                <i class="fa-solid fa-chevron-down text-xs transition-transform duration-300" id="icon-coord"></i>
                            </button>
                            <div id="menu-coord" class="submenu flex flex-col pl-12 pr-4 bg-white/5 rounded-b-xl">
                                <a href="gerenciar_usuarios.php?tipo=Coordenador" class="text-sm text-slate-400 hover:text-white py-2 block border-l-2 border-transparent hover:border-cyan-500 pl-2 transition">Gerenciar Coordenadores</a>
                                <a href="gerenciar_usuarios.php?tipo=Coordenador&abrir_modal=true" class="text-sm text-slate-400 hover:text-white py-2 block border-l-2 border-transparent hover:border-cyan-500 pl-2 transition">Cadastrar Coordenador</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($is_admin || $is_super || $is_coord): ?>
                        <div>
                            <button onclick="toggleMenu('menu-monitor', 'icon-monitor')" class="w-full flex items-center justify-between px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition focus:outline-none" type="button">
                                <div class="flex items-center gap-3"><i class="fa-solid fa-users-gear w-5 text-center text-cyan-400"></i> <span>Monitores</span></div>
                                <i class="fa-solid fa-chevron-down text-xs transition-transform duration-300" id="icon-monitor"></i>
                            </button>
                            <div id="menu-monitor" class="submenu flex flex-col pl-12 pr-4 bg-white/5 rounded-b-xl">
                                <a href="gerenciar_usuarios.php?tipo=Monitor" class="text-sm text-slate-400 hover:text-white py-2 block border-l-2 border-transparent hover:border-cyan-500 pl-2 transition">Gerenciar Monitores</a>
                                <a href="gerenciar_usuarios.php?tipo=Monitor&abrir_modal=true" class="text-sm text-slate-400 hover:text-white py-2 block border-l-2 border-transparent hover:border-cyan-500 pl-2 transition">Cadastrar Monitor</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($is_admin || $is_super || $is_coord || $is_monitor): ?>
                        <div>
                            <button onclick="toggleMenu('menu-pacientes', 'icon-pacientes')" class="w-full flex items-center justify-between px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition focus:outline-none" type="button">
                                <div class="flex items-center gap-3"><i class="fa-solid fa-bed-pulse w-5 text-center text-cyan-400"></i> <span>Pacientes</span></div>
                                <i class="fa-solid fa-chevron-down text-xs transition-transform duration-300" id="icon-pacientes"></i>
                            </button>
                            <div id="menu-pacientes" class="submenu flex flex-col pl-12 pr-4 bg-white/5 rounded-b-xl">
                                <a href="gerenciar_pacientes.php" class="text-sm text-slate-400 hover:text-white py-2 block border-l-2 border-transparent hover:border-cyan-500 pl-2 transition">Gerenciar Pacientes</a>
                                <a href="gerenciar_pacientes.php?abrir_modal=true" class="text-sm text-slate-400 hover:text-white py-2 block border-l-2 border-transparent hover:border-cyan-500 pl-2 transition">Cadastrar Paciente</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Operações & Relatórios</div>

                    <?php if ($is_admin): ?>
                        <a href="auditoria.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition">
                            <i class="fa-solid fa-list-check w-5 text-center text-cyan-400"></i> <span>Auditoria Nacional</span>
                        </a>
                    <?php endif; ?>

                    <a href="relatorios.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition">
                        <i class="fa-solid fa-magnifying-glass-chart w-5 text-center text-cyan-400"></i> <span>Relatórios</span>
                    </a>

                    <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition">
                        <i class="fa-solid fa-calendar-check w-5 text-center text-cyan-400"></i> <span>Agenda</span>
                    </a>

                    <a href="relatorios_recebidos.php" class="flex items-center justify-between px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition">
                        <div class="flex items-center gap-3"><i class="fa-solid fa-inbox w-5 text-center text-cyan-400"></i> <span>Caixa de Entrada</span></div>
                        <?php if ($qtd_nao_lidas > 0): ?><span class="bg-rose-500 text-white text-[10px] px-2 rounded-full"><?php echo $qtd_nao_lidas; ?></span><?php endif; ?>
                    </a>

                    <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Configurações</div>

                    <a href="perfil.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition">
                        <i class="fa-solid fa-gear w-5 text-center text-cyan-400"></i> <span>Configurações da Conta</span>
                    </a>
                <?php endif; ?>
            </nav>
        </div>

        <div class="shrink-0 p-4 border-t border-slate-800 bg-[#07111f]">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-rose-400 hover:bg-rose-500/10 transition font-bold">
                <i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i>
                <span>Sair com Segurança</span>
            </a>
        </div>
    </aside>

    <main class="w-full min-h-screen p-4 sm:p-6 lg:p-8 md:ml-[280px]">
        <header class="flex items-center justify-between gap-4 mb-6 md:hidden sticky top-0 z-30 bg-white/80 backdrop-blur-md border border-white rounded-2xl p-3 shadow-sm">
            <button id="btn-open-menu" class="text-slate-700 bg-white p-2.5 rounded-xl shadow-sm border border-slate-200" type="button" aria-label="Abrir menu">
                <i class="fa-solid fa-bars text-xl"></i>
            </button>
            <h1 class="text-xl font-black text-slate-800">Dashboard</h1>
            <img src="<?php echo htmlspecialchars($foto_atual, ENT_QUOTES, 'UTF-8'); ?>" alt="Foto" class="w-10 h-10 rounded-full object-cover border-2 border-cyan-500">
        </header>

        <section class="hidden md:block mb-8">
            <div class="bg-white/80 backdrop-blur-md border border-white rounded-3xl p-6 shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div>
                        <p class="text-xs font-black uppercase tracking-widest text-cyan-700 mb-2">Painel Principal</p>
                        <h1 class="text-3xl font-black text-slate-900">Dashboard</h1>
                        <?php if ($is_paciente): ?>
                            <p class="text-slate-500 font-medium mt-1">Bem-vindo(a) ao seu painel de acompanhamento de saúde.</p>
                        <?php else: ?>
                            <p class="text-slate-500 font-medium mt-1">Acompanhe os acessos, indicadores e operações da sua estrutura.</p>
                        <?php endif; ?>
                    </div>
                    <div class="inline-flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                        <div class="w-10 h-10 rounded-xl <?php echo htmlspecialchars($config_atual['cor_card'], ENT_QUOTES, 'UTF-8'); ?> flex items-center justify-center border">
                            <i class="fa-solid <?php echo htmlspecialchars($config_atual['icone'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                        </div>
                        <div>
                            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Perfil ativo</p>
                            <p class="text-sm font-bold text-slate-800"><?php echo htmlspecialchars($titulo_cargo, ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <?php if ($is_admin): ?>
            <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4 md:gap-6 mb-8">
                <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm hover:shadow-md transition">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Super Usuários</p>
                            <h3 class="text-3xl font-black text-slate-800"><?php echo $total_super; ?></h3>
                        </div>
                        <div class="w-11 h-11 rounded-2xl bg-cyan-50 text-cyan-700 border border-cyan-100 flex items-center justify-center text-lg"><i class="fa-solid fa-user-shield"></i></div>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm hover:shadow-md transition">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Coordenadores</p>
                            <h3 class="text-3xl font-black text-slate-800"><?php echo $total_coord; ?></h3>
                        </div>
                        <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-700 border border-amber-100 flex items-center justify-center text-lg"><i class="fa-solid fa-sitemap"></i></div>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm hover:shadow-md transition">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Monitores</p>
                            <h3 class="text-3xl font-black text-slate-800"><?php echo $total_monitores; ?></h3>
                        </div>
                        <div class="w-11 h-11 rounded-2xl bg-blue-50 text-blue-700 border border-blue-100 flex items-center justify-center text-lg"><i class="fa-solid fa-users-gear"></i></div>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm hover:shadow-md transition">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Pacientes</p>
                            <h3 class="text-3xl font-black text-slate-800"><?php echo $total_pacientes; ?></h3>
                        </div>
                        <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-100 flex items-center justify-center text-lg"><i class="fa-solid fa-bed-pulse"></i></div>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm hover:shadow-md transition">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Pendentes</p>
                            <h3 class="text-3xl font-black text-slate-800"><?php echo $pendentes; ?></h3>
                        </div>
                        <div class="w-11 h-11 rounded-2xl bg-rose-50 text-rose-700 border border-rose-100 flex items-center justify-center text-lg"><i class="fa-solid fa-user-clock"></i></div>
                    </div>
                </div>
            </section>

            <section class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 md:p-8">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-5">
                    <div>
                        <h2 class="text-xl font-black text-slate-900 mb-2">Visão geral do sistema</h2>
                        <p class="text-slate-500 max-w-2xl">Utilize o menu lateral para gerenciar usuários, pacientes, relatórios, auditoria e operações administrativas.</p>
                    </div>
                    <a href="auditoria.php" class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-cyan-600 hover:bg-cyan-700 text-white font-bold shadow-sm transition">
                        <i class="fa-solid fa-list-check"></i> Auditoria Nacional
                    </a>
                </div>
            </section>

        <?php elseif ($is_paciente): ?>
            <section class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 text-center max-w-3xl mx-auto mt-6 md:mt-10">
                <div class="w-20 h-20 bg-emerald-50 text-emerald-600 rounded-3xl flex items-center justify-center text-3xl mx-auto mb-5 border border-emerald-100">
                    <i class="fa-solid fa-heart-pulse"></i>
                </div>
                <h2 class="text-2xl font-black text-slate-900 mb-2">Painel do Paciente</h2>
                <p class="text-slate-500 mb-6 max-w-xl mx-auto">Acesse seus questionários, resultados, histórico clínico, agenda e prontuário em modo somente leitura.</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-left">
                    <a href="responder_sono.php" class="p-4 rounded-2xl border border-cyan-100 bg-cyan-50/60 hover:bg-cyan-50 transition flex items-center gap-3">
                        <i class="fa-solid fa-bed text-cyan-700"></i>
                        <span class="font-bold text-slate-800">Questionários de Sono</span>
                    </a>
                    <a href="meu_prontuario.php" class="p-4 rounded-2xl border border-emerald-100 bg-emerald-50/60 hover:bg-emerald-50 transition flex items-center gap-3">
                        <i class="fa-solid fa-notes-medical text-emerald-700"></i>
                        <span class="font-bold text-slate-800">Meu Prontuário</span>
                    </a>
                </div>
            </section>

        <?php else: ?>
            <section class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 text-center max-w-3xl mx-auto mt-6 md:mt-10">
                <div class="w-20 h-20 bg-cyan-50 text-cyan-700 rounded-3xl flex items-center justify-center text-3xl mx-auto mb-5 border border-cyan-100">
                    <i class="fa-solid fa-house-medical"></i>
                </div>
                <h2 class="text-2xl font-black text-slate-900 mb-2">Painel Operacional Ativo</h2>
                <p class="text-slate-500 mb-6 max-w-xl mx-auto">Utilize o menu lateral para gerenciar sua estrutura, pacientes, agendas, relatórios e informações clínicas autorizadas.</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-left">
                    <a href="gerenciar_pacientes.php" class="p-4 rounded-2xl border border-emerald-100 bg-emerald-50/60 hover:bg-emerald-50 transition flex items-center gap-3">
                        <i class="fa-solid fa-bed-pulse text-emerald-700"></i>
                        <span class="font-bold text-slate-800">Gerenciar Pacientes</span>
                    </a>
                    <a href="agenda.php" class="p-4 rounded-2xl border border-cyan-100 bg-cyan-50/60 hover:bg-cyan-50 transition flex items-center gap-3">
                        <i class="fa-solid fa-calendar-check text-cyan-700"></i>
                        <span class="font-bold text-slate-800">Agenda</span>
                    </a>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <script>
        function toggleMenu(menuId, iconId) {
            const menu = document.getElementById(menuId);
            const icon = document.getElementById(iconId);

            if (!menu || !icon) {
                return;
            }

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

        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        const btnOpen = document.getElementById('btn-open-menu');
        const btnClose = document.getElementById('btn-close-menu');

        function abrirMenuMobile() {
            sidebar?.classList.remove('-translate-x-full');
            overlay?.classList.remove('hidden');
        }

        function fecharMenuMobile() {
            sidebar?.classList.add('-translate-x-full');
            overlay?.classList.add('hidden');
        }

        btnOpen?.addEventListener('click', abrirMenuMobile);
        btnClose?.addEventListener('click', fecharMenuMobile);
        overlay?.addEventListener('click', fecharMenuMobile);
    </script>
</body>

</html>