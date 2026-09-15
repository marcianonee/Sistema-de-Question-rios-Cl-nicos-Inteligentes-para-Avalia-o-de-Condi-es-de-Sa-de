<?php
/*
|--------------------------------------------------------------------------
| LOGOUT SEGURO
|--------------------------------------------------------------------------
| Registra logout, remove sessão ativa, destrói sessão e cookie.
*/

ini_set('session.use_strict_mode', '1');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once('conexao.php');

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

if (isset($_SESSION['id'])) {
    $usuario_id = (int)$_SESSION['id'];
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'IP não identificado';
    $token_sessao = session_id();

    $acao = "Logout efetuado";
    $detalhes = "Usuário encerrou a sessão com segurança";

    $stmt = $conn->prepare("INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("isss", $usuario_id, $acao, $detalhes, $ip);
        $stmt->execute();
        $stmt->close();
    }

    $stmt_del = $conn->prepare("DELETE FROM sessoes_ativas WHERE token_sessao = ?");
    if ($stmt_del) {
        $stmt_del->bind_param("s", $token_sessao);
        $stmt_del->execute();
        $stmt_del->close();
    }
}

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

header("Location: index.php");
exit();