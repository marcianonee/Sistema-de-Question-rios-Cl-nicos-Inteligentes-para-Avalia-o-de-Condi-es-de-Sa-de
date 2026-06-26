<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');
$id_logado = $_SESSION['id'];
$nome_logado = $_SESSION['nome'];
$tipo_logado = $_SESSION['tipo'];

// Apenas Super Usuários gerenciam coordenadores
if ($tipo_logado !== 'Super_Usuario' && $tipo_logado !== 'Super') {
    header("Location: painel.php");
    exit();
}

// LÓGICA DE BUSCA COM AUDITORIA
$sql = "SELECT c.*, s.nome as cadastrado_por 
        FROM usuarios c 
        LEFT JOIN usuarios s ON c.superior_id = s.id 
        WHERE c.tipo LIKE 'Coordenador%' 
        ORDER BY c.nome ASC";
$res = $conn->query($sql);

$foto_perfil = 'img/default-avatar.png';
$res_user = $conn->query("SELECT foto FROM usuarios WHERE id = '$id_logado'");
if ($res_user && $res_user->num_rows > 0) {
    $dados_header = $res_user->fetch_assoc();
    if (!empty($dados_header['foto']) && file_exists($dados_header['foto'])) {
        $foto_perfil = $dados_header['foto'];
    }
}

$funcao = "Super Usuário";
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Coordenadores</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #e2e8f0;
            background-image: linear-gradient(to bottom right, #e2e8f0, #cbd5e1);
        }

        #sidebar {
            background-color: #0a1128;
            width: 260px;
            min-width: 80px;
            max-width: 450px;
            z-index: 50;
        }

        @media (max-width: 768px) {
            #sidebar {
                position: fixed;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }

            #sidebar.open {
                transform: translateX(0);
            }

            #sidebar-resizer {
                display: none;
            }
        }

        @media (min-width: 769px) {
            #sidebar {
                position: relative;
            }
        }

        #sidebar-resizer {
            width: 4px;
            cursor: col-resize;
            position: absolute;
            right: 0;
            top: 0;
            bottom: 0;
        }

        #sidebar-resizer:hover {
            background: #1e3a8a;
        }

        .sidebar-txt {
            transition: opacity 0.2s;
        }

        .tabela-card {
            background: white;
            border-radius: 1.5rem;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            border-top: 5px solid #0a1128;
        }

        .table-header {
            background-color: #0a1128;
            color: white;
        }
    </style>
</head>

<body class="flex overflow-hidden">

    <div id="overlay" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden"></div>

    <aside id="sidebar" class="text-slate-400 flex flex-col h-screen overflow-y-auto">
        <div class="p-6 flex items-center justify-between gap-3 text-white border-b border-slate-800/50">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-heart-pulse text-2xl text-blue-400"></i>
                <span class="font-bold text-lg sidebar-txt text-white">Saúde</span>
            </div>
            <button id="btnCloseMobile" class="md:hidden text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-xl"></i></button>
        </div>
        <nav class="p-4 flex flex-col gap-2 flex-1 mt-2">
            <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition-all">
                <i class="fa-solid fa-house w-5 text-center"></i> <span class="sidebar-txt">Dashboard</span>
            </a>
            <a href="gerenciar_coordenadores.php" class="bg-blue-800 text-white flex items-center gap-3 px-4 py-3 rounded-xl shadow-lg border border-blue-700">
                <i class="fa-solid fa-users-gear w-5 text-center"></i> <span class="sidebar-txt font-semibold">Coordenadores</span>
            </a>
            <a href="cadastrar_colaborador.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition-all">
                <i class="fa-solid fa-user-plus w-5 text-center"></i> <span class="sidebar-txt">Novo Cadastro</span>
            </a>
        </nav>
        <div class="p-4 border-t border-slate-800/50">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:bg-red-500/20 hover:text-red-400 transition-all">
                <i class="fa-solid fa-power-off w-5 text-center"></i> <span class="sidebar-txt">Sair do Sistema</span>
            </a>
        </div>
        <div id="sidebar-resizer"></div>
    </aside>

    <div class="flex-1 flex flex-col h-screen overflow-y-auto w-full">

        <header class="bg-white/90 backdrop-blur-md border-b border-slate-300 px-6 py-4 flex justify-between items-center sticky top-0 z-30 shadow-sm">
            <div class="flex items-center gap-4">
                <button id="btnMenuMobile" class="md:hidden text-slate-600 hover:text-blue-600 p-2">
                    <i class="fa-solid fa-bars text-2xl"></i>
                </button>
                <a href="painel.php" class="hidden sm:flex p-2 bg-slate-100 text-slate-600 rounded-lg hover:bg-slate-200 transition-all" title="Voltar ao Painel">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <h1 class="text-lg sm:text-xl font-extrabold text-[#0a1128]">Gestão de Coordenadores</h1>
            </div>

            <div class="flex items-center gap-3 bg-slate-100 border border-slate-200 rounded-2xl p-2 px-3 sm:px-4 shadow-inner">
                <div class="hidden sm:flex flex-col text-right">
                    <span class="text-sm font-bold text-slate-800"><?php echo htmlspecialchars($nome_logado); ?></span>
                    <span class="text-[10px] font-black text-blue-800 uppercase tracking-widest"><?php echo $funcao; ?></span>
                </div>
                <img src="<?php echo $foto_perfil; ?>?v=<?php echo time(); ?>" class="w-8 h-8 sm:w-10 sm:h-10 rounded-full object-cover border-2 border-white shadow-sm">
            </div>
        </header>

        <main class="p-4 sm:p-6 md:p-10 w-full max-w-7xl mx-auto flex-1">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 bg-white p-6 rounded-2xl shadow-sm border border-slate-200 gap-4">
                <div>
                    <h2 class="text-2xl font-black text-[#0a1128]">Coordenadores Regionais</h2>
                    <p class="text-slate-500 text-sm mt-1">Gerencie os líderes administrativos e audite os cadastros.</p>
                </div>
                <a href="cadastrar_colaborador.php" class="w-full sm:w-auto px-6 py-3 bg-blue-700 text-white font-bold rounded-xl hover:bg-blue-800 transition-all shadow-lg text-center flex items-center justify-center gap-2">
                    <i class="fa-solid fa-plus"></i> Novo Coordenador
                </a>
            </div>

            <div class="tabela-card">
                <div class="overflow-x-auto w-full">
                    <table class="w-full text-left border-collapse min-w-[800px]">
                        <thead>
                            <tr class="table-header text-[11px] font-black uppercase tracking-widest">
                                <th class="p-5 rounded-tl-xl whitespace-nowrap">Coordenador</th>
                                <th class="p-5 whitespace-nowrap">E-mail</th>
                                <th class="p-5 whitespace-nowrap">Cidade/Estado</th>
                                <th class="p-5 text-white whitespace-nowrap"><i class="fa-solid fa-shield-halved mr-1"></i> Cadastrado Por</th>
                                <th class="p-5 text-center rounded-tr-xl whitespace-nowrap">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 text-sm">
                            <?php if ($res->num_rows > 0): ?>
                                <?php while ($c = $res->fetch_assoc()): ?>
                                    <tr class="hover:bg-blue-50/50 transition-colors">
                                        <td class="p-5 font-bold text-slate-800">
                                            <div class="flex items-center gap-3">
                                                <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-bold shrink-0">
                                                    <?php echo strtoupper(substr($c['nome'], 0, 1)); ?>
                                                </div>
                                                <span class="truncate max-w-[150px] sm:max-w-[200px] block" title="<?php echo htmlspecialchars($c['nome']); ?>">
                                                    <?php echo htmlspecialchars($c['nome']); ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td class="p-5 text-slate-600 font-medium whitespace-nowrap"><?php echo htmlspecialchars($c['email']); ?></td>
                                        <td class="p-5 text-slate-600 whitespace-nowrap"><?php echo htmlspecialchars($c['cidade'] . " / " . $c['estado']); ?></td>

                                        <td class="p-5 whitespace-nowrap">
                                            <div class="flex items-center gap-2 text-slate-700 font-bold">
                                                <i class="fa-solid fa-user-tie text-slate-400"></i>
                                                <?php echo htmlspecialchars($c['cadastrado_por'] ?? 'Sistema/Admin'); ?>
                                            </div>
                                        </td>

                                        <td class="p-5 text-center">
                                            <div class="flex items-center justify-center gap-2">
                                                <a href="editar_colaborador.php?id=<?php echo $c['id']; ?>" title="Editar" class="p-2.5 bg-white text-slate-500 hover:text-blue-600 rounded-lg border border-slate-300 hover:border-blue-400 transition-all shadow-sm cursor-pointer">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </a>
                                                <a href="excluir_usuario.php?id=<?php echo $c['id']; ?>" title="Excluir" onclick="return confirm('Excluir este coordenador?')" class="p-2.5 bg-white text-slate-500 hover:text-red-600 rounded-lg border border-slate-300 hover:border-red-400 transition-all shadow-sm cursor-pointer">
                                                    <i class="fa-solid fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="p-12 text-center text-slate-400">
                                        <i class="fa-solid fa-folder-open text-4xl mb-3 text-slate-300 block"></i>
                                        Nenhum coordenador encontrado.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <footer class="mt-12 mb-8 text-center text-sm text-slate-500">
                <p>&copy; <strong>2026 Saúde+. Todos os direitos reservados.</strong></p>
                <div class="mt-2 text-slate-400 flex flex-wrap justify-center gap-1">
                    <strong>Desenvolvido por:</strong>
                    <a href="https://github.com/cyntialara-star" target="_blank" class="text-blue-600 hover:underline">Lara Cyntia Nanque</a>,
                    <a href="https://github.com/marcianonee" target="_blank" class="text-blue-600 hover:underline">Marciano Bifa Có</a> e
                    <a href="https://www.linkedin.com/in/tuian-lemos-indami-3215b8299/" target="_blank" class="text-blue-600 hover:underline">Tuian Indami</a>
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

        btnMenuMobile.addEventListener('click', toggleMenu);
        btnCloseMobile.addEventListener('click', toggleMenu);
        overlay.addEventListener('click', toggleMenu);

        const resizer = document.getElementById('sidebar-resizer');
        const sidebarTxts = document.querySelectorAll('.sidebar-txt');

        if (resizer) {
            resizer.addEventListener('mousedown', (e) => {
                document.addEventListener('mousemove', resize);
                document.addEventListener('mouseup', () => document.removeEventListener('mousemove', resize));
            });
        }

        function resize(e) {
            if (window.innerWidth > 768) {
                let width = e.clientX;
                if (width > 80 && width < 450) {
                    sidebar.style.width = width + 'px';
                    sidebarTxts.forEach(t => t.style.display = width < 160 ? 'none' : 'inline');
                }
            }
        }
    </script>
</body>

</html>