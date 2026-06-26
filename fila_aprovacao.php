<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');
$id_logado = $_SESSION['id'] ?? null;
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? '';

// TRAVA DE SEGURANÇA RÍGIDA
// Apenas Super Usuários e Coordenadores podem acessar a fila de aprovação
if ($tipo_logado === 'Paciente' || $tipo_logado === 'Profissional' || $tipo_logado === 'Monitor' || empty($tipo_logado)) {
    header("Location: painel.php");
    exit();
}

$is_super = ($tipo_logado === 'Super_Usuario' || $tipo_logado === 'Super');
$funcao_exibicao = $is_super ? "Super Usuário" : "Coordenador";

$mensagem_acao = "";


// PROCESSAMENTO DE APROVAÇÃO OU REJEIÇÃO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && isset($_POST['id_alvo'])) {
    $acao = $_POST['acao'];
    $id_alvo = (int)$_POST['id_alvo'];

    // Validação de segurança dupla: verifica se o alvo realmente pertence ao usuário logado e está pendente
    $sql_valida = "SELECT id FROM usuarios WHERE id = '$id_alvo' AND superior_id = '$id_logado' AND status = 'PENDENTE'";
    $res_valida = $conn->query($sql_valida);

    if ($res_valida && $res_valida->num_rows > 0) {
        if ($acao === 'aprovar') {
            $sql_update = "UPDATE usuarios SET status = 'ATIVO' WHERE id = '$id_alvo'";
            if ($conn->query($sql_update)) {
                $mensagem_acao = "<div class='bg-emerald-50 text-emerald-700 p-4 rounded-xl mb-6 font-bold border border-emerald-200 shadow-sm'><i class='fa-solid fa-circle-check text-lg mr-2'></i> Conta ativada com sucesso! O colaborador já pode acessar o sistema.</div>";
            }
        } elseif ($acao === 'rejeitar') {
            // Em sistemas clínicos, é melhor mudar para REJEITADO do que deletar, para manter histórico (Auditoria)
            $sql_update = "UPDATE usuarios SET status = 'REJEITADO' WHERE id = '$id_alvo'";
            if ($conn->query($sql_update)) {
                $mensagem_acao = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl mb-6 font-bold border border-rose-200 shadow-sm'><i class='fa-solid fa-user-slash text-lg mr-2'></i> Solicitação rejeitada e bloqueada com sucesso.</div>";
            }
        }
    } else {
        $mensagem_acao = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl mb-6 font-bold border border-rose-200 shadow-sm'><i class='fa-solid fa-triangle-exclamation text-lg mr-2'></i> Operação inválida ou sem permissão.</div>";
    }
}


// BUSCA DOS CADASTROS PENDENTES
$sql_pendentes = "SELECT id, nome, email, cpf, tipo, estado, cidade, formacao 
                  FROM usuarios 
                  WHERE superior_id = '$id_logado' AND status = 'PENDENTE' 
                  ORDER BY id ASC";
$result = $conn->query($sql_pendentes);

// Contagem de pendentes para o Badge (Notificação visual)
$total_pendentes = ($result) ? $result->num_rows : 0;

// Foto de perfil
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
    <title>Fila de Aprovação</title>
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
                    <i class="fa-solid fa-heart-pulse text-2xl text-amber-500"></i>
                    <span class="font-bold text-lg tracking-wide">Saúde</span>
                </div>
                <button id="btnCloseMobile" class="md:hidden text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <div class="text-center mt-6 mb-4 px-4">
                <div class="w-16 h-16 mx-auto mb-2 rounded-full overflow-hidden border-2 border-amber-500">
                    <img src="<?php echo $foto_atual; ?>?v=<?php echo time(); ?>" class="w-full h-full object-cover">
                </div>
                <h4 class="font-semibold text-sm text-white"><?php echo htmlspecialchars(ucwords(strtolower($nome_logado))); ?></h4>
                <span class="text-[10px] bg-amber-900/50 text-amber-300 px-3 py-1 rounded-full font-bold uppercase tracking-wider inline-block mt-1"><?php echo $funcao_exibicao; ?></span>
            </div>
            <nav class="p-4 flex flex-col gap-2 mt-2">
                <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-house w-5 text-center"></i> <span>Painel Principal</span></a>
                <a href="fila_aprovacao.php" class="flex items-center justify-between px-4 py-3 rounded-xl bg-amber-600 text-white font-bold shadow-lg shadow-amber-900/50 transition-all">
                    <div class="flex items-center gap-3"><i class="fa-solid fa-user-clock w-5 text-center"></i> <span>Aprovações</span></div>
                    <?php if ($total_pendentes > 0): ?><span class="bg-white text-amber-600 text-[10px] font-black px-2 py-0.5 rounded-full"><?php echo $total_pendentes; ?></span><?php endif; ?>
                </a>
                <a href="gerenciar_pacientes.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-user-injured w-5 text-center"></i> <span>Gerenciar Pacientes</span></a>
                <a href="gerenciar_colaboradores.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-user-md w-5 text-center"></i> <span>Gerenciar Monitores</span></a>
                <a href="relatorios.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-magnifying-glass-chart w-5 text-center"></i> <span>Auditoria</span></a>
            </nav>
        </div>
        <div class="p-4 border-t border-slate-800">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:bg-red-500/20 hover:text-red-400 transition-all"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> <span>Sair</span></a>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-h-screen md:ml-[260px]">
        <header class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-30 shadow-sm">
            <div class="flex items-center gap-4">
                <button id="btnMenuMobile" class="md:hidden text-slate-500 hover:text-amber-600 p-2"><i class="fa-solid fa-bars text-2xl"></i></button>
                <h1 class="text-xl font-black text-slate-800 tracking-tight">Governança de Acessos</h1>
            </div>
        </header>

        <main class="p-4 sm:p-6 lg:p-8 flex-1 flex flex-col justify-between">
            <div>
                <div class="mb-6 flex justify-between items-end">
                    <div>
                        <h2 class="text-2xl font-black text-slate-900 tracking-tight">Fila de Aprovação (Triagem)</h2>
                        <p class="text-sm text-slate-500 mt-0.5">Analise e libere o acesso dos novos colaboradores vinculados à sua estrutura.</p>
                    </div>
                </div>

                <?php echo $mensagem_acao; ?>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm whitespace-nowrap">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase text-[10px] tracking-wider">
                                <tr>
                                    <th class="p-4">ID / Região</th>
                                    <th class="p-4">Nome e E-mail</th>
                                    <th class="p-4">Perfil Solicitado</th>
                                    <th class="p-4">Especialidade</th>
                                    <th class="p-4 text-center">Ação Administrativa</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium">
                                <?php if ($result && $result->num_rows > 0): ?>
                                    <?php while ($row = $result->fetch_assoc()): ?>
                                        <tr class="hover:bg-slate-50/80 transition-all">

                                            <td class="p-4">
                                                <span class="font-black text-slate-400 block mb-0.5">#<?php echo $row['id']; ?></span>
                                                <span class="text-xs bg-slate-100 text-slate-600 px-2 py-0.5 rounded font-bold border border-slate-200"><?php echo htmlspecialchars($row['estado']); ?> <?php echo !empty($row['cidade']) ? '- ' . htmlspecialchars($row['cidade']) : ''; ?></span>
                                            </td>

                                            <td class="p-4">
                                                <strong class="text-slate-900 block"><?php echo htmlspecialchars($row['nome']); ?></strong>
                                                <span class="text-xs text-slate-500"><?php echo htmlspecialchars($row['email']); ?></span>
                                            </td>

                                            <td class="p-4">
                                                <span class="bg-amber-100 text-amber-800 px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wide">
                                                    <?php echo htmlspecialchars($row['tipo']); ?>
                                                </span>
                                            </td>

                                            <td class="p-4 text-slate-600 text-xs">
                                                <?php echo !empty($row['formacao']) ? htmlspecialchars($row['formacao']) : '<span class="text-slate-400 italic">Não informada</span>'; ?>
                                            </td>

                                            <td class="p-4 text-center">
                                                <div class="flex justify-center gap-2">
                                                    <form method="POST" action="">
                                                        <input type="hidden" name="acao" value="aprovar">
                                                        <input type="hidden" name="id_alvo" value="<?php echo $row['id']; ?>">
                                                        <button type="submit" onclick="return confirm('Confirmar a ATIVAÇÃO e dar acesso a este colaborador?');" class="px-3 py-2 bg-emerald-100 hover:bg-emerald-600 text-emerald-700 hover:text-white rounded-lg transition-all text-xs font-bold flex items-center gap-1">
                                                            <i class="fa-solid fa-check"></i> Aprovar
                                                        </button>
                                                    </form>

                                                    <form method="POST" action="">
                                                        <input type="hidden" name="acao" value="rejeitar">
                                                        <input type="hidden" name="id_alvo" value="<?php echo $row['id']; ?>">
                                                        <button type="submit" onclick="return confirm('Tem certeza que deseja REJEITAR esta solicitação?');" class="px-3 py-2 bg-rose-100 hover:bg-rose-600 text-rose-700 hover:text-white rounded-lg transition-all text-xs font-bold flex items-center gap-1">
                                                            <i class="fa-solid fa-xmark"></i> Rejeitar
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="p-16 text-center">
                                            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-slate-100 text-slate-300 text-3xl mb-4">
                                                <i class="fa-solid fa-check-double"></i>
                                            </div>
                                            <h3 class="text-lg font-bold text-slate-800">Fila Limpa!</h3>
                                            <p class="text-slate-500 mt-1">Não há nenhuma solicitação de cadastro pendente na sua estrutura regional no momento.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <p>&copy; 2026 <strong>Saúde+. Todos os direitos reservados.</strong></p>
            <div class="mt-2">
                <strong>Desenvolvido por:</strong>
                <a href="https://github.com/cyntialara-star" target="_blank" class="text-amber-600 hover:underline font-bold">Lara Cyntia Nanque</a>,
                <a href="https://github.com/marcianonee" target="_blank" class="text-amber-600 hover:underline font-bold">Marciano Bifa Có</a> e
                <a href="https://www.linkedin.com/in/tuian-lemos-indami-3215b8298" target="_blank" class="text-amber-600 hover:underline font-bold">Tuian Lemos Indami</a>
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