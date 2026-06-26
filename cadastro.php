<?php
include('conexao.php');

$mensagem_erro = "";
$mensagem_sucesso = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_cadastrar'])) {
    $tipo = $conn->real_escape_string($_POST['tipo']);
    $nome = $conn->real_escape_string($_POST['nome']);
    $cpf = $conn->real_escape_string($_POST['cpf']);
    $email = $conn->real_escape_string($_POST['email']);
    $telefone = $conn->real_escape_string($_POST['telefone'] ?? '');
    $data_nascimento = $conn->real_escape_string($_POST['data_nascimento']);
    $genero = $conn->real_escape_string($_POST['genero']);
    $estado = $conn->real_escape_string($_POST['estado']);
    $cidade = $conn->real_escape_string($_POST['cidade'] ?? '');
    $endereco = $conn->real_escape_string($_POST['endereco'] ?? '');

    // Segurança de Senhas
    $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);

    $doenca = ($tipo === 'Paciente') ? $conn->real_escape_string($_POST['doenca'] ?? '') : '';
    $formacao = ($tipo !== 'Paciente') ? $conn->real_escape_string($_POST['formacao'] ?? '') : '';

    // MOTOR DE ROTEAMENTO HIERÁRQUICO AUTOMÁTICO 

    $superior_id = "NULL";

    // Aprovação de Contas
    $status_conta = 'PENDENTE';

    function sortearSuperior($conn, $query)
    {
        $res = $conn->query($query);
        if ($res && $res->num_rows > 0) {
            $chefes = $res->fetch_all(MYSQLI_ASSOC);
            return $chefes[array_rand($chefes)]['id'];
        }
        return false;
    }

    if ($tipo === 'Paciente') {
        $status_conta = 'ATIVO'; // Paciente entra ativo, mas precisa de gestor
        $id = sortearSuperior($conn, "SELECT id FROM usuarios WHERE tipo = 'Monitor' AND estado = '$estado' AND status = 'ATIVO' AND deleted_at IS NULL");
        if (!$id) $id = sortearSuperior($conn, "SELECT id FROM usuarios WHERE tipo = 'Coordenador' AND estado = '$estado' AND status = 'ATIVO' AND deleted_at IS NULL");
        if (!$id) $id = sortearSuperior($conn, "SELECT id FROM usuarios WHERE tipo = 'Super_Usuario' AND estado = '$estado' AND status = 'ATIVO' AND deleted_at IS NULL");
        if ($id) $superior_id = "'$id'";
    } elseif ($tipo === 'Monitor') {
        $id = sortearSuperior($conn, "SELECT id FROM usuarios WHERE tipo = 'Coordenador' AND estado = '$estado' AND status = 'ATIVO' AND deleted_at IS NULL");
        if ($id) $superior_id = "'$id'";
    } elseif ($tipo === 'Coordenador') {
        $id = sortearSuperior($conn, "SELECT id FROM usuarios WHERE tipo = 'Super_Usuario' AND estado = '$estado' AND status = 'ATIVO' AND deleted_at IS NULL");
        if ($id) $superior_id = "'$id'";
    } elseif ($tipo === 'Super_Usuario') {
        // Super Usuário procura o Super Administrador Global
        $id = sortearSuperior($conn, "SELECT id FROM usuarios WHERE tipo = 'Administrador_Global' AND status = 'ATIVO' AND deleted_at IS NULL");
        if ($id) $superior_id = "'$id'";
    }

    // VALIDAÇÃO DE DUPLICIDADE

    $sql_check = "SELECT id FROM usuarios WHERE email = '$email' OR cpf = '$cpf'";
    $res_check = $conn->query($sql_check);

    if ($res_check && $res_check->num_rows > 0) {
        $mensagem_erro = "Atenção: Este E-mail ou CPF já possui cadastro no sistema.";
    } else {
        $sql_insert = "INSERT INTO usuarios (nome, email, cpf, telefone, data_nascimento, genero, estado, cidade, endereco, senha, tipo, superior_id, status, doenca, formacao) 
                       VALUES ('$nome', '$email', '$cpf', '$telefone', '$data_nascimento', '$genero', '$estado', '$cidade', '$endereco', '$senha', '$tipo', $superior_id, '$status_conta', '$doenca', '$formacao')";

        if ($conn->query($sql_insert)) {
            $novo_usuario_id = $conn->insert_id;
            $ip = $_SERVER['REMOTE_ADDR'];

            // Pilar 6: Auditoria da criação da conta
            $acao = "Autocadastro realizado";
            $detalhes = "Conta do tipo $tipo criada com status $status_conta";
            $conn->query("INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES ('$novo_usuario_id', '$acao', '$detalhes', '$ip')");

            // Pilar 5: Notificações
            if ($superior_id !== "NULL") {
                $titulo = "Novo utilizador vinculado";
                $msg = "$nome ($tipo) registou-se e foi vinculado à sua estrutura de gestão.";
                $conn->query("INSERT INTO notificacoes (destinatario_id, titulo, mensagem) VALUES ($superior_id, '$titulo', '$msg')");
            }

            if ($status_conta === 'ATIVO') {
                $mensagem_sucesso = "Cadastro realizado com sucesso! Você já pode fazer login.";
            } else {
                $mensagem_sucesso = "Cadastro realizado! Sua conta está PENDENTE e aguardando aprovação da administração regional ($estado).";
            }
        } else {
            $mensagem_erro = "Erro interno: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Conta - Saúde+</title>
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

        .input-clinico {
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            outline: none;
            transition: all 0.2s ease-in-out;
            width: 100%;
        }

        .input-clinico:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
        }

        .select2-container .select2-selection--single {
            height: 46px !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 0.75rem !important;
            display: flex;
            align-items: center;
            padding-left: 0.5rem;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            top: 10px !important;
            right: 10px !important;
        }
    </style>
</head>

<body class="flex min-h-screen items-center justify-center p-4 py-10">

    <div class="max-w-2xl w-full bg-white rounded-3xl shadow-2xl border border-slate-100 overflow-hidden">
        <div class="bg-indigo-700 p-8 text-center text-white relative overflow-hidden">
            <div class="absolute inset-0 opacity-10 bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:16px_16px]"></div>
            <div class="w-16 h-16 bg-white/10 rounded-full flex items-center justify-center text-3xl mx-auto mb-3 backdrop-blur-md border border-white/20 relative z-10">
                <i class="fa-solid fa-file-medical"></i>
            </div>
            <h1 class="text-3xl font-black tracking-tight relative z-10">Cadastro Institucional</h1>
            <p class="text-indigo-200 text-sm mt-1 font-medium relative z-10">Preencha seus dados para solicitar acesso ao ecossistema.</p>
        </div>

        <div class="p-8">
            <?php if (!empty($mensagem_erro)): ?>
                <div class="bg-rose-50 text-rose-700 p-4 rounded-xl text-sm font-bold mb-6 flex items-center gap-3 border border-rose-200 shadow-sm"><i class="fa-solid fa-triangle-exclamation text-xl"></i> <?php echo $mensagem_erro; ?></div>
            <?php endif; ?>
            <?php if (!empty($mensagem_sucesso)): ?>
                <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl text-sm font-bold mb-6 flex items-center gap-3 border border-emerald-200 shadow-sm"><i class="fa-solid fa-circle-check text-xl"></i> <?php echo $mensagem_sucesso; ?></div>
            <?php endif; ?>

            <form method="POST" action="" class="flex flex-col gap-6">
                <div class="bg-indigo-50/50 p-5 rounded-2xl border border-indigo-100">
                    <label class="block text-xs font-black text-indigo-800 mb-2 uppercase tracking-widest"><i class="fa-solid fa-1 mr-1"></i> Qual tipo de conta deseja criar? *</label>
                    <select name="tipo" id="select_tipo" onchange="alternarCampos()" required class="input-clinico font-bold text-indigo-900 border-indigo-300">
                        <option value="" disabled selected>-- Selecione seu Perfil --</option>
                        <option value="Paciente">Paciente</option>
                        <option value="Monitor">Monitor (Apoio Operacional Clínico)</option>
                        <option value="Coordenador">Coordenador (Gestão de Equipes Regionais)</option>
                        <option value="Super_Usuario">Super Usuário (Administração Máxima)</option>
                    </select>
                </div>

                <div>
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3 border-b border-slate-100 pb-2"><i class="fa-solid fa-2 mr-1"></i> Dados Pessoais</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Nome Completo *</label>
                            <input type="text" name="nome" required class="input-clinico">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">CPF *</label>
                            <input type="text" name="cpf" required class="input-clinico" placeholder="000.000.000-00">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Data de Nascimento *</label>
                            <input type="date" name="data_nascimento" required class="input-clinico">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Gênero *</label>
                            <select name="genero" required class="input-clinico">
                                <option value="" disabled selected>Selecione...</option>
                                <option value="Feminino">Feminino</option>
                                <option value="Masculino">Masculino</option>
                                <option value="Outro">Outro</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Telefone (Opcional)</label>
                            <input type="text" name="telefone" class="input-clinico" placeholder="(00) 00000-0000">
                        </div>
                    </div>
                </div>

                <div>
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3 border-b border-slate-100 pb-2"><i class="fa-solid fa-3 mr-1"></i> Localização (Roteamento Administrativo)</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Estado (UF) *</label>
                            <select name="estado" id="select_estado" required class="w-full">
                                <option value=""></option>
                                <option value="AC">Acre (AC)</option>
                                <option value="AL">Alagoas (AL)</option>
                                <option value="AP">Amapá (AP)</option>
                                <option value="AM">Amazonas (AM)</option>
                                <option value="BA">Bahia (BA)</option>
                                <option value="CE">Ceará (CE)</option>
                                <option value="DF">Distrito Federal (DF)</option>
                                <option value="ES">Espírito Santo (ES)</option>
                                <option value="GO">Goiás (GO)</option>
                                <option value="MA">Maranhão (MA)</option>
                                <option value="MT">Mato Grosso (MT)</option>
                                <option value="MS">Mato Grosso do Sul (MS)</option>
                                <option value="MG">Minas Gerais (MG)</option>
                                <option value="PA">Pará (PA)</option>
                                <option value="PB">Paraíba (PB)</option>
                                <option value="PR">Paraná (PR)</option>
                                <option value="PE">Pernambuco (PE)</option>
                                <option value="PI">Piauí (PI)</option>
                                <option value="RJ">Rio de Janeiro (RJ)</option>
                                <option value="RN">Rio Grande do Norte (RN)</option>
                                <option value="RS">Rio Grande do Sul (RS)</option>
                                <option value="RO">Rondônia (RO)</option>
                                <option value="RR">Roraima (RR)</option>
                                <option value="SC">Santa Catarina (SC)</option>
                                <option value="SP">São Paulo (SP)</option>
                                <option value="SE">Sergipe (SE)</option>
                                <option value="TO">Tocantins (TO)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Cidade (Opcional)</label>
                            <input type="text" name="cidade" class="input-clinico">
                        </div>
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Endereço Completo</label>
                            <input type="text" name="endereco" class="input-clinico" placeholder="Rua, Número, Bairro...">
                        </div>
                    </div>
                </div>

                <div>
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3 border-b border-slate-100 pb-2"><i class="fa-solid fa-4 mr-1"></i> Acesso e Perfil Clínico</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-xs font-bold text-slate-600 mb-1">E-mail de Login *</label>
                            <input type="email" name="email" required class="input-clinico">
                        </div>
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Senha de Acesso *</label>
                            <input type="password" name="senha" required class="input-clinico" placeholder="Crie uma senha forte">
                        </div>

                        <div id="bloco_doenca" class="col-span-1 md:col-span-2 hidden">
                            <label class="block text-xs font-bold text-rose-600 mb-1">Doença de Base / Diagnóstico</label>
                            <input type="text" name="doenca" class="input-clinico border-rose-200" placeholder="Ex: Hipertensão, Apneia...">
                        </div>

                        <div id="bloco_formacao" class="col-span-1 md:col-span-2 hidden">
                            <label class="block text-xs font-bold text-indigo-600 mb-1">Formação / Especialidade Administrativa</label>
                            <input type="text" name="formacao" class="input-clinico border-indigo-200" placeholder="Ex: Psicologia Clínica, Gestão Hospitalar...">
                        </div>
                    </div>
                </div>

                <button type="submit" name="btn_cadastrar" class="w-full py-4 bg-indigo-700 hover:bg-indigo-800 text-white font-black text-sm uppercase tracking-widest rounded-xl shadow-xl shadow-indigo-600/30 transition-all mt-4 flex justify-center items-center gap-3">
                    <i class="fa-solid fa-paper-plane"></i> Enviar Solicitação de Cadastro
                </button>
            </form>

            <div class="mt-8 text-center border-t border-slate-100 pt-6">
                <a href="index.php" class="inline-flex items-center text-slate-500 font-bold hover:text-indigo-600 transition-colors"><i class="fa-solid fa-arrow-left mr-2"></i> Voltar ao Login Seguro</a>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            $('#select_estado').select2({
                placeholder: "Selecione seu Estado...",
                allowClear: true
            });
        });

        function alternarCampos() {
            const tipo = document.getElementById('select_tipo').value;
            const blocoDoenca = document.getElementById('bloco_doenca');
            const blocoFormacao = document.getElementById('bloco_formacao');

            if (tipo === 'Paciente') {
                blocoDoenca.classList.remove('hidden');
                blocoFormacao.classList.add('hidden');
            } else if (tipo !== '') {
                blocoDoenca.classList.add('hidden');
                blocoFormacao.classList.remove('hidden');
            }
        }
    </script>
</body>

</html>