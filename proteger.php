<?php

// Garante que a sessão seja iniciada apenas se ainda não existir
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verifica se o ID do usuário está na sessão (prova de que logou)
if(!isset($_SESSION['id'])) {
    // Usamos um estilo levemente melhorado para a mensagem de erro
    die("
        <div style='font-family: sans-serif; text-align: center; margin-top: 50px;'>
            <h2>Acesso Negado</h2>
            <p>Você não pode acessar esta página porque não está logado.</p>
            <p><a href='index.php' style='color: #1565c0; font-weight: bold;'>Clique aqui para fazer login</a></p>
        </div>
    ");
}
?>