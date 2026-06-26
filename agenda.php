<?php
include('conexao.php');
include('proteger.php');

$id_logado = $_SESSION['id'] ?? null;
$tipo_logado = $_SESSION['tipo'] ?? '';
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$estado_logado = $_SESSION['estado'] ?? '';

// Garantir a tabela, se não existir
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

// Bloqueio de segurança robusto
$perfis_permitidos = ['Paciente', 'Monitor', 'Coordenador', 'Super_Usuario', 'Administrador_Global', 'Root'];
if (!in_array($tipo_logado, $perfis_permitidos)) {
    header("Location: painel.php");
    exit();
}

// Processamento de ações Concluir/Cancelar Apenas para Profissionais
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_agenda'], $_POST['acao']) && $tipo_logado !== 'Paciente') {
    $id_agenda = $conn->real_escape_string($_POST['id_agenda']);
    $acao = $conn->real_escape_string($_POST['acao']);

    if (in_array($acao, ['Concluido', 'Cancelado'])) {
        $conn->query("UPDATE agenda SET status = '$acao' WHERE id = '$id_agenda'");
    }
}

// Lógica de Isolamento: Definir a consulta baseada no perfil
$sql_agenda = "";
switch ($tipo_logado) {
    case 'Paciente':
        // Paciente vê APENAS os agendamentos direcionados a ele
        $sql_agenda = "SELECT a.*, p.nome as paciente_nome, p.cpf as paciente_cpf, prof.nome as profissional_nome FROM agenda a JOIN usuarios p ON a.paciente_id = p.id JOIN usuarios prof ON a.profissional_id = prof.id WHERE a.paciente_id = '$id_logado'";
        break;
    case 'Monitor':
        $sql_agenda = "SELECT a.*, p.nome as paciente_nome, p.cpf as paciente_cpf, '$nome_logado' as profissional_nome FROM agenda a JOIN usuarios p ON a.paciente_id = p.id WHERE a.profissional_id = '$id_logado'";
        break;
    case 'Coordenador':
        $sql_agenda = "SELECT a.*, p.nome as paciente_nome, p.cpf as paciente_cpf, prof.nome as profissional_nome FROM agenda a JOIN usuarios p ON a.paciente_id = p.id JOIN usuarios prof ON a.profissional_id = prof.id WHERE a.profissional_id IN (SELECT id FROM usuarios WHERE superior_id = '$id_logado')";
        break;
    case 'Super_Usuario':
        $sql_agenda = "SELECT a.*, p.nome as paciente_nome, p.cpf as paciente_cpf, prof.nome as profissional_nome FROM agenda a JOIN usuarios p ON a.paciente_id = p.id JOIN usuarios prof ON a.profissional_id = prof.id WHERE p.estado = '$estado_logado'";
        break;
    case 'Administrador_Global':
    case 'Root':
        $sql_agenda = "SELECT a.*, p.nome as paciente_nome, p.cpf as paciente_cpf, prof.nome as profissional_nome FROM agenda a JOIN usuarios p ON a.paciente_id = p.id JOIN usuarios prof ON a.profissional_id = prof.id";
        break;
    default:
        $sql_agenda = "SELECT a.*, p.nome as paciente_nome, p.cpf as paciente_cpf, 'N/A' as profissional_nome FROM agenda a JOIN usuarios p ON a.paciente_id = p.id WHERE 1=0";
        break;
}

$sql_agenda .= " ORDER BY a.data_compromisso ASC, a.horario_compromisso ASC";
$query_agenda = $conn->query($sql_agenda);

$foto_atual = 'img/default-avatar.png';
$res_pic = $conn->query("SELECT foto FROM usuarios WHERE id = '$id_logado'");
if ($res_pic && $row = $res_pic->fetch_assoc()) {
    if (!empty($row['foto']) && file_exists($row['foto'])) $foto_atual = $row['foto'];
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda Clínica</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background: #f8fcf9;
        }

        /* Classes para o Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 100;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(4px);
            justify-content: center;
            align-items: center;
        }

        .modal.active {
            display: flex;
            animation: fadeIn 0.2s ease-out;
        }

        .modal-content {
            background-color: white;
            padding: 2rem;
            border-radius: 1.5rem;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            animation: slideUp 0.3s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        @keyframes slideUp {
            from {
                transform: translateY(20px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
    </style>
</head>

<body class="flex min-h-screen text-slate-800">
    <aside class="w-[280px] bg-slate-900 text-slate-300 flex flex-col h-screen fixed md:relative z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 shrink-0">
        <div class="p-6 text-center border-b border-slate-800">
            <img src="<?php echo $foto_atual; ?>" class="w-16 h-16 mx-auto rounded-full object-cover mb-2 border-2 border-slate-500">
            <h4 class="text-white text-sm font-bold"><?php echo htmlspecialchars($nome_logado); ?></h4>
            <span class="text-[10px] bg-indigo-600 text-white px-2 py-0.5 rounded uppercase font-bold"><?php echo htmlspecialchars($tipo_logado); ?></span>
        </div>
        <nav class="flex-1 overflow-y-auto p-4 flex flex-col gap-1.5">
            <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-chart-line w-5"></i> <span>Dashboard</span></a>
            <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-indigo-600 text-white font-bold"><i class="fa-solid fa-calendar-check w-5"></i> <span>Agenda</span></a>

            <?php if ($tipo_logado !== 'Paciente'): ?>
                <a href="gerenciar_pacientes.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-bed-pulse w-5"></i> <span>Pacientes</span></a>
            <?php endif; ?>
        </nav>
        <div class="p-4 border-t border-slate-800"><a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:text-rose-400 transition"><i class="fa-solid fa-arrow-right-from-bracket w-5"></i> <span>Sair</span></a></div>
    </aside>

    <main class="flex-1 p-8 overflow-y-auto flex flex-col min-h-screen">
        <div class="flex-1">
            <header class="flex justify-between items-center mb-8">
                <h1 class="text-3xl font-black text-slate-800">Agenda Clínica</h1>
                <?php if ($tipo_logado !== 'Administrador_Global' && $tipo_logado !== 'Root' && $tipo_logado !== 'Paciente'): ?>
                    <a href="marcar_compromisso.php" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 px-5 rounded-lg shadow flex items-center gap-2"><i class="fa-solid fa-plus"></i> Novo Agendamento</a>
                <?php endif; ?>
            </header>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[10px] font-bold text-slate-500">
                        <tr>
                            <th class="p-4">Data/Hora</th>
                            <th class="p-4">Profissional</th>
                            <th class="p-4">Paciente</th>
                            <th class="p-4">Estado</th>
                            <th class="p-4 text-center">Ação</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if ($query_agenda && $query_agenda->num_rows > 0): ?>
                            <?php while ($row = $query_agenda->fetch_assoc()): ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="p-4 font-bold text-indigo-600"><?php echo date('d/m/Y H:i', strtotime($row['data_compromisso'] . ' ' . $row['horario_compromisso'])); ?></td>
                                    <td class="p-4 font-medium text-slate-700"><?php echo htmlspecialchars($row['profissional_nome']); ?></td>
                                    <td class="p-4 font-bold"><?php echo htmlspecialchars($row['paciente_nome']); ?></td>
                                    <td class="p-4"><span class="px-2 py-1 rounded-full text-[10px] font-bold <?php echo $row['status'] === 'Agendado' ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700'; ?>"><?php echo $row['status']; ?></span></td>
                                    <td class="p-4 text-center">

                                        <?php if ($tipo_logado === 'Paciente'): ?>
                                            <button onclick="abrirModal(
                                                '<?php echo date('d/m/Y', strtotime($row['data_compromisso'])); ?>',
                                                '<?php echo date('H:i', strtotime($row['horario_compromisso'])); ?>',
                                                '<?php echo htmlspecialchars($row['profissional_nome'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars(preg_replace('/\r|\n/', ' ', $row['descricao']), ENT_QUOTES); ?>'
                                            )" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-bold transition inline-flex items-center gap-1.5 border border-slate-200">
                                                <i class="fa-solid fa-eye"></i> Detalhes
                                            </button>

                                        <?php elseif ($row['status'] === 'Agendado' && ($tipo_logado === 'Monitor' || $tipo_logado === 'Coordenador')): ?>
                                            <form method="POST" class="inline-flex gap-2">
                                                <input type="hidden" name="id_agenda" value="<?php echo $row['id']; ?>">
                                                <button name="acao" value="Concluido" class="text-emerald-600 hover:text-emerald-800" title="Concluir"><i class="fa-solid fa-check border border-emerald-200 p-1.5 rounded bg-emerald-50"></i></button>
                                                <button name="acao" value="Cancelado" class="text-rose-600 hover:text-rose-800" title="Cancelar"><i class="fa-solid fa-xmark border border-rose-200 p-1.5 rounded bg-rose-50"></i></button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-slate-400" title="Apenas visualização"><i class="fa-solid fa-lock"></i></span>
                                        <?php endif; ?>

                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="p-8 text-center text-slate-500">Sem compromissos agendados.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <footer class="mt-12 text-center text-sm text-teal-700/60 pb-6">
            <p>&copy; <strong>2026 Todos os direitos reservados.</strong></p>
            <div class="mt-2 flex flex-wrap justify-center gap-1">
                <strong>Desenvolvido por:</strong>
                <a href="https://github.com/cyntialara-star" target="_blank" class="text-teal-600 hover:underline font-semibold">Lara Cyntia Nanque</a>,
                <a href="https://github.com/marcianonee" target="_blank" class="text-teal-600 hover:underline font-semibold">Marciano Bifa Có</a> e
                <a href="https://www.linkedin.com/in/tuian-lemos-indami-3215b8299/" target="_blank" class="text-teal-600 hover:underline font-semibold">Tuian Indami</a>
            </div>
        </footer>
    </main>

    <div id="modalDetalhes" class="modal">
        <div class="modal-content relative">
            <button onclick="fecharModal()" class="absolute top-4 right-4 w-8 h-8 flex items-center justify-center bg-slate-100 hover:bg-rose-100 text-slate-500 hover:text-rose-600 rounded-full transition">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100">
                <div class="w-12 h-12 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center text-xl">
                    <i class="fa-solid fa-calendar-day"></i>
                </div>
                <div>
                    <h2 class="text-xl font-black text-slate-800">Detalhes do Agendamento</h2>
                    <p class="text-sm text-slate-500 font-medium">Informações da sua avaliação clínica</p>
                </div>
            </div>

            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Data</p>
                        <p id="modalData" class="font-bold text-slate-700"></p>
                    </div>
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Horário</p>
                        <p id="modalHora" class="font-bold text-slate-700"></p>
                    </div>
                </div>

                <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Recepcionista</p>
                    <p id="modalProfissional" class="font-bold text-slate-700 flex items-center gap-2">
                        <i class="fa-solid fa-user-doctor text-indigo-400"></i> <span></span>
                    </p>
                </div>

                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Descrição</p>
                    <div class="bg-indigo-50/50 p-4 rounded-xl border border-indigo-100 text-sm text-slate-600 font-medium leading-relaxed min-h-[100px]" id="modalDescricao">
                    </div>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-100 flex justify-end">
                <button onclick="fecharModal()" class="px-6 py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-lg transition shadow-md">Confirmar</button>
            </div>
        </div>
    </div>

    <script>
        const modal = document.getElementById('modalDetalhes');

        function abrirModal(data, hora, profissional, descricao) {
            document.getElementById('modalData').innerText = data;
            document.getElementById('modalHora').innerText = hora;
            document.querySelector('#modalProfissional span').innerText = profissional;

            // Caso a descrição esteja vazia no banco
            if (!descricao || descricao.trim() === '') {
                document.getElementById('modalDescricao').innerHTML = "<em class='text-slate-400'>Nenhuma observação ou motivo foi registrado pelo profissional para este agendamento.</em>";
            } else {
                document.getElementById('modalDescricao').innerText = descricao;
            }

            modal.classList.add('active');
        }

        function fecharModal() {
            modal.classList.remove('active');
        }

        // Fechar clicando fora da caixa branca
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                fecharModal();
            }
        });
    </script>
</body>

</html>