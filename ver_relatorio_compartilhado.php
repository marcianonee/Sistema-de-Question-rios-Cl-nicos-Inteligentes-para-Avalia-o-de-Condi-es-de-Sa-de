<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');

$id_logado = $_SESSION['id'] ?? null;
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? 'Paciente';

// Segurança 1: Apenas perfis autorizados podem ler relatórios
$is_admin = ($tipo_logado === 'Root' || $tipo_logado === 'Administrador_Global');
$is_super = ($tipo_logado === 'Super_Usuario');
$is_coord = (strpos($tipo_logado, 'Coordenador') !== false);
$is_monitor = ($tipo_logado === 'Monitor' || $tipo_logado === 'Profissional');

if (!$is_admin && !$is_super && !$is_coord && !$is_monitor) {
    header("Location: painel.php");
    exit();
}

$cor_tema = 'bg-blue-600';
if ($is_admin) $cor_tema = 'bg-purple-600';
elseif ($is_super) $cor_tema = 'bg-rose-600';
elseif ($is_coord) $cor_tema = 'bg-amber-600';

$id_relatorio = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_relatorio === 0) {
    header("Location: relatorios_recebidos.php");
    exit();
}

// BUSCA DOS DADOS DO RELATÓRIO COM PROTEÇÃO DE PRIVACIDADE
// Segurança 2: O utilizador só pode ver se o 'destinatario_id' for o dele
$sql = "SELECT r.*, 
               u.nome as remetente_nome, u.tipo as remetente_tipo, u.email as remetente_email,
               p.nome as paciente_nome, p.cpf as paciente_cpf 
        FROM relatorios_compartilhados r 
        JOIN usuarios u ON r.remetente_id = u.id 
        LEFT JOIN usuarios p ON r.paciente_id = p.id 
        WHERE r.id = '$id_relatorio' AND r.destinatario_id = '$id_logado'";

$query = $conn->query($sql);

if ($query && $query->num_rows > 0) {
    $dados = $query->fetch_assoc();

    // Marca como lido se ainda não estiver
    if (isset($dados['lido']) && $dados['lido'] == 0) {
        $conn->query("UPDATE relatorios_compartilhados SET lido = 1 WHERE id = '$id_relatorio'");
    }
} else {
    // Se não encontrou ou se tentou aceder a um relatório que não lhe pertence
    die("
    <div style='font-family: sans-serif; text-align: center; margin-top: 50px; color: #334155;'>
        <h2 style='color: #e11d48;'>Acesso Negado ou Documento Inexistente</h2>
        <p>Você não tem permissão para visualizar este documento ou ele já foi removido.</p>
        <p><a href='relatorios_recebidos.php' style='color: #2563eb; font-weight: bold;'>Voltar para a Caixa de Entrada</a></p>
    </div>");
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visualizar Documento</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }
    </style>
</head>

<body class="flex min-h-screen text-slate-800 bg-slate-50">

    <main class="w-full max-w-4xl mx-auto p-4 md:p-8">

        <div class="flex items-center justify-between mb-8">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full <?php echo $cor_tema; ?> text-white flex items-center justify-center text-xl shadow-md">
                    <i class="fa-solid fa-file-invoice"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-black text-slate-800 leading-tight">Documento Compartilhado</h1>
                    <p class="text-slate-500 font-medium text-sm mt-0.5">Detalhes e anotações do prontuário.</p>
                </div>
            </div>
            <a href="relatorios_recebidos.php" class="px-5 py-2.5 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-lg font-bold shadow-sm transition flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Voltar à Caixa
            </a>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

            <div class="bg-slate-800 p-6 text-white flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-1">Enviado Por</p>
                    <h3 class="text-xl font-bold"><?php echo htmlspecialchars($dados['remetente_nome']); ?></h3>
                    <p class="text-slate-300 text-sm"><i class="fa-solid fa-user-tag text-slate-400 mr-1.5"></i> <?php echo htmlspecialchars(str_replace('_', ' ', $dados['remetente_tipo'])); ?></p>
                </div>
                <div class="text-left md:text-right">
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-1">Data do Compartilhamento</p>
                    <div class="inline-flex items-center gap-2 bg-slate-700/50 px-3 py-1.5 rounded-lg border border-slate-600">
                        <i class="fa-solid fa-calendar-day text-slate-300"></i>
                        <span class="font-bold text-sm"><?php echo date('d/m/Y \à\s H:i', strtotime($dados['data_envio'])); ?></span>
                    </div>
                </div>
            </div>

            <div class="p-8">

                <div class="flex items-center gap-4 bg-indigo-50 border border-indigo-100 rounded-xl p-4 mb-8">
                    <div class="w-12 h-12 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center text-xl shrink-0"><i class="fa-solid fa-bed-pulse"></i></div>
                    <div class="flex-1">
                        <p class="text-xs font-bold text-indigo-400 uppercase tracking-wider mb-0.5">Paciente Relacionado</p>
                        <h4 class="font-bold text-indigo-900 text-lg"><?php echo !empty($dados['paciente_nome']) ? htmlspecialchars($dados['paciente_nome']) : 'Geral / Não Especificado'; ?></h4>
                        <?php if (!empty($dados['paciente_cpf'])): ?><p class="text-sm text-indigo-600 font-medium">CPF: <?php echo htmlspecialchars($dados['paciente_cpf']); ?></p><?php endif; ?>
                    </div>
                    <div>
                        <span class="bg-indigo-600 text-white px-3 py-1.5 rounded-lg text-xs font-bold shadow-sm uppercase tracking-wide"><?php echo htmlspecialchars($dados['tipo_relatorio'] ?? 'Relatório Clínico'); ?></span>
                    </div>
                </div>

                <div>
                    <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-4 border-b border-slate-100 pb-2"><i class="fa-solid fa-align-left mr-1.5"></i> Observações</h3>

                    <div class="text-slate-700 leading-relaxed text-sm bg-slate-50 border border-slate-100 rounded-xl p-6 min-h-[150px] whitespace-pre-wrap font-medium">
                        <?php
                        // Verifica qual é o nome exato da coluna que guarda a mensagem/texto no seu banco de dados
                        if (!empty($dados['conteudo'])) {
                            echo htmlspecialchars($dados['conteudo']);
                        } elseif (!empty($dados['mensagem'])) {
                            echo htmlspecialchars($dados['mensagem']);
                        } elseif (!empty($dados['observacoes'])) {
                            echo htmlspecialchars($dados['observacoes']);
                        } else {
                            echo "<em class='text-slate-400'>Nenhuma anotação adicional foi inserida pelo remetente neste documento.</em>";
                        }
                        ?>
                    </div>
                </div>

                <div class="mt-8 flex justify-end gap-3 pt-6 border-t border-slate-100">
                    <button onclick="window.print()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 rounded-lg font-bold transition shadow-sm flex items-center gap-2">
                        <i class="fa-solid fa-print"></i> Imprimir Documento
                    </button>
                </div>

            </div>
        </div>

    </main>
</body>

</html>