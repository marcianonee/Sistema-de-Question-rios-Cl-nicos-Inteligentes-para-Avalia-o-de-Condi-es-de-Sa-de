<?php

declare(strict_types=1);

include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');

exigirPerfis(['Paciente']);

$id_logado = (int)($_SESSION['id'] ?? 0);
$nome_exibicao = ucwords(strtolower((string)($_SESSION['nome'] ?? 'Paciente')));

if (empty($_SESSION['csrf_questionario_sono'])) {
    $_SESSION['csrf_questionario_sono'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_questionario_sono'];

function e(?string $valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

$foto_atual = 'img/default-avatar.png';
$stmt_user = $conn->prepare("SELECT foto FROM usuarios WHERE id = ? AND tipo = 'Paciente' AND deleted_at IS NULL LIMIT 1");
if ($stmt_user) {
    $stmt_user->bind_param("i", $id_logado);
    $stmt_user->execute();
    $res_user = $stmt_user->get_result();
    if ($res_user && $res_user->num_rows === 1) {
        $dados_user = $res_user->fetch_assoc();
        if (!empty($dados_user['foto']) && file_exists($dados_user['foto'])) {
            $foto_atual = $dados_user['foto'];
        }
    }
    $stmt_user->close();
}

$perguntas = [
    1 => [
        'texto' => 'Quantas horas a criança dorme durante a noite?',
        'categoria' => 'Início e manutenção do sono',
        'opcoes' => [
            1 => '9-11 horas',
            2 => '8-9 horas',
            3 => '7-8 horas',
            4 => '5-7 horas',
            5 => 'Menos de 5 horas',
        ],
    ],
    2 => [
        'texto' => 'Quanto tempo a criança demora para adormecer?',
        'categoria' => 'Início e manutenção do sono',
        'opcoes' => [
            1 => 'Menos de 15 min',
            2 => '15-30 min',
            3 => '30-45 min',
            4 => '45-60 min',
            5 => 'Mais de 60 min',
        ],
    ],
];

$perguntas_frequencia = [
    3 => ['texto' => 'A criança não quer ir para a cama para dormir', 'categoria' => 'Início e manutenção do sono'],
    4 => ['texto' => 'A criança tem dificuldade para adormecer', 'categoria' => 'Início e manutenção do sono'],
    5 => ['texto' => 'Antes de adormecer a criança está agitada, nervosa ou sente medo', 'categoria' => 'Início e manutenção do sono'],
    6 => ['texto' => 'A criança apresenta movimentos bruscos, repuxões ou tremores ao adormecer', 'categoria' => 'Transição sono-vigília'],
    7 => ['texto' => 'Durante a noite a criança faz movimentos rítmicos com a cabeça e corpo', 'categoria' => 'Transição sono-vigília'],
    8 => ['texto' => 'A criança diz que está vendo coisas estranhas um pouco antes de adormecer', 'categoria' => 'Transição sono-vigília'],
    9 => ['texto' => 'A criança transpira muito ao adormecer', 'categoria' => 'Hiperhidrose do sono'],
    10 => ['texto' => 'A criança acorda mais de duas vezes durante a noite', 'categoria' => 'Início e manutenção do sono'],
    11 => ['texto' => 'A criança acorda durante a noite e tem dificuldade em adormecer novamente', 'categoria' => 'Início e manutenção do sono'],
    12 => ['texto' => 'A criança mexe-se continuamente durante o sono', 'categoria' => 'Transição sono-vigília'],
    13 => ['texto' => 'A criança não respira bem durante o sono', 'categoria' => 'Distúrbios respiratórios'],
    14 => ['texto' => 'A criança para de respirar por alguns instantes durante o sono', 'categoria' => 'Distúrbios respiratórios'],
    15 => ['texto' => 'A criança ronca', 'categoria' => 'Distúrbios respiratórios'],
    16 => ['texto' => 'A criança transpira muito durante a noite', 'categoria' => 'Hiperhidrose do sono'],
    17 => ['texto' => 'A criança levanta-se e senta-se na cama ou anda enquanto dorme', 'categoria' => 'Distúrbios do despertar'],
    18 => ['texto' => 'A criança fala durante o sono', 'categoria' => 'Transição sono-vigília'],
    19 => ['texto' => 'A criança range os dentes durante o sono', 'categoria' => 'Transição sono-vigília'],
    20 => ['texto' => 'Durante o sono a criança grita angustiada, sem conseguir acordar', 'categoria' => 'Distúrbios do despertar'],
    21 => ['texto' => 'A criança tem pesadelos que não lembra no dia seguinte', 'categoria' => 'Distúrbios do despertar'],
    22 => ['texto' => 'A criança tem dificuldade em acordar pela manhã', 'categoria' => 'Sonolência excessiva diurna'],
    23 => ['texto' => 'Acorda cansada pela manhã', 'categoria' => 'Sonolência excessiva diurna'],
    24 => ['texto' => 'Ao acordar a criança não consegue movimentar-se ou fica paralisada por uns minutos', 'categoria' => 'Sonolência excessiva diurna'],
    25 => ['texto' => 'A criança sente-se sonolenta durante o dia', 'categoria' => 'Sonolência excessiva diurna'],
    26 => ['texto' => 'Durante o dia a criança adormece em situações inesperadas sem avisar', 'categoria' => 'Sonolência excessiva diurna'],
];

foreach ($perguntas_frequencia as $numero => $dados) {
    $perguntas[$numero] = [
        'texto' => $dados['texto'],
        'categoria' => $dados['categoria'],
        'opcoes' => [
            1 => 'Nunca',
            2 => 'Ocasionalmente',
            3 => 'Algumas vezes',
            4 => 'Quase sempre',
            5 => 'Sempre',
        ],
    ];
}

ksort($perguntas);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Questionário de Sono</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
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

        .option-card input:checked+span {
            border-color: #0891b2;
            background: #ecfeff;
            color: #155e75;
            box-shadow: 0 0 0 3px rgba(8, 145, 178, 0.12);
        }
    </style>
</head>

<body class="text-slate-800 min-h-screen">

    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden backdrop-blur-sm"></div>

    <aside id="sidebar" class="w-[280px] bg-[#0f172a] text-slate-300 flex flex-col h-screen fixed left-0 top-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 shadow-2xl">
        <div class="shrink-0 p-6 border-b border-slate-800 text-center relative">
            <button id="btn-close-menu" class="absolute top-4 right-4 text-slate-400 hover:text-white md:hidden">
                <i class="fa-solid fa-xmark text-2xl"></i>
            </button>
            <img src="<?php echo e($foto_atual); ?>?v=<?php echo time(); ?>" class="w-16 h-16 mx-auto rounded-full border-2 border-cyan-500 object-cover mb-2 shadow-lg" alt="Foto de perfil">
            <h4 class="text-white text-sm font-semibold"><?php echo e($nome_exibicao); ?></h4>
            <span class="text-[10px] bg-emerald-600 text-white px-3 py-1 rounded-full font-bold uppercase mt-1 inline-block tracking-wider">Paciente</span>
        </div>

        <div class="flex-1 overflow-y-auto p-4 custom-scrollbar">
            <nav class="flex flex-col gap-1.5">
                <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                    <i class="fa-solid fa-house w-5 text-center"></i> <span>Dashboard</span>
                </a>
                <a href="notificacoes.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                    <i class="fa-solid fa-bell w-5 text-center"></i> <span>Notificações</span>
                </a>
                <a href="meu_prontuario.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                    <i class="fa-solid fa-notes-medical w-5 text-center"></i> <span>Meu Prontuário</span>
                </a>
                <a href="meus_questionarios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                    <i class="fa-solid fa-chart-line w-5 text-center"></i> <span>Meus Resultados</span>
                </a>
                <a href="responder_sono.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-cyan-600 text-white font-bold shadow-md">
                    <i class="fa-solid fa-bed w-5 text-center"></i> <span>Questionário de Sono</span>
                </a>
                <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                    <i class="fa-solid fa-calendar-check w-5 text-center"></i> <span>Minha Agenda</span>
                </a>
                <a href="perfil.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                    <i class="fa-solid fa-user-gear w-5 text-center"></i> <span>Configurações de Perfil</span>
                </a>
            </nav>
        </div>

        <div class="shrink-0 p-4 border-t border-slate-800 bg-[#0f172a]">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-rose-500 hover:bg-rose-500/10 transition font-bold">
                <i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> <span>Sair com Segurança</span>
            </a>
        </div>
    </aside>

    <main class="w-full min-h-screen p-4 md:p-8 md:ml-[280px]">
        <header class="flex items-center gap-4 mb-6 md:hidden">
            <button id="btn-open-menu" class="text-slate-700 bg-white p-2.5 rounded-lg shadow-sm border">
                <i class="fa-solid fa-bars text-xl"></i>
            </button>
            <h1 class="text-2xl font-black text-slate-800">Questionário</h1>
        </header>

        <div class="max-w-6xl mx-auto">
            <?php if (isset($_GET['erro'])): ?>
                <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 font-bold">
                    <i class="fa-solid fa-triangle-exclamation mr-2"></i>
                    Não foi possível enviar o questionário. Verifique se todas as perguntas foram respondidas.
                </div>
            <?php endif; ?>

            <section class="bg-gradient-to-r from-cyan-700 to-teal-700 text-white rounded-3xl p-6 md:p-8 shadow-xl mb-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div>
                        <p class="text-cyan-100 text-sm font-bold uppercase tracking-widest mb-2">Escala de Distúrbios de Sono em Crianças</p>
                        <h1 class="text-2xl md:text-4xl font-black tracking-tight">Avaliação Clínica do Sono</h1>
                        <p class="text-cyan-50 mt-3 max-w-3xl leading-relaxed">
                            Responda considerando o comportamento da criança nos últimos 6 meses. Todas as 26 perguntas são obrigatórias.
                        </p>
                    </div>
                    <div class="bg-white/10 border border-white/20 rounded-2xl p-4 min-w-[180px]">
                        <p class="text-xs uppercase font-black text-cyan-100">Perguntas</p>
                        <p class="text-4xl font-black">26</p>
                    </div>
                </div>
            </section>

            <form action="processar_respostas.php" method="POST" id="formSono" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrf_token); ?>">

                <?php foreach ($perguntas as $numero => $pergunta): ?>
                    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                        <div class="p-4 md:p-5 border-b border-slate-100 bg-slate-50/70 flex flex-col md:flex-row md:items-center md:justify-between gap-2">
                            <div class="flex items-start gap-3">
                                <div class="w-9 h-9 rounded-full bg-cyan-100 text-cyan-700 flex items-center justify-center font-black shrink-0">
                                    <?php echo (int)$numero; ?>
                                </div>
                                <div>
                                    <h2 class="font-bold text-slate-800 leading-snug"><?php echo e($pergunta['texto']); ?></h2>
                                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mt-1"><?php echo e($pergunta['categoria']); ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="p-4 md:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                            <?php foreach ($pergunta['opcoes'] as $valor => $label): ?>
                                <label class="option-card cursor-pointer">
                                    <input type="radio" name="p<?php echo (int)$numero; ?>" value="<?php echo (int)$valor; ?>" required class="sr-only">
                                    <span class="block h-full rounded-xl border border-slate-200 bg-white p-3 text-sm font-bold text-slate-600 hover:border-cyan-300 hover:bg-cyan-50 transition">
                                        <span class="block text-[10px] uppercase tracking-widest text-slate-400 mb-1">Peso <?php echo (int)$valor; ?></span>
                                        <?php echo e($label); ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>

                <div class="sticky bottom-0 bg-slate-50/95 backdrop-blur border-t border-slate-200 p-4 -mx-4 md:-mx-8 mt-8">
                    <div class="max-w-6xl mx-auto flex flex-col sm:flex-row justify-end gap-3">
                        <a href="painel.php" class="w-full sm:w-auto px-6 py-3 bg-white border border-slate-200 text-slate-700 rounded-xl font-bold text-center hover:bg-slate-100 transition">
                            Cancelar
                        </a>
                        <button type="submit" id="btnEnviar" class="w-full sm:w-auto px-8 py-3 bg-cyan-600 hover:bg-cyan-700 text-white rounded-xl font-bold shadow-lg shadow-cyan-200 transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-check-double"></i> Finalizar Avaliação
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <script>
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');

        function abrirMenu() {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function fecharMenu() {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        document.getElementById('btn-open-menu')?.addEventListener('click', abrirMenu);
        document.getElementById('btn-close-menu')?.addEventListener('click', fecharMenu);
        overlay?.addEventListener('click', fecharMenu);

        document.getElementById('formSono')?.addEventListener('submit', function() {
            const btn = document.getElementById('btnEnviar');
            btn.disabled = true;
            btn.classList.add('opacity-70', 'cursor-not-allowed');
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Enviando...';
        });
    </script>
</body>

</html>