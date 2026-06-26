<?php
include('conexao.php');


// CORREÇÃO AUTOMÁTICA DO BANCO DE DADOS (Cria colunas para o Token)

$check_token = $conn->query("SHOW COLUMNS FROM usuarios LIKE 'token_recuperacao'");
if ($check_token && $check_token->num_rows == 0) {
    $conn->query("ALTER TABLE usuarios ADD COLUMN token_recuperacao VARCHAR(255) DEFAULT NULL, ADD COLUMN expiracao_token DATETIME DEFAULT NULL");
}


$mensagem = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_recuperar'])) {
    $email = $conn->real_escape_string(trim($_POST['email']));

    // Verifica se o email existe na base de dados
    $sql_busca = "SELECT id, nome FROM usuarios WHERE email = '$email' LIMIT 1";
    $res_busca = $conn->query($sql_busca);

    if ($res_busca && $res_busca->num_rows > 0) {
        $usuario = $res_busca->fetch_assoc();
        $id_usuario = $usuario['id'];
        $nome_usuario = explode(" ", $usuario['nome'])[0]; // Pega o primeiro nome

        // Gera um token de segurança único (Criptografia forte)
        $token = bin2hex(random_bytes(32));

        // Define a expiração para 1 hora a partir de agora
        date_default_timezone_set('America/Sao_Paulo');
        $expiracao = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Salva o token no banco de dados
        $conn->query("UPDATE usuarios SET token_recuperacao = '$token', expiracao_token = '$expiracao' WHERE id = '$id_usuario'");

        // Simulação do Link de E-mail (Ideal para testes em localhost)
        $link_recuperacao = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/redefinir_senha.php?token=" . $token;

        $mensagem = "
        <div style='background-color: #ecfdf5; border: 1px solid #10b981; color: #065f46; padding: 20px; border-radius: 12px; margin-bottom: 25px; text-align: left;'>
            <h4 style='margin-top: 0; margin-bottom: 10px;'><i class='fa-solid fa-envelope-circle-check'></i> E-mail de Recuperação Enviado!</h4>
            <p style='font-size: 0.9rem; margin-bottom: 15px;'>Olá <b>$nome_usuario</b>, clique no link abaixo para criar uma nova senha (este link expira em 1 hora):</p>
            <a href='$link_recuperacao' style='display: inline-block; background-color: #10b981; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 0.85rem;'>🔗 Acessar Link de Recuperação</a>
        </div>";
    } else {
        // Por motivos de segurança, não dizemos exatamente que o email não existe (evita enumeração de usuários), 
        // damos uma mensagem genérica, mas aqui, para facilitar os seus testes, vou colocar um alerta claro.
        $mensagem = "
        <div style='background-color: #fef2f2; border: 1px solid #ef4444; color: #991b1b; padding: 15px; border-radius: 12px; margin-bottom: 25px;'>
            <i class='fa-solid fa-circle-exclamation'></i> Se o e-mail estiver cadastrado, as instruções foram enviadas. (Não encontramos este e-mail na base).
        </div>";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f8fafc;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
        }

        .login-card {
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

        .footer-sistema a:hover {
            text-decoration: underline;
        }

        input[type="email"] {
            width: 100%;
            padding: 14px;
            margin-top: 8px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            font-size: 0.95rem;
            box-sizing: border-box;
            outline: none;
            transition: border-color 0.2s;
        }

        input[type="email"]:focus {
            border-color: #1e3a8a;
        }

        .btn-enviar {
            width: 100%;
            padding: 15px;
            background: #e11d48;
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
            font-size: 1rem;
            transition: background 0.2s;
            margin-top: 15px;
        }

        .btn-enviar:hover {
            background: #be123c;
        }
        
    </style>
</head>

<body>
    <div class="login-card">
        <h2 style="color: #1e293b; margin-bottom: 10px; font-size: 1.8rem;"><i class="fa-solid fa-lock text-rose-500"></i> Recuperar Senha</h2>
        <p style="color: #64748b; font-size: 0.95rem; margin-bottom: 30px; line-height: 1.5;">Informe o seu e-mail cadastrado no sistema. Enviaremos um um link para você redefinir sua senha.</p>

        <?php echo $mensagem; ?>

        <form method="POST">
            <div style="text-align: left; margin-bottom: 20px;">
                <label style="font-weight: 600; color: #334155; font-size: 0.9rem;">Seu E-mail Cadastrado</label>
                <input type="email" name="email" placeholder="lara@email.com" required autofocus>
            </div>
            <button type="submit" name="btn_recuperar" class="btn-enviar"><i class="fa-solid fa-paper-plane"></i> ENVIAR INSTRUÇÕES</button>
        </form>

        <div style="margin-top: 25px; padding-top: 20px; border-top: 1px solid #f1f5f9;">
            <a href="index.php" style="color: #2563eb; text-decoration: none; font-weight: bold; font-size: 0.95rem;"><i class="fa-solid fa-arrow-left"></i> Voltar ao Login</a>
        </div>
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