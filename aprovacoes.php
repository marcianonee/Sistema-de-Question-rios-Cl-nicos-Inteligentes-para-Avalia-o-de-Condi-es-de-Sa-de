<?php
include('conexao.php');
include('proteger.php');

$id_logado = $_SESSION['id'] ?? null;
$tipo_logado = $_SESSION['tipo'] ?? '';
$ip_usuario = $_SERVER['REMOTE_ADDR'];


// PROCESSAMENTO DAS AÇÕES (APROVAR OU REJEITAR)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_aprovacao'])) {
    $alvo_id = $conn->real_escape_string($_POST['usuario_id']);
    $acao = $_POST['acao_aprovacao'];
    
    // Busca dados do usuário para a notificação e auditoria
    $res_alvo = $conn->query("SELECT nome, tipo FROM usuarios WHERE id = '$alvo_id'");
    $dados_alvo = $res_alvo->fetch_assoc();
    $nome_alvo = $dados_alvo['nome'];
    $tipo_alvo = $dados_alvo['tipo'];

    if ($acao === 'aprovar') {
        // Atualiza para ATIVO
        $conn->query("UPDATE usuarios SET status = 'ATIVO' WHERE id = '$alvo_id'");
        
        // Auditoria
        $detalhes = "Aprovou a entrada do utilizador $nome_alvo ($tipo_alvo)";
        $conn->query("INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES ('$id_logado', 'Aprovação de Conta', '$detalhes', '$ip_usuario')");
        
        // Notificação para o aprovado
        $conn->query("INSERT INTO notificacoes (destinatario_id, remetente_id, titulo, mensagem) VALUES ('$alvo_id', '$id_logado', 'Conta Aprovada!', 'O seu acesso ao Saúde+ foi oficialmente aprovado pela administração.')");
        
        $msg_feedback = "<div class='bg-emerald-50 text-emerald-700 p-4 rounded-xl font-bold mb-6 border border-emerald-200'><i class='fa-solid fa-check-circle mr-2'></i> Conta de $nome_alvo aprovada com sucesso!</div>";

    } elseif ($acao === 'rejeitar') {
        // Exclusão lógica ou bloqueio
        $conn->query("UPDATE usuarios SET status = 'REJEITADO', deleted_at = NOW() WHERE id = '$alvo_id'");
        
        //  Auditoria
        $detalhes = "Rejeitou a entrada do utilizador $nome_alvo ($tipo_alvo)";
        $conn->query("INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES ('$id_logado', 'Rejeição de Conta', '$detalhes', '$ip_usuario')");
        
        $msg_feedback = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6 border border-rose-200'><i class='fa-solid fa-xmark-circle mr-2'></i> Conta de $nome_alvo rejeitada.</div>";
    }
}

// LÓGICA DE VISUALIZAÇÃO HIERÁRQUICA
if ($tipo_logado === 'Root' || $tipo_logado === 'Administrador_Global') {
    // Admin Global vê TODAS as contas pendentes do sistema (Ordenado apenas por ID)
    $sql_pendentes = "SELECT * FROM usuarios WHERE status = 'PENDENTE' AND deleted_at IS NULL ORDER BY id DESC";
} elseif ($tipo_logado === 'Super_Usuario') {
    // Super Usuário vê apenas pendentes do seu estado
    $estado_logado = $_SESSION['estado'] ?? '';
    $sql_pendentes = "SELECT * FROM usuarios WHERE status = 'PENDENTE' AND estado = '$estado_logado' AND deleted_at IS NULL ORDER BY id DESC";
} else {
    // Coordenadores/Monitores são redirecionados 
    header("Location: painel.php");
    exit();
}

$query_pendentes = $conn->query($sql_pendentes);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aprovações Pendentes</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="flex min-h-screen bg-slate-50 text-slate-800">

    <!-- SIDEBAR SIMPLIFICADA PARA MANTER O PADRÃO -->
    <aside class="w-[280px] bg-slate-900 text-slate-300 flex flex-col justify-between min-h-screen shadow-xl">
        <div>
            <div class="p-6 text-white border-b border-slate-800 font-black text-xl"><i class="fa-solid fa-heart-pulse text-indigo-500 mr-2"></i> Saúde+</div>
            <nav class="p-4 flex flex-col gap-2 mt-4">
                <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-chart-line w-5"></i> <span>Dashboard</span></a>
                <a href="aprovacoes.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-indigo-600 text-white font-bold"><i class="fa-solid fa-check-to-slot w-5"></i> <span>Aprovações</span></a>
            </nav>
        </div>
        <div class="p-4 border-t border-slate-800">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-slate-400 hover:text-rose-400 transition"><i class="fa-solid fa-arrow-right-from-bracket w-5"></i> <span>Sair com Segurança</span></a>
        </div>
    </aside>

    <main class="flex-1 p-8 overflow-y-auto">
        <header class="mb-8">
            <h1 class="text-3xl font-black text-slate-800 tracking-tight">Central de Aprovações</h1>
            <p class="text-slate-500 font-medium mt-1">Gira o acesso de novos utilizadores à plataforma institucional.</p>
        </header>

        <?php if(isset($msg_feedback)) echo $msg_feedback; ?>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                <h2 class="font-bold text-slate-700"><i class="fa-solid fa-user-clock mr-2 text-indigo-500"></i> Fila de Análise</h2>
                <span class="text-xs font-black bg-slate-200 text-slate-600 px-3 py-1 rounded-full"><?php echo $query_pendentes->num_rows; ?> Pendentes</span>
            </div>

            <div class="p-0">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100 text-xs uppercase tracking-wider text-slate-500">
                            <th class="p-4 font-bold">Solicitante</th>
                            <th class="p-4 font-bold">Perfil Solicitado</th>
                            <th class="p-4 font-bold">Localidade (UF)</th>
                            <th class="p-4 font-bold">Situação Estrutural</th>
                            <th class="p-4 font-bold text-center">Ações (Auditoria)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($query_pendentes && $query_pendentes->num_rows > 0): ?>
                            <?php while($row = $query_pendentes->fetch_assoc()): ?>
                                <tr class="border-b border-slate-50 hover:bg-slate-50 transition">
                                    <td class="p-4">
                                        <div class="font-bold text-slate-800"><?php echo htmlspecialchars($row['nome']); ?></div>
                                        <div class="text-xs text-slate-500"><?php echo htmlspecialchars($row['email']); ?> | CPF: <?php echo htmlspecialchars($row['cpf']); ?></div>
                                    </td>
                                    <td class="p-4">
                                        <span class="bg-blue-50 text-blue-700 px-3 py-1 rounded-full text-xs font-bold border border-blue-100"><?php echo htmlspecialchars($row['tipo']); ?></span>
                                    </td>
                                    <td class="p-4 font-medium text-slate-600"><?php echo htmlspecialchars($row['estado']); ?></td>
                                    <td class="p-4">
                                        <?php if(empty($row['superior_id'])): ?>
                                            <span class="text-xs font-bold text-rose-500"><i class="fa-solid fa-link-slash mr-1"></i> Sem Gestor Regional</span>
                                        <?php else: ?>
                                            <span class="text-xs font-bold text-emerald-600"><i class="fa-solid fa-link mr-1"></i> Vinculado (ID: <?php echo $row['superior_id']; ?>)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4">
                                        <form method="POST" action="" class="flex gap-2 justify-center">
                                            <input type="hidden" name="usuario_id" value="<?php echo $row['id']; ?>">
                                            
                                            <button type="submit" name="acao_aprovacao" value="aprovar" class="bg-emerald-500 hover:bg-emerald-600 text-white w-10 h-10 rounded-lg flex items-center justify-center shadow-md transition" title="Aprovar Acesso">
                                                <i class="fa-solid fa-check"></i>
                                            </button>
                                            
                                            <button type="submit" name="acao_aprovacao" value="rejeitar" class="bg-rose-500 hover:bg-rose-600 text-white w-10 h-10 rounded-lg flex items-center justify-center shadow-md transition" title="Rejeitar Solicitação" onclick="return confirm('Tem certeza que deseja rejeitar este utilizador? A conta será desativada.');">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="p-10 text-center text-slate-500">
                                    <i class="fa-solid fa-check-double text-4xl mb-4 text-emerald-400"></i>
                                    <h3 class="text-lg font-bold text-slate-700">Tudo limpo por aqui!</h3>
                                    <p>Não há solicitações pendentes de aprovação neste momento.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>