<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| PROTEÇÃO DE PÁGINAS DO SISTEMA
|--------------------------------------------------------------------------
| Este arquivo deve ser incluído no início das páginas protegidas.
|
| Perfis válidos:
| - Administrador_Global
| - Super_Usuario
| - Coordenador
| - Monitor
| - Paciente
*/

ini_set('session.use_strict_mode', '1');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

require_once('conexao.php');

/*
|--------------------------------------------------------------------------
| Evita cache de páginas protegidas
|--------------------------------------------------------------------------
*/
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

/*
|--------------------------------------------------------------------------
| Configurações principais
|--------------------------------------------------------------------------
*/
const TEMPO_INATIVIDADE_SEGUNDOS = 1800; // 30 minutos

$perfis_validos = [
    'Administrador_Global',
    'Super_Usuario',
    'Coordenador',
    'Monitor',
    'Paciente'
];

function encerrarSessaoERedirecionar(string $mensagem = 'Sessão encerrada. Faça login novamente.'): void
{
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            (bool)$params["secure"],
            (bool)$params["httponly"]
        );
    }

    session_destroy();

    $mensagem_segura = htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8');

    echo "<script>alert('{$mensagem_segura}'); window.location.href='index.php';</script>";
    exit();
}

function bloquearAcesso(string $mensagem = 'Você não tem permissão para acessar esta página.'): void
{
    http_response_code(403);

    $mensagem_segura = htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8');

    echo "
        <!DOCTYPE html>
        <html lang='pt-br'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Acesso Negado</title>
            <style>
                body {
                    margin: 0;
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-family: Arial, sans-serif;
                    background: #f8fafc;
                    color: #0f172a;
                    padding: 20px;
                }

                .card {
                    width: 100%;
                    max-width: 420px;
                    background: #ffffff;
                    border: 1px solid #e2e8f0;
                    border-radius: 16px;
                    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
                    padding: 28px;
                    text-align: center;
                }

                h2 {
                    margin: 0 0 12px;
                    color: #b91c1c;
                    font-size: 24px;
                }

                p {
                    margin: 0 0 20px;
                    color: #475569;
                    line-height: 1.5;
                }

                a {
                    display: inline-block;
                    background: #1565c0;
                    color: #ffffff;
                    text-decoration: none;
                    padding: 12px 18px;
                    border-radius: 10px;
                    font-weight: bold;
                }

                a:hover {
                    background: #0f4fa0;
                }
            </style>
        </head>
        <body>
            <div class='card'>
                <h2>Acesso Negado</h2>
                <p>{$mensagem_segura}</p>
                <a href='painel.php'>Voltar ao Painel</a>
            </div>
        </body>
        </html>
    ";

    exit();
}

/*
|--------------------------------------------------------------------------
| Verifica se existe sessão
|--------------------------------------------------------------------------
*/
if (!isset($_SESSION['id'], $_SESSION['tipo'])) {
    encerrarSessaoERedirecionar('Você precisa fazer login para acessar esta página.');
}

/*
|--------------------------------------------------------------------------
| Verifica tempo de inatividade
|--------------------------------------------------------------------------
*/
if (isset($_SESSION['ultimo_acesso'])) {
    $tempo_inativo = time() - (int)$_SESSION['ultimo_acesso'];

    if ($tempo_inativo > TEMPO_INATIVIDADE_SEGUNDOS) {
        encerrarSessaoERedirecionar('Sua sessão expirou por inatividade. Faça login novamente.');
    }
}

$_SESSION['ultimo_acesso'] = time();

/*
|--------------------------------------------------------------------------
| Verifica perfil válido
|--------------------------------------------------------------------------
*/
$tipo_logado = $_SESSION['tipo'];

if (!in_array($tipo_logado, $perfis_validos, true)) {
    encerrarSessaoERedirecionar('Perfil de usuário inválido.');
}

/*
|--------------------------------------------------------------------------
| Verifica se usuário ainda existe e não foi desativado
|--------------------------------------------------------------------------
*/
$id_logado = (int)$_SESSION['id'];

$sql_usuario = "SELECT id, nome, tipo, status, superior_id FROM usuarios WHERE id = ? AND deleted_at IS NULL LIMIT 1";
$stmt_usuario = $conn->prepare($sql_usuario);

if (!$stmt_usuario) {
    encerrarSessaoERedirecionar('Não foi possível validar sua sessão.');
}

$stmt_usuario->bind_param("i", $id_logado);
$stmt_usuario->execute();

$resultado_usuario = $stmt_usuario->get_result();

if ($resultado_usuario->num_rows !== 1) {
    $stmt_usuario->close();
    encerrarSessaoERedirecionar('Usuário não encontrado ou conta desativada.');
}

$usuario_logado = $resultado_usuario->fetch_assoc();
$stmt_usuario->close();

if (isset($usuario_logado['status']) && strtoupper((string)$usuario_logado['status']) !== 'ATIVO') {
    encerrarSessaoERedirecionar('Sua conta está inativa.');
}

/*
|--------------------------------------------------------------------------
| Atualiza variáveis úteis para as páginas
|--------------------------------------------------------------------------
*/
$_SESSION['nome'] = $usuario_logado['nome'];
$_SESSION['tipo'] = $usuario_logado['tipo'];
$_SESSION['superior_id'] = $usuario_logado['superior_id'] ?? null;

$id_logado = (int)$_SESSION['id'];
$nome_logado = $_SESSION['nome'];
$tipo_logado = $_SESSION['tipo'];
$superior_id_logado = $_SESSION['superior_id'];

/*
|--------------------------------------------------------------------------
| Função para exigir perfis específicos por página
|--------------------------------------------------------------------------
*/
function exigirPerfis(array $perfis_permitidos): void
{
    $tipo_atual = $_SESSION['tipo'] ?? '';

    if (!in_array($tipo_atual, $perfis_permitidos, true)) {
        bloquearAcesso('Seu perfil não possui permissão para acessar esta funcionalidade.');
    }
}
