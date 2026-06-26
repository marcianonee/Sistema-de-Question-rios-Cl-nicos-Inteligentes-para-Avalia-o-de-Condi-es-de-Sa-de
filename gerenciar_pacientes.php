<?php
include('conexao.php');
include('proteger.php');

$id_logado = $_SESSION['id'] ?? null;
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? 'Paciente';
$mensagem = "";


// CADASTRAR PACIENTE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar_paciente'])) {
    $nome = $conn->real_escape_string($_POST['nome']);
    $email = $conn->real_escape_string($_POST['email']);
    $cpf = $conn->real_escape_string($_POST['cpf'] ?? '');
    $telefone = $conn->real_escape_string($_POST['telefone'] ?? '');
    $data_nascimento = !empty($_POST['data_nascimento']) ? "'" . $conn->real_escape_string($_POST['data_nascimento']) . "'" : "NULL";
    $estado = $conn->real_escape_string($_POST['estado']);
    $cidade = $conn->real_escape_string($_POST['cidade'] ?? '');
    $endereco = $conn->real_escape_string($_POST['endereco'] ?? '');
    $doenca = $conn->real_escape_string($_POST['doenca'] ?? '');
    $senha = password_hash('12345', PASSWORD_DEFAULT); // Senha padrão

    $check = $conn->query("SELECT id FROM usuarios WHERE email = '$email'");
    if ($check->num_rows > 0) {
        $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl mb-6 font-bold'>O e-mail já existe.</div>";
    } else {
        $sql_insert = "INSERT INTO usuarios (nome, email, senha, cpf, telefone, data_nascimento, estado, cidade, endereco, doenca, tipo, status, superior_id) 
                       VALUES ('$nome', '$email', '$senha', '$cpf', '$telefone', $data_nascimento, '$estado', '$cidade', '$endereco', '$doenca', 'Paciente', 'ATIVO', '$id_logado')";

        if ($conn->query($sql_insert)) {
            $mensagem = "<div class='bg-emerald-50 text-emerald-700 p-4 rounded-xl mb-6 font-bold'><i class='fa-solid fa-check mr-2'></i> Paciente cadastrado com sucesso!</div>";
        } else {
            $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl mb-6 font-bold'>Erro ao salvar: " . $conn->error . "</div>";
        }
    }
}


// EDITAR PACIENTE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_paciente'])) {
    $id_edit = (int)$_POST['id_edit'];
    $nome = $conn->real_escape_string($_POST['nome']);
    $email = $conn->real_escape_string($_POST['email']);
    $cpf = $conn->real_escape_string($_POST['cpf'] ?? '');
    $telefone = $conn->real_escape_string($_POST['telefone'] ?? '');
    $data_nascimento = !empty($_POST['data_nascimento']) ? "'" . $conn->real_escape_string($_POST['data_nascimento']) . "'" : "NULL";
    $estado = $conn->real_escape_string($_POST['estado']);
    $cidade = $conn->real_escape_string($_POST['cidade'] ?? '');
    $endereco = $conn->real_escape_string($_POST['endereco'] ?? '');
    $doenca = $conn->real_escape_string($_POST['doenca'] ?? '');

    $sql_update = "UPDATE usuarios SET 
                    nome='$nome', 
                    email='$email', 
                    cpf='$cpf', 
                    telefone='$telefone', 
                    data_nascimento=$data_nascimento, 
                    estado='$estado', 
                    cidade='$cidade', 
                    endereco='$endereco', 
                    doenca='$doenca' 
                   WHERE id=$id_edit";

    if ($conn->query($sql_update)) {
        $mensagem = "<div class='bg-blue-50 text-blue-700 p-4 rounded-xl mb-6 font-bold'><i class='fa-solid fa-pen mr-2'></i> Paciente atualizado!</div>";
    } else {
        $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl mb-6 font-bold'>Erro ao atualizar: " . $conn->error . "</div>";
    }
}

// EXCLUIR PACIENTE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir_paciente'])) {
    $id_del = (int)$_POST['id_excluir'];
    if ($conn->query("DELETE FROM usuarios WHERE id = $id_del")) {
        $mensagem = "<div class='bg-amber-50 text-amber-700 p-4 rounded-xl mb-6 font-bold'><i class='fa-solid fa-trash mr-2'></i> Paciente excluído.</div>";
    }
}


// LISTAGEM E FILTRO
$sql_lista = "SELECT * FROM usuarios WHERE tipo = 'Paciente' ";
if ($tipo_logado !== 'Administrador_Global' && $tipo_logado !== 'Root') {
    $sql_lista .= " AND superior_id = '$id_logado' ";
}
$query_lista = $conn->query($sql_lista . " ORDER BY nome ASC");
$total_registos = $query_lista->num_rows;
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Pacientes</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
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
    </style>
</head>

<body class="flex min-h-screen text-slate-800">

    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden backdrop-blur-sm transition-opacity"></div>

    <aside id="sidebar" class="w-[280px] bg-[#0f172a] text-slate-300 p-6 flex flex-col h-screen shrink-0 fixed left-0 top-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 shadow-2xl md:shadow-none">
        <button id="btn-close-menu" class="absolute top-4 right-4 text-slate-400 hover:text-white md:hidden"><i class="fa-solid fa-xmark text-2xl"></i></button>
        <h4 class="text-white font-bold text-center mb-8 mt-4 md:mt-0"><?php echo htmlspecialchars($nome_logado); ?></h4>
        <a href="painel.php" class="p-3 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-bold transition flex items-center gap-3"><i class="fa-solid fa-arrow-left"></i> Voltar ao Dashboard</a>
    </aside>

    <main class="flex-1 w-full min-h-screen p-4 md:p-8 md:ml-[280px] overflow-y-auto">

        <header class="flex items-center gap-4 mb-6 md:hidden">
            <button id="btn-open-menu" class="text-slate-700 bg-white p-2.5 rounded-lg shadow-sm border"><i class="fa-solid fa-bars text-xl"></i></button>
            <h1 class="text-2xl font-black text-slate-800">Pacientes</h1>
        </header>

        <div class="hidden md:flex items-center gap-3 mb-2">
            <i class="fa-solid fa-bed-pulse text-2xl text-emerald-600"></i>
            <h1 class="text-2xl font-black text-slate-900">Pacientes</h1>
        </div>
        <p class="text-sm text-slate-500 mb-8">Gerencie todos os pacientes sob a sua responsabilidade clínica.</p>

        <?php echo $mensagem; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-4 md:p-6 shadow-sm">
                <h3 class="text-sm font-bold text-slate-800 mb-4">Ações Rápidas</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <button onclick="document.getElementById('tabela-dados').scrollIntoView({behavior: 'smooth'})" class="flex items-center gap-4 p-4 border border-blue-100 rounded-xl hover:bg-blue-50 transition text-left group">
                        <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center text-xl group-hover:bg-blue-600 group-hover:text-white transition shrink-0"><i class="fa-solid fa-list-check"></i></div>
                        <div class="flex-1">
                            <h4 class="font-bold text-blue-700">Gerenciar Pacientes</h4>
                            <p class="text-[11px] text-slate-500 mt-1">Editar ou excluir prontuários.</p>
                        </div>
                        <i class="fa-solid fa-chevron-right text-slate-300"></i>
                    </button>
                    <button onclick="abrirModal('modalCadastrar')" class="flex items-center gap-4 p-4 border border-emerald-100 rounded-xl hover:bg-emerald-50 transition text-left group">
                        <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center text-xl group-hover:bg-emerald-600 group-hover:text-white transition shrink-0"><i class="fa-solid fa-plus"></i></div>
                        <div class="flex-1">
                            <h4 class="font-bold text-emerald-700">Cadastrar Novo</h4>
                            <p class="text-[11px] text-slate-500 mt-1">Registrar entrada no sistema.</p>
                        </div>
                        <i class="fa-solid fa-chevron-right text-slate-300"></i>
                    </button>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col justify-center text-center sm:text-left items-center sm:items-start">
                <h3 class="text-sm font-bold text-slate-800 mb-4 w-full">Resumo</h3>
                <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4">
                    <div class="w-14 h-14 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center text-2xl shrink-0"><i class="fa-solid fa-bed"></i></div>
                    <div class="text-center sm:text-left">
                        <h2 class="text-4xl font-black text-slate-800"><?php echo $total_registos; ?></h2>
                        <p class="text-xs text-slate-500 mt-1">Pacientes Ativos</p>
                    </div>
                </div>
            </div>
        </div>

        <div id="tabela-dados" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden w-full">
            <div class="p-4 md:p-6 border-b border-slate-100 bg-slate-50/50">
                <h3 class="font-bold text-slate-800">Lista de Pacientes</h3>
            </div>

            <div class="overflow-x-auto w-full custom-scrollbar">
                <table class="w-full text-sm text-left whitespace-nowrap min-w-[800px]">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                        <tr>
                            <th class="p-4 pl-6">Nome</th>
                            <th class="p-4">E-mail</th>
                            <th class="p-4">CPF</th>
                            <th class="p-4">Estado</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-center pr-6">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if ($total_registos > 0): while ($row = $query_lista->fetch_assoc()): ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="p-4 pl-6 font-bold text-slate-800 flex items-center gap-3">
                                        <div class="w-8 h-8 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center text-xs shrink-0"><i class="fa-solid fa-user"></i></div>
                                        <span class="truncate max-w-[200px]" title="<?php echo htmlspecialchars($row['nome']); ?>"><?php echo htmlspecialchars($row['nome']); ?></span>
                                    </td>
                                    <td class="p-4 text-slate-600 truncate max-w-[200px]" title="<?php echo htmlspecialchars($row['email']); ?>"><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td class="p-4 text-slate-600"><?php echo htmlspecialchars($row['cpf'] ?? 'N/A'); ?></td>
                                    <td class="p-4 text-slate-600 font-medium"><?php echo htmlspecialchars($row['estado'] ?? 'N/A'); ?></td>
                                    <td class="p-4"><span class="px-2.5 py-1 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-700">ATIVO</span></td>
                                    <td class="p-4 text-center pr-6 flex justify-center gap-2">
                                        <a href="prontuario_paciente.php?id=<?php echo $row['id']; ?>" class="text-emerald-600 hover:text-white border border-emerald-200 hover:bg-emerald-600 w-8 h-8 rounded-md transition flex items-center justify-center" title="Prontuário"><i class="fa-solid fa-notes-medical text-xs"></i></a>
                                        <button onclick="abrirEdicao(<?php echo htmlspecialchars(json_encode($row)); ?>)" class="text-blue-600 hover:text-white border border-blue-200 hover:bg-blue-600 w-8 h-8 rounded-md transition flex items-center justify-center" title="Editar"><i class="fa-solid fa-pen text-xs"></i></button>
                                        <button onclick="abrirExclusao(<?php echo $row['id']; ?>)" class="text-rose-600 hover:text-white border border-rose-200 hover:bg-rose-600 w-8 h-8 rounded-md transition flex items-center justify-center" title="Excluir"><i class="fa-solid fa-trash text-xs"></i></button>
                                    </td>
                                </tr>
                            <?php endwhile;
                        else: ?>
                            <tr>
                                <td colspan="6" class="p-8 text-center text-slate-400">Nenhum paciente encontrado.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div id="modalCadastrar" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl p-6 relative">
            <h3 class="font-bold text-lg mb-6 text-slate-800 pr-8" id="tituloModal">Cadastrar Paciente</h3>

            <button onclick="fecharModal('modalCadastrar')" class="absolute top-6 right-6 text-slate-400 hover:text-slate-700 transition">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>

            <form method="POST" id="formPaciente" class="overflow-y-auto max-h-[75vh] px-2 custom-scrollbar">
                <input type="hidden" name="id_edit" id="id_edit">
                <input type="hidden" name="cadastrar_paciente" id="acao_form" value="1">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Nome Completo *</label>
                        <input type="text" name="nome" id="f_nome" required class="w-full border rounded-lg px-4 py-2.5 text-sm outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">E-mail *</label>
                        <input type="email" name="email" id="f_email" required class="w-full border rounded-lg px-4 py-2.5 text-sm outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">CPF</label>
                        <input type="text" name="cpf" id="f_cpf" class="w-full border rounded-lg px-4 py-2.5 text-sm outline-none focus:border-emerald-500" placeholder="000.000.000-00">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Telefone</label>
                        <input type="text" name="telefone" id="f_telefone" class="w-full border rounded-lg px-4 py-2.5 text-sm outline-none focus:border-emerald-500" placeholder="(00) 00000-0000">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Data de Nascimento</label>
                        <input type="date" name="data_nascimento" id="f_data" class="w-full border rounded-lg px-4 py-2.5 text-sm outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Estado (UF) *</label>
                        <input type="text" name="estado" id="f_estado" required class="w-full border rounded-lg px-4 py-2.5 text-sm outline-none focus:border-emerald-500" placeholder="Ex: SP">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Cidade</label>
                        <input type="text" name="cidade" id="f_cidade" class="w-full border rounded-lg px-4 py-2.5 text-sm outline-none focus:border-emerald-500" placeholder="Ex: Campinas">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Endereço Completo</label>
                        <textarea name="endereco" id="f_endereco" rows="2" class="w-full border rounded-lg px-4 py-2.5 text-sm outline-none focus:border-emerald-500 resize-none"></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-rose-500 uppercase mb-2">Diagnóstico / Doença Base</label>
                        <input type="text" name="doenca" id="f_doenca" class="w-full border border-rose-200 rounded-lg px-4 py-2.5 text-sm outline-none focus:border-rose-500 bg-rose-50/30" placeholder="Ex: Apneia do Sono, Hipertensão...">
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 mt-6 pt-4 border-t border-slate-100">
                    <button type="button" onclick="fecharModal('modalCadastrar')" class="w-full sm:w-auto px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg font-bold transition">Cancelar</button>
                    <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold shadow transition">Salvar Dados</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalExcluir" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-sm rounded-2xl shadow-2xl p-6 text-center">
            <div class="w-12 h-12 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center text-xl mx-auto mb-4"><i class="fa-solid fa-trash"></i></div>
            <h3 class="text-xl font-black text-rose-600 mb-2">Excluir Registo</h3>
            <p class="text-slate-600 mb-6 text-sm">Tem certeza de que deseja apagar? Esta ação não pode ser desfeita.</p>
            <form method="POST">
                <input type="hidden" name="id_excluir" id="id_excluir">
                <div class="flex flex-col-reverse sm:flex-row justify-center gap-3">
                    <button type="button" onclick="fecharModal('modalExcluir')" class="w-full sm:w-auto px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg font-bold transition">Cancelar</button>
                    <button type="submit" name="excluir_paciente" class="w-full sm:w-auto px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg font-bold shadow transition">Sim, Excluir</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Lógica dos Menus Mobile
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

        // Lógica dos Modais
        function abrirModal(id) {
            if (id === 'modalCadastrar' && document.getElementById('acao_form').getAttribute('name') !== 'editar_paciente') {
                document.getElementById('formPaciente').reset();
                document.getElementById('tituloModal').innerText = "Cadastrar Paciente";
                document.getElementById('acao_form').setAttribute('name', 'cadastrar_paciente');
            }
            document.getElementById(id).classList.remove('hidden');
        }

        function fecharModal(id) {
            document.getElementById(id).classList.add('hidden');
        }

        function abrirEdicao(dados) {
            document.getElementById('tituloModal').innerText = "Editar Registo";
            document.getElementById('id_edit').value = dados.id;
            document.getElementById('f_nome').value = dados.nome;
            document.getElementById('f_email').value = dados.email;
            document.getElementById('f_cpf').value = dados.cpf || '';
            document.getElementById('f_telefone').value = dados.telefone || '';
            document.getElementById('f_data').value = dados.data_nascimento || '';
            document.getElementById('f_estado').value = dados.estado || '';
            document.getElementById('f_cidade').value = dados.cidade || '';
            document.getElementById('f_endereco').value = dados.endereco || '';
            document.getElementById('f_doenca').value = dados.doenca || '';

            document.getElementById('acao_form').setAttribute('name', 'editar_paciente');
            abrirModal('modalCadastrar');
        }

        function abrirExclusao(id) {
            document.getElementById('id_excluir').value = id;
            abrirModal('modalExcluir');
        }
    </script>
</body>

</html>