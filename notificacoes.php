<?php
include('conexao.php');
include('proteger.php');

$id_logado = $_SESSION['id'] ?? null;
$tipo_logado = $_SESSION['tipo'] ?? '';

// PROCESSAMENTO: MARCAR COMO LIDA OU APAGAR HISTÓRICO

// Marcar uma notificação específica como lida
if (isset($_GET['ler'])) {
    $id_notificacao = $conn->real_escape_string($_GET['ler']);
    $conn->query("UPDATE notificacoes SET lida = 1 WHERE id = '$id_notificacao' AND destinatario_id = '$id_logado'");
    header("Location: notificacoes.php");
    exit();
}

// Limpar todo o histórico de notificações do utilizador
if (isset($_GET['limpar_todas'])) {
    $conn->query("DELETE FROM notificacoes WHERE destinatario_id = '$id_logado'");
    header("Location: notificacoes.php");
    exit();
}

// BUSCA DAS NOTIFICAÇÕES (Ordenadas da mais recente para a mais antiga)
$sql_notificacoes = "SELECT * FROM notificacoes WHERE destinatario_id = '$id_logado' ORDER BY id DESC";
$query_notificacoes = $conn->query($sql_notificacoes);

// Conta apenas as não lidas para exibir um selo (badge) opcional
$qtd_nao_lidas = $conn->query("SELECT COUNT(id) as total FROM notificacoes WHERE destinatario_id = '$id_logado' AND lida = 0")->fetch_assoc()['total'];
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

        /* Estilos semânticos para os estados da notificação */
        .cartao-alerta {
            transition: all 0.2s ease;
        }

        .cartao-alerta:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        .nao-lida {
            border-left: 4px solid #4f46e5;
            background-color: #eef2ff;
        }

        .lida {
            border-left: 4px solid #cbd5e1;
            background-color: #ffffff;
            opacity: 0.8;
        }
    </style>
</head>

<body class="flex min-h-screen bg-slate-50 text-slate-800">

    <aside class="w-[280px] bg-slate-900 text-slate-300 flex flex-col justify-between min-h-screen shadow-xl shrink-0">
        <div>
            <div class="p-6 text-white border-b border-slate-800 font-black text-xl"></div>
            <nav class="p-4 flex flex-col gap-2 mt-4">
                <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-chart-line w-5"></i> <span>Dashboard</span></a>

                <?php if ($tipo_logado === 'Root' || $tipo_logado === 'Administrador_Global'): ?>
                    <a href="gerenciar_usuarios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-user-shield w-5"></i> <span>Super Usuários</span></a>
                    <a href="aprovacoes.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-check-to-slot w-5"></i> <span>Aprovações</span></a>
                    <a href="auditoria.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-list-check w-5"></i> <span>Auditoria Nacional</span></a>
                <?php endif; ?>

                <a href="notificacoes.php" class="flex items-center justify-between px-4 py-3 rounded-lg bg-indigo-600 text-white font-bold shadow-md">
                    <div class="flex items-center gap-3"><i class="fa-solid fa-bell w-5"></i> <span>Notificações</span></div>
                    <?php if ($qtd_nao_lidas > 0): ?>
                        <span class="bg-rose-500 text-white text-[10px] font-black px-2 py-0.5 rounded-full shadow-sm"><?php echo $qtd_nao_lidas; ?></span>
                    <?php endif; ?>
                </a>
            </nav>
        </div>
        <div class="p-4 border-t border-slate-800">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-rose-400 transition"><i class="fa-solid fa-arrow-right-from-bracket w-5"></i> <span>Sair com Segurança</span></a>
        </div>
    </aside>

    <main class="flex-1 p-8 overflow-y-auto">
        <header class="flex justify-between items-end mb-8 border-b border-slate-200 pb-5">
            <div>
                <h1 class="text-3xl font-black text-slate-800 tracking-tight">Caixa de Entrada</h1>
                <p class="text-slate-500 font-medium mt-1">Acompanhe os avisos automáticos e as atualizações estruturais.</p>
            </div>
            <?php if ($query_notificacoes && $query_notificacoes->num_rows > 0): ?>
                <a href="?limpar_todas=1" class="text-sm font-bold text-slate-400 hover:text-rose-500 transition px-4 py-2 border border-transparent hover:border-rose-100 hover:bg-rose-50 rounded-lg flex items-center gap-2" onclick="return confirm('Tem certeza? Todo o histórico de avisos será apagado.');">
                    <i class="fa-solid fa-trash-can"></i> Limpar Tudo
                </a>
            <?php endif; ?>
        </header>

        <div class="max-w-3xl flex flex-col gap-4">
            <?php if ($query_notificacoes && $query_notificacoes->num_rows > 0): ?>
                <?php while ($row = $query_notificacoes->fetch_assoc()): ?>

                    <?php
                    // Define as cores e ícones dinamicamente
                    $status_leitura = ($row['lida'] == 0) ? 'nao-lida' : 'lida';
                    $icone = 'fa-bell';
                    $cor_icone = 'text-indigo-500';

                    $titulo_lower = strtolower($row['titulo']);
                    if (strpos($titulo_lower, 'aprov') !== false) {
                        $icone = 'fa-user-check';
                        $cor_icone = 'text-emerald-500';
                    } elseif (strpos($titulo_lower, 'vinculado') !== false || strpos($titulo_lower, 'novo') !== false) {
                        $icone = 'fa-network-wired';
                        $cor_icone = 'text-blue-500';
                    }
                    ?>

                    <div class="cartao-alerta p-5 rounded-xl border border-slate-200 shadow-sm flex justify-between items-start gap-4 <?php echo $status_leitura; ?>">
                        <div class="flex gap-4 items-start w-full">
                            <div class="w-12 h-12 rounded-full bg-white flex items-center justify-center <?php echo $cor_icone; ?> shadow-sm border border-slate-100 shrink-0 mt-1 text-lg">
                                <i class="fa-solid <?php echo $icone; ?>"></i>
                            </div>
                            <div class="flex-1">
                                <div class="flex justify-between items-start mb-1">
                                    <h3 class="font-bold text-slate-800 text-lg"><?php echo htmlspecialchars($row['titulo']); ?></h3>
                                    <?php if ($row['lida'] == 0): ?>
                                        <span class="text-[10px] font-black bg-indigo-500 text-white px-2 py-0.5 rounded uppercase tracking-wider">Nova</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-sm text-slate-600 leading-relaxed font-medium"><?php echo htmlspecialchars($row['mensagem']); ?></p>
                                <div class="text-xs font-bold text-slate-400 mt-3 flex items-center gap-2">
                                    <i class="fa-regular fa-clock"></i>
                                    <?php
                                    // O operador @ silencia avisos caso a coluna data_criacao não exista na sua tabela inicial
                                    echo @isset($row['data_criacao']) ? date('d/m/Y H:i', strtotime($row['data_criacao'])) : 'Recente';
                                    ?>
                                </div>
                            </div>
                        </div>

                        <?php if ($row['lida'] == 0): ?>
                            <a href="?ler=<?php echo $row['id']; ?>" class="w-10 h-10 rounded-full bg-slate-100 hover:bg-indigo-100 text-slate-400 hover:text-indigo-600 flex items-center justify-center transition shrink-0" title="Marcar como lida">
                                <i class="fa-solid fa-check"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="bg-white p-12 rounded-2xl border border-slate-200 shadow-sm text-center">
                    <div class="w-20 h-20 bg-slate-50 text-slate-300 rounded-full flex items-center justify-center text-3xl mx-auto mb-4 border border-slate-100">
                        <i class="fa-regular fa-bell-slash"></i>
                    </div>
                    <h2 class="text-xl font-black text-slate-700 mb-2">Caixa de Entrada Vazia</h2>
                    <p class="text-slate-500 font-medium">Você está em dia com todos os avisos operacionais do sistema.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>

</html>