<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');
$id_logado = $_SESSION['id'] ?? null;
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? '';

if ($tipo_logado === 'Paciente' || $tipo_logado === 'Profissional' || $tipo_logado === 'Monitor' || empty($tipo_logado)) {
    header("Location: painel.php");
    exit();
}

$is_super = ($tipo_logado === 'Super_Usuario' || $tipo_logado === 'Super');
$funcao_exibicao = $is_super ? "Super Usuário" : "Coordenador";

// LÓGICA DE FILTRAGEM DE STAFF COM ISOLAMENTO HIERÁRQUICO
if ($is_super) {
    // Super: Vê Monitores cadastrados por ele + Monitores cadastrados por seus Coordenadores vinculados
    $sql = "SELECT p.*, s.nome as supervisor_nome 
            FROM usuarios p 
            LEFT JOIN usuarios s ON p.superior_id = s.id 
            WHERE (p.tipo = 'Profissional' OR p.tipo = 'Monitor') 
            AND (
                p.superior_id = '$id_logado' 
                OR p.superior_id IN (SELECT id FROM usuarios WHERE superior_id = '$id_logado' AND tipo LIKE 'Coordenador%')
            )
            ORDER BY p.nome ASC";
} else {
    // Coord: Vê apenas Monitores cadastrados DIRETAMENTE por ele
    $sql = "SELECT p.*, s.nome as supervisor_nome 
            FROM usuarios p 
            LEFT JOIN usuarios s ON p.superior_id = s.id 
            WHERE (p.tipo = 'Profissional' OR p.tipo = 'Monitor') AND p.superior_id = '$id_logado' 
            ORDER BY p.nome ASC";
}

$result = $conn->query($sql);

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
    <title>Gerenciar Equipe</title>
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
                    <i class="fa-solid fa-heart-pulse text-2xl text-indigo-500"></i>
                    <span class="font-bold text-lg tracking-wide">Saúde</span>
                </div>
                <button id="btnCloseMobile" class="md:hidden text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <nav class="p-4 flex flex-col gap-2 mt-2">
                <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-house w-5 text-center"></i> <span>Painel Principal</span></a>
                <a href="relatorios_recebidos.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-inbox w-5 text-center"></i> <span>Caixa de Entrada</span></a>
                <a href="cadastrar_colaborador.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-user-plus w-5 text-center"></i> <span>Cadastrar Novo</span></a>
                <a href="gerenciar_pacientes.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-user-injured w-5 text-center"></i> <span>Gerenciar Pacientes</span></a>
                <a href="gerenciar_colaboradores.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-indigo-600 text-white font-bold shadow-lg shadow-indigo-900/50 transition-all"><i class="fa-solid fa-user-md w-5 text-center"></i> <span>Gerenciar Monitores</span></a>
                <a href="relatorios.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-magnifying-glass-chart w-5 text-center"></i> <span>Auditoria & Relatórios</span></a>
            </nav>
        </div>
        <div class="p-4 border-t border-slate-800">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:bg-red-500/20 hover:text-red-400 transition-all"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> <span>Sair</span></a>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-h-screen md:ml-[260px]">
        <header class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-30 shadow-sm">
            <div class="flex items-center gap-4">
                <button id="btnMenuMobile" class="md:hidden text-slate-500 hover:text-indigo-600 p-2"><i class="fa-solid fa-bars text-2xl"></i></button>
                <h1 class="text-xl font-black text-slate-800 tracking-tight">Equipe Administrativa</h1>
            </div>
            <div class="flex items-center gap-3 bg-slate-50 border border-slate-200 rounded-2xl p-2 px-4">
                <div class="hidden sm:flex flex-col text-right">
                    <span class="text-sm font-bold text-slate-900"><?php echo htmlspecialchars(ucwords(strtolower($nome_logado))); ?></span>
                    <span class="text-[10px] font-black text-indigo-600 uppercase tracking-widest"><?php echo $funcao_exibicao; ?></span>
                </div>
                <img src="<?php echo $foto_atual; ?>?v=<?php echo time(); ?>" class="w-10 h-10 rounded-full object-cover border-2 border-white shadow-sm">
            </div>
        </header>

        <main class="p-4 sm:p-6 lg:p-8 flex-1 flex flex-col justify-between">
            <div>
                <div class="mb-6">
                    <h2 class="text-2xl font-black text-slate-900 tracking-tight">Gerenciamento de Monitores</h2>
                    <p class="text-sm text-slate-500 mt-0.5">Monitore cargos, logins e a vinculação operacional da sua equipe técnica.</p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm whitespace-nowrap">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase text-[10px] tracking-wider">
                                <tr>
                                    <th class="p-4">ID</th>
                                    <th class="p-4">Nome do Monitor</th>
                                    <th class="p-4">CPF</th>
                                    <th class="p-4">E-mail Corporativo</th>
                                    <th class="p-4">Telefone</th>
                                    <th class="p-4">Supervisor Direto</th>
                                    <th class="p-4 text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium">
                                <?php if ($result && $result->num_rows > 0): ?>
                                    <?php while ($row = $result->fetch_assoc()): ?>
                                        <tr class="hover:bg-slate-50/80 transition-all">
                                            <td class="p-4 font-bold text-slate-400">#<?php echo $row['id']; ?></td>
                                            <td class="p-4 text-slate-900 font-bold"><?php echo htmlspecialchars($row['nome']); ?></td>
                                            <td class="p-4 text-slate-600"><?php echo htmlspecialchars($row['cpf']); ?></td>
                                            <td class="p-4 text-slate-600"><?php echo htmlspecialchars($row['email']); ?></td>
                                            <td class="p-4 text-slate-600"><?php echo htmlspecialchars($row['telefone'] ?? 'N/I'); ?></td>
                                            <td class="p-4 text-indigo-700 font-semibold"><?php echo htmlspecialchars($row['supervisor_nome'] ?? 'Cadastrado pelo Sistema'); ?></td>
                                            <td class="p-4 text-center flex justify-center gap-2">
                                                <a href="editar_colaborador.php?id=<?php echo $row['id']; ?>" class="p-2 bg-slate-100 hover:bg-indigo-50 text-slate-600 hover:text-indigo-600 rounded-lg transition" title="Editar"><i class="fa-solid fa-user-pen"></i></a>
                                                <a href="excluir_colaborador.php?id=<?php echo $row['id']; ?>" class="p-2 bg-slate-100 hover:bg-rose-50 text-slate-600 hover:text-rose-600 rounded-lg transition" title="Excluir"><i class="fa-solid fa-trash-can"></i></a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="p-10 text-center text-slate-400 font-medium">Nenhum monitor está cadastrado ou vinculado diretamente à sua estrutura administrativa.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <footer class="text-center mt-12 border-t border-slate-200 pt-6 text-xs text-slate-400">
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