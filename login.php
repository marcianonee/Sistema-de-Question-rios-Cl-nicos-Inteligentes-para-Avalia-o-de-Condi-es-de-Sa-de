<?php
// Inicia a sessão garantindo que o ID da sessão seja capturado
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include('conexao.php');

function obterNomeNavegador(string $user_agent): string {
    if (strpos($user_agent, 'Edg') !== false) return 'Microsoft Edge';
    elseif (strpos($user_agent, 'Chrome') !== false) return 'Google Chrome';
    elseif (strpos($user_agent, 'Firefox') !== false) return 'Mozilla Firefox';
    elseif (strpos($user_agent, 'Safari') !== false) return 'Apple Safari';
    elseif (strpos($user_agent, 'Opera') !== false || strpos($user_agent, 'OPR') !== false) return 'Opera';
    return 'Navegador Desconhecido';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email']) && isset($_POST['senha'])) {

    $email = $conn->real_escape_string($_POST['email']);
    $senha = $_POST['senha'];
    
    // Captura os dados do usuário limpos para a Auditoria
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent_bruto = $_SERVER['HTTP_USER_AGENT'];
    $navegador = $conn->real_escape_string(obterNomeNavegador($user_agent_bruto));

    // Busca o usuário aplicando o Pilar 14 (Exclusão Lógica)
    $sql = "SELECT * FROM usuarios WHERE email = '$email' AND deleted_at IS NULL LIMIT 1";
    $query = $conn->query($sql);

    if (!$query) {
        die("Falha na consulta ao banco de dados: " . $conn->error);
    }

    if ($query->num_rows == 1) {
        $usuario = $query->fetch_assoc();

        if (password_verify($senha, $usuario['senha'])) {

            $_SESSION['id'] = $usuario['id'];
            $_SESSION['nome'] = $usuario['nome'];
            $_SESSION['tipo'] = $usuario['tipo']; 
            $_SESSION['superior_id'] = $usuario['superior_id'];
            
            $token_sessao = session_id();
            $usuario_id = $usuario['id'];

            $conn->query("UPDATE usuarios SET ultimo_login = NOW(), ultimo_ip = '$ip' WHERE id = '$usuario_id'");
            $conn->query("INSERT INTO sessoes_ativas (usuario_id, token_sessao, ip, navegador) VALUES ('$usuario_id', '$token_sessao', '$ip', '$navegador')");

            $acao = "Login efetuado com sucesso";
            $conn->query("INSERT INTO auditoria (usuario_id, acao, ip_origem) VALUES ('$usuario_id', '$acao', '$ip')");

            header("Location: painel.php");
            exit();

        } else {
            $usuario_id = $usuario['id'];
            $acao = "Falha de Login";
            $detalhes = "Tentativa de login com senha incorreta";
            $conn->query("INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES ('$usuario_id', '$acao', '$detalhes', '$ip')");

            echo "<script>alert('Senha incorreta!'); window.location.href='index.php';</script>";
            exit();
        }
    } else {
        echo "<script>alert('E-mail não encontrado ou conta desativada!'); window.location.href='index.php';</script>";
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}
?>