<?php

declare(strict_types=1);

include('conexao.php');
include('proteger.php');

exigirPerfis(['Administrador_Global', 'Super_Usuario', 'Coordenador', 'Monitor', 'Paciente']);

$id_logado = (int)($_SESSION['id'] ?? 0);
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? 'Paciente';

function e($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

$cor_tema = match ($tipo_logado) {
    'Administrador_Global' => 'bg-slate-700',
    'Super_Usuario' => 'bg-cyan-700',
    'Coordenador' => 'bg-amber-600',
    'Monitor' => 'bg-blue-600',
    'Paciente' => 'bg-emerald-600',
    default => 'bg-slate-600',
};
$titulo_cargo = str_replace('_', ' ', $tipo_logado);

$foto_atual = 'img/default-avatar.png';
$stmt_foto = $conn->prepare("SELECT foto FROM usuarios WHERE id = ? LIMIT 1");
if ($stmt_foto) {
    $stmt_foto->bind_param("i", $id_logado);
    $stmt_foto->execute();
    $res_foto = $stmt_foto->get_result();
    if ($res_foto && $dados_p = $res_foto->fetch_assoc()) {
        if (!empty($dados_p['foto']) && file_exists($dados_p['foto'])) $foto_atual = $dados_p['foto'];
    }
    $stmt_foto->close();
}

$qtd_nao_lidas = 0;
$stmt_notif = $conn->prepare("SELECT COUNT(id) AS total FROM notificacoes WHERE destinatario_id = ? AND lida = 0");
if ($stmt_notif) {
    $stmt_notif->bind_param("i", $id_logado);
    $stmt_notif->execute();
    $res_notif = $stmt_notif->get_result();
    if ($res_notif && $row = $res_notif->fetch_assoc()) $qtd_nao_lidas = (int)$row['total'];
    $stmt_notif->close();
}

$busca = trim($_GET['busca'] ?? '');
$relatorios = [];

if ($busca !== '') {
    $like = '%' . $busca . '%';
    $stmt = $conn->prepare("SELECT r.*, u.nome AS remetente_nome, p.nome AS paciente_nome
                            FROM relatorios_compartilhados r
                            JOIN usuarios u ON r.remetente_id = u.id
                            LEFT JOIN usuarios p ON r.paciente_id = p.id
                            WHERE r.destinatario_id = ?
                              AND (u.nome LIKE ? OR p.nome LIKE ? OR r.tipo_relatorio LIKE ?)
                            ORDER BY r.data_envio DESC");
    if ($stmt) {
        $stmt->bind_param("isss", $id_logado, $like, $like, $like);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($res && $row = $res->fetch_assoc()) $relatorios[] = $row;
        $stmt->close();
    }
} else {
    $stmt = $conn->prepare("SELECT r.*, u.nome AS remetente_nome, p.nome AS paciente_nome
                            FROM relatorios_compartilhados r
                            JOIN usuarios u ON r.remetente_id = u.id
                            LEFT JOIN usuarios p ON r.paciente_id = p.id
                            WHERE r.destinatario_id = ?
                            ORDER BY r.data_envio DESC");
    if ($stmt) {
        $stmt->bind_param("i", $id_logado);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($res && $row = $res->fetch_assoc()) $relatorios[] = $row;
        $stmt->close();
    }
}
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

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 10px;
        }
    </style>
</head>

<body class="flex min-h-screen text-slate-800">
    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden backdrop-blur-sm"></div>

    <aside id="sidebar" class="w-[280px] bg-[#0f172a] text-slate-300 flex flex-col h-screen fixed left-0 top-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 shadow-2xl">
        <div class="shrink-0 p-6 border-b border-slate-800 text-center relative">
            <button id="btn-close-menu" class="absolute top-4 right-4 text-slate-400 hover:text-white md:hidden"><i class="fa-solid fa-xmark text-2xl"></i></button>
            <img src="<?php echo e($foto_atual); ?>" class="w-16 h-16 mx-auto rounded-full border-2 border-slate-500 object-cover mb-2 shadow-lg">
            <h4 class="text-white text-sm font-semibold"><?php echo e($nome_logado); ?></h4>
            <span class="text-[10px] <?php echo $cor_tema; ?> text-white px-3 py-1 rounded-full font-bold uppercase mt-1 inline-block tracking-wider"><?php echo e($titulo_cargo); ?></span>
        </div>

        <div class="flex-1 overflow-y-auto p-4 custom-scrollbar">
            <nav class="flex flex-col gap-1.5">
                <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-house w-5 text-center"></i> <span>Dashboard</span></a>
                <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-calendar-check w-5 text-center"></i> <span>Agenda</span></a>
                <a href="notificacoes.php" class="flex items-center justify-between px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                    <div class="flex items-center gap-3"><i class="fa-solid fa-bell w-5 text-center"></i> <span>Notificações</span></div>
                    <?php if ($qtd_nao_lidas > 0): ?><span class="bg-rose-500 text-white text-[10px] px-2 rounded-full"><?php echo $qtd_nao_lidas; ?></span><?php endif; ?>
                </a>
                <a href="relatorios_recebidos.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-cyan-600 text-white font-bold shadow-md"><i class="fa-solid fa-inbox w-5 text-center"></i> <span>Caixa de Entrada</span></a>
                <?php if ($tipo_logado !== 'Paciente'): ?>
                    <a href="relatorios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-chart-pie w-5 text-center"></i> <span>Relatórios</span></a>
                <?php endif; ?>
                <a href="perfil.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-gear w-5 text-center"></i> <span>Configurações</span></a>
            </nav>
        </div>

        <div class="shrink-0 p-4 border-t border-slate-800 bg-[#0f172a]"><a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-rose-500 hover:bg-rose-500/10 transition font-bold"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> <span>Sair</span></a></div>
    </aside>

    <main class="flex-1 w-full min-h-screen p-4 md:p-8 md:ml-[280px]">
        <header class="flex items-center gap-4 mb-8 md:hidden">
            <button id="btn-open-menu" class="text-slate-700 bg-white p-2.5 rounded-lg shadow-sm border"><i class="fa-solid fa-bars text-xl"></i></button>
            <h1 class="text-2xl font-black text-slate-800">Caixa de Entrada</h1>
        </header>

        <div class="hidden md:block mb-8">
            <h1 class="text-3xl font-black text-slate-800 tracking-tight">Caixa de Entrada Institucional</h1>
            <p class="text-slate-500 font-medium mt-1">Prontuários e relatórios compartilhados diretamente com você.</p>
        </div>

        <form method="GET" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 md:p-5 mb-6 flex flex-col sm:flex-row gap-3">
            <input type="text" name="busca" value="<?php echo e($busca); ?>" placeholder="Buscar por remetente, paciente ou tipo..." class="flex-1 border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-cyan-600">
            <button class="px-5 py-3 bg-cyan-600 hover:bg-cyan-700 text-white rounded-xl font-bold transition"><i class="fa-solid fa-magnifying-glass mr-2"></i>Buscar</button>
            <?php if ($busca !== ''): ?><a href="relatorios_recebidos.php" class="px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold transition text-center">Limpar</a><?php endif; ?>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full text-sm text-left whitespace-nowrap min-w-[900px]">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                        <tr>
                            <th class="p-4 pl-6">Status</th>
                            <th class="p-4">Remetente</th>
                            <th class="p-4">Tipo</th>
                            <th class="p-4">Paciente Relacionado</th>
                            <th class="p-4">Data do Envio</th>
                            <th class="p-4 text-center pr-6">Ação</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (!empty($relatorios)): ?>
                            <?php foreach ($relatorios as $row): ?>
                                <tr class="hover:bg-slate-50 transition <?php echo ((int)$row['lido'] === 0) ? 'bg-cyan-50/30' : ''; ?>">
                                    <td class="p-4 pl-6 font-bold"><?php echo ((int)$row['lido'] === 0) ? '<span class="text-cyan-700"><i class="fa-solid fa-envelope"></i> Não Lido</span>' : '<span class="text-slate-400"><i class="fa-solid fa-envelope-open"></i> Lido</span>'; ?></td>
                                    <td class="p-4 font-bold text-slate-800"><?php echo e($row['remetente_nome']); ?></td>
                                    <td class="p-4 text-slate-600"><?php echo e($row['tipo_relatorio']); ?></td>
                                    <td class="p-4 text-slate-600 font-medium"><?php echo e($row['paciente_nome'] ?? 'Geral/Nenhum'); ?></td>
                                    <td class="p-4 text-slate-500"><?php echo !empty($row['data_envio']) ? date('d/m/Y H:i', strtotime($row['data_envio'])) : '-'; ?></td>
                                    <td class="p-4 text-center pr-6"><a href="ver_relatorio_compartilhado.php?id=<?php echo (int)$row['id']; ?>" class="text-cyan-700 hover:text-white border border-cyan-200 hover:bg-cyan-600 px-3 py-1.5 rounded-md transition inline-block text-xs font-bold">Visualizar</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="p-12 text-center text-slate-400">Sua caixa de entrada está vazia.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        document.getElementById('btn-open-menu')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.remove('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        });
        document.getElementById('btn-close-menu')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        });
        document.getElementById('sidebar-overlay')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        });
    </script>
</body>

</html>