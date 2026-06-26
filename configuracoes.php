<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');

$id_logado = $_SESSION['id'] ?? null;
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? '';

$mensagem = "";
$erro = "";

// BUSCA TODOS OS DADOS ATUAIS DO USUÁRIO LOGADO
$sql_usuario = "SELECT * FROM usuarios WHERE id = '$id_logado'";
$query_usuario = $conn->query($sql_usuario);
$dados = $query_usuario->fetch_assoc();

// Determinação de perfil para regras de visualização
$is_super = ($tipo_logado === 'Super_Usuario' || $tipo_logado === 'Super');
$is_coord = (!empty($tipo_logado) && strpos($tipo_logado, 'Coordenador') !== false);
$is_monitor = ($tipo_logado === 'Profissional' || $tipo_logado === 'Monitor');
$is_paciente = ($tipo_logado === 'Paciente');

if ($is_super) {
    $funcao_exibicao = "Super Usuário";
} elseif ($is_coord) {
    $funcao_exibicao = "Coordenador";
} elseif ($is_monitor) {
    $funcao_exibicao = "Monitor";
} else {
    $funcao_exibicao = "Paciente";
}

// PROCESSAMENTO DO FORMULÁRIO DE ATUALIZAÇÃO COMPLETA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_salvar'])) {
    $nome = trim($conn->real_escape_string($_POST['nome']));
    $email = trim($conn->real_escape_string($_POST['email']));
    $cpf = trim($conn->real_escape_string($_POST['cpf']));
    $telefone = trim($conn->real_escape_string($_POST['telefone']));
    $data_nascimento = trim($conn->real_escape_string($_POST['data_nascimento']));
    $estado = trim($conn->real_escape_string($_POST['estado']));
    $cidade = trim($conn->real_escape_string($_POST['cidade']));
    $endereco = trim($conn->real_escape_string($_POST['endereco']));
    $formacao = !$is_paciente ? trim($conn->real_escape_string($_POST['formacao'])) : '';
    $senha_nova = $_POST['senha'];

    // Validação básica de campos obrigatórios
    if (empty($nome) || empty($email)) {
        $erro = "Nome e E-mail são campos obrigatórios.";
    } else {
        // Monta a query base de atualização com todos os dados novos
        $sql_update = "UPDATE usuarios SET 
                        nome = '$nome', 
                        email = '$email', 
                        cpf = '$cpf', 
                        telefone = '$telefone', 
                        data_nascimento = " . (!empty($data_nascimento) ? "'$data_nascimento'" : "NULL") . ", 
                        estado = '$estado', 
                        cidade = '$cidade', 
                        endereco = '$endereco'";

        // Se não for paciente, atualiza também a formação profissional
        if (!$is_paciente) {
            $sql_update .= ", formacao = '$formacao'";
        }

        // Se digitou uma nova senha, inclui ela na atualização
        if (!empty($senha_nova)) {
            $sql_update .= ", senha = '$senha_nova'";
        }

        $sql_update .= " WHERE id = '$id_logado'";

        if ($conn->query($sql_update)) {
            $mensagem = "Seus dados foram atualizados com sucesso!";
            // Atualiza as variáveis de sessão imediatas para refletir no menu
            $_SESSION['nome'] = $nome;
            $nome_logado = $nome;

            // Recarrega os dados atualizados para exibir nos campos
            $query_usuario = $conn->query($sql_usuario);
            $dados = $query_usuario->fetch_assoc();
        } else {
            $erro = "Erro ao atualizar os dados no banco de dados: " . $conn->error;
        }
    }
}

// Define o caminho correto da foto de exibição para o menu lateral
$foto_atual = 'img/default-avatar.png';
if (!empty($dados['foto']) && file_exists($dados['foto'])) {
    $foto_atual = $dados['foto'];
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações da Conta - Saúde+</title>
    <link rel="stylesheet" href="estilo.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

    <div class="login-wrapper" style="display: flex; width: 100%; min-height: 100vh;">
        <aside id="sidebar" class="sidebar-sistema" style="width: 260px; background-color: #0f172a; color: white; padding: 20px; display: flex; flex-direction: column; flex-shrink: 0;">
            <div class="sidebar-header" style="text-align: center; margin-bottom: 30px; border-bottom: 1px solid #334155; padding-bottom: 15px;">
                <div style="width: 80px; height: 80px; margin: 0 auto 10px; border-radius: 50%; overflow: hidden; border: 3px solid #3b82f6;">
                    <img src="<?php echo $foto_atual; ?>?v=<?php echo time(); ?>" alt="Foto Perfil" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <h4 class="sidebar-txt" style="margin: 5px 0; font-size: 1rem; font-weight: 600; color: white;"><?php echo htmlspecialchars(ucwords(strtolower($nome_logado))); ?></h4>
                <span class="sidebar-txt" style="font-size: 0.75rem; background-color: #1e3a8a; padding: 3px 10px; border-radius: 20px; color: #93c5fd; font-weight: bold;"><?php echo $funcao_exibicao; ?></span>
            </div>

            <nav style="display: flex; flex-direction: column; gap: 8px; flex-grow: 1;">
                <a href="painel.php" class="nav-item" style="display: flex; align-items: center; gap: 12px; color: #cbd5e1; padding: 12px; border-radius: 8px; text-decoration: none;"><i class="fa-solid fa-chart-pie"></i> <span class="sidebar-txt">Painel Principal</span></a>

                <?php if (!$is_paciente): ?>
                    <a href="cadastrar_colaborador.php" class="nav-item" style="display: flex; align-items: center; gap: 12px; color: #cbd5e1; padding: 12px; border-radius: 8px; text-decoration: none;"><i class="fa-solid fa-user-plus"></i> <span class="sidebar-txt">Cadastrar Novo</span></a>
                    <a href="gerenciar_pacientes.php" class="nav-item" style="display: flex; align-items: center; gap: 12px; color: #cbd5e1; padding: 12px; border-radius: 8px; text-decoration: none;"><i class="fa-solid fa-user-injured"></i> <span class="sidebar-txt">Gerenciar Pacientes</span></a>
                <?php endif; ?>

                <?php if ($is_super || $is_coord): ?>
                    <a href="gerenciar_colaboradores.php" class="nav-item" style="display: flex; align-items: center; gap: 12px; color: #cbd5e1; padding: 12px; border-radius: 8px; text-decoration: none;"><i class="fa-solid fa-user-md"></i> <span class="sidebar-txt">Gerenciar Monitores</span></a>
                <?php endif; ?>

                <?php if ($is_paciente): ?>
                    <a href="responder_sono.php" class="nav-item" style="display: flex; align-items: center; gap: 12px; color: #cbd5e1; padding: 12px; border-radius: 8px; text-decoration: none;"><i class="fa-solid fa-clipboard-list"></i> <span class="sidebar-txt">Responder Escala</span></a>
                    <a href="meus_questionarios.php" class="nav-item" style="display: flex; align-items: center; gap: 12px; color: #cbd5e1; padding: 12px; border-radius: 8px; text-decoration: none;"><i class="fa-solid fa-clock-rotate-left"></i> <span class="sidebar-txt">Meus Resultados</span></a>
                <?php else: ?>
                    <a href="agenda.php" class="nav-item" style="display: flex; align-items: center; gap: 12px; color: #cbd5e1; padding: 12px; border-radius: 8px; text-decoration: none;"><i class="fa-solid fa-calendar-days"></i> <span class="sidebar-txt">Agenda Clínica</span></a>
                <?php endif; ?>

                <a href="perfil.php" class="nav-item active" style="display: flex; align-items: center; gap: 12px; color: white; background-color: #1e3a8a; padding: 12px; border-radius: 8px; text-decoration: none;"><i class="fa-solid fa-gears"></i> <span class="sidebar-txt">Configurações</span></a>
            </nav>

            <div style="border-top: 1px solid #334155; padding-top: 15px; margin-top: auto;">
                <a href="sair.php" style="display: flex; align-items: center; gap: 12px; color: #ef4444; padding: 12px; border-radius: 8px; text-decoration: none; font-weight: bold;"><i class="fa-solid fa-right-from-bracket"></i> <span class="sidebar-txt">Sair do Sistema</span></a>
            </div>
        </aside>

        <main style="flex: 1; padding: 40px; background-color: #f8fafc; overflow-y: auto;">

            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 2px solid #e2e8f0; padding-bottom: 15px;">
                <div>
                    <h2 style="color: #1e3a8a; margin: 0; font-size: 1.8rem; font-weight: 700;">Editar Dados Pessoais</h2>
                    <p style="color: #64748b; margin: 5px 0 0 0; font-size: 0.95rem;">Mantenha seus dados atualizados.</p>
                </div>
                <a href="perfil.php" style="padding: 12px 20px; background-color: #64748b; color: white; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 0.9rem; display: flex; align-items: center; gap: 8px;"><i class="fa-solid fa-arrow-left"></i> Voltar ao Perfil</a>
            </div>

            <?php if (!empty($mensagem)): ?>
                <div style="background-color: #dcfce7; color: #14532d; padding: 15px; border-radius: 10px; margin-bottom: 25px; font-weight: 600; border: 1px solid #bbf7d0;">
                    <i class="fa-solid fa-circle-check"></i> <?php echo $mensagem; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($erro)): ?>
                <div style="background-color: #fee2e2; color: #991b1b; padding: 15px; border-radius: 10px; margin-bottom: 25px; font-weight: 600; border: 1px solid #fca5a5;">
                    <i class="fa-solid fa-triangle-exclamation"></i> <?php echo $erro; ?>
                </div>
            <?php endif; ?>

            <div style="background: white; padding: 35px; border-radius: 16px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02); border: 1px solid #e2e8f0;">
                <form action="" method="POST" style="display: flex; flex-direction: column; gap: 25px;">

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">

                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 6px;">Nome Completo *</label>
                            <input type="text" name="nome" value="<?php echo htmlspecialchars($dados['nome']); ?>" required>
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 6px;">E-mail *</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($dados['email']); ?>" required>
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 6px;">CPF</label>
                            <input type="text" name="cpf" value="<?php echo htmlspecialchars($dados['cpf'] ?? ''); ?>" placeholder="000.000.000-00">
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 6px;">Celular</label>
                            <input type="text" name="telefone" value="<?php echo htmlspecialchars($dados['telefone'] ?? ''); ?>" placeholder="(00) 00000-0000">
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 6px;">Data de Nascimento</label>
                            <input type="date" name="data_nascimento" value="<?php echo htmlspecialchars($dados['data_nascimento'] ?? ''); ?>">
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 6px;">Estado (UF)</label>
                            <input type="text" name="estado" value="<?php echo htmlspecialchars($dados['estado'] ?? ''); ?>" placeholder="Ex: São Paulo">
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 6px;">Cidade</label>
                            <input type="text" name="cidade" value="<?php echo htmlspecialchars($dados['cidade'] ?? ''); ?>" placeholder="Ex: Campinas">
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 6px;">Nova Senha</label>
                            <input type="password" name="senha" placeholder="Deixe em branco para não alterar">
                        </div>

                        <?php if (!$is_paciente): ?>
                            <div style="grid-column: span 1; min-width: 100%;">
                                <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 6px;"><strong>Formação Profissional</strong></label>
                                <input type="text" name="formacao" value="<?php echo htmlspecialchars($dados['formacao'] ?? ''); ?>" placeholder="Ex: Especialista em Medicina do Sono">
                            </div>
                        <?php endif; ?>

                        <div style="grid-column: span 1; min-width: 100%;">
                            <label style="display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 6px;"><strong>Endereço Residencial Completo</strong></label>
                            <textarea name="endereco" rows="2" placeholder="Rua, Número, Bairro, Complemento..." style="width: 100%; padding: 14px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.95rem; resize: none;"><?php echo htmlspecialchars($dados['endereco'] ?? ''); ?></textarea>
                        </div>

                    </div>

                    <div style="border-top: 1px solid #e2e8f0; padding-top: 20px; display: flex; justify-content: flex-end;">
                        <button type="submit" name="btn_salvar" style="padding: 14px 35px; background-color: #1e3a8a; color: white; border: none; border-radius: 10px; font-weight: bold; font-size: 1rem; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: background 0.2s;"><i class="fa-solid fa-floppy-disk"></i> Salvar Alterações</button>
                    </div>

                </form>
            </div>

            <footer style="text-align: center; margin-top: 40px; border-top: 1px solid #e2e8f0; padding-top: 20px; font-size: 0.8rem; color: #64748b;">
                <p>&copy; 2026 <strong>Saúde+. Todos os direitos reservados.</strong></p>
                <div style="margin-top: 6px;">
                    <strong>Desenvolvido por:</strong>
                    <a href="https://github.com/cyntialara-star" target="_blank" style="color: #2563eb; text-decoration: none; font-weight: 600;">Lara Cyntia Nanque</a>,
                    <a href="https://github.com/marcianonee" target="_blank" style="color: #2563eb; text-decoration: none; font-weight: 600;">Marciano Bifa Có</a> e
                    <a href="https://www.linkedin.com/in/tuian-lemos-indami-3215b8299/" target="_blank" style="color: #2563eb; text-decoration: none; font-weight: 600;">Tuian Lemos Indami</a>
                </div>
            </footer>
        </main>
    </div>

</body>

</html>