<?php

declare(strict_types=1);

include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');

exigirPerfis(['Paciente']);

$id_usuario = (int)($_SESSION['id'] ?? 0);
$nome_exibicao = ucwords(strtolower((string)($_SESSION['nome'] ?? 'Paciente')));

function e(?string $valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function colunaExisteQuestionario(mysqli $conn, string $coluna): bool
{
    // MariaDB/MySQL não aceita placeholder (?) diretamente em SHOW COLUMNS.
    // Por isso usamos INFORMATION_SCHEMA, que é seguro com prepared statement.
    $sql = "SELECT COUNT(*) AS total
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'respostas_questionarios'
              AND COLUMN_NAME = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("s", $coluna);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $linha = $resultado ? $resultado->fetch_assoc() : ['total' => 0];
    $stmt->close();

    return ((int)($linha['total'] ?? 0)) > 0;
}

function garantirColunasHistorico(mysqli $conn): void
{
    $conn->query("CREATE TABLE IF NOT EXISTS respostas_questionarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        escore_total INT NOT NULL,
        escore_dims INT NOT NULL,
        escore_drs INT NOT NULL,
        escore_dd INT NOT NULL,
        escore_dtsv INT NOT NULL,
        escore_sed INT NOT NULL,
        escore_hs INT NOT NULL,
        data_envio DATETIME NOT NULL,
        horario TIME DEFAULT NULL,
        respostas_json LONGTEXT NULL,
        risco_geral VARCHAR(30) DEFAULT NULL,
        interpretacao TEXT NULL,
        INDEX idx_usuario_id (usuario_id),
        INDEX idx_data_envio (data_envio)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $colunas = [
        'horario' => "ALTER TABLE respostas_questionarios ADD COLUMN horario TIME DEFAULT NULL",
        'respostas_json' => "ALTER TABLE respostas_questionarios ADD COLUMN respostas_json LONGTEXT NULL",
        'risco_geral' => "ALTER TABLE respostas_questionarios ADD COLUMN risco_geral VARCHAR(30) DEFAULT NULL",
        'interpretacao' => "ALTER TABLE respostas_questionarios ADD COLUMN interpretacao TEXT NULL",
    ];

    foreach ($colunas as $coluna => $alterSql) {
        if (!colunaExisteQuestionario($conn, $coluna)) {
            $conn->query($alterSql);
        }
    }
}

function statusAvaliacao(array $row): array
{
    $alertas = [];

    if ((int)($row['escore_dims'] ?? 0) > 21) $alertas[] = 'Início/Manutenção do Sono';
    if ((int)($row['escore_drs'] ?? 0) > 6) $alertas[] = 'Respiratório';
    if ((int)($row['escore_dd'] ?? 0) > 11) $alertas[] = 'Despertar';
    if ((int)($row['escore_dtsv'] ?? 0) > 23) $alertas[] = 'Transição Sono-Vigília';
    if ((int)($row['escore_sed'] ?? 0) > 19) $alertas[] = 'Sonolência Diurna';
    if ((int)($row['escore_hs'] ?? 0) > 7) $alertas[] = 'Hiperhidrose';

    return [
        'alertas' => $alertas,
        'risco' => count($alertas) > 0 ? 'Alto Risco' : 'Baixo Risco',
        'classe' => count($alertas) > 0 ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'icone' => count($alertas) > 0 ? 'fa-triangle-exclamation' : 'fa-circle-check',
    ];
}

garantirColunasHistorico($conn);

$foto_atual = 'img/default-avatar.png';
$stmt_user = $conn->prepare("SELECT foto FROM usuarios WHERE id = ? AND tipo = 'Paciente' AND deleted_at IS NULL LIMIT 1");
if ($stmt_user) {
    $stmt_user->bind_param("i", $id_usuario);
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

$historico = [];

$stmt_historico = $conn->prepare("SELECT * FROM respostas_questionarios WHERE usuario_id = ? ORDER BY data_envio DESC, id DESC");
if ($stmt_historico) {
    $stmt_historico->bind_param("i", $id_usuario);
    $stmt_historico->execute();
    $query_historico = $stmt_historico->get_result();

    while ($row = $query_historico->fetch_assoc()) {
        $historico[] = $row;
    }

    $stmt_historico->close();
}

$ultima = $historico[0] ?? null;
$status_ultima = $ultima ? statusAvaliacao($ultima) : null;

$labels_categorias = [
    'DIMS',
    'DRS',
    'DD',
    'DTSV',
    'SED',
    'HS',
];

$nomes_categorias = [
    'DIMS' => 'Início/manutenção',
    'DRS' => 'Respiratórios',
    'DD' => 'Despertar',
    'DTSV' => 'Transição sono-vigília',
    'SED' => 'Sonolência diurna',
    'HS' => 'Hiperhidrose',
];

$limites_categorias = [
    'DIMS' => 21,
    'DRS' => 6,
    'DD' => 11,
    'DTSV' => 23,
    'SED' => 19,
    'HS' => 7,
];

$dados_ultima = [
    (int)($ultima['escore_dims'] ?? 0),
    (int)($ultima['escore_drs'] ?? 0),
    (int)($ultima['escore_dd'] ?? 0),
    (int)($ultima['escore_dtsv'] ?? 0),
    (int)($ultima['escore_sed'] ?? 0),
    (int)($ultima['escore_hs'] ?? 0),
];

$limites_grafico = array_values($limites_categorias);

$historico_grafico = array_slice(array_reverse($historico), -10);
$labels_linha = [];
$dados_linha_total = [];
$dados_linha_dims = [];
$dados_linha_drs = [];
$dados_linha_sed = [];

foreach ($historico_grafico as $linha) {
    $labels_linha[] = date('d/m H:i', strtotime((string)$linha['data_envio']));
    $dados_linha_total[] = (int)$linha['escore_total'];
    $dados_linha_dims[] = (int)$linha['escore_dims'];
    $dados_linha_drs[] = (int)$linha['escore_drs'];
    $dados_linha_sed[] = (int)$linha['escore_sed'];
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Resultados de Sono</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

        .chart-box {
            position: relative;
            height: 320px;
        }

        @media (max-width: 640px) {
            .chart-box {
                height: 280px;
            }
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
                <a href="meus_questionarios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-cyan-600 text-white font-bold shadow-md">
                    <i class="fa-solid fa-chart-line w-5 text-center"></i> <span>Meus Resultados</span>
                </a>
                <a href="responder_sono.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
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
            <h1 class="text-2xl font-black text-slate-800">Resultados</h1>
        </header>

        <div class="max-w-7xl mx-auto">
            <?php if (isset($_GET['sucesso'])): ?>
                <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold">
                    <i class="fa-solid fa-circle-check mr-2"></i>
                    Questionário submetido e avaliado com sucesso.
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['duplicado'])): ?>
                <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 font-bold">
                    <i class="fa-solid fa-circle-info mr-2"></i>
                    O envio duplicado foi ignorado para evitar registro repetido.
                </div>
            <?php endif; ?>

            <section class="bg-gradient-to-r from-cyan-700 to-teal-700 text-white rounded-3xl p-6 md:p-8 shadow-xl mb-6">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div>
                        <p class="text-cyan-100 text-sm font-bold uppercase tracking-widest mb-2">Histórico clínico do sono</p>
                        <h1 class="text-2xl md:text-4xl font-black tracking-tight">Meus Resultados e Gráficos</h1>
                        <p class="text-cyan-50 mt-3 max-w-3xl leading-relaxed">
                            Acompanhe a evolução dos escores por categoria e compare os resultados com os limites aceitáveis da escala.
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="bg-white/10 border border-white/20 rounded-2xl p-4 min-w-[140px]">
                            <p class="text-xs uppercase font-black text-cyan-100">Avaliações</p>
                            <p class="text-4xl font-black"><?php echo count($historico); ?></p>
                        </div>
                        <div class="bg-white/10 border border-white/20 rounded-2xl p-4 min-w-[140px]">
                            <p class="text-xs uppercase font-black text-cyan-100">Último escore</p>
                            <p class="text-4xl font-black"><?php echo $ultima ? (int)$ultima['escore_total'] : '-'; ?></p>
                        </div>
                    </div>
                </div>
            </section>

            <?php if (!$ultima): ?>
                <div class="bg-white p-12 rounded-3xl border border-slate-200 shadow-sm text-center">
                    <div class="w-20 h-20 bg-slate-100 text-slate-300 rounded-full flex items-center justify-center text-3xl mx-auto mb-4">
                        <i class="fa-regular fa-folder-open"></i>
                    </div>
                    <h2 class="text-xl font-black text-slate-700 mb-2">Nenhum questionário encontrado</h2>
                    <p class="text-slate-500 mb-6">Você ainda não enviou nenhuma avaliação de sono.</p>
                    <a href="responder_sono.php" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-cyan-600 text-white font-bold hover:bg-cyan-700 transition">
                        <i class="fa-solid fa-bed"></i> Responder questionário
                    </a>
                </div>
            <?php else: ?>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
                    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm lg:col-span-1">
                        <h2 class="text-sm font-black uppercase tracking-widest text-slate-400 mb-4">Última avaliação</h2>
                        <div class="flex items-center justify-between gap-4 mb-4">
                            <div>
                                <p class="text-4xl font-black text-slate-800"><?php echo (int)$ultima['escore_total']; ?></p>
                                <p class="text-sm text-slate-500 font-semibold">Escore global</p>
                            </div>
                            <span class="border px-3 py-2 rounded-xl text-xs font-black uppercase flex items-center gap-2 <?php echo e($status_ultima['classe']); ?>">
                                <i class="fa-solid <?php echo e($status_ultima['icone']); ?>"></i>
                                <?php echo e($status_ultima['risco']); ?>
                            </span>
                        </div>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            <?php echo e($ultima['interpretacao'] ?? (count($status_ultima['alertas']) > 0 ? 'Há dimensões acima do limite aceitável.' : 'Nenhum limite clínico por dimensão foi ultrapassado.')); ?>
                        </p>
                        <p class="text-xs text-slate-400 mt-4">
                            <i class="fa-regular fa-calendar mr-1"></i>
                            <?php echo date('d/m/Y H:i', strtotime((string)$ultima['data_envio'])); ?>
                        </p>
                    </div>

                    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm lg:col-span-2">
                        <h2 class="text-sm font-black uppercase tracking-widest text-slate-400 mb-4">Categorias acima do limite</h2>
                        <?php if (count($status_ultima['alertas']) > 0): ?>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($status_ultima['alertas'] as $alerta): ?>
                                    <span class="bg-amber-50 text-amber-700 border border-amber-200 text-xs px-3 py-2 rounded-xl font-bold">
                                        <i class="fa-solid fa-circle-exclamation mr-1"></i><?php echo e($alerta); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-2xl p-4 font-bold">
                                <i class="fa-solid fa-circle-check mr-2"></i>
                                Nenhum limite clínico foi ultrapassado na última avaliação.
                            </div>
                        <?php endif; ?>

                        <div class="grid grid-cols-2 md:grid-cols-3 gap-3 mt-5">
                            <?php
                            $valores_categoria = [
                                'DIMS' => (int)$ultima['escore_dims'],
                                'DRS' => (int)$ultima['escore_drs'],
                                'DD' => (int)$ultima['escore_dd'],
                                'DTSV' => (int)$ultima['escore_dtsv'],
                                'SED' => (int)$ultima['escore_sed'],
                                'HS' => (int)$ultima['escore_hs'],
                            ];
                            foreach ($valores_categoria as $sigla => $valor):
                                $limite = $limites_categorias[$sigla];
                                $passou = $valor > $limite;
                            ?>
                                <div class="rounded-2xl border p-4 <?php echo $passou ? 'bg-rose-50 border-rose-200' : 'bg-slate-50 border-slate-200'; ?>">
                                    <p class="text-xs font-black text-slate-400 uppercase"><?php echo e($sigla); ?></p>
                                    <p class="font-bold text-slate-800"><?php echo e($nomes_categorias[$sigla]); ?></p>
                                    <p class="text-2xl font-black mt-2 <?php echo $passou ? 'text-rose-700' : 'text-slate-700'; ?>">
                                        <?php echo $valor; ?> <span class="text-xs text-slate-400">/ limite <?php echo $limite; ?></span>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-6">
                    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                        <div class="mb-4">
                            <h2 class="text-lg font-black text-slate-800">Última avaliação por categoria</h2>
                            <p class="text-sm text-slate-500">Comparação entre escore obtido e limite aceitável.</p>
                        </div>
                        <div class="chart-box">
                            <canvas id="graficoCategorias"></canvas>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                        <div class="mb-4">
                            <h2 class="text-lg font-black text-slate-800">Evolução do escore global</h2>
                            <p class="text-sm text-slate-500">Últimas avaliações registradas no histórico.</p>
                        </div>
                        <div class="chart-box">
                            <canvas id="graficoEvolucao"></canvas>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-slate-100 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <h2 class="font-black text-slate-800">Histórico de avaliações</h2>
                            <p class="text-sm text-slate-500">Todas as avaliações ficam registradas por data e hora.</p>
                        </div>
                        <a href="responder_sono.php" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-cyan-600 text-white font-bold hover:bg-cyan-700 transition">
                            <i class="fa-solid fa-plus"></i> Nova avaliação
                        </a>
                    </div>

                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-left text-sm whitespace-nowrap min-w-[980px]">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-black tracking-widest">
                                <tr>
                                    <th class="p-4 pl-6">Data e hora</th>
                                    <th class="p-4 text-center">Total</th>
                                    <th class="p-4 text-center">DIMS</th>
                                    <th class="p-4 text-center">DRS</th>
                                    <th class="p-4 text-center">DD</th>
                                    <th class="p-4 text-center">DTSV</th>
                                    <th class="p-4 text-center">SED</th>
                                    <th class="p-4 text-center">HS</th>
                                    <th class="p-4">Status</th>
                                    <th class="p-4 text-center pr-6">Exportar</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($historico as $row): ?>
                                    <?php $status = statusAvaliacao($row); ?>
                                    <tr class="hover:bg-slate-50 transition">
                                        <td class="p-4 pl-6 font-bold text-slate-700">
                                            <i class="fa-regular fa-calendar-check text-cyan-500 mr-2"></i>
                                            <?php echo date('d/m/Y H:i', strtotime((string)$row['data_envio'])); ?>
                                        </td>
                                        <td class="p-4 text-center font-black text-slate-800"><?php echo (int)$row['escore_total']; ?></td>
                                        <td class="p-4 text-center"><?php echo (int)$row['escore_dims']; ?></td>
                                        <td class="p-4 text-center"><?php echo (int)$row['escore_drs']; ?></td>
                                        <td class="p-4 text-center"><?php echo (int)$row['escore_dd']; ?></td>
                                        <td class="p-4 text-center"><?php echo (int)$row['escore_dtsv']; ?></td>
                                        <td class="p-4 text-center"><?php echo (int)$row['escore_sed']; ?></td>
                                        <td class="p-4 text-center"><?php echo (int)$row['escore_hs']; ?></td>
                                        <td class="p-4">
                                            <span class="border px-2.5 py-1 rounded-lg text-[10px] font-black uppercase inline-flex items-center gap-1 <?php echo e($status['classe']); ?>">
                                                <i class="fa-solid <?php echo e($status['icone']); ?>"></i>
                                                <?php echo e($status['risco']); ?>
                                            </span>
                                        </td>
                                        <td class="p-4 text-center pr-6">
                                            <div class="flex items-center justify-center gap-2">
                                                <a href="exportar_historico.php?id=<?php echo (int)$row['id']; ?>&formato=pdf" target="_blank" title="Baixar PDF" class="w-9 h-9 bg-white text-rose-500 hover:bg-rose-50 rounded-lg border border-rose-100 transition flex items-center justify-center">
                                                    <i class="fa-solid fa-file-pdf"></i>
                                                </a>
                                                <a href="exportar_historico.php?id=<?php echo (int)$row['id']; ?>&formato=csv" title="Baixar CSV" class="w-9 h-9 bg-white text-emerald-600 hover:bg-emerald-50 rounded-lg border border-emerald-100 transition flex items-center justify-center">
                                                    <i class="fa-solid fa-file-csv"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php endif; ?>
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

        <?php if ($ultima): ?>
            const labelsCategorias = <?php echo json_encode($labels_categorias, JSON_UNESCAPED_UNICODE); ?>;
            const nomesCategorias = <?php echo json_encode($nomes_categorias, JSON_UNESCAPED_UNICODE); ?>;
            const dadosCategorias = <?php echo json_encode($dados_ultima); ?>;
            const limitesCategorias = <?php echo json_encode($limites_grafico); ?>;

            const labelsLinha = <?php echo json_encode($labels_linha, JSON_UNESCAPED_UNICODE); ?>;
            const dadosLinhaTotal = <?php echo json_encode($dados_linha_total); ?>;

            const tooltipCategorias = {
                callbacks: {
                    title: function(items) {
                        const label = items[0].label;
                        return label + ' - ' + nomesCategorias[label];
                    }
                }
            };

            new Chart(document.getElementById('graficoCategorias'), {
                data: {
                    labels: labelsCategorias,
                    datasets: [{
                            type: 'bar',
                            label: 'Escore obtido',
                            data: dadosCategorias,
                            borderWidth: 1,
                            borderRadius: 10
                        },
                        {
                            type: 'line',
                            label: 'Limite aceitável',
                            data: limitesCategorias,
                            borderWidth: 3,
                            tension: 0.35,
                            pointRadius: 4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: tooltipCategorias
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            });

            new Chart(document.getElementById('graficoEvolucao'), {
                type: 'line',
                data: {
                    labels: labelsLinha,
                    datasets: [{
                        label: 'Escore global',
                        data: dadosLinhaTotal,
                        borderWidth: 3,
                        tension: 0.35,
                        pointRadius: 4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            });
        <?php endif; ?>
    </script>
</body>

</html>