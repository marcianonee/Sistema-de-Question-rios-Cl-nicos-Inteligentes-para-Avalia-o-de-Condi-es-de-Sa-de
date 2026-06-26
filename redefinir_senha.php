<?php
include('conexao.php');
date_default_timezone_set('America/Sao_Paulo');

$mensagem = "";
$token_valido = false;
$id_usuario = 0;

// Verifica se existe um token na URL
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $conn->real_escape_string($_GET['token']);
    $agora = date('Y-m-d H:i:s');

    // Verifica no banco se o token existe e ainda não expirou
    $sql_verifica = "SELECT id FROM usuarios WHERE token_recuperacao = '$token' AND expiracao_token > '$agora' LIMIT 1";
    $res_verifica = $conn->query($sql_verifica);

    if ($res_verifica && $res_verifica->num_rows > 0) {
        $token_valido = true;
        $usuario = $res_verifica->fetch_assoc();
        $id_usuario = $usuario['id'];
    } else {
        $mensagem = "<div style='background-color: #fef2f2; border: 1px solid #ef4444; color: #991b1b; padding: 15px; border-radius: 12px; margin-bottom: 25px;'>O link de recuperação é inválido ou já expirou. Por favor, solicite um novo na página de login.</div>";
    }
} else {
    header("Location: index.php");
    exit();
}

// Se o formulário de nova senha for enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_nova_senha']) && $token_valido) {
    $nova_senha = $_POST['nova_senha'];
    $confirma_senha = $_POST['confirma_senha'];

    if ($nova_senha !== $confirma_senha) {
        $mensagem = "<div style='background-color: #fffbeb; border: 1px solid #f59e0b; color: #b45309; padding: 15px; border-radius: 12px; margin-bottom: 25px;'>As senhas não coincidem. Tente novamente.</div>";
    } elseif (strlen($nova_senha) < 5) {
        $mensagem = "<div style='background-color: #fffbeb; border: 1px solid #f59e0b; color: #b45309; padding: 15px; border-radius: 12px; margin-bottom: 25px;'>A senha deve ter pelo menos 5 caracteres.</div>";
    } else {
        // Criptografa a nova senha
        $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);

        // Atualiza a senha no banco e DELETA o token para que o link não possa ser usado de novo
        $conn->query("UPDATE usuarios SET senha = '$senha_hash', token_recuperacao = NULL, expiracao_token = NULL WHERE id = '$id_usuario'");

        $mensagem = "<div style='background-color: #ecfdf5; border: 1px solid #10b981; color: #065f46; padding: 15px; border-radius: 12px; margin-bottom: 25px;'>Senha alterada com sucesso! Você já pode fazer login.</div>";
        $token_valido = false; // Esconde o formulário
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir Senha</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: darkmagenta;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
        }

        .login-card {
            font-family: Tahoma, Geneva, Verdana, sans-serif;
            max-width: 450px;
            margin: 80px auto;
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            text-align: center;
            width: 90%;
        }

        .footer-sistema {
            background-color: #0f172a;
            font-family:  Geneva, Verdana, sans-serif;
            color: #94a3b8;
            padding: 25px 0;
            width: 100%;
            text-align: center;
            font-size: 0.85rem;
            margin-top: auto;
        }

        .footer-sistema a {
            color: #38bdf8;
            text-decoration: none;
            font-weight: bold;
        }

        input[type="password"] {
            width: 100%;
            padding: 14px;
            margin-top: 8px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            font-size: 0.95rem;
            box-sizing: border-box;
            outline: none;
            margin-bottom: 20px;
        }

        input[type="password"]:focus {
            border-color: #1e3a8a;
        }

        .btn-salvar {
            font-family: Geneva, Tahoma, sans-serif;
            display: inline-block;
            width: 100%;
            padding: 15px;
            background: #10b981;
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
            font-size: 1rem;
            transition: background 0.2s;
        }

        .btn-salvar:hover {
            background: #059669;
        }
    </style>
</head>

<body>
    <div class="login-card">
        <h2 style="color: #1e293b; margin-bottom: 10px; font-size: 1.8rem;"><i class="fa-solid fa-key text-emerald-500"></i> Criar Nova Senha</h2>
        <p style="color: #64748b; font-size: 0.95rem; margin-bottom: 30px;">Digite a sua nova palavra-passe de acesso ao sistema.</p>

        <?php echo $mensagem; ?>

        <?php if ($token_valido): ?>
            <form method="POST">
                <div style="text-align: left;">
                    <label style="font-weight: 600; color: #334155; font-size: 0.9rem;">Nova Senha</label>
                    <input type="password" name="nova_senha" placeholder="4 a 8 caracteres..." required autofocus>
                </div>
                <div style="text-align: left;">
                    <label style="font-weight: 600; color: #334155; font-size: 0.9rem;">Confirmar</label>
                    <input type="password" name="confirma_senha" placeholder="Repita a mesma senha acima inserida senha..." required>
                </div>
                <button type="submit" name="btn_nova_senha" class="btn-salvar"><i class="fa-solid fa-floppy-disk"></i> Atualizar Senha</button>
            </form>
        <?php else: ?>
            <div style="margin-top: 25px;">
                <a href="index.php" style="display: inline-block; padding: 12px 25px; background: #2563eb; color: white; text-decoration: none; border-radius: 12px; font-weight: bold;">Ir para o Login</a>
            </div>
        <?php endif; ?>
    </div>

    <footer class="footer-sistema">
        <p>&copy; 2026 <strong>Todos os direitos reservados.</strong></p>
        <p style="margin-top: 8px;">Desenvolvido por:
            <a href="https://github.com/cyntialara-star" target="_blank">Lara Cyntia Nanque</a>,
            <a href="https://github.com/marcianonee" target="_blank">Marciano Bifa Có</a> e
            <a href="https://www.linkedin.com/in/tuian-lemos-indami-3215b8298" target="_blank">Tuian Indami</a>
        </p>
    </footer>
</body>

</html>