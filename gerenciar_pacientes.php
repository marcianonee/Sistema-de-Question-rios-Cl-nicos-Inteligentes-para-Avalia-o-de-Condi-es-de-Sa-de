<?php

declare(strict_types=1);

require_once('conexao.php');
require_once('proteger.php');

/*
|--------------------------------------------------------------------------
| GERENCIAR PACIENTES
|--------------------------------------------------------------------------
| Perfis permitidos:
| - Administrador_Global
| - Super_Usuario
| - Coordenador
| - Monitor
|
| Paciente NÃO pode acessar esta tela.
*/

exigirPerfis([
    'Administrador_Global',
    'Super_Usuario',
    'Coordenador',
    'Monitor'
]);

$id_logado = (int)($_SESSION['id'] ?? 0);
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? '';

$is_admin = ($tipo_logado === 'Administrador_Global');
$mensagem = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

function h($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

function mensagemAlerta(string $tipo, string $texto): string
{
    $classes = [
        'sucesso' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'erro' => 'bg-rose-50 text-rose-700 border-rose-200',
        'info' => 'bg-blue-50 text-blue-700 border-blue-200',
        'aviso' => 'bg-amber-50 text-amber-700 border-amber-200'
    ];

    $icones = [
        'sucesso' => 'fa-check-circle',
        'erro' => 'fa-triangle-exclamation',
        'info' => 'fa-circle-info',
        'aviso' => 'fa-circle-exclamation'
    ];

    $classe = $classes[$tipo] ?? $classes['info'];
    $icone = $icones[$tipo] ?? $icones['info'];

    return "<div class='{$classe} border p-4 rounded-2xl mb-6 font-semibold flex items-start gap-3'>
                <i class='fa-solid {$icone} mt-0.5'></i>
                <span>" . h($texto) . "</span>
            </div>";
}

function registrarAuditoriaPacientes(mysqli $conn, int $usuario_id, string $acao, string $detalhes): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'IP não identificado';

    $stmt = $conn->prepare("INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES (?, ?, ?, ?)");
    if (!$stmt) {
        return;
    }

    $stmt->bind_param("isss", $usuario_id, $acao, $detalhes, $ip);
    $stmt->execute();
    $stmt->close();
}

function validarDataNascimento(?string $data): ?string
{
    $data = trim((string)$data);

    if ($data === '') {
        return null;
    }

    $partes = explode('-', $data);

    if (count($partes) !== 3) {
        return null;
    }

    [$ano, $mes, $dia] = $partes;

    if (!checkdate((int)$mes, (int)$dia, (int)$ano)) {
        return null;
    }

    if (strtotime($data) > strtotime(date('Y-m-d'))) {
        return null;
    }

    return $data;
}

function limparTexto(string $valor, int $limite = 255): string
{
    $valor = trim($valor);
    $valor = preg_replace('/\s+/', ' ', $valor);
    return mb_substr($valor, 0, $limite, 'UTF-8');
}

function validarDadosPaciente(array $dados): array
{
    $erros = [];

    if (mb_strlen($dados['nome'], 'UTF-8') < 3) {
        $erros[] = 'Informe o nome completo do paciente.';
    }

    if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido.';
    }

    if ($dados['estado'] === '') {
        $erros[] = 'Informe o estado/UF do paciente.';
    }

    if ($dados['data_nascimento_original'] !== '' && $dados['data_nascimento'] === null) {
        $erros[] = 'Informe uma data de nascimento válida.';
    }

    return $erros;
}

function bindDinamico(mysqli_stmt $stmt, string $tipos, array &$valores): bool
{
    $referencias = [];

    foreach ($valores as $chave => &$valor) {
        $referencias[$chave] = &$valor;
    }

    return $stmt->bind_param($tipos, ...$referencias);
}

/*
|--------------------------------------------------------------------------
| Busca todos os IDs abaixo do usuário logado na hierarquia.
| Exemplo:
| Super_Usuario -> Coordenadores -> Monitores -> Pacientes
| Coordenador -> Monitores -> Pacientes
| Monitor -> Pacientes
|--------------------------------------------------------------------------
*/
function obterIdsHierarquia(mysqli $conn, int $usuario_id): array
{
    $ids = [$usuario_id];
    $fila = [$usuario_id];
    $visitados = [];

    $stmt = $conn->prepare("SELECT id FROM usuarios WHERE superior_id = ? AND deleted_at IS NULL");

    if (!$stmt) {
        return $ids;
    }

    while (!empty($fila)) {
        $atual = array_shift($fila);

        if (isset($visitados[$atual])) {
            continue;
        }

        $visitados[$atual] = true;

        $stmt->bind_param("i", $atual);
        $stmt->execute();
        $resultado = $stmt->get_result();

        while ($row = $resultado->fetch_assoc()) {
            $id_encontrado = (int)$row['id'];

            if (!in_array($id_encontrado, $ids, true)) {
                $ids[] = $id_encontrado;
                $fila[] = $id_encontrado;
            }
        }
    }

    $stmt->close();

    return $ids;
}

function pacientePertenceAoEscopo(mysqli $conn, int $paciente_id, int $usuario_logado_id, string $tipo_logado): bool
{
    if ($tipo_logado === 'Administrador_Global') {
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE id = ? AND tipo = 'Paciente' AND deleted_at IS NULL LIMIT 1");
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("i", $paciente_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $permitido = ($resultado->num_rows === 1);
        $stmt->close();

        return $permitido;
    }

    $ids_permitidos = obterIdsHierarquia($conn, $usuario_logado_id);

    if (empty($ids_permitidos)) {
        return false;
    }

    $placeholders = implode(',', array_fill(0, count($ids_permitidos), '?'));
    $tipos = 'i' . str_repeat('i', count($ids_permitidos));
    $valores = array_merge([$paciente_id], $ids_permitidos);

    $sql = "SELECT id 
            FROM usuarios 
            WHERE id = ? 
              AND tipo = 'Paciente' 
              AND deleted_at IS NULL 
              AND superior_id IN ($placeholders)
            LIMIT 1";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return false;
    }

    bindDinamico($stmt, $tipos, $valores);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $permitido = ($resultado->num_rows === 1);

    $stmt->close();

    return $permitido;
}

function emailJaExiste(mysqli $conn, string $email, ?int $ignorar_id = null): bool
{
    if ($ignorar_id !== null) {
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = ? AND id <> ? AND deleted_at IS NULL LIMIT 1");
        if (!$stmt) {
            return true;
        }

        $stmt->bind_param("si", $email, $ignorar_id);
    } else {
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = ? AND deleted_at IS NULL LIMIT 1");
        if (!$stmt) {
            return true;
        }

        $stmt->bind_param("s", $email);
    }

    $stmt->execute();
    $resultado = $stmt->get_result();
    $existe = ($resultado->num_rows > 0);
    $stmt->close();

    return $existe;
}

function coletarDadosPacientePost(): array
{
    $data_original = trim($_POST['data_nascimento'] ?? '');

    return [
        'nome' => limparTexto($_POST['nome'] ?? '', 150),
        'email' => strtolower(limparTexto($_POST['email'] ?? '', 180)),
        'cpf' => limparTexto($_POST['cpf'] ?? '', 20),
        'telefone' => limparTexto($_POST['telefone'] ?? '', 30),
        'data_nascimento_original' => $data_original,
        'data_nascimento' => validarDataNascimento($data_original),
        'estado' => strtoupper(limparTexto($_POST['estado'] ?? '', 50)),
        'cidade' => limparTexto($_POST['cidade'] ?? '', 120),
        'endereco' => limparTexto($_POST['endereco'] ?? '', 255),
        'doenca' => limparTexto($_POST['doenca'] ?? '', 255),
    ];
}

/*
|--------------------------------------------------------------------------
| AÇÕES POST
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token_recebido = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token_recebido)) {
        $mensagem = mensagemAlerta('erro', 'Requisição inválida. Atualize a página e tente novamente.');
    } else {
        $acao = $_POST['acao'] ?? '';

        if ($acao === 'cadastrar') {
            $dados = coletarDadosPacientePost();
            $erros = validarDadosPaciente($dados);

            if (!empty($erros)) {
                $mensagem = mensagemAlerta('erro', implode(' ', $erros));
            } elseif (emailJaExiste($conn, $dados['email'])) {
                $mensagem = mensagemAlerta('erro', 'Já existe um usuário ativo cadastrado com este e-mail.');
            } else {
                $senha_padrao = password_hash('12345', PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    "INSERT INTO usuarios 
                    (nome, email, senha, cpf, telefone, data_nascimento, estado, cidade, endereco, doenca, tipo, status, superior_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Paciente', 'ATIVO', ?)"
                );

                if (!$stmt) {
                    $mensagem = mensagemAlerta('erro', 'Não foi possível preparar o cadastro do paciente.');
                } else {
                    $stmt->bind_param(
                        "ssssssssssi",
                        $dados['nome'],
                        $dados['email'],
                        $senha_padrao,
                        $dados['cpf'],
                        $dados['telefone'],
                        $dados['data_nascimento'],
                        $dados['estado'],
                        $dados['cidade'],
                        $dados['endereco'],
                        $dados['doenca'],
                        $id_logado
                    );

                    if ($stmt->execute()) {
                        registrarAuditoriaPacientes(
                            $conn,
                            $id_logado,
                            'Cadastro de Paciente',
                            'Paciente cadastrado: ' . $dados['nome'] . ' (' . $dados['email'] . ')'
                        );

                        $mensagem = mensagemAlerta('sucesso', 'Paciente cadastrado com sucesso.');
                    } else {
                        $mensagem = mensagemAlerta('erro', 'Não foi possível cadastrar o paciente.');
                    }

                    $stmt->close();
                }
            }
        }

        if ($acao === 'editar') {
            $id_edit = (int)($_POST['id_edit'] ?? 0);
            $dados = coletarDadosPacientePost();
            $erros = validarDadosPaciente($dados);

            if ($id_edit <= 0) {
                $mensagem = mensagemAlerta('erro', 'Paciente inválido.');
            } elseif (!pacientePertenceAoEscopo($conn, $id_edit, $id_logado, $tipo_logado)) {
                $mensagem = mensagemAlerta('erro', 'Você não tem permissão para editar este paciente.');
            } elseif (!empty($erros)) {
                $mensagem = mensagemAlerta('erro', implode(' ', $erros));
            } elseif (emailJaExiste($conn, $dados['email'], $id_edit)) {
                $mensagem = mensagemAlerta('erro', 'Já existe outro usuário ativo cadastrado com este e-mail.');
            } else {
                $stmt = $conn->prepare(
                    "UPDATE usuarios SET
                        nome = ?,
                        email = ?,
                        cpf = ?,
                        telefone = ?,
                        data_nascimento = ?,
                        estado = ?,
                        cidade = ?,
                        endereco = ?,
                        doenca = ?
                     WHERE id = ?
                       AND tipo = 'Paciente'
                       AND deleted_at IS NULL"
                );

                if (!$stmt) {
                    $mensagem = mensagemAlerta('erro', 'Não foi possível preparar a atualização do paciente.');
                } else {
                    $stmt->bind_param(
                        "sssssssssi",
                        $dados['nome'],
                        $dados['email'],
                        $dados['cpf'],
                        $dados['telefone'],
                        $dados['data_nascimento'],
                        $dados['estado'],
                        $dados['cidade'],
                        $dados['endereco'],
                        $dados['doenca'],
                        $id_edit
                    );

                    if ($stmt->execute()) {
                        registrarAuditoriaPacientes(
                            $conn,
                            $id_logado,
                            'Edição de Paciente',
                            'Paciente atualizado. ID: ' . $id_edit . ' - ' . $dados['nome']
                        );

                        $mensagem = mensagemAlerta('info', 'Paciente atualizado com sucesso.');
                    } else {
                        $mensagem = mensagemAlerta('erro', 'Não foi possível atualizar o paciente.');
                    }

                    $stmt->close();
                }
            }
        }

        if ($acao === 'excluir') {
            $id_excluir = (int)($_POST['id_excluir'] ?? 0);

            if ($id_excluir <= 0) {
                $mensagem = mensagemAlerta('erro', 'Paciente inválido.');
            } elseif (!pacientePertenceAoEscopo($conn, $id_excluir, $id_logado, $tipo_logado)) {
                $mensagem = mensagemAlerta('erro', 'Você não tem permissão para excluir este paciente.');
            } else {
                /*
                |----------------------------------------------------------------------
                | Exclusão lógica:
                | Mantém o histórico clínico, prontuários, auditoria e rastreabilidade.
                |----------------------------------------------------------------------
                */
                $stmt = $conn->prepare(
                    "UPDATE usuarios
                     SET status = 'INATIVO',
                         deleted_at = NOW()
                     WHERE id = ?
                       AND tipo = 'Paciente'
                       AND deleted_at IS NULL"
                );

                if (!$stmt) {
                    $mensagem = mensagemAlerta('erro', 'Não foi possível preparar a exclusão do paciente.');
                } else {
                    $stmt->bind_param("i", $id_excluir);

                    if ($stmt->execute()) {
                        registrarAuditoriaPacientes(
                            $conn,
                            $id_logado,
                            'Exclusão lógica de Paciente',
                            'Paciente inativado. ID: ' . $id_excluir
                        );

                        $mensagem = mensagemAlerta('aviso', 'Paciente inativado com sucesso. O histórico foi preservado.');
                    } else {
                        $mensagem = mensagemAlerta('erro', 'Não foi possível inativar o paciente.');
                    }

                    $stmt->close();
                }
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| LISTAGEM DOS PACIENTES
|--------------------------------------------------------------------------
*/
$pacientes = [];

if ($is_admin) {
    $stmt = $conn->prepare(
        "SELECT p.id, p.nome, p.email, p.cpf, p.telefone, p.data_nascimento, p.estado, p.cidade, p.endereco, p.doenca, p.status, p.superior_id,
                sup.nome AS superior_nome,
                sup.tipo AS superior_tipo
         FROM usuarios p
         LEFT JOIN usuarios sup ON p.superior_id = sup.id
         WHERE p.tipo = 'Paciente'
           AND p.deleted_at IS NULL
         ORDER BY p.nome ASC"
    );

    if ($stmt) {
        $stmt->execute();
        $resultado = $stmt->get_result();
        $pacientes = $resultado->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
} else {
    $ids_permitidos = obterIdsHierarquia($conn, $id_logado);
    $placeholders = implode(',', array_fill(0, count($ids_permitidos), '?'));

    $sql = "SELECT p.id, p.nome, p.email, p.cpf, p.telefone, p.data_nascimento, p.estado, p.cidade, p.endereco, p.doenca, p.status, p.superior_id,
                   sup.nome AS superior_nome,
                   sup.tipo AS superior_tipo
            FROM usuarios p
            LEFT JOIN usuarios sup ON p.superior_id = sup.id
            WHERE p.tipo = 'Paciente'
              AND p.deleted_at IS NULL
              AND p.superior_id IN ($placeholders)
            ORDER BY p.nome ASC";

    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $tipos = str_repeat('i', count($ids_permitidos));
        $valores = $ids_permitidos;

        bindDinamico($stmt, $tipos, $valores);

        $stmt->execute();
        $resultado = $stmt->get_result();
        $pacientes = $resultado->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

$total_registos = count($pacientes);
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
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #eef6ff 45%, #ecfeff 100%);
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #94a3b8;
            border-radius: 10px;
        }

        .input-focus:focus {
            border-color: #0891b2;
            box-shadow: 0 0 0 4px rgba(8, 145, 178, 0.12);
        }
    </style>
</head>

<body class="flex min-h-screen text-slate-800">

    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden backdrop-blur-sm transition-opacity"></div>

    <aside id="sidebar" class="w-[280px] bg-[#0f172a] text-slate-300 p-6 flex flex-col h-screen shrink-0 fixed left-0 top-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 shadow-2xl md:shadow-xl">
        <button id="btn-close-menu" class="absolute top-4 right-4 text-slate-400 hover:text-white md:hidden">
            <i class="fa-solid fa-xmark text-2xl"></i>
        </button>

        <div class="text-center mb-8 mt-4 md:mt-0">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-cyan-500/15 text-cyan-300 flex items-center justify-center text-2xl mb-3">
                <i class="fa-solid fa-bed-pulse"></i>
            </div>
            <h4 class="text-white font-bold leading-tight"><?php echo h($nome_logado); ?></h4>
            <p class="text-xs text-slate-400 mt-1"><?php echo h(str_replace('_', ' ', $tipo_logado)); ?></p>
        </div>

        <nav class="flex flex-col gap-2">
            <a href="painel.php" class="p-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold transition flex items-center gap-3">
                <i class="fa-solid fa-arrow-left w-5"></i>
                <span>Voltar ao Dashboard</span>
            </a>

            <button onclick="abrirCadastro()" class="p-3 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white font-bold transition flex items-center gap-3 text-left">
                <i class="fa-solid fa-user-plus w-5"></i>
                <span>Novo Paciente</span>
            </button>
        </nav>

        <div class="mt-auto pt-6 border-t border-slate-800">
            <a href="sair.php" class="p-3 rounded-xl text-rose-400 hover:bg-rose-500/10 transition font-bold flex items-center gap-3">
                <i class="fa-solid fa-arrow-right-from-bracket w-5"></i>
                <span>Sair</span>
            </a>
        </div>
    </aside>

    <main class="flex-1 w-full min-h-screen p-4 md:p-8 md:ml-[280px] overflow-y-auto">

        <header class="flex items-center gap-4 mb-6 md:hidden">
            <button id="btn-open-menu" class="text-slate-700 bg-white p-2.5 rounded-xl shadow-sm border border-slate-200">
                <i class="fa-solid fa-bars text-xl"></i>
            </button>
            <div>
                <h1 class="text-2xl font-black text-slate-900">Pacientes</h1>
                <p class="text-xs text-slate-500">Gestão clínica</p>
            </div>
        </header>

        <div class="hidden md:flex items-center justify-between gap-4 mb-8">
            <div>
                <div class="flex items-center gap-3 mb-1">
                    <div class="w-11 h-11 rounded-2xl bg-cyan-100 text-cyan-700 flex items-center justify-center text-xl">
                        <i class="fa-solid fa-bed-pulse"></i>
                    </div>
                    <h1 class="text-3xl font-black text-slate-900">Gerenciar Pacientes</h1>
                </div>
                <p class="text-sm text-slate-500">Cadastre, edite e acompanhe pacientes dentro da sua permissão hierárquica.</p>
            </div>

            <button onclick="abrirCadastro()" class="px-5 py-3 bg-cyan-600 hover:bg-cyan-700 text-white rounded-2xl font-bold shadow-sm transition flex items-center gap-2">
                <i class="fa-solid fa-plus"></i>
                Cadastrar Paciente
            </button>
        </div>

        <?php echo $mensagem; ?>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-8">
            <div class="xl:col-span-2 bg-white/90 backdrop-blur rounded-3xl border border-slate-200 p-4 md:p-6 shadow-sm">
                <div class="flex items-center justify-between gap-4 mb-5">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Ações Rápidas</h3>
                        <p class="text-xs text-slate-500 mt-1">Use os botões abaixo para agilizar o atendimento.</p>
                    </div>
                    <span class="hidden sm:inline-flex px-3 py-1 rounded-full bg-cyan-50 text-cyan-700 text-xs font-bold border border-cyan-100">
                        <?php echo h(str_replace('_', ' ', $tipo_logado)); ?>
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <button onclick="document.getElementById('tabela-dados').scrollIntoView({behavior: 'smooth'})" class="flex items-center gap-4 p-4 border border-blue-100 rounded-2xl hover:bg-blue-50 transition text-left group">
                        <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center text-xl group-hover:bg-blue-600 group-hover:text-white transition shrink-0">
                            <i class="fa-solid fa-list-check"></i>
                        </div>
                        <div class="flex-1">
                            <h4 class="font-bold text-blue-700">Ver Lista</h4>
                            <p class="text-xs text-slate-500 mt-1">Consultar, editar ou abrir prontuário.</p>
                        </div>
                        <i class="fa-solid fa-chevron-right text-slate-300"></i>
                    </button>

                    <button onclick="abrirCadastro()" class="flex items-center gap-4 p-4 border border-emerald-100 rounded-2xl hover:bg-emerald-50 transition text-left group">
                        <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-2xl flex items-center justify-center text-xl group-hover:bg-emerald-600 group-hover:text-white transition shrink-0">
                            <i class="fa-solid fa-user-plus"></i>
                        </div>
                        <div class="flex-1">
                            <h4 class="font-bold text-emerald-700">Cadastrar Novo</h4>
                            <p class="text-xs text-slate-500 mt-1">Registrar paciente no sistema.</p>
                        </div>
                        <i class="fa-solid fa-chevron-right text-slate-300"></i>
                    </button>
                </div>
            </div>

            <div class="bg-white/90 backdrop-blur rounded-3xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-sm font-extrabold text-slate-900 mb-5">Resumo</h3>
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 bg-cyan-100 text-cyan-700 rounded-2xl flex items-center justify-center text-2xl shrink-0">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div>
                        <h2 class="text-4xl font-black text-slate-900"><?php echo (int)$total_registos; ?></h2>
                        <p class="text-xs text-slate-500 mt-1">Pacientes visíveis para seu perfil</p>
                    </div>
                </div>

                <div class="mt-5 p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <p class="text-xs text-slate-500 leading-relaxed">
                        A listagem respeita a hierarquia: cada perfil só visualiza pacientes ligados à sua estrutura.
                    </p>
                </div>
            </div>
        </div>

        <div id="tabela-dados" class="bg-white/95 backdrop-blur rounded-3xl border border-slate-200 shadow-sm overflow-hidden w-full">
            <div class="p-4 md:p-6 border-b border-slate-100 bg-slate-50/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="font-extrabold text-slate-900">Lista de Pacientes</h3>
                    <p class="text-xs text-slate-500 mt-1">Dados pessoais, vínculo administrativo, localização e ações clínicas.</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-bold self-start sm:self-auto">
                    <?php echo (int)$total_registos; ?> registro(s)
                </span>
            </div>

            <div class="overflow-x-auto w-full custom-scrollbar">
                <table class="w-full text-sm text-left whitespace-nowrap min-w-[1100px]">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-extrabold">
                        <tr>
                            <th class="p-4 pl-6">Nome</th>
                            <th class="p-4">Vinculado a</th>
                            <th class="p-4">E-mail</th>
                            <th class="p-4">CPF</th>
                            <th class="p-4">Cidade/Estado</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-center pr-6">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if ($total_registos > 0): ?>
                            <?php foreach ($pacientes as $row): ?>
                                <?php
                                $status = $row['status'] ?? 'ATIVO';
                                $badge = 'bg-emerald-100 text-emerald-700 border-emerald-200';

                                if ($status === 'PENDENTE') {
                                    $badge = 'bg-amber-100 text-amber-700 border-amber-200';
                                } elseif ($status === 'INATIVO') {
                                    $badge = 'bg-slate-100 text-slate-600 border-slate-200';
                                }

                                $jsonPaciente = json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                                ?>
                                <tr class="hover:bg-cyan-50/40 transition">
                                    <td class="p-4 pl-6">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-9 h-9 bg-cyan-100 text-cyan-700 rounded-2xl flex items-center justify-center text-xs shrink-0">
                                                <i class="fa-solid fa-user"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="font-extrabold text-slate-900 truncate max-w-[240px]" title="<?php echo h($row['nome']); ?>">
                                                    <?php echo h($row['nome']); ?>
                                                </p>
                                                <p class="text-xs text-slate-400">ID <?php echo (int)$row['id']; ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="p-4 text-slate-600">
                                        <?php if (!empty($row['superior_nome'])): ?>
                                            <div class="flex items-center gap-2">
                                                <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center shrink-0">
                                                    <i class="fa-solid fa-link text-xs"></i>
                                                </span>
                                                <div>
                                                    <span class="font-bold text-slate-800 block max-w-[190px] truncate" title="<?php echo h($row['superior_nome']); ?>">
                                                        <?php echo h($row['superior_nome']); ?>
                                                    </span>
                                                    <span class="text-[10px] text-slate-400 font-semibold uppercase">
                                                        <?php echo h(str_replace('_', ' ', $row['superior_tipo'] ?? 'Responsável')); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-2 text-slate-400 font-semibold">
                                                <i class="fa-solid fa-circle-question"></i> Sem vínculo
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 text-slate-600 truncate max-w-[230px]" title="<?php echo h($row['email']); ?>">
                                        <?php echo h($row['email']); ?>
                                    </td>
                                    <td class="p-4 text-slate-600">
                                        <?php echo h($row['cpf'] ?: 'N/A'); ?>
                                    </td>
                                    <td class="p-4 text-slate-600 font-medium">
                                        <?php echo h(trim(($row['cidade'] ?? '') . ' / ' . ($row['estado'] ?? ''), ' /') ?: 'N/A'); ?>
                                    </td>
                                    <td class="p-4">
                                        <span class="px-2.5 py-1 rounded-lg text-[10px] font-extrabold border <?php echo $badge; ?>">
                                            <?php echo h($status); ?>
                                        </span>
                                    </td>
                                    <td class="p-4 text-center pr-6">
                                        <div class="flex justify-center gap-2">
                                            <a href="prontuario_paciente.php?id=<?php echo (int)$row['id']; ?>" class="text-emerald-600 hover:text-white border border-emerald-200 hover:bg-emerald-600 w-9 h-9 rounded-xl transition flex items-center justify-center" title="Prontuário">
                                                <i class="fa-solid fa-notes-medical text-xs"></i>
                                            </a>
                                            <button type="button" onclick='abrirEdicao(<?php echo $jsonPaciente; ?>)' class="text-blue-600 hover:text-white border border-blue-200 hover:bg-blue-600 w-9 h-9 rounded-xl transition flex items-center justify-center" title="Editar">
                                                <i class="fa-solid fa-pen text-xs"></i>
                                            </button>
                                            <button type="button" onclick="abrirExclusao(<?php echo (int)$row['id']; ?>, '<?php echo h(addslashes($row['nome'])); ?>')" class="text-rose-600 hover:text-white border border-rose-200 hover:bg-rose-600 w-9 h-9 rounded-xl transition flex items-center justify-center" title="Inativar">
                                                <i class="fa-solid fa-trash text-xs"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="p-10 text-center">
                                    <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                        <i class="fa-solid fa-user-slash text-xl"></i>
                                    </div>
                                    <p class="text-slate-500 font-semibold">Nenhum paciente encontrado para seu perfil.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div id="modalPaciente" class="fixed inset-0 bg-slate-900/60 z-50 hidden items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-3xl rounded-3xl shadow-2xl relative max-h-[92vh] flex flex-col">
            <div class="p-5 md:p-6 border-b border-slate-100 flex items-start justify-between gap-4">
                <div>
                    <h3 class="font-black text-xl text-slate-900" id="tituloModal">Cadastrar Paciente</h3>
                    <p class="text-xs text-slate-500 mt-1">Preencha os dados básicos do paciente.</p>
                </div>
                <button type="button" onclick="fecharModal('modalPaciente')" class="text-slate-400 hover:text-slate-700 transition shrink-0">
                    <i class="fa-solid fa-xmark text-2xl"></i>
                </button>
            </div>

            <form method="POST" id="formPaciente" class="overflow-y-auto custom-scrollbar p-5 md:p-6">
                <input type="hidden" name="csrf_token" value="<?php echo h($csrf_token); ?>">
                <input type="hidden" name="acao" id="acao_form" value="cadastrar">
                <input type="hidden" name="id_edit" id="id_edit">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold text-slate-500 uppercase mb-2">Nome Completo *</label>
                        <input type="text" name="nome" id="f_nome" required class="input-focus w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none transition bg-white">
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-500 uppercase mb-2">E-mail *</label>
                        <input type="email" name="email" id="f_email" required class="input-focus w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none transition bg-white">
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-500 uppercase mb-2">CPF</label>
                        <input type="text" name="cpf" id="f_cpf" class="input-focus w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none transition bg-white" placeholder="000.000.000-00">
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-500 uppercase mb-2">Telefone</label>
                        <input type="text" name="telefone" id="f_telefone" class="input-focus w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none transition bg-white" placeholder="(00) 00000-0000">
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-500 uppercase mb-2">Data de Nascimento</label>
                        <input type="date" name="data_nascimento" id="f_data" class="input-focus w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none transition bg-white">
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-500 uppercase mb-2">Estado / UF *</label>
                        <input type="text" name="estado" id="f_estado" required class="input-focus w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none transition bg-white" placeholder="Ex: SC">
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-500 uppercase mb-2">Cidade</label>
                        <input type="text" name="cidade" id="f_cidade" class="input-focus w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none transition bg-white" placeholder="Ex: Araranguá">
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-500 uppercase mb-2">Diagnóstico / Doença Base</label>
                        <input type="text" name="doenca" id="f_doenca" class="input-focus w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none transition bg-white" placeholder="Ex: Apneia do sono">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-extrabold text-slate-500 uppercase mb-2">Endereço Completo</label>
                        <textarea name="endereco" id="f_endereco" rows="3" class="input-focus w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none transition bg-white resize-none"></textarea>
                    </div>
                </div>

                <div class="mt-5 p-4 rounded-2xl bg-amber-50 border border-amber-100 text-amber-800 text-xs leading-relaxed">
                    <strong>Atenção:</strong> alterar estado/cidade aqui muda apenas os dados cadastrais do paciente.
                    Transferência administrativa para outro responsável deve ser feita por um módulo próprio de transferência.
                </div>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 mt-6 pt-5 border-t border-slate-100">
                    <button type="button" onclick="fecharModal('modalPaciente')" class="w-full sm:w-auto px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold transition">
                        Cancelar
                    </button>
                    <button type="submit" class="w-full sm:w-auto px-5 py-3 bg-cyan-600 hover:bg-cyan-700 text-white rounded-xl font-bold shadow transition">
                        Salvar Dados
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalExcluir" class="fixed inset-0 bg-slate-900/60 z-50 hidden items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl p-6 text-center">
            <div class="w-14 h-14 bg-rose-100 text-rose-600 rounded-2xl flex items-center justify-center text-xl mx-auto mb-4">
                <i class="fa-solid fa-user-slash"></i>
            </div>

            <h3 class="text-xl font-black text-rose-600 mb-2">Inativar Paciente</h3>
            <p class="text-slate-600 mb-2 text-sm">
                Tem certeza de que deseja inativar este paciente?
            </p>
            <p id="nome_excluir" class="text-sm font-bold text-slate-900 mb-5"></p>

            <div class="p-3 rounded-2xl bg-amber-50 border border-amber-100 text-amber-800 text-xs mb-6">
                O registro não será apagado definitivamente. O histórico clínico será preservado.
            </div>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo h($csrf_token); ?>">
                <input type="hidden" name="acao" value="excluir">
                <input type="hidden" name="id_excluir" id="id_excluir">

                <div class="flex flex-col-reverse sm:flex-row justify-center gap-3">
                    <button type="button" onclick="fecharModal('modalExcluir')" class="w-full sm:w-auto px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold transition">
                        Cancelar
                    </button>
                    <button type="submit" class="w-full sm:w-auto px-5 py-3 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow transition">
                        Sim, Inativar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');

        function abrirMenuMobile() {
            sidebar?.classList.remove('-translate-x-full');
            overlay?.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function fecharMenuMobile() {
            sidebar?.classList.add('-translate-x-full');
            overlay?.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        document.getElementById('btn-open-menu')?.addEventListener('click', abrirMenuMobile);
        document.getElementById('btn-close-menu')?.addEventListener('click', fecharMenuMobile);
        overlay?.addEventListener('click', fecharMenuMobile);

        function abrirModal(id) {
            const modal = document.getElementById(id);
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        }

        function fecharModal(id) {
            const modal = document.getElementById(id);
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        }

        function abrirCadastro() {
            document.getElementById('formPaciente').reset();
            document.getElementById('tituloModal').innerText = 'Cadastrar Paciente';
            document.getElementById('acao_form').value = 'cadastrar';
            document.getElementById('id_edit').value = '';
            abrirModal('modalPaciente');
        }

        function abrirEdicao(dados) {
            document.getElementById('formPaciente').reset();
            document.getElementById('tituloModal').innerText = 'Editar Paciente';
            document.getElementById('acao_form').value = 'editar';

            document.getElementById('id_edit').value = dados.id || '';
            document.getElementById('f_nome').value = dados.nome || '';
            document.getElementById('f_email').value = dados.email || '';
            document.getElementById('f_cpf').value = dados.cpf || '';
            document.getElementById('f_telefone').value = dados.telefone || '';
            document.getElementById('f_data').value = dados.data_nascimento || '';
            document.getElementById('f_estado').value = dados.estado || '';
            document.getElementById('f_cidade').value = dados.cidade || '';
            document.getElementById('f_endereco').value = dados.endereco || '';
            document.getElementById('f_doenca').value = dados.doenca || '';

            abrirModal('modalPaciente');
        }

        function abrirExclusao(id, nome) {
            document.getElementById('id_excluir').value = id;
            document.getElementById('nome_excluir').innerText = nome || ('ID ' + id);
            abrirModal('modalExcluir');
        }

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                fecharModal('modalPaciente');
                fecharModal('modalExcluir');
                fecharMenuMobile();
            }
        });
    </script>
</body>

</html>