<?php
include('conexao.php');
include('proteger.php');

$id_logado = $_SESSION['id'] ?? null;
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? 'Paciente';

// Lógica correta de cargo para o menu
$cor_tema = 'bg-slate-600';
$titulo_cargo = $tipo_logado;

$is_admin = ($tipo_logado === 'Root' || $tipo_logado === 'Administrador_Global');
$is_super = ($tipo_logado === 'Super_Usuario');
$is_coord = (strpos($tipo_logado, 'Coordenador') !== false);
$is_monitor = ($tipo_logado === 'Monitor' || $tipo_logado === 'Profissional');

if ($is_admin) { $cor_tema = 'bg-purple-600'; $titulo_cargo = 'Administrador Global'; }
elseif ($is_super) { $cor_tema = 'bg-rose-600'; $titulo_cargo = 'Super Usuário Regional'; }
elseif ($is_coord) { $cor_tema = 'bg-amber-600'; }
elseif ($is_monitor) { $cor_tema = 'bg-blue-600'; }
elseif ($tipo_logado === 'Paciente') { $cor_tema = 'bg-emerald-500'; }

$foto_atual = 'img/default-avatar.png';
$res_pic = $conn->query("SELECT foto FROM usuarios WHERE id = '$id_logado'");
if ($res_pic && $res_pic->num_rows > 0) {
    $dados_p = $res_pic->fetch_assoc();
    if (!empty($dados_p['foto']) && file_exists($dados_p['foto'])) { $foto_atual = $dados_p['foto']; }
}

$qtd_nao_lidas = $conn->query("SELECT COUNT(id) as total FROM notificacoes WHERE destinatario_id = '$id_logado' AND lida = 0")->fetch_assoc()['total'] ?? 0;

$busca = $_GET['busca'] ?? '';
$sql = "SELECT r.*, u.nome as remetente_nome, p.nome as paciente_nome FROM relatorios_compartilhados r JOIN usuarios u ON r.remetente_id = u.id LEFT JOIN usuarios p ON r.paciente_id = p.id WHERE r.destinatario_id = '$id_logado'";
if (!empty($busca)) { $sql .= " AND (u.nome LIKE '%$busca%' OR p.nome LIKE '%$busca%')"; }
$sql .= " ORDER BY r.data_envio DESC";
$query_relatorios = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Caixa de Entrada</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background-color: #334155; border-radius: 10px; }
    </style>
</head>
<body class="flex min-h-screen text-slate-800">

    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden backdrop-blur-sm transition-opacity"></div>

    <!-- MENU LATERAL PADRONIZADO -->
    <aside id="sidebar" class="w-[280px] bg-[#0f172a] text-slate-300 flex flex-col h-screen fixed left-0 top-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 shadow-2xl">
        <div class="shrink-0 p-6 border-b border-slate-800 text-center relative">
            <button id="btn-close-menu" class="absolute top-4 right-4 text-slate-400 hover:text-white md:hidden"><i class="fa-solid fa-xmark text-2xl"></i></button>
            <img src="<?php echo $foto_atual; ?>" class="w-16 h-16 mx-auto rounded-full border-2 border-slate-500 object-cover mb-2 shadow-lg">
            <h4 class="text-white text-sm font-semibold"><?php echo htmlspecialchars($nome_logado); ?></h4>
            <span class="text-[10px] <?php echo $cor_tema; ?> text-white px-3 py-1 rounded-full font-bold uppercase mt-1 inline-block tracking-wider"><?php echo htmlspecialchars($titulo_cargo); ?></span>
        </div>

        <div class="flex-1 overflow-y-auto p-4 custom-scrollbar">
            <nav class="flex flex-col gap-1.5">
                <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-house w-5 text-center"></i> <span>Dashboard</span></a>
                
                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Clínico & Operacional</div>
                <?php if($is_admin || $is_super || $is_coord || $is_monitor): ?>
                    <a href="gerenciar_pacientes.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-bed-pulse w-5 text-center"></i> <span>Pacientes</span></a>
                <?php endif; ?>
                <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-calendar-check w-5 text-center"></i> <span>Agenda</span></a>
                <a href="relatorios_recebidos.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-blue-600 text-white font-bold shadow-md"><i class="fa-solid fa-inbox w-5 text-center"></i> <span>Caixa de Entrada</span></a>
                <a href="relatorios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-magnifying-glass-chart w-5 text-center"></i> <span>Relatórios</span></a>

                <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Configurações</div>
                <a href="perfil.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-gear w-5 text-center"></i> <span>Configurações da Conta</span></a>
            </nav>
        </div>

        <div class="shrink-0 p-4 border-t border-slate-800 bg-[#0f172a]">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-rose-500 hover:bg-rose-500/10 transition font-bold"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> <span>Sair com Segurança</span></a>
        </div>
    </aside>

    <main class="flex-1 w-full min-h-screen p-4 md:p-8 md:ml-[280px]">
        <header class="flex items-center gap-4 mb-8 md:hidden">
            <button id="btn-open-menu" class="text-slate-700 bg-white p-2.5 rounded-lg shadow-sm border"><i class="fa-solid fa-bars text-xl"></i></button>
            <h1 class="text-2xl font-black text-slate-800">Caixa de Entrada</h1>
        </header>

        <div class="hidden md:block mb-8">
            <h1 class="text-3xl font-black text-slate-800 tracking-tight">Caixa de Entrada Institucional</h1>
            <p class="text-slate-500 font-medium mt-1">Aqui ficam registados os prontuários e acessos compartilhados com você pela sua rede.</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <table class="w-full text-sm text-left whitespace-nowrap">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                    <tr><th class="p-4 pl-6">Status</th><th class="p-4">Remetente (Quem Enviou)</th><th class="p-4">Tipo</th><th class="p-4">Paciente Relacionado</th><th class="p-4">Data do Envio</th><th class="p-4 text-center pr-6">Ação</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if ($query_relatorios && $query_relatorios->num_rows > 0): while($row = $query_relatorios->fetch_assoc()): ?>
                        <tr class="hover:bg-slate-50 transition <?php echo ($row['lido'] == 0) ? 'bg-blue-50/30' : ''; ?>">
                            <td class="p-4 pl-6 font-bold"><?php echo ($row['lido'] == 0) ? '<span class="text-blue-600"><i class="fa-solid fa-envelope"></i> Não Lido</span>' : '<span class="text-slate-400"><i class="fa-solid fa-envelope-open"></i> Lido</span>'; ?></td>
                            <td class="p-4 font-bold text-slate-800"><?php echo htmlspecialchars($row['remetente_nome']); ?></td>
                            <td class="p-4 text-slate-600"><?php echo htmlspecialchars($row['tipo_relatorio']); ?></td>
                            <td class="p-4 text-slate-600 font-medium"><?php echo htmlspecialchars($row['paciente_nome'] ?? 'Geral/Nenhum'); ?></td>
                            <td class="p-4 text-slate-500"><?php echo date('d/m/Y H:i', strtotime($row['data_envio'])); ?></td>
                            <td class="p-4 text-center pr-6">
                                <a href="ver_relatorio_compartilhado.php?id=<?php echo $row['id']; ?>" class="text-blue-600 hover:text-white border border-blue-200 hover:bg-blue-600 px-3 py-1.5 rounded-md transition inline-block text-xs font-bold">Visualizar</a>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="6" class="p-12 text-center text-slate-400">Sua caixa de entrada está vazia.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script>
        document.getElementById('btn-open-menu')?.addEventListener('click', () => { document.getElementById('sidebar').classList.remove('-translate-x-full'); document.getElementById('sidebar-overlay').classList.remove('hidden'); });
        document.getElementById('btn-close-menu')?.addEventListener('click', () => { document.getElementById('sidebar').classList.add('-translate-x-full'); document.getElementById('sidebar-overlay').classList.add('hidden'); });
        document.getElementById('sidebar-overlay')?.addEventListener('click', () => { document.getElementById('sidebar').classList.add('-translate-x-full'); document.getElementById('sidebar-overlay').classList.add('hidden'); });
    </script>
</body>
</html>