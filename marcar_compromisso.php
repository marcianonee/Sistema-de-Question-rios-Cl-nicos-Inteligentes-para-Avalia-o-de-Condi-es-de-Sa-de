<?php
include('conexao.php');
include('proteger.php');

$id_logado = $_SESSION['id'] ?? null;
$tipo_logado = $_SESSION['tipo'] ?? '';
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';


// CORREÇÃO AUTOMÁTICA DO BANCO DE DADOS (Resolve o erro da coluna 'status')
$conn->query("CREATE TABLE IF NOT EXISTS agenda (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    profissional_id INT NOT NULL,
    data_compromisso DATE NOT NULL,
    horario_compromisso TIME NOT NULL,
    descricao TEXT NOT NULL,
    status VARCHAR(20) DEFAULT 'Agendado',
    data_criacao DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$check_status = $conn->query("SHOW COLUMNS FROM agenda LIKE 'status'");
if ($check_status && $check_status->num_rows == 0) {
    // Se a coluna não existir, cria ela automaticamente
    $conn->query("ALTER TABLE agenda ADD COLUMN status VARCHAR(20) DEFAULT 'Agendado'");
}

$is_admin = ($tipo_logado === 'Root' || $tipo_logado === 'Administrador_Global');
$is_super = ($tipo_logado === 'Super_Usuario');
$is_coord = (strpos($tipo_logado, 'Coordenador') !== false);
$is_monitor = ($tipo_logado === 'Monitor' || $tipo_logado === 'Profissional');

$mensagem = "";

// CADASTRO DE AGENDAMENTOS MÚLTIPLOS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agendar'])) {
    $data_compromisso = $conn->real_escape_string($_POST['data_compromisso']);
    $horario_compromisso = $conn->real_escape_string($_POST['horario_compromisso']);
    $descricao = $conn->real_escape_string($_POST['descricao']);
    $pacientes = $_POST['pacientes'] ?? []; // Array de IDs de pacientes

    if (empty($pacientes)) {
        $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl mb-6 font-bold border border-rose-200'><i class='fa-solid fa-triangle-exclamation mr-2'></i> Selecione pelo menos um paciente.</div>";
    } else {
        $sucesso = 0;
        foreach ($pacientes as $pac_id) {
            $pac_id = (int)$pac_id;
            $sql_insert = "INSERT INTO agenda (paciente_id, profissional_id, data_compromisso, horario_compromisso, descricao, status) 
                           VALUES ('$pac_id', '$id_logado', '$data_compromisso', '$horario_compromisso', '$descricao', 'Agendado')";
            if ($conn->query($sql_insert)) {
                $sucesso++;
            }
        }
        $mensagem = "<div class='bg-emerald-50 text-emerald-700 p-4 rounded-xl mb-6 font-bold border border-emerald-200'><i class='fa-solid fa-check-circle mr-2'></i> $sucesso agendamento(s) criado(s) com sucesso!</div>";
    }
}


// LÓGICA RIGOROSA DE ISOLAMENTO DE DADOS (LGPD/Hierarquia)
$sql_pacientes = "";
if ($is_admin) {
    $sql_pacientes = "SELECT id, nome, cpf FROM usuarios WHERE tipo = 'Paciente' ORDER BY nome ASC";
} elseif ($is_super) {
    $sql_pacientes = "SELECT id, nome, cpf FROM usuarios WHERE tipo = 'Paciente' AND (
        superior_id = '$id_logado' OR 
        superior_id IN (SELECT id FROM usuarios WHERE superior_id = '$id_logado') OR 
        superior_id IN (SELECT id FROM usuarios WHERE superior_id IN (SELECT id FROM usuarios WHERE superior_id = '$id_logado'))
    ) ORDER BY nome ASC";
} elseif ($is_coord) {
    $sql_pacientes = "SELECT id, nome, cpf FROM usuarios WHERE tipo = 'Paciente' AND (
        superior_id = '$id_logado' OR 
        superior_id IN (SELECT id FROM usuarios WHERE superior_id = '$id_logado')
    ) ORDER BY nome ASC";
} elseif ($is_monitor) {
    $coord_id_res = $conn->query("SELECT superior_id FROM usuarios WHERE id = '$id_logado'");
    $meu_coord_id = ($coord_id_res && $coord_id_res->num_rows > 0) ? $coord_id_res->fetch_assoc()['superior_id'] : 0;

    $sql_pacientes = "SELECT id, nome, cpf FROM usuarios WHERE tipo = 'Paciente' AND (
        superior_id = '$id_logado' OR 
        superior_id = '$meu_coord_id' OR
        superior_id IN (SELECT id FROM usuarios WHERE superior_id = '$meu_coord_id')
    ) ORDER BY nome ASC";
} else {
    $sql_pacientes = "SELECT id, nome, cpf FROM usuarios WHERE 1=0"; // Bloqueio
}

$query_pacientes = $conn->query($sql_pacientes);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Agendamento</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }

        /* Personalização moderna do Select2 (Tailwind style) */
        .select2-container--default .select2-selection--multiple {
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 0.25rem 0.5rem;
            min-height: 46px;
            background-color: #f8fafc;
        }

        .select2-container--default.select2-container--focus .select2-selection--multiple {
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #e0e7ff;
            border: 1px solid #c7d2fe;
            color: #3730a3;
            border-radius: 0.5rem;
            padding: 4px 8px;
            font-weight: 600;
            font-size: 13px;
            margin-top: 6px;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            color: #4f46e5;
            margin-right: 6px;
            border-right: 1px solid #c7d2fe;
            padding-right: 6px;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
            color: #312e81;
            background: transparent;
        }
    </style>
</head>

<body class="flex min-h-screen text-slate-800">

    <aside class="w-[280px] bg-[#0f172a] text-slate-300 p-6 flex flex-col h-screen fixed z-40 shrink-0">
        <h4 class="text-white font-bold text-center mb-8"><?php echo htmlspecialchars($nome_logado); ?></h4>
        <nav class="flex flex-col gap-1.5 flex-1">
            <a href="agenda.php" class="p-3 rounded-lg bg-indigo-600 text-white font-bold flex items-center gap-2 transition hover:bg-indigo-700 shadow-md"><i class="fa-solid fa-arrow-left"></i> Voltar à Agenda</a>
        </nav>
    </aside>

    <main class="flex-1 p-8 overflow-y-auto ml-[280px] bg-slate-50">
        <header class="mb-8">
            <h1 class="text-3xl font-black text-slate-900 tracking-tight">Criar Agendamento</h1>
            <p class="text-slate-500 font-medium mt-1">Selecione um ou mais pacientes para marcar um compromisso ou avaliação.</p>
        </header>

        <?php echo $mensagem; ?>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm max-w-4xl p-8">
            <form method="POST">

                <div class="mb-8">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Selecione os Pacientes (Pode escolher vários) *</label>
                    <select name="pacientes[]" id="selecao_pacientes" multiple="multiple" required class="w-full">
                        <?php if ($query_pacientes && $query_pacientes->num_rows > 0): ?>
                            <?php while ($row = $query_pacientes->fetch_assoc()): ?>
                                <option value="<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['nome']); ?> <?php if (!empty($row['cpf'])) echo '(CPF: ' . $row['cpf'] . ')'; ?></option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                    
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Data do Compromisso *</label>
                        <input type="date" name="data_compromisso" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-indigo-500 focus:bg-white transition shadow-inner">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Horário *</label>
                        <input type="time" name="horario_compromisso" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-indigo-500 focus:bg-white transition shadow-inner">
                    </div>
                </div>

                <div class="mb-8">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Descrição do Agendamento *</label>
                    <textarea name="descricao" rows="3" required placeholder="Ex: Avaliação de rotina, Retorno clínico..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-indigo-500 focus:bg-white transition shadow-inner resize-none"></textarea>
                </div>

                <div class="flex justify-end gap-4 border-t border-slate-100 pt-6">
                    <a href="agenda.php" class="px-6 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold transition">Cancelar</a>
                    <button type="submit" name="agendar" class="px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold shadow-lg shadow-indigo-200 transition flex items-center gap-2"><i class="fa-solid fa-calendar-plus"></i> Confirmar Agendamentos</button>
                </div>
            </form>
        </div>
    </main>

    <script>
        // Inicializar o Select2 (Busca inteligente Múltipla)
        $(document).ready(function() {
            $('#selecao_pacientes').select2({
                placeholder: "Clique ou digite para procurar pacientes...",
                allowClear: true,
                language: {
                    noResults: function() {
                        return "Nenhum paciente encontrado na sua estrutura.";
                    }
                }
            });
        });
    </script>
</body>

</html>