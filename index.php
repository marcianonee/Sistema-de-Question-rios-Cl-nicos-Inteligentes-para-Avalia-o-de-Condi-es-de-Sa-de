<?php
ini_set('session.use_strict_mode', '1');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['id'], $_SESSION['tipo'])) {
    header("Location: painel.php");
    exit();
}

$tem_cadastro = file_exists(__DIR__ . DIRECTORY_SEPARATOR . 'cadastro.php');
$tem_recuperar = file_exists(__DIR__ . DIRECTORY_SEPARATOR . 'recuperar_senha.php');
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema Clínico</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Inter, "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            min-height: 100vh;
            background: #f8fafc;
            color: #0f172a;
        }

        .login-wrapper {
            width: 100%;
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
        }

        .login-banner {
            background:
                radial-gradient(circle at 20% 20%, rgba(14, 165, 233, 0.22), transparent 28%),
                linear-gradient(135deg, #0f172a 0%, #1e3a8a 55%, #0f766e 100%);
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: clamp(32px, 5vw, 72px);
        }

        .logo-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 2.2rem;
            font-weight: 900;
            color: #67e8f9;
            margin-bottom: 22px;
            letter-spacing: -0.04em;
        }

        .logo-dot {
            width: 14px;
            height: 14px;
            border-radius: 999px;
            background: #22c55e;
            box-shadow: 0 0 0 8px rgba(34, 197, 94, 0.15);
        }

        .login-banner h1 {
            font-size: clamp(2rem, 4vw, 3.5rem);
            line-height: 1.05;
            letter-spacing: -0.055em;
            margin-bottom: 18px;
            max-width: 700px;
        }

        .login-banner h1 span {
            color: #67e8f9;
        }

        .login-banner>p {
            color: #cbd5e1;
            font-size: clamp(1rem, 1.5vw, 1.15rem);
            line-height: 1.7;
            max-width: 560px;
            margin-bottom: 34px;
        }

        .banner-features {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            max-width: 650px;
        }

        .feature-item {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 18px;
            padding: 18px;
            backdrop-filter: blur(8px);
        }

        .feature-item h4 {
            color: #67e8f9;
            font-size: 0.95rem;
            margin-bottom: 6px;
            font-weight: 800;
        }

        .feature-item p {
            color: #e2e8f0;
            font-size: 0.88rem;
            line-height: 1.45;
        }

        .login-form-side {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 34px;
            position: relative;
        }

        .login-box {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            box-shadow: 0 24px 70px rgba(15, 23, 42, 0.08);
            padding: clamp(28px, 4vw, 46px);
        }

        .login-box h2 {
            font-size: 1.85rem;
            line-height: 1.1;
            letter-spacing: -0.03em;
            color: #0f172a;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #64748b;
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 28px;
        }

        .input-group {
            margin-bottom: 18px;
        }

        .input-group label {
            display: block;
            color: #334155;
            font-weight: 800;
            font-size: 0.86rem;
            margin-bottom: 8px;
        }

        .input-group input {
            width: 100%;
            border: 1.5px solid #cbd5e1;
            border-radius: 14px;
            padding: 14px 15px;
            color: #0f172a;
            font-size: 1rem;
            outline: none;
            transition: 0.2s;
            background: #ffffff;
        }

        .input-group input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
        }

        .btn-acessar {
            width: 100%;
            border: 0;
            border-radius: 14px;
            padding: 15px;
            margin-top: 10px;
            cursor: pointer;
            font-size: 0.96rem;
            font-weight: 900;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: #ffffff;
            background: linear-gradient(135deg, #2563eb, #0f766e);
            transition: transform 0.15s, box-shadow 0.15s;
            box-shadow: 0 12px 26px rgba(37, 99, 235, 0.22);
        }

        .btn-acessar:hover {
            transform: translateY(-1px);
            box-shadow: 0 16px 32px rgba(37, 99, 235, 0.28);
        }

        .opcoes-extras {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 20px;
            font-size: 0.9rem;
        }

        .opcoes-extras a {
            color: #1d4ed8;
            text-decoration: none;
            font-weight: 800;
        }

        .opcoes-extras a:hover {
            text-decoration: underline;
        }

        .footer-login {
            position: absolute;
            bottom: 18px;
            left: 24px;
            right: 24px;
            text-align: center;
            color: #64748b;
            font-size: 0.78rem;
            line-height: 1.55;
        }

        .footer-login a {
            color: #1d4ed8;
            font-weight: 800;
            text-decoration: none;
        }

        .footer-login a:hover {
            text-decoration: underline;
        }

        @media (max-width: 980px) {
            .login-wrapper {
                grid-template-columns: 1fr;
            }

            .login-banner {
                min-height: auto;
                padding: 34px 22px;
                text-align: center;
                align-items: center;
            }

            .logo-brand {
                justify-content: center;
                font-size: 1.9rem;
            }

            .banner-features {
                width: 100%;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                text-align: left;
            }

            .login-form-side {
                min-height: auto;
                padding: 34px 20px 110px;
            }

            .footer-login {
                position: absolute;
            }
        }

        @media (max-width: 640px) {
            .banner-features {
                grid-template-columns: 1fr;
            }

            .feature-item {
                padding: 14px;
            }

            .login-box {
                border-radius: 18px;
            }

            .opcoes-extras {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
</head>

<body>
    <div class="login-wrapper">
        <section class="login-banner">
            <div class="logo-brand"><span class="logo-dot"></span>Sistema Clínico</div>
            <h1>Gestão eficiente,<br><span>cuidado</span> com segurança.</h1>
            <p>Plataforma para gerenciamento de pacientes, questionários clínicos, agenda, prontuários, relatórios e auditoria com controle hierárquico de acesso.</p>

            <div class="banner-features">
                <div class="feature-item">
                    <h4>Seguro</h4>
                    <p>Controle de sessão, perfis e acesso protegido.</p>
                </div>
                <div class="feature-item">
                    <h4>Integrado</h4>
                    <p>Pacientes, agenda, questionários e relatórios conectados.</p>
                </div>
                <div class="feature-item">
                    <h4>Responsivo</h4>
                    <p>Interface adaptada para computador, tablet e celular.</p>
                </div>
            </div>
        </section>

        <section class="login-form-side">
            <div class="login-box">
                <h2>Acesso ao Sistema</h2>
                <p class="subtitle">Entre com seu e-mail e senha para acessar sua área de trabalho.</p>

                <form action="login.php" method="POST" autocomplete="on">
                    <div class="input-group">
                        <label for="email">E-mail</label>
                        <input id="email" type="email" name="email" placeholder="Digite seu e-mail" required autofocus autocomplete="email">
                    </div>

                    <div class="input-group">
                        <label for="senha">Senha</label>
                        <input id="senha" type="password" name="senha" placeholder="Digite sua senha" required autocomplete="current-password">
                    </div>

                    <button type="submit" class="btn-acessar">Entrar no Sistema</button>

                    <?php if ($tem_cadastro || $tem_recuperar): ?>
                        <div class="opcoes-extras">
                            <?php if ($tem_cadastro): ?><a href="cadastro.php">Criar Conta</a><?php endif; ?>
                            <?php if ($tem_recuperar): ?><a href="recuperar_senha.php">Esqueci minha senha</a><?php endif; ?>
                        </div>
                    <?php endif; ?>
                </form>
            </div>

            <div class="footer-login">
                <p>&copy; 2026 Todos os direitos reservados.</p>
                <p>Desenvolvido por:
                    <a href="https://github.com/cyntialara-star" target="_blank" rel="noopener">Lara Cyntia Nanque</a>,
                    <a href="https://github.com/marcianonee" target="_blank" rel="noopener">Marciano Bifa Có</a> e
                    <a href="https://www.linkedin.com/in/tuian-lemos-indami-3215b8299/" target="_blank" rel="noopener">Tuian Indami</a>
                </p>
            </div>
        </section>
    </div>
</body>

</html>