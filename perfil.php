<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');

exigirPerfis([
    'Administrador_Global',
    'Super_Usuario',
    'Coordenador',
    'Monitor',
    'Paciente'
]);

$id_logado = (int)($_SESSION['id'] ?? 0);
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? '';

$mensagem_sucesso = "";
$mensagem_erro = "";

function h($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function gerarCsrfPerfil(): string
{
    if (empty($_SESSION['csrf_perfil'])) {
        $_SESSION['csrf_perfil'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_perfil'];
}

function validarCsrfPerfil(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf_perfil'])
        && hash_equals($_SESSION['csrf_perfil'], $_POST['csrf_token']);
}

function colunaExistePerfil(mysqli $conn, string $tabela, string $coluna): bool
{
    $sql = "SELECT COUNT(*) AS total
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND COLUMN_NAME = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("ss", $tabela, $coluna);
    $stmt->execute();

    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : ['total' => 0];

    $stmt->close();

    return (int)($row['total'] ?? 0) > 0;
}

function registrarAuditoriaPerfil(mysqli $conn, int $usuario_id, string $acao, string $detalhes): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'IP não identificado';

    $stmt = $conn->prepare("INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("isss", $usuario_id, $acao, $detalhes, $ip);
        $stmt->execute();
        $stmt->close();
    }
}

function buscarUsuarioLogado(mysqli $conn, int $id_logado): ?array
{
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE id = ? AND deleted_at IS NULL LIMIT 1");
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param("i", $id_logado);
    $stmt->execute();

    $res = $stmt->get_result();
    $dados = $res && $res->num_rows === 1 ? $res->fetch_assoc() : null;

    $stmt->close();

    return $dados;
}

$tem_formacao = colunaExistePerfil($conn, 'usuarios', 'formacao');

$dados = buscarUsuarioLogado($conn, $id_logado);

if (!$dados) {
    encerrarSessaoERedirecionar('Usuário não encontrado. Faça login novamente.');
}

$is_admin = ($tipo_logado === 'Administrador_Global');
$is_super = ($tipo_logado === 'Super_Usuario');
$is_coord = ($tipo_logado === 'Coordenador');
$is_monitor = ($tipo_logado === 'Monitor');
$is_paciente = ($tipo_logado === 'Paciente');

$funcao_exibicao = [
    'Administrador_Global' => 'Administrador Global',
    'Super_Usuario' => 'Super Usuário',
    'Coordenador' => 'Coordenador',
    'Monitor' => 'Monitor',
    'Paciente' => 'Paciente'
][$tipo_logado] ?? 'Usuário';

$cor_tema = [
    'Administrador_Global' => 'bg-purple-600',
    'Super_Usuario' => 'bg-rose-600',
    'Coordenador' => 'bg-amber-600',
    'Monitor' => 'bg-blue-600',
    'Paciente' => 'bg-emerald-500'
][$tipo_logado] ?? 'bg-slate-600';

$csrf_token = gerarCsrfPerfil();

/*
|--------------------------------------------------------------------------
| ATUALIZAÇÃO DOS DADOS DO PRÓPRIO PERFIL
|--------------------------------------------------------------------------
| Dados administrativos como CPF, data de nascimento, estado e cidade
| ficam somente leitura nesta tela. Mudança de área/estado deve ser feita
| por transferência administrativa.
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_salvar_perfil'])) {
    if (!validarCsrfPerfil()) {
        $mensagem_erro = "Requisição inválida. Atualize a página e tente novamente.";
    } else {
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $endereco = trim($_POST['endereco'] ?? '');
        $formacao = trim($_POST['formacao'] ?? '');

        $senha_atual = $_POST['senha_atual'] ?? '';
        $senha_nova = $_POST['senha_nova'] ?? '';
        $senha_confirmar = $_POST['senha_confirmar'] ?? '';

        if ($nome === '' || $email === '') {
            $mensagem_erro = "Nome e e-mail são campos obrigatórios.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $mensagem_erro = "Informe um e-mail válido.";
        } elseif (mb_strlen($nome) < 3) {
            $mensagem_erro = "O nome deve ter pelo menos 3 caracteres.";
        } else {
            $stmt_email = $conn->prepare("SELECT id FROM usuarios WHERE email = ? AND id <> ? AND deleted_at IS NULL LIMIT 1");
            if ($stmt_email) {
                $stmt_email->bind_param("si", $email, $id_logado);
                $stmt_email->execute();
                $res_email = $stmt_email->get_result();

                if ($res_email && $res_email->num_rows > 0) {
                    $mensagem_erro = "Este e-mail já está em uso por outro usuário.";
                }

                $stmt_email->close();
            }

            $senha_hash_nova = null;

            if ($mensagem_erro === '' && $senha_nova !== '') {
                if ($senha_atual === '') {
                    $mensagem_erro = "Informe sua senha atual para alterar a senha.";
                } elseif (!password_verify($senha_atual, $dados['senha'])) {
                    $mensagem_erro = "Senha atual incorreta.";
                } elseif (strlen($senha_nova) < 6) {
                    $mensagem_erro = "A nova senha deve ter pelo menos 6 caracteres.";
                } elseif ($senha_nova !== $senha_confirmar) {
                    $mensagem_erro = "A confirmação da nova senha não confere.";
                } else {
                    $senha_hash_nova = password_hash($senha_nova, PASSWORD_DEFAULT);
                }
            }

            if ($mensagem_erro === '') {
                if ($tem_formacao && !$is_paciente) {
                    if ($senha_hash_nova !== null) {
                        $stmt = $conn->prepare("UPDATE usuarios SET nome = ?, email = ?, telefone = ?, endereco = ?, formacao = ?, senha = ? WHERE id = ?");
                        $stmt->bind_param("ssssssi", $nome, $email, $telefone, $endereco, $formacao, $senha_hash_nova, $id_logado);
                    } else {
                        $stmt = $conn->prepare("UPDATE usuarios SET nome = ?, email = ?, telefone = ?, endereco = ?, formacao = ? WHERE id = ?");
                        $stmt->bind_param("sssssi", $nome, $email, $telefone, $endereco, $formacao, $id_logado);
                    }
                } else {
                    if ($senha_hash_nova !== null) {
                        $stmt = $conn->prepare("UPDATE usuarios SET nome = ?, email = ?, telefone = ?, endereco = ?, senha = ? WHERE id = ?");
                        $stmt->bind_param("sssssi", $nome, $email, $telefone, $endereco, $senha_hash_nova, $id_logado);
                    } else {
                        $stmt = $conn->prepare("UPDATE usuarios SET nome = ?, email = ?, telefone = ?, endereco = ? WHERE id = ?");
                        $stmt->bind_param("ssssi", $nome, $email, $telefone, $endereco, $id_logado);
                    }
                }

                if ($stmt && $stmt->execute()) {
                    $_SESSION['nome'] = $nome;
                    $nome_logado = $nome;
                    $mensagem_sucesso = "Seus dados foram atualizados com sucesso.";

                    registrarAuditoriaPerfil(
                        $conn,
                        $id_logado,
                        "Perfil atualizado",
                        $senha_hash_nova !== null ? "Atualizou dados do perfil e alterou a senha" : "Atualizou dados do perfil"
                    );

                    $dados = buscarUsuarioLogado($conn, $id_logado);
                } else {
                    $mensagem_erro = "Não foi possível atualizar os dados do perfil.";
                    error_log("Erro ao atualizar perfil: " . ($stmt ? $stmt->error : $conn->error));
                }

                if (isset($stmt) && $stmt) {
                    $stmt->close();
                }
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| UPLOAD SEGURO DE FOTO DE PERFIL
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_upload_foto'])) {
    if (!validarCsrfPerfil()) {
        $mensagem_erro = "Requisição inválida para upload de foto.";
    } elseif (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        $mensagem_erro = "Não foi possível enviar a foto.";
    } else {
        $arquivo = $_FILES['foto'];
        $tamanho_maximo = 2 * 1024 * 1024; // 2 MB
        $permitidos = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if ($arquivo['size'] > $tamanho_maximo) {
            $mensagem_erro = "A foto deve ter no máximo 2 MB.";
        } elseif (!is_uploaded_file($arquivo['tmp_name'])) {
            $mensagem_erro = "Upload inválido.";
        } else {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? finfo_file($finfo, $arquivo['tmp_name']) : '';
            if ($finfo) {
                finfo_close($finfo);
            }

            $info_imagem = @getimagesize($arquivo['tmp_name']);

            if (!isset($permitidos[$mime]) || $info_imagem === false) {
                $mensagem_erro = "Envie apenas imagens JPG, PNG ou WEBP.";
            } else {
                $diretorio = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'perfis';

                if (!is_dir($diretorio)) {
                    mkdir($diretorio, 0755, true);
                }

                $extensao = $permitidos[$mime];
                $novo_nome = 'perfil_' . $id_logado . '_' . bin2hex(random_bytes(8)) . '.' . $extensao;
                $destino_absoluto = $diretorio . DIRECTORY_SEPARATOR . $novo_nome;
                $destino_banco = 'uploads/perfis/' . $novo_nome;

                if (move_uploaded_file($arquivo['tmp_name'], $destino_absoluto)) {
                    @chmod($destino_absoluto, 0644);

                    $stmt = $conn->prepare("UPDATE usuarios SET foto = ? WHERE id = ?");
                    if ($stmt) {
                        $stmt->bind_param("si", $destino_banco, $id_logado);
                        $stmt->execute();
                        $stmt->close();

                        if (!empty($dados['foto']) && str_starts_with($dados['foto'], 'uploads/perfis/') && file_exists($dados['foto'])) {
                            @unlink($dados['foto']);
                        }

                        registrarAuditoriaPerfil($conn, $id_logado, "Foto de perfil atualizada", "Alterou a foto de perfil");
                        header("Location: perfil.php?foto=ok");
                        exit();
                    }

                    $mensagem_erro = "Não foi possível salvar a foto no banco.";
                } else {
                    $mensagem_erro = "Não foi possível mover o arquivo enviado.";
                }
            }
        }
    }
}

if (isset($_GET['foto']) && $_GET['foto'] === 'ok') {
    $mensagem_sucesso = "Foto de perfil atualizada com sucesso.";
}

$dados = buscarUsuarioLogado($conn, $id_logado);

$foto_atual = 'img/default-avatar.png';
if (!empty($dados['foto']) && file_exists($dados['foto'])) {
    $foto_atual = $dados['foto'];
}

$qtd_nao_lidas = 0;
$stmt_not = $conn->prepare("SELECT COUNT(id) AS total FROM notificacoes WHERE destinatario_id = ? AND lida = 0");
if ($stmt_not) {
    $stmt_not->bind_param("i", $id_logado);
    $stmt_not->execute();
    $res_not = $stmt_not->get_result();
    $qtd_nao_lidas = (int)(($res_not && $res_not->num_rows > 0) ? $res_not->fetch_assoc()['total'] : 0);
    $stmt_not->close();
}

$pendentes = 0;
if ($is_admin) {
    $res_pend = $conn->query("SELECT COUNT(id) AS total FROM usuarios WHERE status = 'PENDENTE' AND deleted_at IS NULL");
    $pendentes = $res_pend ? (int)$res_pend->fetch_assoc()['total'] : 0;
}

$estado_readonly_info = "Estado, cidade, CPF e data de nascimento são dados cadastrais/administrativos. Para mudar área/estado, use a transferência administrativa.";
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #475569;
            border-radius: 999px;
        }

        .input-perfil:disabled,
        .input-perfil[readonly] {
            background-color: #f1f5f9;
            color: #64748b;
            border-color: #e2e8f0;
            cursor: not-allowed;
        }

        .input-perfil.editavel:not(:disabled) {
            background-color: #ffffff;
            color: #0f172a;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.10);
        }
    </style>
</head>

<body class="flex min-h-screen bg-slate-50 text-slate-800 relative">

    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden backdrop-blur-sm"></div>

    <aside id="sidebar" class="w-[280px] bg-slate-900 text-slate-300 flex flex-col h-screen shadow-2xl fixed left-0 top-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 shrink-0">
        <div class="p-4 flex justify-end md:hidden">
            <button id="btn-close-menu" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark text-2xl"></i>
            </button>
        </div>

        <div class="text-center mt-6 mb-4 px-4">
            <img src="<?php echo h($foto_atual); ?>?v=<?php echo time(); ?>" class="w-16 h-16 mx-auto rounded-full border-2 border-slate-500 object-cover mb-2 shadow-lg">
            <h4 class="text-white text-sm font-semibold"><?php echo h(ucwords(strtolower($nome_logado))); ?></h4>
            <span class="text-[10px] <?php echo h($cor_tema); ?> text-white px-3 py-1 rounded-full font-bold uppercase mt-1 inline-block tracking-wider">
                <?php echo h($funcao_exibicao); ?>
            </span>
        </div>

        <nav class="p-4 flex flex-col gap-2 flex-1 overflow-y-auto custom-scrollbar">
            <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                <i class="fa-solid fa-house w-5"></i> <span>Dashboard</span>
            </a>

            <a href="notificacoes.php" class="flex items-center justify-between px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition">
                <div class="flex items-center gap-3"><i class="fa-solid fa-bell w-5"></i> <span>Notificações</span></div>
                <?php if ($qtd_nao_lidas > 0): ?>
                    <span class="bg-rose-500 text-white text-[10px] font-black px-2 py-0.5 rounded-full"><?php echo $qtd_nao_lidas; ?></span>
                <?php endif; ?>
            </a>

            <?php if ($is_admin): ?>
                <div class="text-xs font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Gestão Nacional</div>
                <a href="gerenciar_usuarios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-users-gear w-5"></i> <span>Usuários</span></a>
                <a href="auditoria.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-list-check w-5"></i> <span>Auditoria</span></a>
                <a href="relatorios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-file-invoice w-5"></i> <span>Relatórios</span></a>
            <?php endif; ?>

            <?php if ($is_super || $is_coord || $is_monitor): ?>
                <div class="text-xs font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Operacional Clínico</div>
                <a href="gerenciar_pacientes.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-bed-pulse w-5"></i> <span>Pacientes</span></a>
                <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-calendar-check w-5"></i> <span>Agenda</span></a>
                <a href="relatorios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-chart-line w-5"></i> <span>Relatórios</span></a>
            <?php endif; ?>

            <?php if ($is_paciente): ?>
                <div class="text-xs font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Saúde Pessoal</div>
                <a href="responder_sono.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-clipboard-list w-5"></i> <span>Questionários</span></a>
                <a href="meus_questionarios.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-clock-rotate-left w-5"></i> <span>Meus Resultados</span></a>
                <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-calendar-check w-5"></i> <span>Minha Agenda</span></a>
            <?php endif; ?>

            <div class="text-xs font-black text-slate-500 uppercase tracking-widest mt-4 mb-2 px-4">Conta</div>
            <a href="perfil.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-blue-600 text-white font-bold shadow-md"><i class="fa-solid fa-user-pen w-5"></i> <span>Meu Perfil</span></a>
        </nav>

        <div class="p-4 border-t border-slate-800">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-rose-400 hover:bg-rose-500/10 transition font-bold">
                <i class="fa-solid fa-arrow-right-from-bracket w-5"></i> <span>Sair com Segurança</span>
            </a>
        </div>
    </aside>

    <main class="flex-1 w-full min-h-screen p-4 md:p-8 md:ml-[280px] overflow-y-auto">
        <header class="flex justify-between items-center mb-8 bg-white md:bg-transparent p-4 md:p-0 rounded-2xl md:rounded-none shadow-sm md:shadow-none border border-slate-200 md:border-none">
            <div class="flex items-center gap-4">
                <button id="btn-open-menu" class="md:hidden text-slate-700 hover:text-blue-600 focus:outline-none bg-slate-100 p-2 rounded-lg">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <div>
                    <h1 class="text-2xl md:text-3xl font-black text-slate-800 tracking-tight">Configurações de Perfil</h1>
                    <p class="text-slate-500 font-medium mt-1 hidden sm:block">Gerencie os dados básicos da sua conta com segurança.</p>
                </div>
            </div>
        </header>

        <?php if (!empty($mensagem_sucesso)): ?>
            <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl font-bold mb-6 border border-emerald-200 flex items-start gap-3 shadow-sm">
                <i class="fa-solid fa-circle-check text-xl mt-0.5"></i>
                <span><?php echo h($mensagem_sucesso); ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($mensagem_erro)): ?>
            <div class="bg-rose-50 text-rose-700 p-4 rounded-xl font-bold mb-6 border border-rose-200 flex items-start gap-3 shadow-sm">
                <i class="fa-solid fa-triangle-exclamation text-xl mt-0.5"></i>
                <span><?php echo h($mensagem_erro); ?></span>
            </div>
        <?php endif; ?>

        <div class="bg-white p-5 md:p-8 rounded-2xl border border-slate-200 shadow-sm max-w-5xl">
            <div class="flex flex-col sm:flex-row items-center gap-6 border-b border-slate-200 pb-8 mb-8">
                <div class="relative w-32 h-32 rounded-full overflow-hidden border-4 border-slate-100 shadow-lg group shrink-0">
                    <img src="<?php echo h($foto_atual); ?>?v=<?php echo time(); ?>" alt="Avatar" class="w-full h-full object-cover">
                    <form method="POST" enctype="multipart/form-data" class="absolute inset-0 bg-slate-900/70 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300 cursor-pointer">
                        <input type="hidden" name="csrf_token" value="<?php echo h($csrf_token); ?>">
                        <input type="hidden" name="acao_upload_foto" value="1">
                        <label class="w-full h-full flex flex-col items-center justify-center text-white text-xs font-bold cursor-pointer gap-1">
                            <i class="fa-solid fa-camera text-xl"></i>
                            <span class="text-center px-2">Alterar Foto</span>
                            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="this.form.submit()">
                        </label>
                    </form>
                </div>

                <div class="text-center sm:text-left">
                    <h3 class="text-2xl font-black text-slate-800 mb-1"><?php echo h(ucwords(strtolower($dados['nome']))); ?></h3>
                    <p class="text-slate-500 font-medium mb-3"><i class="fa-regular fa-envelope mr-1"></i> <?php echo h($dados['email']); ?></p>
                    <span class="text-xs <?php echo h($cor_tema); ?> text-white px-4 py-1.5 rounded-full font-bold uppercase tracking-widest shadow-sm">
                        <i class="fa-solid fa-shield-halved mr-1"></i> <?php echo h($funcao_exibicao); ?>
                    </span>
                    <p class="text-xs text-slate-400 mt-3 max-w-xl"><?php echo h($estado_readonly_info); ?></p>
                </div>
            </div>

            <form action="" method="POST" class="space-y-6">
                <input type="hidden" name="csrf_token" value="<?php echo h($csrf_token); ?>">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Nome Completo *</label>
                        <input type="text" name="nome" value="<?php echo h($dados['nome']); ?>" required disabled class="input-perfil editavel w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">E-mail / Login *</label>
                        <input type="email" name="email" value="<?php echo h($dados['email']); ?>" required disabled class="input-perfil editavel w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">CPF</label>
                        <input type="text" value="<?php echo h($dados['cpf'] ?? ''); ?>" readonly class="input-perfil w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Telefone / WhatsApp</label>
                        <input type="text" name="telefone" value="<?php echo h($dados['telefone'] ?? ''); ?>" placeholder="(00) 00000-0000" disabled class="input-perfil editavel w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Data de Nascimento</label>
                        <input type="date" value="<?php echo h($dados['data_nascimento'] ?? ''); ?>" readonly class="input-perfil w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Estado / UF</label>
                        <input type="text" value="<?php echo h($dados['estado'] ?? ''); ?>" readonly class="input-perfil w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Cidade</label>
                        <input type="text" value="<?php echo h($dados['cidade'] ?? ''); ?>" readonly class="input-perfil w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                    </div>

                    <?php if ($tem_formacao && !$is_paciente): ?>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Formação / Especialidade</label>
                            <input type="text" name="formacao" value="<?php echo h($dados['formacao'] ?? ''); ?>" disabled class="input-perfil editavel w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none">
                        </div>
                    <?php endif; ?>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Endereço</label>
                        <textarea name="endereco" rows="2" placeholder="Rua, número, bairro..." disabled class="input-perfil editavel w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none resize-none"><?php echo h($dados['endereco'] ?? ''); ?></textarea>
                    </div>

                    <div class="md:col-span-2 border-t border-slate-200 pt-6 mt-2">
                        <h4 class="font-black text-slate-800 mb-1">Alteração de senha</h4>
                        <p class="text-xs text-slate-500 mb-4">Preencha estes campos somente se desejar trocar sua senha.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Senha atual</label>
                        <input type="password" name="senha_atual" placeholder="Obrigatória para trocar senha" disabled class="input-perfil editavel w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none" autocomplete="current-password">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Nova senha</label>
                        <input type="password" name="senha_nova" placeholder="Mínimo de 6 caracteres" disabled class="input-perfil editavel w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none" autocomplete="new-password">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Confirmar nova senha</label>
                        <input type="password" name="senha_confirmar" placeholder="Repita a nova senha" disabled class="input-perfil editavel w-full px-4 py-3 border rounded-xl text-sm transition-all outline-none" autocomplete="new-password">
                    </div>
                </div>

                <div class="border-t border-slate-200 pt-6 mt-8 flex flex-col sm:flex-row justify-end gap-3">
                    <button type="button" id="btn-cancelar-edicao" class="hidden bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 px-8 rounded-xl transition">
                        Cancelar
                    </button>

                    <button type="button" id="btn-editar-dados" class="bg-slate-800 hover:bg-slate-900 text-white font-bold py-3 px-8 rounded-xl transition shadow-md flex items-center justify-center gap-2">
                        <i class="fa-solid fa-user-pen"></i> Editar Meus Dados
                    </button>

                    <button type="submit" name="btn_salvar_perfil" id="btn-salvar-dados" class="hidden bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-xl transition shadow-md shadow-blue-200 items-center justify-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i> Salvar Alterações
                    </button>
                </div>
            </form>
        </div>

        <footer class="text-center mt-12 pt-6 border-t border-slate-200 text-xs text-slate-500">
            <p>&copy; 2026 <strong>Todos os direitos reservados.</strong></p>
            <div class="mt-2 text-slate-400">
                <strong>Desenvolvido por:</strong>
                <a href="https://github.com/cyntialara-star" target="_blank" rel="noopener" class="text-blue-600 hover:text-blue-800 font-bold transition">Lara Cyntia Nanque</a>,
                <a href="https://github.com/marcianonee" target="_blank" rel="noopener" class="text-blue-600 hover:text-blue-800 font-bold transition">Marciano Bifa Có</a> e
                <a href="https://www.linkedin.com/in/tuian-lemos-indami-3215b8299/" target="_blank" rel="noopener" class="text-blue-600 hover:text-blue-800 font-bold transition">Tuian Indami</a>
            </div>
        </footer>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const btnOpen = document.getElementById('btn-open-menu');
            const btnClose = document.getElementById('btn-close-menu');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');

            function toggleMenu() {
                sidebar.classList.toggle('-translate-x-full');
                overlay.classList.toggle('hidden');
                document.body.classList.toggle('overflow-hidden');
            }

            btnOpen?.addEventListener('click', toggleMenu);
            btnClose?.addEventListener('click', toggleMenu);
            overlay?.addEventListener('click', toggleMenu);

            const btnEditar = document.getElementById('btn-editar-dados');
            const btnSalvar = document.getElementById('btn-salvar-dados');
            const btnCancelar = document.getElementById('btn-cancelar-edicao');
            const camposEditaveis = document.querySelectorAll('.input-perfil.editavel');

            btnEditar?.addEventListener('click', function() {
                camposEditaveis.forEach(campo => campo.removeAttribute('disabled'));

                btnEditar.classList.add('hidden');
                btnSalvar.classList.remove('hidden');
                btnSalvar.classList.add('flex');
                btnCancelar.classList.remove('hidden');
            });

            btnCancelar?.addEventListener('click', function() {
                window.location.href = 'perfil.php';
            });
        });
    </script>
</body>

</html>