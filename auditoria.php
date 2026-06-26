<?php
include('conexao.php');
include('proteger.php');

$id_logado = $_SESSION['id'] ?? null;
$tipo_logado = $_SESSION['tipo'] ?? '';
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';

if ($tipo_logado !== 'Administrador_Global' && $tipo_logado !== 'Root' && $tipo_logado !== 'Super_Usuario') {
    header("Location: painel.php");
    exit();
}

// Criação da tabela base
$conn->query("CREATE TABLE IF NOT EXISTS auditoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    acao VARCHAR(255) NOT NULL,
    detalhes TEXT,
    ip_origem VARCHAR(45)
)");

// Verificação de Segurança (Garante que a coluna de data existe)
$check_col = $conn->query("SHOW COLUMNS FROM auditoria LIKE 'data_registro'");
if ($check_col && $check_col->num_rows == 0) {
    $conn->query("ALTER TABLE auditoria ADD COLUMN data_registro DATETIME DEFAULT CURRENT_TIMESTAMP");
}

$is_admin = ($tipo_logado === 'Administrador_Global' || $tipo_logado === 'Root');
$funcao_exibicao = $is_admin ? "Administrador Global" : "Super Usuário";
$mensagem = "";


// AÇÕES DE EXCLUSÃO (APENAS ADMINISTRADOR GLOBAL)

if ($is_admin && $_SERVER['REQUEST_METHOD'] === 'POST') {

    // Limpeza Geral (Excluir Todos)
    if (isset($_POST['limpar_tudo'])) {
        if ($conn->query("DELETE FROM auditoria")) {
            $mensagem = "<div class='bg-emerald-50 text-emerald-700 p-4 rounded-xl font-bold mb-6 border border-emerald-200'><i class='fa-solid fa-check-circle mr-2'></i> Limpeza geral concluída com sucesso. Todos os registros foram apagados.</div>";
        } else {
            $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6'>Erro ao limpar logs: " . $conn->error . "</div>";
        }
    }

    // Limpeza por Data Específica
    elseif (isset($_POST['limpar_data']) && !empty($_POST['data_especifica'])) {
        $data_esp = $conn->real_escape_string($_POST['data_especifica']);
        if ($conn->query("DELETE FROM auditoria WHERE DATE(data_registro) = '$data_esp'")) {
            $linhas = $conn->affected_rows;
            $mensagem = "<div class='bg-emerald-50 text-emerald-700 p-4 rounded-xl font-bold mb-6 border border-emerald-200'><i class='fa-solid fa-check-circle mr-2'></i> Limpeza concluída: $linhas registro(s) apagado(s) da data " . date('d/m/Y', strtotime($data_esp)) . ".</div>";
        } else {
            $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6'>Erro ao limpar logs: " . $conn->error . "</div>";
        }
    }

    // Exclusão Individual
    elseif (isset($_POST['excluir_individual']) && !empty($_POST['id_registro'])) {
        $id_reg = (int)$_POST['id_registro'];
        if ($conn->query("DELETE FROM auditoria WHERE id = $id_reg")) {
            $mensagem = "<div class='bg-emerald-50 text-emerald-700 p-4 rounded-xl font-bold mb-6 border border-emerald-200'><i class='fa-solid fa-check-circle mr-2'></i> Registro excluído com sucesso.</div>";
        } else {
            $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6'>Erro ao excluir registro: " . $conn->error . "</div>";
        }
    }
}

// Filtros de Pesquisa
$data_inicio = $_GET['data_inicio'] ?? date('Y-m-d', strtotime('-7 days'));
$data_fim = $_GET['data_fim'] ?? date('Y-m-d');
$busca = trim($_GET['busca'] ?? '');

$sql_auditoria = "SELECT a.*, u.nome, u.tipo FROM auditoria a JOIN usuarios u ON a.usuario_id = u.id WHERE DATE(a.data_registro) BETWEEN '$data_inicio' AND '$data_fim'";
if (!empty($busca)) {
    $sql_auditoria .= " AND (u.nome LIKE '%" . $conn->real_escape_string($busca) . "%' OR a.acao LIKE '%" . $conn->real_escape_string($busca) . "%')";
}
$sql_auditoria .= " ORDER BY a.data_registro DESC LIMIT 200";
$query_auditoria = $conn->query($sql_auditoria);

$foto_atual = 'img/default-avatar.png';
$res_pic = $conn->query("SELECT foto FROM usuarios WHERE id = '$id_logado'");
if ($res_pic && $res_pic->num_rows > 0) {
    $dados_user = $res_pic->fetch_assoc();
    if (!empty($dados_user['foto']) && file_exists($dados_user['foto'])) {
        $foto_atual = $dados_user['foto'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Auditoria do Sistema</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
        }
    </style>
</head>

<body class="flex min-h-screen text-slate-800">
    <aside class="w-[280px] bg-slate-900 text-slate-300 p-6 flex flex-col h-screen fixed md:relative z-40 shrink-0">
        <div class="text-center mb-8 pb-4 border-b border-slate-800">
            <img src="<?php echo $foto_atual; ?>" class="w-16 h-16 mx-auto rounded-full object-cover mb-2 border-2 border-slate-500">
            <h4 class="text-white font-bold text-sm"><?php echo htmlspecialchars($nome_logado); ?></h4>
            <span class="text-[10px] bg-purple-600 text-white px-2 py-0.5 rounded uppercase font-bold mt-1 inline-block"><?php echo $funcao_exibicao; ?></span>
        </div>
        <nav class="flex flex-col gap-1.5 flex-1 overflow-y-auto">
            <a href="painel.php" class="p-3 rounded-lg hover:bg-slate-800 transition"><i class="fa-solid fa-chart-line w-6"></i> Dashboard</a>
            <a href="auditoria.php" class="p-3 rounded-lg bg-indigo-600 text-white font-bold"><i class="fa-solid fa-list-check w-6"></i> Auditoria Nacional</a>
        </nav>
        <div class="pt-4 border-t border-slate-800"><a href="painel.php" class="p-3 rounded-lg text-slate-400 hover:text-white transition block text-center border border-slate-700">Voltar ao Painel</a></div>
    </aside>

    <main class="flex-1 p-8 overflow-y-auto ml-[280px] md:ml-0">
        <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-900">Auditoria Nacional</h1>
                <p class="text-sm text-slate-500">Rastreamento de acessos no sistema.</p>
            </div>

            <?php if ($is_admin): ?>
                <div class="flex gap-2">
                    <button onclick="abrirModalData()" class="bg-amber-100 text-amber-700 px-4 py-2.5 rounded-xl font-bold text-sm shadow-sm hover:bg-amber-200 transition">
                        <i class="fa-solid fa-calendar-xmark mr-2"></i> Limpar por Data
                    </button>
                    <button onclick="abrirModalGeralEtapa1()" class="bg-rose-100 text-rose-700 px-4 py-2.5 rounded-xl font-bold text-sm shadow-sm hover:bg-rose-200 transition">
                        <i class="fa-solid fa-trash-can mr-2"></i> Limpeza Geral
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <?php echo $mensagem; ?>

        <form method="GET" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm mb-6 flex flex-wrap gap-4 items-end">
            <div><label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Data Início</label><input type="date" name="data_inicio" value="<?php echo $data_inicio; ?>" class="bg-slate-50 border border-slate-200 rounded-lg px-4 py-2 text-sm outline-none focus:border-indigo-500"></div>
            <div><label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Data Fim</label><input type="date" name="data_fim" value="<?php echo $data_fim; ?>" class="bg-slate-50 border border-slate-200 rounded-lg px-4 py-2 text-sm outline-none focus:border-indigo-500"></div>
            <div class="flex-1 min-w-[200px]"><label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Pesquisar Utilizador ou Ação</label><input type="text" name="busca" value="<?php echo htmlspecialchars($busca); ?>" placeholder="Ex: Marciano..." class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-2 text-sm outline-none focus:border-indigo-500"></div>
            <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white px-6 py-2.5 rounded-lg font-bold text-sm shadow transition"><i class="fa-solid fa-magnifying-glass"></i> Buscar</button>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden overflow-x-auto">
            <table class="w-full text-sm text-left whitespace-nowrap">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold border-b border-slate-200">
                    <tr>
                        <th class="p-4">Data/Hora</th>
                        <th class="p-4">Ação</th>
                        <th class="p-4">Utilizador</th>
                        <th class="p-4">Detalhes</th>
                        <th class="p-4">IP</th>
                        <th class="p-4 text-center">Excluir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if ($query_auditoria && $query_auditoria->num_rows > 0): ?>
                        <?php while ($row = $query_auditoria->fetch_assoc()): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="p-4 font-bold text-indigo-600"><?php echo date('d/m/Y H:i:s', strtotime($row['data_registro'])); ?></td>
                                <td class="p-4 font-bold text-slate-800"><?php echo htmlspecialchars($row['acao']); ?></td>
                                <td class="p-4 text-slate-600"><strong><?php echo htmlspecialchars($row['nome']); ?></strong> <span class="text-[10px] bg-slate-200 px-2 py-0.5 rounded ml-1"><?php echo htmlspecialchars($row['tipo']); ?></span></td>
                                <td class="p-4 text-slate-500 max-w-sm truncate"><?php echo htmlspecialchars($row['detalhes']); ?></td>
                                <td class="p-4 text-slate-400 font-mono text-xs"><?php echo htmlspecialchars($row['ip_origem']); ?></td>
                                <td class="p-4 text-center">
                                    <?php if ($is_admin): ?>
                                        <button onclick="abrirModalIndividual(<?php echo $row['id']; ?>)" class="text-rose-500 hover:text-rose-700 bg-rose-50 hover:bg-rose-100 p-2 rounded-lg transition" title="Excluir este registro">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    <?php else: ?>
                                        <span class="text-slate-300"><i class="fa-solid fa-lock"></i></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-500">Sem registros encontrados.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <div id="modalGeralEtapa1" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl p-6 text-center">
            <div class="w-16 h-16 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center text-2xl mx-auto mb-4"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <h3 class="text-xl font-black text-slate-800 mb-2">Limpeza Geral</h3>
            <p class="text-slate-600 font-medium mb-8">Deseja realizar a limpeza geral dos registros?</p>
            <div class="flex justify-center gap-3">
                <button type="button" onclick="fecharModal('modalGeralEtapa1')" class="px-6 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg font-bold transition">Cancelar</button>
                <button type="button" onclick="avancarParaEtapa2()" class="px-6 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg font-bold shadow transition">Sim</button>
            </div>
        </div>
    </div>

    <div id="modalGeralEtapa2" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl p-6 text-center border-2 border-rose-500">
            <div class="w-16 h-16 bg-rose-600 text-white rounded-full flex items-center justify-center text-2xl mx-auto mb-4 shadow-lg"><i class="fa-solid fa-skull-crossbones"></i></div>
            <h3 class="text-xl font-black text-rose-600 mb-2">Ação Irreversível</h3>
            <p class="text-slate-700 font-bold mb-8">Tem certeza de que deseja excluir todos os registros? Esta ação não poderá ser desfeita.</p>
            <form method="POST">
                <div class="flex justify-center gap-3">
                    <button type="button" onclick="fecharModal('modalGeralEtapa2')" class="px-6 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg font-bold transition">Cancelar</button>
                    <button type="submit" name="limpar_tudo" class="px-6 py-2.5 bg-red-700 hover:bg-red-800 text-white rounded-lg font-bold shadow transition">Limpar Tudo</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalLimpezaData" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center"><i class="fa-solid fa-calendar-xmark"></i></div>
                <h3 class="text-lg font-black text-slate-800">Excluir por Data</h3>
            </div>

            <form method="POST">
                <div id="blocoDataSelecao">
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Selecione a data dos registros:</label>
                    <input type="date" name="data_especifica" id="inputDataEspec" required class="w-full bg-slate-50 border border-slate-300 rounded-lg px-4 py-3 text-sm outline-none mb-6">
                    <div class="flex justify-end gap-3">
                        <button type="button" onclick="fecharModal('modalLimpezaData')" class="px-5 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg font-bold transition">Cancelar</button>
                        <button type="button" onclick="confirmarExclusaoData()" class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-bold shadow transition">Continuar</button>
                    </div>
                </div>

                <div id="blocoDataConfirmacao" class="hidden text-center mt-2">
                    <p class="text-slate-700 font-bold mb-6">Tem certeza de que deseja excluir todos os registros desta data?</p>
                    <div class="flex justify-center gap-3">
                        <button type="button" onclick="cancelarExclusaoData()" class="px-6 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg font-bold transition">Cancelar</button>
                        <button type="submit" name="limpar_data" class="px-6 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-bold shadow transition">Sim</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="modalExcluirIndividual" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-sm rounded-2xl shadow-2xl p-6 text-center">
            <div class="w-12 h-12 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center text-xl mx-auto mb-4"><i class="fa-solid fa-trash"></i></div>
            <h3 class="text-lg font-black text-slate-800 mb-2">Excluir Registro</h3>
            <p class="text-slate-600 text-sm mb-6">Tem certeza de que deseja excluir este registro?</p>
            <form method="POST">
                <input type="hidden" name="id_registro" id="inputRegistroIndividual">
                <div class="flex justify-center gap-3">
                    <button type="button" onclick="fecharModal('modalExcluirIndividual')" class="px-5 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg font-bold transition">Cancelar</button>
                    <button type="submit" name="excluir_individual" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg font-bold shadow transition">Excluir</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Funções para controle das Modais
        function fecharModal(id) {
            document.getElementById(id).classList.add('hidden');
        }

        // Limpeza Geral
        function abrirModalGeralEtapa1() {
            document.getElementById('modalGeralEtapa1').classList.remove('hidden');
        }

        function avancarParaEtapa2() {
            document.getElementById('modalGeralEtapa1').classList.add('hidden');
            document.getElementById('modalGeralEtapa2').classList.remove('hidden');
        }

        // Limpeza por Data
        function abrirModalData() {
            document.getElementById('inputDataEspec').value = '';
            document.getElementById('blocoDataSelecao').classList.remove('hidden');
            document.getElementById('blocoDataConfirmacao').classList.add('hidden');
            document.getElementById('modalLimpezaData').classList.remove('hidden');
        }

        function confirmarExclusaoData() {
            if (document.getElementById('inputDataEspec').value === '') {
                alert('Por favor, selecione uma data.');
                return;
            }
            document.getElementById('blocoDataSelecao').classList.add('hidden');
            document.getElementById('blocoDataConfirmacao').classList.remove('hidden');
        }

        function cancelarExclusaoData() {
            document.getElementById('modalLimpezaData').classList.add('hidden');
        }

        // Exclusão Individual
        function abrirModalIndividual(id) {
            document.getElementById('inputRegistroIndividual').value = id;
            document.getElementById('modalExcluirIndividual').classList.remove('hidden');
        }
    </script>
</body>

</html>