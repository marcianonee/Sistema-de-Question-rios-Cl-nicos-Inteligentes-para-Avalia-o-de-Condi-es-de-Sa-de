<?php
include('conexao.php');
include('proteger.php');

$id_logado = $_SESSION['id'] ?? null;
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? '';

$tipo_gestao = $_GET['tipo'] ?? 'Super_Usuario';
$titulo_pagina = str_replace('_', ' ', $tipo_gestao) . 's';

if ($tipo_gestao === 'Super_Usuario' && $tipo_logado !== 'Administrador_Global' && $tipo_logado !== 'Root') { header("Location: painel.php"); exit(); }
if ($tipo_gestao === 'Coordenador' && !in_array($tipo_logado, ['Administrador_Global', 'Root', 'Super_Usuario'])) { header("Location: painel.php"); exit(); }
if ($tipo_gestao === 'Monitor' && !in_array($tipo_logado, ['Administrador_Global', 'Root', 'Super_Usuario', 'Coordenador'])) { header("Location: painel.php"); exit(); }

$mensagem = "";

// AÇÕES CRUD: Cadastrar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar_usuario'])) {
    $nome = $conn->real_escape_string($_POST['nome']);
    $email = $conn->real_escape_string($_POST['email']);
    $cpf = $conn->real_escape_string($_POST['cpf'] ?? '');
    $telefone = $conn->real_escape_string($_POST['telefone'] ?? '');
    $data_nascimento = !empty($_POST['data_nascimento']) ? "'" . $conn->real_escape_string($_POST['data_nascimento']) . "'" : "NULL";
    $estado = $conn->real_escape_string($_POST['estado']);
    $cidade = $conn->real_escape_string($_POST['cidade'] ?? '');
    $endereco = $conn->real_escape_string($_POST['endereco'] ?? '');
    $status = $conn->real_escape_string($_POST['status']);
    $senha = password_hash('12345', PASSWORD_DEFAULT);
    
    $check = $conn->query("SELECT id FROM usuarios WHERE email = '$email'");
    if ($check->num_rows > 0) { $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl mb-6 font-bold'>O e-mail já existe.</div>"; } 
    else {
        $sql_insert = "INSERT INTO usuarios (nome, email, senha, cpf, telefone, data_nascimento, estado, cidade, endereco, tipo, status, superior_id) 
                       VALUES ('$nome', '$email', '$senha', '$cpf', '$telefone', $data_nascimento, '$estado', '$cidade', '$endereco', '$tipo_gestao', '$status', '$id_logado')";
        if ($conn->query($sql_insert)) { 
            $mensagem = "<div class='bg-emerald-50 text-emerald-700 p-4 rounded-xl mb-6 font-bold'><i class='fa-solid fa-check mr-2'></i> Utilizador cadastrado com sucesso!</div>"; 
        } else {
            $mensagem = "<div class='bg-rose-50 text-rose-700 p-4 rounded-xl mb-6 font-bold'>Erro ao salvar: " . $conn->error . "</div>";
        }
    }
}

// AÇÕES CRUD: Editar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_usuario'])) {
    $id_edit = (int)$_POST['id_edit'];
    $nome = $conn->real_escape_string($_POST['nome']);
    $email = $conn->real_escape_string($_POST['email']);
    $cpf = $conn->real_escape_string($_POST['cpf'] ?? '');
    $telefone = $conn->real_escape_string($_POST['telefone'] ?? '');
    $data_nascimento = !empty($_POST['data_nascimento']) ? "'" . $conn->real_escape_string($_POST['data_nascimento']) . "'" : "NULL";
    $estado = $conn->real_escape_string($_POST['estado']);
    $cidade = $conn->real_escape_string($_POST['cidade'] ?? '');
    $endereco = $conn->real_escape_string($_POST['endereco'] ?? '');
    $status = $conn->real_escape_string($_POST['status']);
    
    $sql_update = "UPDATE usuarios SET nome='$nome', email='$email', cpf='$cpf', telefone='$telefone', data_nascimento=$data_nascimento, estado='$estado', cidade='$cidade', endereco='$endereco', status='$status' WHERE id=$id_edit";
    if ($conn->query($sql_update)) {
        $mensagem = "<div class='bg-blue-50 text-blue-700 p-4 rounded-xl mb-6 font-bold'><i class='fa-solid fa-pen mr-2'></i> Dados atualizados com sucesso!</div>";
    }
}

// AÇÕES CRUD: Excluir
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir_usuario'])) {
    $id_del = (int)$_POST['id_excluir'];
    if ($conn->query("DELETE FROM usuarios WHERE id = $id_del")) {
        $mensagem = "<div class='bg-amber-50 text-amber-700 p-4 rounded-xl mb-6 font-bold'><i class='fa-solid fa-trash mr-2'></i> Registo excluído permanentemente.</div>";
    }
}

$sql_lista = "SELECT * FROM usuarios WHERE tipo = '$tipo_gestao' ";
if ($tipo_logado !== 'Administrador_Global' && $tipo_logado !== 'Root') { $sql_lista .= " AND superior_id = '$id_logado' "; }
$query_lista = $conn->query($sql_lista . " ORDER BY nome ASC");
$total_registos = $query_lista->num_rows;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title><?php echo $titulo_pagina; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap'); body { font-family: 'Inter', sans-serif; background: #f8fafc; }</style>
</head>
<body class="flex min-h-screen text-slate-800">
    <aside class="w-[280px] bg-[#0f172a] text-slate-300 p-6 flex flex-col h-screen shrink-0 fixed z-40">
        <h4 class="text-white font-bold text-center mb-8"><?php echo htmlspecialchars($nome_logado); ?></h4>
        <a href="painel.php" class="p-3 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-bold transition flex items-center gap-3"><i class="fa-solid fa-arrow-left"></i> Voltar ao Dashboard</a>
    </aside>

    <main class="flex-1 p-8 overflow-y-auto ml-[280px]">
        <div class="flex items-center gap-3 mb-2">
            <i class="fa-solid fa-users text-2xl text-blue-600"></i>
            <h1 class="text-2xl font-black text-slate-900"><?php echo $titulo_pagina; ?></h1>
        </div>
        <p class="text-sm text-slate-500 mb-8">Gerencie todos os <?php echo $titulo_pagina; ?> do sistema de forma rápida e segura.</p>
        
        <?php echo $mensagem; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="md:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-sm font-bold text-slate-800 mb-4">Ações Rápidas</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <button onclick="document.getElementById('tabela-dados').scrollIntoView({behavior: 'smooth'})" class="flex items-center gap-4 p-4 border border-blue-100 rounded-xl hover:bg-blue-50 transition text-left group">
                        <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center text-xl group-hover:bg-blue-600 group-hover:text-white transition"><i class="fa-solid fa-users-gear"></i></div>
                        <div class="flex-1"><h4 class="font-bold text-blue-700">Gerenciar <?php echo $titulo_pagina; ?></h4><p class="text-[11px] text-slate-500 mt-1">Visualizar, editar ou excluir cadastros.</p></div>
                        <i class="fa-solid fa-chevron-right text-slate-300"></i>
                    </button>
                    <button onclick="abrirModal('modalCadastrar')" class="flex items-center gap-4 p-4 border border-emerald-100 rounded-xl hover:bg-emerald-50 transition text-left group">
                        <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center text-xl group-hover:bg-emerald-600 group-hover:text-white transition"><i class="fa-solid fa-plus"></i></div>
                        <div class="flex-1"><h4 class="font-bold text-emerald-700">Cadastrar Novo</h4><p class="text-[11px] text-slate-500 mt-1">Registrar um novo usuário no sistema.</p></div>
                        <i class="fa-solid fa-chevron-right text-slate-300"></i>
                    </button>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col justify-center">
                <h3 class="text-sm font-bold text-slate-800 mb-4">Resumo</h3>
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center text-2xl"><i class="fa-regular fa-user"></i></div>
                    <div><h2 class="text-4xl font-black text-slate-800"><?php echo $total_registos; ?></h2><p class="text-xs text-slate-500"><?php echo $titulo_pagina; ?> Cadastrados</p></div>
                </div>
            </div>
        </div>

        <div id="tabela-dados" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                <h3 class="font-bold text-slate-800">Lista de <?php echo $titulo_pagina; ?></h3>
            </div>
            <table class="w-full text-sm text-left whitespace-nowrap">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                    <tr><th class="p-4 pl-6">Nome</th><th class="p-4">E-mail</th><th class="p-4">Estado</th><th class="p-4">Perfil</th><th class="p-4">Status</th><th class="p-4 text-center pr-6">Ações</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if ($total_registos > 0): while($row = $query_lista->fetch_assoc()): ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="p-4 pl-6 font-bold text-slate-800 flex items-center gap-3"><div class="w-8 h-8 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center text-xs"><i class="fa-solid fa-user"></i></div><?php echo htmlspecialchars($row['nome']); ?></td>
                            <td class="p-4 text-slate-600"><?php echo htmlspecialchars($row['email']); ?></td>
                            <td class="p-4 text-slate-600 font-medium"><?php echo htmlspecialchars($row['estado'] ?? 'N/A'); ?></td>
                            <td class="p-4 text-slate-500"><?php echo htmlspecialchars(str_replace('_', ' ', $row['tipo'])); ?></td>
                            <td class="p-4"><span class="px-2.5 py-1 rounded-md text-[10px] font-bold <?php echo $row['status'] === 'ATIVO' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'; ?>"><?php echo $row['status']; ?></span></td>
                            <td class="p-4 text-center pr-6 flex justify-center gap-2">
                                <button onclick="abrirEdicao(<?php echo htmlspecialchars(json_encode($row)); ?>)" class="text-blue-600 hover:text-white border border-blue-200 hover:bg-blue-600 w-8 h-8 rounded-md transition flex items-center justify-center" title="Editar"><i class="fa-solid fa-pen text-xs"></i></button>
                                <button onclick="abrirExclusao(<?php echo $row['id']; ?>)" class="text-rose-600 hover:text-white border border-rose-200 hover:bg-rose-600 w-8 h-8 rounded-md transition flex items-center justify-center" title="Excluir"><i class="fa-solid fa-trash text-xs"></i></button>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="6" class="p-8 text-center text-slate-400">Nenhum registo encontrado.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- MODAL DE CADASTRO COMPLETA -->
    <div id="modalCadastrar" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl p-6">
            <h3 class="font-bold text-lg mb-6 text-slate-800" id="tituloModal">Cadastrar Novo</h3>
            <form method="POST" id="formUsuario" class="overflow-y-auto max-h-[75vh] px-2 custom-scrollbar">
                <input type="hidden" name="id_edit" id="id_edit">
                <input type="hidden" name="cadastrar_usuario" id="acao_form" value="1">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div><label class="block text-xs font-bold text-slate-500 uppercase mb-2">Nome Completo *</label><input type="text" name="nome" id="f_nome" required class="w-full border rounded-lg px-4 py-2.5 text-sm outline-none focus:border-blue-500"></div>
                    <div><label class="block text-xs font-bold text-slate-500 uppercase mb-2">E-mail *</label><input type="email" name="email" id="f_email" required class="w-full border rounded-lg px-4 py-2.5 text-sm outline-none focus:border-blue-500"></div>
                    <div><label class="block text-xs font-bold text-slate-500 uppercase mb-2">CPF</label><input type="text" name="cpf" id="f_cpf" class="w-full border rounded-lg px-4 py-2.5 text-sm outline-none focus:border-blue-500" placeholder="000.000.000-00"></div>
                    <div><label class="block text-xs font-bold text-slate-500 uppercase mb-2">Telefone</label><input type="text" name="telefone" id="f_telefone" class="w-full border rounded-lg px-4 py-2.5 text-sm outline-none focus:border-blue-500" placeholder="(00) 00000-0000"></div>
                    <div><label class="block text-xs font-bold text-slate-500 uppercase mb-2">Data de Nascimento</label><input type="date" name="data_nascimento" id="f_data" class="w-full border rounded-lg px-4 py-2.5 text-sm outline-none focus:border-blue-500"></div>
                    <div><label class="block text-xs font-bold text-slate-500 uppercase mb-2">Estado (UF)</label><input type="text" name="estado" id="f_estado" class="w-full border rounded-lg px-4 py-2.5 text-sm outline-none focus:border-blue-500" placeholder="Ex: SP"></div>
                    <div class="md:col-span-2"><label class="block text-xs font-bold text-slate-500 uppercase mb-2">Cidade</label><input type="text" name="cidade" id="f_cidade" class="w-full border rounded-lg px-4 py-2.5 text-sm outline-none focus:border-blue-500" placeholder="Nome da cidade"></div>
                    <div class="md:col-span-2"><label class="block text-xs font-bold text-slate-500 uppercase mb-2">Endereço Completo</label><textarea name="endereco" id="f_endereco" rows="2" class="w-full border rounded-lg px-4 py-2.5 text-sm outline-none focus:border-blue-500 resize-none"></textarea></div>
                    <div class="md:col-span-2"><label class="block text-xs font-bold text-slate-500 uppercase mb-2">Status</label><select name="status" id="f_status" class="w-full border rounded-lg px-4 py-2.5 text-sm"><option value="ATIVO">ATIVO</option><option value="INATIVO">INATIVO</option></select></div>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-slate-100">
                    <button type="button" onclick="fecharModal('modalCadastrar')" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg font-bold transition">Cancelar</button>
                    <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold shadow transition">Salvar Dados</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalExcluir" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-sm rounded-2xl shadow-2xl p-6 text-center">
            <div class="w-12 h-12 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center text-xl mx-auto mb-4"><i class="fa-solid fa-trash"></i></div>
            <h3 class="text-xl font-black text-rose-600 mb-2">Excluir Registo</h3>
            <p class="text-slate-600 mb-6 text-sm">Tem certeza de que deseja apagar? Esta ação não pode ser desfeita.</p>
            <form method="POST"><input type="hidden" name="id_excluir" id="id_excluir">
                <div class="flex justify-center gap-3">
                    <button type="button" onclick="fecharModal('modalExcluir')" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg font-bold transition">Cancelar</button>
                    <button type="submit" name="excluir_usuario" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg font-bold shadow transition">Sim, Excluir</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function abrirModal(id) { document.getElementById(id).classList.remove('hidden'); }
        function fecharModal(id) { document.getElementById(id).classList.add('hidden'); }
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
            document.getElementById('f_status').value = dados.status;
            document.getElementById('acao_form').setAttribute('name', 'editar_usuario');
            abrirModal('modalCadastrar');
        }
        function abrirExclusao(id) { document.getElementById('id_excluir').value = id; abrirModal('modalExcluir'); }
    </script>
</body>
</html>