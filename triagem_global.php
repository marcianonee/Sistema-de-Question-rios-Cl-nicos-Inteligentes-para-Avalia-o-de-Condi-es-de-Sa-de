<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');
$id_logado = $_SESSION['id'] ?? null;
$nome_logado = $_SESSION['nome'] ?? 'Administrador Root';
$tipo_logado = $_SESSION['tipo'] ?? '';

// TRAVA DE SEGURANÇA MÁXIMA (ROOT)
// Apenas o utilizador ID 1 ou quem tiver o perfil explícito de Root pode aceder
$is_root = ($id_logado == 1 || strtolower($tipo_logado) === 'root' || strtolower($tipo_logado) === 'administrador_global');

if (!$is_root) {
    header("Location: painel.php");
    exit();
}

$mensagem_acao = "";


// PROCESSAMENTO: VINCULAR ÓRFÃO A UM GESTOR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_vincular'])) {
    $id_orfao = (int)$_POST['id_orfao'];
    $novo_superior_id = (int)$_POST['novo_superior_id'];

    if ($novo_superior_id > 0 && $id_orfao > 0) {
        // Ao vincular, o sistema assegura que o utilizador passa a ATIVO
        $sql_update = "UPDATE usuarios SET superior_id = '$novo_superior_id', status = 'ATIVO' WHERE id = '$id_orfao'";
        if ($conn->query($sql_update)) {
            $mensagem_acao = "<div class='bg-emerald-50 text-emerald-800 p-4 rounded-xl mb-6 font-bold border border-emerald-200 shadow-sm flex items-center gap-3'><i class='fa-solid fa-link text-xl'></i> Utilizador vinculado à hierarquia e ativado com sucesso!</div>";
        } else {
            $mensagem_acao = "<div class='bg-rose-50 text-rose-800 p-4 rounded-xl mb-6 font-bold border border-rose-200 shadow-sm flex items-center gap-3'><i class='fa-solid fa-triangle-exclamation text-xl'></i> Erro ao vincular: " . $conn->error . "</div>";
        }
    } else {
        $mensagem_acao = "<div class='bg-amber-50 text-amber-800 p-4 rounded-xl mb-6 font-bold border border-amber-200 shadow-sm flex items-center gap-3'><i class='fa-solid fa-circle-exclamation text-xl'></i> Selecione um gestor válido para realizar a vinculação.</div>";
    }
}

// BUSCAR LISTA DE GESTORES ATIVOS PARA O SELECT
$sql_gestores = "SELECT id, nome, tipo, estado FROM usuarios WHERE tipo IN ('Super_Usuario', 'Super', 'Coordenador', 'Monitor') AND status = 'ATIVO' ORDER BY estado ASC, nome ASC";
$res_gestores = $conn->query($sql_gestores);
$lista_gestores = [];
if ($res_gestores) {
    while ($g = $res_gestores->fetch_assoc()) {
        $lista_gestores[] = $g;
    }
}


// BUSCAR UTILIZADORES ÓRFÃOS (SUPERIOR_ID NULL)
$sql_orfaos = "SELECT id, nome, email, tipo, estado, cidade, status, data_nascimento 
               FROM usuarios 
               WHERE (superior_id IS NULL OR superior_id = 0) AND id != '$id_logado'
               ORDER BY id DESC";
$result_orfaos = $conn->query($sql_orfaos);
$total_orfaos = ($result_orfaos) ? $result_orfaos->num_rows : 0;

$foto_atual = 'img/default-avatar.png';
$res_pic = $conn->query("SELECT foto FROM usuarios WHERE id = '$id_logado'");
if ($res_pic && $res_pic->num_rows > 0) {
    $dados_p = $res_pic->fetch_assoc();
    if (!empty($dados_p['foto']) && file_exists($dados_p['foto'])) { $foto_atual = $dados_p['foto']; }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Triagem Global</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .sidebar-root { background-color: #020617; } /* Preto profundo para o Root */
        .select2-container .select2-selection--single {
            height: 42px !important; border: 1px solid #cbd5e1 !important; border-radius: 0.5rem !important;
            display: flex; align-items: center; padding-left: 0.5rem; font-size: 0.875rem;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow { top: 8px !important; right: 10px !important; }
    </style>
</head>
<body class="flex min-h-screen text-slate-700 overflow-x-hidden">

    <aside id="sidebar" class="sidebar-root w-[260px] text-slate-300 flex flex-col justify-between min-h-screen shrink-0 hidden md:flex shadow-2xl z-50">
        <div>
            <div class="p-6 flex items-center gap-3 text-white border-b border-slate-800">
                <i class="fa-solid fa-shield-halved text-2xl text-purple-500"></i>
                <span class="font-bold text-lg tracking-wide">Root System</span>
            </div>
            <div class="text-center mt-6 mb-4 px-4">
                <div class="w-16 h-16 mx-auto mb-2 rounded-full overflow-hidden border-2 border-purple-500">
                    <img src="<?php echo $foto_atual; ?>?v=<?php echo time(); ?>" class="w-full h-full object-cover">
                </div>
                <h4 class="font-semibold text-sm text-white"><?php echo htmlspecialchars(ucwords(strtolower($nome_logado))); ?></h4>
                <span class="text-[10px] bg-purple-900/80 text-purple-200 px-3 py-1 rounded-full font-bold uppercase tracking-wider inline-block mt-1">Administrador Global</span>
            </div>
            <nav class="p-4 flex flex-col gap-2 mt-2">
                <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-house w-5 text-center"></i> <span>Painel Principal</span></a>
                <a href="triagem_global.php" class="flex items-center justify-between px-4 py-3 rounded-xl bg-purple-600 text-white font-bold shadow-lg shadow-purple-900/50 transition-all">
                    <div class="flex items-center gap-3"><i class="fa-solid fa-satellite-dish w-5 text-center"></i> <span>Triagem Global</span></div>
                    <?php if($total_orfaos > 0): ?><span class="bg-white text-purple-600 text-[10px] font-black px-2 py-0.5 rounded-full"><?php echo $total_orfaos; ?></span><?php endif; ?>
                </a>
                <a href="gerenciar_pacientes.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-users w-5 text-center"></i> <span>Todos os Utilizadores</span></a>
                <a href="relatorios.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all"><i class="fa-solid fa-magnifying-glass-chart w-5 text-center"></i> <span>Auditoria Nacional</span></a>
            </nav>
        </div>
        <div class="p-4 border-t border-slate-800">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:bg-red-500/20 hover:text-red-400 transition-all"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> <span>Sair do sistema</span></a>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-h-screen">
        <header class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-30 shadow-sm">
            <h1 class="text-xl font-black text-slate-800 tracking-tight">Centro de Resolução de Órfãos</h1>
        </header>

        <main class="p-4 sm:p-6 lg:p-8 flex-1 flex flex-col">
            <div class="mb-6 flex justify-between items-end">
                <div>
                    <h2 class="text-2xl font-black text-slate-900 tracking-tight">Utilizadores sem Hierarquia</h2>
                    <p class="text-sm text-slate-500 mt-0.5">Vincule os cadastros que não encontraram um gestor automático na sua região.</p>
                </div>
            </div>

            <?php echo $mensagem_acao; ?>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm whitespace-nowrap">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase text-[10px] tracking-wider">
                            <tr>
                                <th class="p-4">Identificação e Origem</th>
                                <th class="p-4">Perfil Solicitado</th>
                                <th class="p-4">Status Atual</th>
                                <th class="p-4">Atribuir Gestor da área</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            <?php if ($result_orfaos && $result_orfaos->num_rows > 0): ?>
                                <?php while ($row = $result_orfaos->fetch_assoc()): ?>
                                    <tr class="hover:bg-slate-50/80 transition-all">
                                        
                                        <td class="p-4">
                                            <div class="flex flex-col">
                                                <strong class="text-slate-900 text-base">#<?php echo $row['id']; ?> - <?php echo htmlspecialchars($row['nome']); ?></strong>
                                                <span class="text-xs text-slate-500 mt-1"><i class="fa-solid fa-location-dot text-rose-500 mr-1"></i> <?php echo htmlspecialchars($row['estado']); ?> <?php echo !empty($row['cidade']) ? '- '.htmlspecialchars($row['cidade']) : ''; ?></span>
                                            </div>
                                        </td>
                                        
                                        <td class="p-4">
                                            <span class="bg-slate-100 text-slate-700 px-3 py-1 rounded border border-slate-200 text-[11px] font-black uppercase tracking-wide">
                                                <?php echo htmlspecialchars($row['tipo']); ?>
                                            </span>
                                        </td>

                                        <td class="p-4">
                                            <?php if($row['status'] === 'PENDENTE'): ?>
                                                <span class="text-amber-600 bg-amber-50 px-2 py-1 rounded text-xs font-bold border border-amber-200"><i class="fa-solid fa-clock mr-1"></i> Pendente</span>
                                            <?php else: ?>
                                                <span class="text-emerald-600 bg-emerald-50 px-2 py-1 rounded text-xs font-bold border border-emerald-200"><i class="fa-solid fa-check mr-1"></i> Ativo (Sem Gestor)</span>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <td class="p-4">
                                            <form method="POST" action="" class="flex gap-2 items-center w-full max-w-md">
                                                <input type="hidden" name="id_orfao" value="<?php echo $row['id']; ?>">
                                                
                                                <div class="flex-1">
                                                    <select name="novo_superior_id" class="select-gestor w-full" required>
                                                        <option value=""></option>
                                                        <?php foreach($lista_gestores as $gestor): ?>
                                                            <option value="<?php echo $gestor['id']; ?>">
                                                                [<?php echo $gestor['estado']; ?>] <?php echo htmlspecialchars($gestor['nome']); ?> (<?php echo htmlspecialchars($gestor['tipo']); ?>)
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>

                                                <button type="submit" name="btn_vincular" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg transition-all text-xs font-bold flex items-center gap-2 shadow-md">
                                                    <i class="fa-solid fa-link"></i> Vincular
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="p-16 text-center">
                                        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-slate-100 text-slate-300 text-3xl mb-4">
                                            <i class="fa-solid fa-satellite-dish"></i>
                                        </div>
                                        <h3 class="text-lg font-bold text-slate-800">Sistema Global Organizado!</h3>
                                        <p class="text-slate-500 mt-1">Todos os utilizadores do sistema estão devidamente vinculados a um gestor regional.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        $(document).ready(function() {
            // Inicializa o Select2 para a lista de gestores em cada linha da tabela
            $('.select-gestor').select2({
                placeholder: "Selecione o novo Gestor...",
                allowClear: true,
                width: '100%'
            });
        });
    </script>
</body>
</html>