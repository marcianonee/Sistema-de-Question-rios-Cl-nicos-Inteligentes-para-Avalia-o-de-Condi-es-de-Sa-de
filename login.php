<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| LOGIN DE FORMA SEGURA DO SISTEMA
|--------------------------------------------------------------------------
| Perfis permitidos:
| - Administrador_Global
| - Super_Usuario
| - Coordenador
| - Monitor
| - Paciente
*/

ini_set('session.use_strict_mode', '1');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => $https,
    'httponly' => true,
    'samesite' => 'Lax'
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once('conexao.php');

function obterNomeNavegador(string $user_agent): string
{
    if (strpos($user_agent, 'Edg') !== false) {
        return 'Microsoft Edge';
    }

    if (strpos($user_agent, 'Chrome') !== false) {
        return 'Google Chrome';
    }

    if (strpos($user_agent, 'Firefox') !== false) {
        return 'Mozilla Firefox';
    }

    if (strpos($user_agent, 'Safari') !== false) {
        return 'Apple Safari';
    }

    if (strpos($user_agent, 'Opera') !== false || strpos($user_agent, 'OPR') !== false) {
        return 'Opera';
    }

    return 'Navegador Desconhecido';
}

function redirecionarComAlerta(string $mensagem, string $destino = 'index.php'): void
{
    $mensagem_segura = htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8');
    $destino_seguro = htmlspecialchars($destino, ENT_QUOTES, 'UTF-8');

    echo "<script>alert('{$mensagem_segura}'); window.location.href='{$destino_seguro}';</script>";
    exit();
}

function registrarAuditoria(mysqli $conn, ?int $usuario_id, string $acao, string $detalhes, string $ip): void
{
    if ($usuario_id === null) {
        return;
    }

    $sql = "INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES (?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("isss", $usuario_id, $acao, $detalhes, $ip);
        $stmt->execute();
        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

$email = trim($_POST['email'] ?? '');
$senha = $_POST['senha'] ?? '';

if ($email === '' || $senha === '') {
    redirecionarComAlerta('Informe o e-mail e a senha.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirecionarComAlerta('E-mail ou senha inválidos.');
}

$perfis_permitidos = [
    'Administrador_Global',
    'Super_Usuario',
    'Coordenador',
    'Monitor',
    'Paciente'
];

$ip = $_SERVER['REMOTE_ADDR'] ?? 'IP não identificado';
$user_agent_bruto = $_SERVER['HTTP_USER_AGENT'] ?? 'User-Agent não identificado';
$navegador = obterNomeNavegador($user_agent_bruto);

/*
|--------------------------------------------------------------------------
| Busca segura do usuário
|--------------------------------------------------------------------------
| Mantém a regra de exclusão lógica existente no projeto: deleted_at IS NULL
*/
$sql = "SELECT * FROM usuarios WHERE email = ? AND deleted_at IS NULL LIMIT 1";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    redirecionarComAlerta('Não foi possível processar o login no momento.');
}

$stmt->bind_param("s", $email);
$stmt->execute();

$resultado = $stmt->get_result();

if ($resultado->num_rows !== 1) {
    $stmt->close();
    redirecionarComAlerta('E-mail ou senha inválidos.');
}

$usuario = $resultado->fetch_assoc();
$stmt->close();

$usuario_id = (int)$usuario['id'];
$tipo_usuario = $usuario['tipo'] ?? '';

/*
|--------------------------------------------------------------------------
| Valida perfil permitido
|--------------------------------------------------------------------------
*/
if (!in_array($tipo_usuario, $perfis_permitidos, true)) {
    registrarAuditoria(
        $conn,
        $usuario_id,
        'Falha de Login',
        'Perfil de usuário inválido ou não autorizado',
        $ip
    );

    redirecionarComAlerta('Usuário sem permissão de acesso.');
}

/*
|--------------------------------------------------------------------------
| Valida status da conta, caso a coluna exista
|--------------------------------------------------------------------------
*/
if (isset($usuario['status']) && strtoupper((string)$usuario['status']) !== 'ATIVO') {
    registrarAuditoria(
        $conn,
        $usuario_id,
        'Falha de Login',
        'Tentativa de login em conta inativa',
        $ip
    );

    redirecionarComAlerta('E-mail ou senha inválidos.');
}

/*
|--------------------------------------------------------------------------
| Valida senha
|--------------------------------------------------------------------------
*/
if (!password_verify($senha, $usuario['senha'])) {
    registrarAuditoria(
        $conn,
        $usuario_id,
        'Falha de Login',
        'Tentativa de login com senha incorreta',
        $ip
    );

    redirecionarComAlerta('E-mail ou senha inválidos.');
}

/*
|--------------------------------------------------------------------------
| Login aprovado
|--------------------------------------------------------------------------
*/
session_regenerate_id(true);

$_SESSION['id'] = $usuario_id;
$_SESSION['nome'] = $usuario['nome'];
$_SESSION['tipo'] = $tipo_usuario;
$_SESSION['superior_id'] = $usuario['superior_id'] ?? null;
$_SESSION['ultimo_acesso'] = time();

$token_sessao = session_id();

/*
|--------------------------------------------------------------------------
| Atualiza último login
|--------------------------------------------------------------------------
*/
$sql_update = "UPDATE usuarios SET ultimo_login = NOW(), ultimo_ip = ? WHERE id = ?";
$stmt_update = $conn->prepare($sql_update);

if ($stmt_update) {
    $stmt_update->bind_param("si", $ip, $usuario_id);
    $stmt_update->execute();
    $stmt_update->close();
}

/*
|--------------------------------------------------------------------------
| Registra sessão ativa
|--------------------------------------------------------------------------
*/
$sql_sessao = "INSERT INTO sessoes_ativas (usuario_id, token_sessao, ip, navegador) VALUES (?, ?, ?, ?)";
$stmt_sessao = $conn->prepare($sql_sessao);

if ($stmt_sessao) {
    $stmt_sessao->bind_param("isss", $usuario_id, $token_sessao, $ip, $navegador);
    $stmt_sessao->execute();
    $stmt_sessao->close();
}

/*
|--------------------------------------------------------------------------
| Registra auditoria de login
|--------------------------------------------------------------------------
*/
registrarAuditoria(
    $conn,
    $usuario_id,
    'Login efetuado com sucesso',
    'Usuário autenticado no sistema',
    $ip
);

header("Location: painel.php");
exit();
