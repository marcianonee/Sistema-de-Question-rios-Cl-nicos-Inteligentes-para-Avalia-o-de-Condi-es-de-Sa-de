<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');

if ($_SESSION['tipo'] !== 'Paciente') {
    header("Location: painel.php");
    exit();
}

$id_usuario = $_SESSION['id'];
$nome_exibicao = ucwords(strtolower($_SESSION['nome']));

// BUSCA A FOTO
$sql_user = "SELECT foto FROM usuarios WHERE id = '$id_usuario'";
$res_user = $conn->query($sql_user);
$foto_atual = 'img/default-avatar.png';
if ($res_user && $res_user->num_rows > 0) {
    $dados_user = $res_user->fetch_assoc();
    if (!empty($dados_user['foto']) && file_exists($dados_user['foto'])) {
        $foto_atual = $dados_user['foto'];
    }
}

// BUSCA HISTÓRICO
$sql_historico = "SELECT * FROM respostas_questionarios WHERE usuario_id = '$id_usuario' ORDER BY data_envio DESC";
$query_historico = $conn->query($sql_historico) or die($conn->error);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Histórico de Questionários</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0fdfa;
        }

        #sidebar {
            background-color: #134e4a;
            width: 260px;
            min-width: 80px;
            z-index: 50;
            transition: transform 0.3s ease;
        }

        @media (max-width: 768px) {
            #sidebar {
                position: fixed;
                transform: translateX(-100%);
            }

            #sidebar.open {
                transform: translateX(0);
            }
        }

        .historico-card {
            background: white;
            border-radius: 1.5rem;
            box-shadow: 0 10px 25px -5px rgba(20, 184, 166, 0.15);
            border-top: 5px solid #0f766e;
        }

        .table-header {
            background-color: #ccfbf1;
            color: #115e59;
        }
    </style>
</head>

<body class="text-slate-700 flex flex-col md:flex-row min-h-screen overflow-x-hidden">

    <div id="overlay" class="fixed inset-0 bg-teal-900/60 z-40 hidden md:hidden"></div>

    <aside id="sidebar" class="text-teal-100 flex flex-col justify-between min-h-screen shrink-0 md:fixed md:top-0 md:bottom-0 md:left-0 z-50 shadow-xl">
        <div>
            <div class="p-6 flex items-center justify-between border-b border-teal-800/50">
                <div></div>
                <button id="btnCloseMobile" class="md:hidden text-teal-300 hover:text-white"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>

            <nav class="p-4 flex flex-col gap-2 mt-2">
                <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition-all">
                    <i class="fa-solid fa-house w-5 text-center"></i> <span>Dashboard</span>
                </a>
                <a href="responder_sono.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition-all">
                    <i class="fa-solid fa-clipboard-list w-5 text-center"></i> <span>Questionários</span>
                </a>
                <a href="meus_questionarios.php" class="bg-teal-600 text-white flex items-center gap-3 px-4 py-3 rounded-xl shadow-lg shadow-teal-900/50">
                    <i class="fa-solid fa-clock-rotate-left w-5 text-center"></i> <span class="font-bold">Meu Histórico</span>
                </a>
                <a href="perfil.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition-all">
                    <i class="fa-solid fa-user-gear w-5 text-center"></i> <span>Meu Perfil</span>
                </a>
            </nav>
        </div>
        <div class="p-4 border-t border-teal-800/50">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-teal-300 hover:bg-red-500/20 hover:text-red-300 transition-all">
                <i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> <span>Sair</span>
            </a>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-h-screen md:ml-[260px]">

        <header class="bg-white/90 backdrop-blur-md border-b border-teal-100 px-6 py-4 flex justify-between items-center sticky top-0 z-30 shadow-sm">
            <div class="flex items-center gap-4">
                <button id="btnMenuMobile" class="md:hidden text-teal-700 hover:text-teal-500 p-2"><i class="fa-solid fa-bars text-2xl"></i></button>
                <div class="hidden sm:block">
                    <h1 class="text-xl font-black text-teal-950">Meu Histórico Clínico</h1>
                </div>
            </div>
            <div class="flex items-center gap-3 bg-teal-50 border border-teal-100 rounded-2xl p-2 px-4 shadow-sm">
                <div class="hidden sm:flex flex-col text-right">
                    <span class="text-sm font-bold text-teal-900"><?php echo $nome_exibicao; ?></span>
                    <span class="text-[10px] font-black text-teal-600 uppercase tracking-widest">Paciente</span>
                </div>
                <img src="<?php echo $foto_atual; ?>?v=<?php echo time(); ?>" class="w-10 h-10 rounded-full object-cover border-2 border-teal-300 shadow-sm">
            </div>
        </header>

        <main class="p-4 sm:p-6 md:p-10 flex-1 flex flex-col justify-between">

            <?php if (isset($_GET['sucesso'])): ?>
                <div class="max-w-6xl mx-auto w-full mb-6 p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 rounded-r-xl flex items-center gap-3 shadow-sm">
                    <i class="fa-solid fa-circle-check text-xl"></i> <span>Questionário submetido e avaliado com sucesso!</span>
                </div>
            <?php endif; ?>

            <div class="max-w-6xl mx-auto w-full historico-card overflow-hidden">
                <div class="p-6 bg-white border-b border-teal-50 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div>
                        <h2 class="text-xl font-bold text-teal-900">Métricas Científicas do Sono</h2>
                        <p class="text-sm text-slate-500">Avaliação processada segundo os critérios da Escala SDSC (UNIFESP).</p>
                    </div>
                </div>

                <div class="overflow-x-auto w-full">
                    <table class="w-full text-left border-collapse min-w-[800px]">
                        <thead>
                            <tr class="table-header text-[11px] font-black uppercase tracking-widest">
                                <th class="p-5">Data e Hora</th>
                                <th class="p-5 text-center">Escore Global</th>
                                <th class="p-5">Status Clínico & Diagnóstico do Sistema</th>
                                <th class="p-5 text-center">Exportar Relatório</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-teal-50 text-sm">
                            <?php if ($query_historico->num_rows > 0): ?>
                                <?php while ($row = $query_historico->fetch_assoc()):

                                    $alertas = [];
                                    if (isset($row['escore_dims']) && $row['escore_dims'] > 21) $alertas[] = "Início/Manutenção do Sono";
                                    if (isset($row['escore_drs']) && $row['escore_drs'] > 6) $alertas[] = "Respiratório";
                                    if (isset($row['escore_dd']) && $row['escore_dd'] > 11) $alertas[] = "Despertar";
                                    if (isset($row['escore_dtsv']) && $row['escore_dtsv'] > 23) $alertas[] = "Transição Sono-Vigília";
                                    if (isset($row['escore_sed']) && $row['escore_sed'] > 19) $alertas[] = "Sonolência Diurna";
                                    if (isset($row['escore_hs']) && $row['escore_hs'] > 7) $alertas[] = "Hiperhidrose (Suor)";

                                    if (count($alertas) > 0) {
                                        $badgeMainClass = "bg-red-50 text-red-600 border-red-200";
                                        $statusMain = "Alto Risco";
                                        $iconeStatus = "fa-triangle-exclamation";
                                    } else {
                                        $badgeMainClass = "bg-emerald-50 text-emerald-600 border-emerald-200";
                                        $statusMain = "Baixo Risco (Aceitável)";
                                        $iconeStatus = "fa-circle-check";
                                    }

                                    $horario = isset($row['horario']) ? $row['horario'] : date('H:i', strtotime($row['data_envio']));
                                ?>
                                    <tr class="hover:bg-teal-50/40 transition-colors">
                                        <td class="p-5">
                                            <div class="font-bold text-slate-700"><i class="fa-regular fa-calendar-check text-teal-500 mr-2"></i><?php echo date('d/m/Y', strtotime($row['data_envio'])); ?></div>
                                            <div class="text-xs text-slate-400 mt-1"><i class="fa-regular fa-clock mr-1"></i><?php echo $horario; ?></div>
                                        </td>
                                        <td class="p-5 text-center">
                                            <span class="bg-slate-100 text-slate-700 font-black px-4 py-1.5 rounded-lg text-sm shadow-sm border border-slate-200">
                                                <?php echo $row['escore_total']; ?>
                                            </span>
                                        </td>
                                        <td class="p-5">
                                            <div class="flex flex-col gap-2 items-start">
                                                <span class="border shadow-sm font-bold px-3 py-1.5 rounded-full text-[11px] uppercase tracking-wider flex items-center gap-1.5 <?php echo $badgeMainClass; ?>">
                                                    <i class="fa-solid <?php echo $iconeStatus; ?>"></i> <?php echo $statusMain; ?>
                                                </span>

                                                <?php if (count($alertas) > 0): ?>
                                                    <div class="flex flex-wrap gap-1 mt-1">
                                                        <?php foreach ($alertas as $alerta): ?>
                                                            <span class="bg-amber-50 text-amber-700 border border-amber-200 text-[10px] px-2 py-1 rounded-md font-semibold">
                                                                <i class="fa-solid fa-circle-exclamation text-amber-500 mr-1"></i><?php echo $alerta; ?>
                                                            </span>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-xs text-emerald-600 font-medium mt-1">Nenhum limite clínico ultrapassado.</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>

                                        <td class="p-5 text-center">
                                            <div class="flex items-center justify-center gap-2">
                                                <a href="exportar_historico.php?id=<?php echo $row['id']; ?>&formato=pdf" target="_blank" title="Baixar PDF" class="p-2.5 bg-white text-red-500 hover:bg-red-50 hover:text-red-600 rounded-lg border border-red-100 transition-all shadow-sm">
                                                    <i class="fa-solid fa-file-pdf text-lg"></i>
                                                </a>
                                                <a href="exportar_historico.php?id=<?php echo $row['id']; ?>&formato=csv" title="Baixar Excel/CSV" class="p-2.5 bg-white text-emerald-600 hover:bg-emerald-50 hover:text-emerald-700 rounded-lg border border-emerald-100 transition-all shadow-sm">
                                                    <i class="fa-solid fa-file-csv text-lg"></i>
                                                </a>
                                            </div>
                                        </td>

                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="p-12 text-center text-slate-400 bg-slate-50/50">
                                        <div class="w-16 h-16 mx-auto bg-white rounded-full flex items-center justify-center text-2xl mb-4 shadow-sm border border-slate-100 text-teal-200">
                                            <i class="fa-regular fa-folder-open"></i>
                                        </div>
                                        <span class="block font-semibold text-slate-600">Nenhum questionário encontrado</span>
                                        <span class="text-xs">Você ainda não enviou nenhuma avaliação.</span>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="p-5 bg-teal-50/30 border-t border-teal-50 flex justify-end">
                    <a href="painel.php" class="px-6 py-3 border border-teal-200 bg-white text-teal-800 hover:bg-teal-50 rounded-xl text-sm font-bold transition-all flex items-center gap-2 shadow-sm">
                        <i class="fa-solid fa-arrow-left"></i> Voltar ao Painel
                    </a>
                </div>
            </div>

            <footer class="mt-12 text-center text-sm text-teal-700/60 pb-6">
                <p>&copy; <strong>2026 Saúde+. Todos os direitos reservados.</strong></p>
                <div class="mt-2 flex flex-wrap justify-center gap-1">
                    <strong>Desenvolvido por:</strong>
                    <a href="https://github.com/cyntialara-star" target="_blank" class="text-teal-600 hover:underline font-semibold">Lara Cyntia Nanque</a>,
                    <a href="https://github.com/marcianonee" target="_blank" class="text-teal-600 hover:underline font-semibold">Marciano Bifa Có</a> e
                    <a href="https://www.linkedin.com/in/tuian-lemos-indami-3215b8299/" target="_blank" class="text-teal-600 hover:underline font-semibold">Tuian Indami</a>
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
    </script>
</body>

</html>