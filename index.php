<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Saúde+</title>
    <link rel="stylesheet" href="estilo.css?v=<?php echo time(); ?>">
    <style>
        /* Reset e base do layout */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            margin: 0;
            padding: 0;
            display: flex;
            min-height: 100vh;
            background-color: #f8fafc;
        }

        .login-wrapper {
            display: flex;
            width: 100%;
            min-height: 100vh;
            flex-direction: row; /* Lado a lado em telas grandes */
        }

        /* Lado Esquerdo - Banner Azul */
        .login-banner {
            flex: 1;
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px;
        }

        .login-banner .logo-brand {
            font-size: 2.4rem;
            font-weight: 800;
            color: #38bdf8;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .login-banner h1 {
            font-size: 2.2rem;
            color: #ffffff;
            margin-bottom: 15px;
            line-height: 1.2;
        }

        .login-banner h1 span {
            color: #38bdf8;
        }

        .login-banner p {
            font-size: 1.1rem;
            color: #94a3b8;
            margin-bottom: 40px;
            max-width: 480px;
            line-height: 1.6;
        }

        .banner-features {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 20px;
        }

        .feature-item {
            background: rgba(255, 255, 255, 0.05);
            padding: 15px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .feature-item h4 {
            color: #38bdf8;
            margin-bottom: 5px;
            font-size: 1rem;
        }

        .feature-item p {
            color: #cbd5e1;
            font-size: 0.85rem;
            margin: 0;
            line-height: 1.4;
        }

        /* Lado Direito - Formulário Branco */
        .login-form-side {
            flex: 1;
            background-color: #f8fafc;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px;
            position: relative;
        }

        .login-box {
            background: #ffffff;
            padding: 45px;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            width: 100%;
            max-width: 460px;
            border: 1px solid #e2e8f0;
        }

        .login-box h2 {
            color: #0f172a;
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 8px;
            text-align: left;
        }

        .login-box .subtitle {
            color: #64748b;
            font-size: 0.95rem;
            margin-bottom: 30px;
            text-align: left;
        }

        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            color: #1e293b;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .input-group input {
            width: 100%;
            padding: 14px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            font-size: 1rem;
            color: #0f172a;
            background-color: #ffffff;
            box-sizing: border-box;
            transition: all 0.2s;
            outline: none;
        }

        .input-group input:focus {
            border-color: #1e3a8a;
            box-shadow: 0 0 0 4px rgba(30, 58, 138, 0.1);
        }

        .btn-acessar {
            width: 100%;
            padding: 14px;
            background: #1e3a8a;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
            font-size: 1rem;
            transition: background 0.2s;
            margin-top: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-acessar:hover {
            background: #172554;
        }

        .opcoes-extras {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            font-size: 0.9rem;
        }

        .opcoes-extras a {
            color: #1e3a8a;
            text-decoration: none;
            font-weight: 600;
        }

        .opcoes-extras a:hover {
            text-decoration: underline;
        }

        .footer-login {
            position: absolute;
            bottom: 20px;
            text-align: center;
            font-size: 0.8rem;
            color: #64748b;
            width: 100%;
            max-width: 460px;
            line-height: 1.5;
        }

        .footer-login a {
            color: #1e3a8a;
            text-decoration: none;
            font-weight: bold;
        }

       
        @media (max-width: 900px) {
            .login-wrapper {
                flex-direction: column;
            }

            .login-banner {
                padding: 40px 20px;
                text-align: center;
                justify-content: flex-start;
            }

            .login-banner .logo-brand {
                justify-content: center;
                font-size: 2rem;
            }

            .login-banner h1 {
                font-size: 1.8rem;
            }

            .login-banner p {
                margin: 0 auto 30px auto;
                font-size: 1rem;
            }

            .banner-features {
                gap: 12px;
                max-width: 400px;
                margin: 0 auto;
                text-align: left;
            }

            .login-form-side {
                padding: 40px 20px 100px 20px; 
            }

            .login-box {
                padding: 30px 25px;
            }
        }
    </style>
</head>

<body>
    <div class="login-wrapper">
        <div class="login-banner">
            <div class="logo-brand">Saúde</div>
            <h1>Gestão eficiente,<br><span>cuidado</span> de qualidade.</h1>
            <p>Plataforma completa para gerenciamento de pacientes, monitores e coordenadores com segurança e eficiência.</p>
            
            <div class="banner-features">
                <div class="feature-item">
                    <h4>Seguro</h4>
                    <p>Seus dados protegidos.</p>
                </div>
                <div class="feature-item">
                    <h4>Integrado</h4>
                    <p>Todos os módulos conectados.</p>
                </div>
                <div class="feature-item">
                    <h4>Intuitivo</h4>
                    <p>Fácil de usar e eficiente.</p>
                </div>
            </div>
        </div>

        <div class="login-form-side">
            <div class="login-box">
                <h2>Acesso ao Sistema</h2>
            
                <form action="login.php" method="POST">
                    <div class="input-group">
                        <label>E-mail</label>
                        <input type="email" name="email" placeholder="Digite seu e-mail" required autofocus>
                    </div>

                    <div class="input-group">
                        <label>Senha</label>
                        <input type="password" name="senha" placeholder="Digite sua senha" required>
                    </div>

                    <button type="submit" class="btn-acessar">Entrar no Sistema</button>

                    <div class="opcoes-extras">
                        <a href="cadastro.php">Criar Conta</a>
                        <a href="recuperar_senha.php" style="color: #ef4444;">Esqueci minha senha</a>
                    </div>
                </form>
            </div>

            <div class="footer-login">
                <p>&copy; 2026 Todos os direitos reservados.</p>
                <p>Desenvolvido por:
                    <a href="https://github.com/cyntialara-star" target="_blank">Lara Cyntia Nanque</a>,
                    <a href="https://github.com/marcianonee" target="_blank">Marciano Bifa Có</a> e
                    <a href="https://www.linkedin.com/in/tuian-lemos-indami-3215b8299/" target="_blank">Tuian Indami</a>
                </p>
            </div>
        </div>
    </div>
</body>

</html>