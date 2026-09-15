<?php

declare(strict_types=1);

include('conexao.php');
include('proteger.php');

exigirPerfis(['Administrador_Global', 'Super_Usuario', 'Coordenador', 'Monitor', 'Paciente']);

$id_logado = (int)($_SESSION['id'] ?? 0);
$tipo_logado = $_SESSION['tipo'] ?? '';
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$mensagem_feedback = '';

if (empty($_SESSION['csrf_token_notificacoes'])) {
    $_SESSION['csrf_token_notificacoes'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token_notificacoes'];

function e($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

$conn->query("CREATE TABLE IF NOT EXISTS notificacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    destinatario_id INT NOT NULL,
    remetente_id INT DEFAULT NULL,
    titulo VARCHAR(100) NOT NULL,
    mensagem TEXT NOT NULL,
    lida TINYINT(1) DEFAULT 0,
    data_hora DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_destinatario_id (destinatario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_recebido = $_POST['csrf_token'] ?? '';
    if (!hash_equals($csrf_token, $csrf_recebido)) {
        $mensagem_feedback = "<div class='bg-rose-50 text-rose-700 border border-rose-200 p-4 rounded-xl mb-6 font-bold'>Requisição inválida.</div>";
    } elseif (isset($_POST['marcar_lida'])) {
        $id_notificacao = (int)($_POST['id_notificacao'] ?? 0);
        $stmt = $conn->prepare("UPDATE notificacoes SET lida = 1 WHERE id = ? AND destinatario_id = ?");
        if ($stmt) {
            $stmt->bind_param("ii", $id_notificacao, $id_logado);
            $stmt->execute();
            $stmt->close();
        }
        header("Location: notificacoes.php");
        exit();
    } elseif (isset($_POST['limpar_todas'])) {
        $stmt = $conn->prepare("DELETE FROM notificacoes WHERE destinatario_id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $id_logado);
            $stmt->execute();
            $stmt->close();
        }
        header("Location: notificacoes.php");
        exit();
    }
}

$notificacoes = [];
$stmt = $conn->prepare("SELECT * FROM notificacoes WHERE destinatario_id = ? ORDER BY id DESC");
if ($stmt) {
    $stmt->bind_param("i", $id_logado);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($res && $row = $res->fetch_assoc()) $notificacoes[] = $row;
    $stmt->close();
}

$qtd_nao_lidas = count(array_filter($notificacoes, fn($n) => (int)($n['lida'] ?? 0) === 0));
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificações</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
        }

        .cartao-alerta {
            transition: all .2s ease;
        }

        .cartao-alerta:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, .08);
        }
    </style>
</head>

<body class="flex min-h-screen bg-slate-50 text-slate-800">
    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden backdrop-blur-sm"></div>

    <aside id="sidebar" class="w-[280px] bg-[#0f172a] text-slate-300 flex flex-col h-screen fixed left-0 top-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 shadow-2xl">
        <div class="p-6 border-b border-slate-800 relative">
            <button id="btn-close-menu" class="absolute top-4 right-4 text-slate-400 hover:text-white md:hidden"><i class="fa-solid fa-xmark text-2xl"></i></button>
            <h4 class="text-white text-sm font-bold text-center mt-4 md:mt-0"><?php echo e($nome_logado); ?></h4>
            <p class="text-center text-[10px] uppercase text-slate-400 font-bold mt-1"><?php echo e(str_replace('_', ' ', $tipo_logado)); ?></p>
        </div>
        <nav class="p-4 flex flex-col gap-2 flex-1 overflow-y-auto">
            <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-house w-5 text-center"></i> <span>Dashboard</span></a>
            <a href="notificacoes.php" class="flex items-center justify-between px-4 py-3 rounded-lg bg-cyan-600 text-white font-bold shadow-md">
                <div class="flex items-center gap-3"><i class="fa-solid fa-bell w-5 text-center"></i> <span>Notificações</span></div>
                <?php if ($qtd_nao_lidas > 0): ?><span class="bg-rose-500 text-white text-[10px] font-black px-2 py-0.5 rounded-full"><?php echo $qtd_nao_lidas; ?></span><?php endif; ?>
            </a>
            <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-calendar-check w-5 text-center"></i> <span>Agenda</span></a>
        </nav>
        <div class="p-4 border-t border-slate-800"><a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-rose-500 hover:bg-rose-500/10 transition font-bold"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> <span>Sair</span></a></div>
    </aside>

    <main class="flex-1 w-full min-h-screen p-4 md:p-8 md:ml-[280px]">
        <header class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-8 border-b border-slate-200 pb-5">
            <div class="flex items-center gap-4">
                <button id="btn-open-menu" class="md:hidden text-slate-700 bg-white p-2.5 rounded-lg shadow-sm border"><i class="fa-solid fa-bars text-xl"></i></button>
                <div>
                    <h1 class="text-2xl md:text-3xl font-black text-slate-800 tracking-tight">Notificações</h1>
                    <p class="text-sm text-slate-500 font-medium mt-1">Acompanhe avisos automáticos, agendamentos e atualizações do sistema.</p>
                </div>
            </div>
            <?php if (!empty($notificacoes)): ?>
                <form method="POST" onsubmit="return confirm('Tem certeza? Todo o histórico de notificações será apagado.');">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrf_token); ?>">
                    <button type="submit" name="limpar_todas" class="w-full md:w-auto text-sm font-bold text-rose-600 hover:text-white transition px-4 py-2 border border-rose-200 hover:bg-rose-600 rounded-lg flex items-center justify-center gap-2"><i class="fa-solid fa-trash-can"></i> Limpar Tudo</button>
                </form>
            <?php endif; ?>
        </header>

        <?php echo $mensagem_feedback; ?>

        <div class="max-w-4xl flex flex-col gap-4">
            <?php if (!empty($notificacoes)): ?>
                <?php foreach ($notificacoes as $row): ?>
                    <?php
                    $nao_lida = (int)($row['lida'] ?? 0) === 0;
                    $classe_card = $nao_lida ? 'border-l-4 border-cyan-600 bg-cyan-50/70' : 'border-l-4 border-slate-200 bg-white opacity-90';
                    $titulo_lower = strtolower((string)$row['titulo']);
                    $icone = 'fa-bell';
                    $cor_icone = 'text-cyan-600';
                    if (str_contains($titulo_lower, 'agendamento')) {
                        $icone = 'fa-calendar-check';
                        $cor_icone = 'text-emerald-600';
                    } elseif (str_contains($titulo_lower, 'aprov')) {
                        $icone = 'fa-user-check';
                        $cor_icone = 'text-emerald-600';
                    } elseif (str_contains($titulo_lower, 'vinculado') || str_contains($titulo_lower, 'novo')) {
                        $icone = 'fa-network-wired';
                        $cor_icone = 'text-blue-600';
                    }
                    ?>
                    <div class="cartao-alerta p-5 rounded-xl border border-slate-200 shadow-sm flex flex-col sm:flex-row justify-between gap-4 <?php echo $classe_card; ?>">
                        <div class="flex gap-4 items-start w-full">
                            <div class="w-12 h-12 rounded-full bg-white flex items-center justify-center <?php echo $cor_icone; ?> shadow-sm border border-slate-100 shrink-0 mt-1 text-lg"><i class="fa-solid <?php echo $icone; ?>"></i></div>
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-start gap-2 mb-1">
                                    <h3 class="font-bold text-slate-800 text-lg break-words"><?php echo e($row['titulo']); ?></h3>
                                    <?php if ($nao_lida): ?><span class="text-[10px] font-black bg-cyan-600 text-white px-2 py-0.5 rounded uppercase tracking-wider">Nova</span><?php endif; ?>
                                </div>
                                <p class="text-sm text-slate-600 leading-relaxed font-medium break-words"><?php echo e($row['mensagem']); ?></p>
                                <div class="text-xs font-bold text-slate-400 mt-3 flex items-center gap-2"><i class="fa-regular fa-clock"></i><?php echo !empty($row['data_hora']) ? date('d/m/Y H:i', strtotime($row['data_hora'])) : 'Recente'; ?></div>
                            </div>
                        </div>
                        <?php if ($nao_lida): ?>
                            <form method="POST" class="shrink-0">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrf_token); ?>">
                                <input type="hidden" name="id_notificacao" value="<?php echo (int)$row['id']; ?>">
                                <button type="submit" name="marcar_lida" class="w-full sm:w-10 h-10 rounded-lg bg-white hover:bg-cyan-100 text-slate-500 hover:text-cyan-700 flex items-center justify-center transition border border-slate-200" title="Marcar como lida"><i class="fa-solid fa-check"></i></button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="bg-white p-10 md:p-12 rounded-2xl border border-slate-200 shadow-sm text-center">
                    <div class="w-20 h-20 bg-slate-50 text-slate-300 rounded-full flex items-center justify-center text-3xl mx-auto mb-4 border border-slate-100"><i class="fa-regular fa-bell-slash"></i></div>
                    <h2 class="text-xl font-black text-slate-700 mb-2">Caixa de Entrada Vazia</h2>
                    <p class="text-slate-500 font-medium">Você está em dia com todos os avisos operacionais do sistema.</p>
                </div>
            <?php endif; ?>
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