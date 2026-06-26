<?php
// Inicia a sessão para podermos destruí-la
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include('conexao.php');

// Se o utilizador estiver logado, registramos a saída
if (isset($_SESSION['id'])) {
    $usuario_id = $_SESSION['id'];
    $ip = $_SERVER['REMOTE_ADDR'];
    $token_sessao = session_id();

    // Registra o Logoff na tabela de Auditoria
    $acao = "Logout efetuado";
    $conn->query("INSERT INTO auditoria (usuario_id, acao, ip_origem) VALUES ('$usuario_id', '$acao', '$ip')");

    // Remove a sessão ativa da tabela de segurança
    $conn->query("DELETE FROM sessoes_ativas WHERE token_sessao = '$token_sessao'");
}

// Limpa todas as variáveis de sessão
session_unset();

// Destrói a sessão no servidor
session_destroy();

// Redireciona para a tela de login
header("Location: index.php");
exit();
?>