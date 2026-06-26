<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');
$id_logado = $_SESSION['id'];
$nome_logado = $_SESSION['nome'];
$tipo_logado = $_SESSION['tipo'];
$mensagem = "";
$erro = "";

if ($tipo_logado === 'Paciente') {
    header("Location: painel.php");
    exit();
}

$opcoes_cadastro = "";
if ($tipo_logado === 'Super_Usuario' || $tipo_logado === 'Super') {
    $opcoes_cadastro .= "<option value='Coordenador'>Coordenador</option>";
    $opcoes_cadastro .= "<option value='Profissional'>Monitor</option>";
    $opcoes_cadastro .= "<option value='Paciente'>Paciente</option>";
} elseif (strpos($tipo_logado, 'Coordenador') !== false) {
    $opcoes_cadastro .= "<option value='Profissional'>Monitor</option>";
    $opcoes_cadastro .= "<option value='Paciente'>Paciente</option>";
} elseif ($tipo_logado === 'Profissional' || $tipo_logado === 'Monitor') {
    $opcoes_cadastro .= "<option value='Paciente'>Paciente</option>";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_cadastrar'])) {
    $nome = trim($conn->real_escape_string($_POST['nome']));
    $email = trim($conn->real_escape_string($_POST['email']));
    $cpf = trim($conn->real_escape_string($_POST['cpf']));
    $telefone = trim($conn->real_escape_string($_POST['telefone']));
    $sexo = $conn->real_escape_string($_POST['sexo']);
    $estado = $conn->real_escape_string($_POST['estado']);
    $cidade = trim($conn->real_escape_string($_POST['cidade']));
    $endereco = trim($conn->real_escape_string($_POST['endereco']));
    $formacao = trim($conn->real_escape_string($_POST['formacao']));
    $tipo_novo_usuario = $conn->real_escape_string($_POST['tipo_usuario']);
    $senha = $_POST['senha'];
    $superior_id = $id_logado;

    if (strlen($senha) < 4 || strlen($senha) > 8) {
        $erro = "A senha deve ter entre 4 e 8 caracteres.";
    } else {
        $data_nascimento = $_POST['data_nascimento'];
        $data_nascimento_sql = empty($data_nascimento) ? "NULL" : "'" . $conn->real_escape_string($data_nascimento) . "'";

        $check = $conn->query("SELECT id FROM usuarios WHERE email = '$email' OR (cpf = '$cpf' AND cpf != '') LIMIT 1");
        if ($check->num_rows > 0) {
            $erro = "Já existe um usuário cadastrado com este E-mail ou CPF.";
        } else {
            $sql_insert = "INSERT INTO usuarios (nome, email, cpf, telefone, data_nascimento, sexo, estado, cidade, endereco, formacao, tipo, senha, superior_id) 
                           VALUES ('$nome', '$email', '$cpf', '$telefone', $data_nascimento_sql, '$sexo', '$estado', '$cidade', '$endereco', '$formacao', '$tipo_novo_usuario', '$senha', '$superior_id')";
            if ($conn->query($sql_insert)) {
                $mensagem = "Cadastro de $tipo_novo_usuario realizado com sucesso!";
            } else {
                $erro = "Erro ao cadastrar: " . $conn->error;
            }
        }
    }
}

$foto_perfil = 'img/default-avatar.png';
$res_user = $conn->query("SELECT foto FROM usuarios WHERE id = '$id_logado'");
if ($res_user && $res_user->num_rows > 0) {
    $dados = $res_user->fetch_assoc();
    if (!empty($dados['foto']) && file_exists($dados['foto'])) {
        $foto_perfil = $dados['foto'];
    }
}

if ($tipo_logado === 'Super_Usuario' || $tipo_logado === 'Super') {
    $funcao = "Super Usuário";
} elseif (strpos($tipo_logado, 'Coordenador') !== false) {
    $funcao = "Coordenador";
} elseif ($tipo_logado === 'Profissional' || $tipo_logado === 'Monitor') {
    $funcao = "Monitor";
} else {
    $funcao = "Paciente";
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Cadastro</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f4f8;
            color: #334155;
        }

        #sidebar {
            background-color: #0a1128;
            width: 260px;
            min-width: 80px;
            max-width: 450px;
            z-index: 50;
        }

        @media (max-width: 768px) {
            #sidebar {
                position: fixed;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }

            #sidebar.open {
                transform: translateX(0);
            }

            #sidebar-resizer {
                display: none;
            }
        }

        @media (min-width: 769px) {
            #sidebar {
                position: relative;
            }
        }

        #sidebar-resizer {
            width: 4px;
            cursor: col-resize;
            position: absolute;
            right: 0;
            top: 0;
            bottom: 0;
        }

        #sidebar-resizer:hover {
            background: #3b82f6;
        }

        .sidebar-txt {
            transition: opacity 0.2s;
        }

        .formulario-card {
            background: white;
            border-radius: 1.5rem;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
            border-top: 5px solid #0a1128;
        }

        .input-label {
            font-size: 10px;
            font-weight: 800;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.1em;
        }

        input,
        select {
            background: #f8fafc !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 12px !important;
            padding: 12px 16px !important;
            outline: none;
            color: #334155 !important;
        }

        input:focus,
        select:focus {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
        }

        .select2-container--default .select2-selection--single {
            background-color: #f8fafc !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 12px !important;
            height: 48px !important;
            display: flex;
            align-items: center;
            padding-left: 8px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 46px !important;
            right: 10px !important;
        }
    </style>
</head>

<body class="flex overflow-hidden">

    <div id="overlay" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden"></div>

    <aside id="sidebar" class="text-slate-400 flex flex-col h-screen overflow-y-auto">
        <div class="p-6 flex items-center justify-between gap-3 text-white border-b border-slate-800/50">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-heart-pulse text-2xl text-blue-400"></i>
                <span class="font-bold text-lg sidebar-txt">Saúde+</span>
            </div>
            <button id="btnCloseMobile" class="md:hidden text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-xl"></i></button>
        </div>
        <nav class="p-4 flex flex-col gap-2 flex-1 mt-2">
            <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition-all">
                <i class="fa-solid fa-house w-5 text-center"></i> <span class="sidebar-txt">Dashboard</span>
            </a>
            <a href="cadastrar_colaborador.php" class="bg-blue-600 text-white flex items-center gap-3 px-4 py-3 rounded-xl shadow-lg border border-blue-500">
                <i class="fa-solid fa-user-plus w-5 text-center"></i> <span class="sidebar-txt font-semibold">Novo Cadastro</span>
            </a>
            <a href="perfil.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 hover:text-white transition-all">
                <i class="fa-solid fa-user-gear w-5 text-center"></i> <span class="sidebar-txt">Configurações</span>
            </a>
        </nav>
        <div class="p-4 border-t border-slate-800/50">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:bg-red-500/20 hover:text-red-400 transition-all">
                <i class="fa-solid fa-power-off w-5 text-center"></i> <span class="sidebar-txt">Sair do Sistema</span>
            </a>
        </div>
        <div id="sidebar-resizer"></div>
    </aside>

    <div class="flex-1 flex flex-col h-screen overflow-y-auto w-full">

        <header class="bg-white/90 backdrop-blur-md border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-30 shadow-sm">
            <div class="flex items-center gap-4">
                <button id="btnMenuMobile" class="md:hidden text-slate-500 hover:text-blue-600 p-2">
                    <i class="fa-solid fa-bars text-2xl"></i>
                </button>
                <a href="painel.php" class="hidden sm:flex p-2 bg-slate-100 text-slate-600 rounded-lg border border-slate-200 hover:bg-slate-200 transition-all" title="Voltar ao Painel">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <h1 class="text-lg sm:text-xl font-extrabold text-[#0a1128]">Adicionar Usuário</h1>
            </div>

            <div class="flex items-center gap-3 bg-slate-50 border border-slate-200 rounded-2xl p-2 px-3 sm:px-4 shadow-sm">
                <div class="hidden sm:flex flex-col text-right">
                    <span class="text-sm font-bold text-slate-800"><?php echo htmlspecialchars($nome_logado); ?></span>
                    <span class="text-[10px] font-black text-blue-600 uppercase tracking-widest"><?php echo $funcao; ?></span>
                </div>
                <img src="<?php echo $foto_perfil; ?>?v=<?php echo time(); ?>" class="w-8 h-8 sm:w-10 sm:h-10 rounded-full object-cover border border-slate-200">
            </div>
        </header>

        <main class="p-4 sm:p-6 md:p-10 w-full max-w-5xl mx-auto flex-1 flex flex-col">

            <?php if ($mensagem): ?>
                <div class="mb-6 p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 rounded-r-xl flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-xl"></i> <span><?php echo $mensagem; ?></span>
                </div>
            <?php endif; ?>

            <?php if ($erro): ?>
                <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 text-red-700 rounded-r-xl flex items-center gap-3">
                    <i class="fa-solid fa-triangle-exclamation text-xl"></i> <span><?php echo $erro; ?></span>
                </div>
            <?php endif; ?>

            <div class="formulario-card p-8 md:p-10">
                <h3 class="text-xl font-bold text-[#0a1128] mb-2">Formulário de Cadastro</h3>
                <p class="text-sm text-slate-500 mb-8 pb-4 border-b border-slate-200">Preencha os dados abaixo para registrar um novo membro.</p>

                <form action="cadastrar_colaborador.php" method="POST" class="space-y-6">

                    <div class="bg-blue-50 p-6 rounded-2xl border border-blue-100 mb-8">
                        <label class="input-label text-blue-800">Quem você deseja cadastrar?</label>
                        <select name="tipo_usuario" required class="w-full mt-2 font-bold text-[#0a1128]">
                            <option value="">Selecione o nível de acesso...</option>
                            <?php echo $opcoes_cadastro; ?>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="input-label">Nome Completo *</label>
                            <input type="text" name="nome" required placeholder="Ex: João Silva" class="w-full">
                        </div>
                        <div>
                            <label class="input-label">E-mail de Acesso *</label>
                            <input type="email" name="email" required placeholder="joao@email.com" class="w-full">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="input-label">CPF</label>
                            <input type="text" name="cpf" placeholder="000.000.000-00" class="w-full">
                        </div>
                        <div>
                            <label class="input-label">Telefone</label>
                            <input type="text" name="telefone" placeholder="(00) 00000-0000" class="w-full">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="input-label">Data de Nascimento</label>
                            <input type="date" name="data_nascimento" class="w-full">
                        </div>
                        <div>
                            <label class="input-label">Gênero</label>
                            <select name="sexo" class="w-full">
                                <option value="">Selecione...</option>
                                <option value="Masculino">Masculino</option>
                                <option value="Feminino">Feminino</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="input-label">Estado (UF)</label>
                            <select name="estado" id="select-estado" class="w-full text-slate-700">
                                <option value="">Selecione ou busque o estado...</option>
                                <option value="AC">Acre</option>
                                <option value="AL">Alagoas</option>
                                <option value="AP">Amapá</option>
                                <option value="AM">Amazonas</option>
                                <option value="BA">Bahia</option>
                                <option value="CE">Ceará</option>
                                <option value="DF">Distrito Federal</option>
                                <option value="ES">Espírito Santo</option>
                                <option value="GO">Goiás</option>
                                <option value="MA">Maranhão</option>
                                <option value="MT">Mato Grosso</option>
                                <option value="MS">Mato Grosso do Sul</option>
                                <option value="MG">Minas Gerais</option>
                                <option value="PA">Pará</option>
                                <option value="PB">Paraíba</option>
                                <option value="PR">Paraná</option>
                                <option value="PE">Pernambuco</option>
                                <option value="PI">Piauí</option>
                                <option value="RJ">Rio de Janeiro</option>
                                <option value="RN">Rio Grande do Norte</option>
                                <option value="RS">Rio Grande do Sul</option>
                                <option value="RO">Rondônia</option>
                                <option value="RR">Roraima</option>
                                <option value="SC">Santa Catarina</option>
                                <option value="SP">São Paulo</option>
                                <option value="SE">Sergipe</option>
                                <option value="TO">Tocantins</option>
                            </select>
                        </div>
                        <div>
                            <label class="input-label">Cidade</label>
                            <input type="text" name="cidade" placeholder="Nome da cidade" class="w-full">
                        </div>
                    </div>

                    <div>
                        <label class="input-label">Endereço Completo</label>
                        <input type="text" name="endereco" placeholder="Rua, Número, Bairro" class="w-full">
                    </div>

                    <div>
                        <label class="input-label">Formação</label>
                        <input type="text" name="formacao" placeholder="Ex: Nutricionista, Desenvolvedor..." class="w-full">
                    </div>

                    <div class="pt-6 border-t border-slate-200">
                        <label class="input-label">Senha de Acesso (4 - 8 caracteres) *</label>
                        <input type="password" name="senha" required minlength="4" maxlength="8" placeholder="Digite uma senha" class="w-full md:w-1/2">
                    </div>

                    <div class="flex justify-end pt-4 gap-4">
                        <a href="painel.php" class="px-8 py-4 bg-slate-100 text-slate-500 font-bold rounded-2xl hover:bg-slate-200 transition-all">
                            Cancelar
                        </a>
                        <button type="submit" name="btn_cadastrar" class="px-10 py-4 bg-[#0a1128] text-white font-bold rounded-2xl hover:bg-blue-800 transition-all shadow-lg flex items-center gap-2">
                            <i class="fa-solid fa-user-plus"></i> Finalizar Cadastro
                        </button>
                    </div>
                </form>
            </div>

            <footer class="mt-auto pt-8 pb-4 text-center text-sm text-slate-500">
                <p>&copy; <strong>2026 Todos os direitos reservados.</strong></p>
                <div class="mt-2 text-slate-400 flex flex-wrap justify-center gap-1">
                    <strong>Desenvolvido por:</strong>
                    <a href="https://github.com/cyntialara-star" target="_blank" class="text-blue-600 hover:underline">Lara Cyntia Nanque</a>,
                    <a href="https://github.com/marcianonee" target="_blank" class="text-blue-600 hover:underline">Marciano Bifa Có</a> e
                    <a href="https://www.linkedin.com/in/tuian-lemos-indami-3215b8299/" target="_blank" class="text-blue-600 hover:underline">Tuian Indami</a>
                </div>
            </footer>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#select-estado').select2({
                placeholder: "Selecione ou busque o estado...",
                allowClear: true,
                width: '100%'
            });
        });

        const sidebar = document.getElementById('sidebar');
        const btnMenuMobile = document.getElementById('btnMenuMobile');
        const btnCloseMobile = document.getElementById('btnCloseMobile');
        const overlay = document.getElementById('overlay');

        function toggleMenu() {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('hidden');
        }
        btnMenuMobile.addEventListener('click', toggleMenu);
        btnCloseMobile.addEventListener('click', toggleMenu);
        overlay.addEventListener('click', toggleMenu);

        const resizer = document.getElementById('sidebar-resizer');
        const sidebarTxts = document.querySelectorAll('.sidebar-txt');
        if (resizer) {
            resizer.addEventListener('mousedown', (e) => {
                document.addEventListener('mousemove', resize);
                document.addEventListener('mouseup', () => document.removeEventListener('mousemove', resize));
            });
        }

        function resize(e) {
            if (window.innerWidth > 768) {
                let width = e.clientX;
                if (width > 80 && width < 450) {
                    sidebar.style.width = width + 'px';
                    sidebarTxts.forEach(t => t.style.display = width < 160 ? 'none' : 'inline');
                }
            }
        }
    </script>
</body>

</html>