<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');

$id_logado = $_SESSION['id'] ?? null;
$tipo_logado = $_SESSION['tipo'] ?? '';
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';

// Proteção rigorosa: Apenas o Paciente acede a este ecrã
if ($tipo_logado !== 'Paciente') {
    header("Location: painel.php");
    exit();
}

// Busca os dados do próprio paciente
$res_paciente = $conn->query("SELECT * FROM usuarios WHERE id = '$id_logado' AND deleted_at IS NULL");
if ($res_paciente->num_rows === 0) {
    header("Location: sair.php");
    exit();
}
$paciente = $res_paciente->fetch_assoc();

// Busca o histórico do prontuário vinculado a este paciente no banco
$sql_historico = "SELECT p.*, u.nome as profissional_nome, u.tipo as profissional_tipo 
                  FROM prontuarios p 
                  JOIN usuarios u ON p.profissional_id = u.id 
                  WHERE p.paciente_id = '$id_logado' 
                  ORDER BY p.data_registro DESC";
$query_historico = $conn->query($sql_historico);

$foto_atual = 'img/default-avatar.png';
if (!empty($paciente['foto']) && file_exists($paciente['foto'])) {
    $foto_atual = $paciente['foto'];
}
$qtd_nao_lidas = $conn->query("SELECT COUNT(id) as total FROM notificacoes WHERE destinatario_id = '$id_logado' AND lida = 0")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Prontuário</title>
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
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #334155;
            border-radius: 10px;
        }
    </style>
</head>

<body class="flex min-h-screen text-slate-800">

    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden backdrop-blur-sm transition-opacity"></div>

    <aside id="sidebar" class="w-[280px] bg-[#0f172a] text-slate-300 flex flex-col h-screen fixed left-0 top-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 shadow-2xl shrink-0">
        <div class="p-6 text-center border-b border-slate-800 relative">
            <button id="btn-close-menu" class="absolute top-4 right-4 text-slate-400 hover:text-white md:hidden"><i class="fa-solid fa-xmark text-2xl"></i></button>
            <img src="<?php echo $foto_atual; ?>" class="w-16 h-16 mx-auto rounded-full object-cover mb-2 border-2 border-slate-500 shadow-lg">
            <h4 class="text-white text-sm font-bold"><?php echo htmlspecialchars($nome_logado); ?></h4>
            <span class="text-[10px] bg-emerald-500 text-white px-2 py-0.5 rounded uppercase font-bold mt-1 inline-block">Paciente</span>
        </div>
        <nav class="flex-1 overflow-y-auto p-4 flex flex-col gap-1.5 custom-scrollbar">
            <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-house w-5 text-center"></i> <span>Dashboard</span></a>
            <a href="notificacoes.php" class="flex items-center justify-between px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition mt-2">
                <div class="flex items-center gap-3"><i class="fa-solid fa-bell w-5 text-center"></i> <span>Notificações</span></div>
                <?php if ($qtd_nao_lidas > 0): ?><span class="bg-rose-500 text-white text-[10px] px-2 rounded-full font-bold"><?php echo $qtd_nao_lidas; ?></span><?php endif; ?>
            </a>

            <a href="meu_prontuario.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-emerald-600 text-white font-bold shadow-md"><i class="fa-solid fa-notes-medical w-5 text-center"></i> <span>Meu Prontuário</span></a>

            <a href="meus_questionarios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-file-medical w-5 text-center"></i> <span>Meus Resultados</span></a>
            <a href="responder_sono.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-bed w-5 text-center"></i> <span>Questionários</span></a>
            <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-calendar-check w-5 text-center"></i> <span>Minha Agenda</span></a>
            <a href="perfil.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-user-gear w-5 text-center"></i> <span>Configurações</span></a>
        </nav>
        <div class="p-4 border-t border-slate-800"><a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:text-rose-400 hover:bg-rose-500/10 transition"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> <span>Sair com Segurança</span></a></div>
    </aside>

    <main class="flex-1 w-full min-h-screen p-4 md:p-8 md:ml-[280px]">

        <header class="flex items-center gap-4 mb-6 md:hidden">
            <button id="btn-open-menu" class="text-slate-700 bg-white p-2.5 rounded-lg shadow-sm border"><i class="fa-solid fa-bars text-xl"></i></button>
            <h1 class="text-2xl font-black text-slate-800">Meu Prontuário</h1>
        </header>

        <header class="hidden md:block mb-8">
            <h1 class="text-3xl font-black text-slate-800">Meu Prontuário</h1>
            <p class="text-slate-500 font-medium mt-1">Acompanhe as evoluções clínicas registadas pela sua equipa médica em modo leitura.</p>
        </header>

        <div class="bg-white p-4 md:p-6 rounded-2xl border border-slate-200 shadow-sm mb-6 md:mb-8 flex flex-col md:flex-row gap-4 md:gap-6 items-center md:items-center text-center md:text-left">
            <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-3xl font-black shrink-0 border-2 border-emerald-200">
                <i class="fa-solid fa-user"></i>
            </div>
            <div class="flex-1 grid grid-cols-1 md:grid-cols-2 gap-4 w-full">
                <div>
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Paciente</p>
                    <h3 class="text-lg font-black text-slate-800"><?php echo htmlspecialchars($paciente['nome']); ?></h3>
                </div>
                <div>
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Diagnóstico / Doença Base</p>
                    <p class="text-sm font-bold text-rose-600 bg-rose-50 px-3 py-1 rounded-full inline-block border border-rose-100">
                        <i class="fa-solid fa-notes-medical mr-1"></i> <?php echo htmlspecialchars($paciente['doenca'] ?: 'Não especificado'); ?>
                    </p>
                </div>
            </div>
        </div>

        <div class="bg-white p-5 md:p-8 rounded-2xl border border-slate-200 shadow-sm">
            <h2 class="font-bold text-slate-700 mb-6 md:mb-8 border-b border-slate-100 pb-3 flex items-center gap-2"><i class="fa-solid fa-clock-rotate-left text-emerald-500"></i> Linha do Tempo Clínica</h2>

            <div class="relative border-l-2 border-slate-100 ml-3 md:ml-4 pl-5 md:pl-8 space-y-6 md:space-y-8">
                <?php if ($query_historico && $query_historico->num_rows > 0): ?>
                    <?php while ($nota = $query_historico->fetch_assoc()): ?>
                        <div class="relative">
                            <div class="absolute -left-[32px] md:-left-[49px] top-0 w-6 h-6 md:w-8 md:h-8 rounded-full bg-emerald-100 text-emerald-600 border-4 border-white flex items-center justify-center shadow-sm">
                                <i class="fa-solid fa-stethoscope text-[10px] md:text-xs"></i>
                            </div>

                            <div class="bg-slate-50 p-4 md:p-5 rounded-xl border border-slate-100 shadow-sm hover:shadow-md transition">
                                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 gap-2 border-b border-slate-200/60 pb-3">
                                    <div>
                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">Registado por</p>
                                        <h4 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                                            <i class="fa-solid fa-user-doctor text-indigo-500"></i>
                                            <?php echo htmlspecialchars($nota['profissional_nome']); ?>
                                        </h4>
                                    </div>
                                    <div class="text-[11px] md:text-xs font-bold text-slate-500 bg-white px-2 py-1.5 md:px-3 rounded-lg border border-slate-200 shadow-sm flex items-center gap-2">
                                        <i class="fa-regular fa-calendar-check text-emerald-500"></i>
                                        <?php echo date('d/m/Y \à\s H:i', strtotime($nota['data_registro'])); ?>
                                    </div>
                                </div>
                                <p class="text-slate-700 text-sm leading-relaxed whitespace-pre-wrap font-medium"><?php echo htmlspecialchars($nota['anotacao']); ?></p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center py-8 md:py-10">
                        <div class="w-14 h-14 md:w-16 md:h-16 bg-slate-50 border border-slate-100 text-slate-300 rounded-full flex items-center justify-center text-xl md:text-2xl mx-auto mb-3">
                            <i class="fa-solid fa-folder-open"></i>
                        </div>
                        <h3 class="text-slate-600 font-bold text-sm md:text-base">Nenhum registo encontrado.</h3>
                        <p class="text-xs md:text-sm text-slate-400 mt-1">A sua equipa médica ainda não adicionou anotações ao seu prontuário.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <footer class="mt-8 md:mt-12 text-center text-xs md:text-sm text-slate-500 pb-6 border-t border-slate-200 pt-6">
            <p>&copy; 2026 <strong>Saúde+. Todos os direitos reservados.</strong></p>
            <div class="mt-2 flex flex-wrap justify-center gap-1">
                <strong>Desenvolvido por:</strong>
                <a href="https://github.com/cyntialara-star" target="_blank" class="text-emerald-600 hover:underline font-semibold">Lara Cyntia Nanque</a>,
                <a href="https://github.com/marcianonee" target="_blank" class="text-emerald-600 hover:underline font-semibold">Marciano Bifa Có</a> e
                <a href="https://www.linkedin.com/in/tuian-lemos-indami-3215b8299/" target="_blank" class="text-emerald-600 hover:underline font-semibold">Tuian Indami</a>
            </div>
        </footer>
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