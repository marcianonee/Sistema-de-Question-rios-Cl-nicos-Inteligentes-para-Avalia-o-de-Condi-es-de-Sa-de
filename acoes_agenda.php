<?php
include('conexao.php');
include('proteger.php');

// Apenas Super Usuários, Coordenadores e Monitores podem alterar a agenda
if ($_SESSION['tipo'] === 'Paciente') {
    header("Location: painel.php");
    exit();
}

$id_logado = $_SESSION['id'];
$mensagem = "";
$erro = "";

// Verifica se os parâmetros obrigatórios foram passados
if (!isset($_GET['id']) || !isset($_GET['acao'])) {
    header("Location: agenda.php");
    exit();
}

$id_compromisso = $conn->real_escape_string($_GET['id']);
$acao = $_GET['acao'];

// LÓGICA DE EXCLUSÃO 
if ($acao === 'excluir') {
    $sql_delete = "DELETE FROM agenda WHERE id = '$id_compromisso'";
    if ($conn->query($sql_delete)) {
        echo "<script>alert('Compromisso excluído com sucesso!'); window.location.href='agenda.php';</script>";
    } else {
        echo "<script>alert('Erro ao excluir compromisso!'); window.location.href='agenda.php';</script>";
    }
    exit();
}

// LÓGICA DE EDIÇÃO 
if ($acao === 'editar') {
    // Busca os dados atuais do compromisso
    $sql_busca = "SELECT a.*, u.nome as paciente_nome FROM agenda a 
                  LEFT JOIN usuarios u ON a.paciente_id = u.id 
                  WHERE a.id = '$id_compromisso'";
    $query_busca = $conn->query($sql_busca);

    if ($query_busca->num_rows == 0) {
        header("Location: agenda.php");
        exit();
    }

    $dados_agenda = $query_busca->fetch_assoc();

    // Processa o formulário enviado para atualizar os dados
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data_compromisso = $conn->real_escape_string($_POST['data_compromisso']);
        $horario_compromisso = $conn->real_escape_string($_POST['horario_compromisso']);
        $descricao = $conn->real_escape_string($_POST['descricao']);
        
        $ano_digitado = date('Y', strtotime($data_compromisso));

        if (empty($data_compromisso) || empty($horario_compromisso) || empty($descricao)) {
            $erro = "Por favor, preencha todos os campos.";
        } elseif ($ano_digitado > 2100 || $ano_digitado < 1900) {
            $erro = "A data informada é inválida.";
        } else {
            $sql_update = "UPDATE agenda SET 
                            data_compromisso = '$data_compromisso', 
                            horario_compromisso = '$horario_compromisso', 
                            descricao = '$descricao' 
                           WHERE id = '$id_compromisso'";
            
            if ($conn->query($sql_update)) {
                $mensagem = "Compromisso atualizado com sucesso!";
                // Atualiza os dados locais para exibição imediata na tela
                $dados_agenda['data_compromisso'] = $data_compromisso;
                $dados_agenda['horario_compromisso'] = $horario_compromisso;
                $dados_agenda['descricao'] = $descricao;
            } else {
                $erro = "Erro ao atualizar: " . $conn->error;
            }
        }
    }
} else {
    // Se a ação não for nem editar nem excluir, volta para a agenda
    header("Location: agenda.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Compromisso</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 text-slate-700 min-h-screen flex flex-col justify-between">

    <header class="bg-white border-b border-slate-200 px-6 md:px-12 py-5 flex justify-between items-center shrink-0">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-slate-900">Editar Agendamento</h1>
            <p class="text-sm text-slate-500 mt-1">Altere os dados do compromisso agendado.</p>
        </div>
        <a href="agenda.php" class="px-4 py-2 border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 rounded-xl text-sm font-semibold flex items-center gap-2">
            <i class="fa-solid fa-calendar-days"></i> Voltar à Agenda
        </a>
    </header>

    <main class="p-6 md:p-12 max-w-3xl mx-auto w-full flex-1">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 md:p-10">

            <?php if (!empty($mensagem)): ?>
                <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 text-green-700 rounded-r-xl flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-xl"></i>
                    <span class="text-sm font-medium"><?php echo $mensagem; ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($erro)): ?>
                <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 text-red-700 rounded-r-xl flex items-center gap-3">
                    <i class="fa-solid fa-triangle-exclamation text-xl"></i>
                    <span class="text-sm font-medium"><?php echo $erro; ?></span>
                </div>
            <?php endif; ?>

            <form action="acoes_agenda.php?acao=editar&id=<?php echo $id_compromisso; ?>" method="POST" class="space-y-6">
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        <i class="fa-solid fa-user text-slate-400 mr-1"></i> Paciente
                    </label>
                    <input type="text" value="<?php echo htmlspecialchars($dados_agenda['paciente_nome'] ?? 'Não informado'); ?>" disabled class="w-full px-4 py-3 border border-slate-200 bg-slate-100 text-slate-500 rounded-xl font-medium text-sm select-none cursor-not-allowed">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="data_compromisso" class="block text-sm font-semibold text-slate-700 mb-2">
                            <i class="fa-regular fa-calendar text-slate-400 mr-1"></i> Data *
                        </label>
                        <input type="date" id="data_compromisso" name="data_compromisso" value="<?php echo $dados_agenda['data_compromisso']; ?>" required class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-sm">
                    </div>

                    <div>
                        <label for="horario_compromisso" class="block text-sm font-semibold text-slate-700 mb-2">
                            <i class="fa-regular fa-clock text-slate-400 mr-1"></i> Horário *
                        </label>
                        <input type="time" id="horario_compromisso" name="horario_compromisso" value="<?php echo date('H:i', strtotime($dados_agenda['horario_compromisso'])); ?>" required class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-sm">
                    </div>
                </div>

                <div>
                    <label for="descricao" class="block text-sm font-semibold text-slate-700 mb-2">
                        <i class="fa-solid fa-pen-to-square text-slate-400 mr-1"></i> Descrição *
                    </label>
                    <textarea id="descricao" name="descricao" rows="4" required class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-sm resize-none"><?php echo htmlspecialchars($dados_agenda['descricao']); ?></textarea>
                </div>

                <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row justify-end gap-4">
                    <a href="agenda.php" class="px-6 py-3 border border-slate-200 text-slate-600 rounded-xl text-center text-sm font-bold hover:bg-slate-50 transition-all">
                        Cancelar
                    </a>
                    <button type="submit" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-center text-sm font-bold shadow-sm hover:shadow transition-all flex items-center justify-center gap-2">
                        <i class="fa-regular fa-floppy-disk"></i> Salvar Alterações
                    </button>
                </div>
            </form>

        </div>
    </main>

</body>
</html>