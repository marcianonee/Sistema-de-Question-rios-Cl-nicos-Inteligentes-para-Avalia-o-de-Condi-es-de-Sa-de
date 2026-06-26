<?php
include('conexao.php');
include('proteger.php');

// 1. VERIFICAÇÃO DE SEGURANÇA: Apenas PACIENTES acessam
if ($_SESSION['tipo'] !== 'Paciente') {
    header("Location: painel.php");
    exit();
}

// 2. DADOS DO USUÁRIO LOGADO
$id_logado = $_SESSION['id'];
$nome_exibicao = ucwords(strtolower($_SESSION['nome']));

// 3. BUSCA DA FOTO DO PERFIL EM TEMPO REAL NO BANCO DE DADOS
$sql_user = "SELECT foto FROM usuarios WHERE id = '$id_logado'";
$res_user = $conn->query($sql_user);
$foto_atual = 'img/default-avatar.png'; // Foto padrão caso não tenha

if ($res_user && $res_user->num_rows > 0) {
    $dados_user = $res_user->fetch_assoc();
    if (!empty($dados_user['foto']) && file_exists($dados_user['foto'])) {
        $foto_atual = $dados_user['foto'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avaliação Clínica</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        sidebar: {
                            DEFAULT: '#064e3b',
                            /* Emerald 900 - Verde Escuro */
                            hover: '#065f46',
                            /* Emerald 800 */
                            active: '#10b981' /* Emerald 500 */
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #ecfdf5;
            /* Fundo Verde bem clarinho */
        }

        .card-pergunta {
            background: white;
            border-radius: 1.5rem;
            box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.15);
            border-top: 6px solid #10b981;
        }

        .table-header {
            background-color: #d1fae5;
            color: #065f46;
        }

        /* Fundo cabeçalho tabela */
    </style>
</head>

<body class="text-slate-700 flex flex-col md:flex-row min-h-screen">

    <aside class="w-full md:w-64 bg-sidebar text-emerald-100 flex flex-col justify-between min-h-screen shrink-0 md:fixed md:top-0 md:bottom-0 md:left-0 z-50">
        <div>
            <div class="p-6 flex items-center gap-3 text-white border-b border-emerald-800">
                <i class="fa-solid fa-heart-pulse text-2xl text-emerald-400"></i>
                <span class="font-bold text-lg tracking-wide"></span>
            </div>

            <nav class="p-4 flex flex-col gap-2 mt-2">
                <a href="painel.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-sidebar-hover text-emerald-100 hover:text-white transition-all">
                    <i class="fa-solid fa-house w-5 text-center"></i> <span>Dashboard</span>
                </a>
                <a href="responder_sono.php" class="bg-sidebar-active text-white flex items-center gap-3 px-4 py-3 rounded-xl shadow-lg shadow-emerald-900/50">
                    <i class="fa-solid fa-notes-medical w-5 text-center"></i> <span class="font-bold">Avaliação Clínica</span>
                </a>
                <a href="agenda.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-sidebar-hover text-emerald-100 hover:text-white transition-all">
                    <i class="fa-solid fa-calendar-days w-5 text-center"></i> <span>Minha Agenda</span>
                </a>
                <a href="perfil.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-sidebar-hover text-emerald-100 hover:text-white transition-all">
                    <i class="fa-solid fa-user-gear w-5 text-center"></i> <span>Meu Perfil</span>
                </a>
            </nav>
        </div>

        <div class="p-4 border-t border-emerald-800">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-emerald-200 hover:bg-red-500 hover:text-white transition-all">
                <i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> <span>Sair</span>
            </a>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-h-screen md:ml-64">

        <header class="bg-white/80 backdrop-blur-md border-b border-emerald-200 px-6 md:px-10 py-4 flex justify-between items-center sticky top-0 z-40 shadow-sm">
            <div class="flex items-center gap-4">
                <a href="painel.php" class="p-2 bg-emerald-50 text-emerald-600 rounded-lg hover:bg-emerald-100 transition-all" title="Voltar"><i class="fa-solid fa-arrow-left"></i></a>
                <h1 class="text-xl md:text-2xl font-extrabold text-emerald-900">Distúrbios de Sono</h1>
            </div>

            <div class="flex items-center gap-3 bg-emerald-50 border border-emerald-100 rounded-2xl p-2 px-4 shadow-sm">
                <div class="hidden sm:flex flex-col text-right">
                    <span class="text-sm font-bold text-emerald-900"><?php echo $nome_exibicao; ?></span>
                    <span class="text-[10px] font-black text-emerald-600 uppercase tracking-widest">Paciente</span>
                </div>
                <img src="<?php echo $foto_atual; ?>?v=<?php echo time(); ?>" class="w-10 h-10 rounded-full object-cover border-2 border-emerald-400">
            </div>
        </header>

        <main class="p-4 md:p-8 flex-1 flex flex-col justify-between">

            <div class="max-w-5xl mx-auto w-full card-pergunta overflow-hidden">

                <div class="p-6 bg-emerald-50 border-b border-emerald-100 flex items-start gap-4">
                    <i class="fa-solid fa-stethoscope text-emerald-600 text-3xl mt-1"></i>
                    <div>
                        <h2 class="text-lg font-bold text-emerald-900">Instruções da Avaliação</h2>
                        <p class="text-sm text-emerald-700 mt-1">Responda a todas as 26 perguntas abaixo considerando o comportamento da criança nos <strong>últimos 6 meses.</strong></p>
                    </div>
                </div>

                <form action="processar_respostas.php" method="POST" class="p-6 md:p-8">
                    <div class="overflow-x-auto rounded-xl border border-emerald-100 shadow-sm">
                        <table class="w-full text-left border-collapse bg-white">
                            <thead>
                                <tr class="table-header text-xs font-black tracking-widest uppercase">
                                    <th class="p-5 w-16 text-center">#</th>
                                    <th class="p-5">Pergunta Clínica</th>
                                    <th class="p-5 w-64 text-center">Frequência (Peso)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-emerald-50 text-sm">

                                <tr class="hover:bg-emerald-50/50 transition-colors">
                                    <td class="p-5 font-black text-emerald-300 text-center text-lg">1</td>
                                    <td class="p-5 font-bold text-slate-700">Quantas horas a criança dorme durante a noite?</td>
                                    <td class="p-5">
                                        <select name="p1" required class="w-full border border-slate-300 bg-slate-50 focus:bg-white rounded-xl p-3 text-sm text-slate-700 focus:outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100 transition-all font-medium">
                                            <option value="">Selecione...</option>
                                            <option value="1">9-11 horas</option>
                                            <option value="2">8-9 horas</option>
                                            <option value="3">7-8 horas</option>
                                            <option value="4">5-7 horas</option>
                                            <option value="5">Menos de 5 horas</option>
                                        </select>
                                    </td>
                                </tr>

                                <tr class="hover:bg-emerald-50/50 transition-colors">
                                    <td class="p-5 font-black text-emerald-300 text-center text-lg">2</td>
                                    <td class="p-5 font-bold text-slate-700">Quanto tempo a criança demora para adormecer?</td>
                                    <td class="p-5">
                                        <select name="p2" required class="w-full border border-slate-300 bg-slate-50 focus:bg-white rounded-xl p-3 text-sm text-slate-700 focus:outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100 transition-all font-medium">
                                            <option value="">Selecione...</option>
                                            <option value="1">Menos de 15 min</option>
                                            <option value="2">15-30 min</option>
                                            <option value="3">30-45 min</option>
                                            <option value="4">45-60 min</option>
                                            <option value="5">Mais de 60 min</option>
                                        </select>
                                    </td>
                                </tr>

                                <?php
                                $perguntas_frequencia = [
                                    3 => "A criança não quer ir para a cama para dormir",
                                    4 => "A criança tem dificuldade para adormecer",
                                    5 => "Antes de adormecer a criança está agitada, nervosa ou sente medo",
                                    6 => "A criança apresenta 'movimentos bruscos', repuxões ou tremores ao adormecer",
                                    7 => "Durante a noite a criança faz movimentos rítmicos com a cabeça e corpo",
                                    8 => "A criança diz que está vendo 'coisas estranhas' um pouco antes de adormecer",
                                    9 => "A criança transpira muito ao adormecer",
                                    10 => "A criança acorda mais de duas vezes durante a noite",
                                    11 => "A criança acorda durante a noite e tem dificuldade em adormecer novamente",
                                    12 => "A criança mexe-se continuamente durante o sono",
                                    13 => "A criança não respira bem durante o sono",
                                    14 => "A criança para de respirar por alguns instantes durante o sono",
                                    15 => "A criança ronca",
                                    16 => "A criança transpira muito durante a noite",
                                    17 => "A criança levanta-se e senta-se na cama ou anda enquanto dorme",
                                    18 => "A criança fala durante o sono",
                                    19 => "A criança range os dentes durante o sono",
                                    20 => "Durante o sono a criança grita angustiada, sem conseguir acordar",
                                    21 => "A criança tem pesadelos que não lembra no dia seguinte",
                                    22 => "A criança tem dificuldade em acordar pela manhã",
                                    23 => "Acorda cansada pela manhã",
                                    24 => "Ao acordar a criança não consegue movimentar-se ou fica paralisada por uns minutos",
                                    25 => "A criança sente-se sonolenta durante o dia",
                                    26 => "Durante o dia a criança adormece em situações inesperadas sem avisar"
                                ];

                                // Loop dinâmico para renderizar o restante das perguntas
                                foreach ($perguntas_frequencia as $num => $texto) {
                                    echo "<tr class='hover:bg-emerald-50/50 transition-colors'>";
                                    echo "<td class='p-5 font-black text-emerald-300 text-center text-lg'>$num</td>";
                                    echo "<td class='p-5 font-semibold text-slate-700'>$texto</td>";
                                    echo "<td class='p-5'>
                                            <select name='p$num' required class='w-full border border-slate-300 bg-slate-50 focus:bg-white rounded-xl p-3 text-sm text-slate-700 focus:outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100 transition-all font-medium'>
                                                <option value=''>Selecione...</option>
                                                <option value='1'>Nunca</option>           <option value='2'>Ocasionalmente</option>  <option value='3'>Algumas vezes</option>   <option value='4'>Quase sempre</option>    <option value='5'>Sempre</option>          </select>
                                          </td>";
                                    echo "</tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-col md:flex-row justify-end items-center gap-4 mt-8">
                        <a href="painel.php" class="w-full md:w-auto px-8 py-4 bg-slate-100 text-slate-600 font-bold rounded-2xl hover:bg-slate-200 transition-all text-center">
                            Cancelar
                        </a>
                        <button type="submit" class="w-full md:w-auto px-10 py-4 bg-emerald-600 text-white font-bold rounded-2xl hover:bg-emerald-700 transition-all shadow-lg flex items-center justify-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-check-double text-lg"></i> Finalizar Avaliação
                        </button>
                    </div>
                </form>
            </div>

            <footer class="mt-12 text-center text-sm text-emerald-700">
                <p>&copy; <strong>2026. Todos os direitos reservados.</strong></p>
                <div class="mt-2 text-emerald-600 flex flex-wrap justify-center gap-1">
                    <strong>Desenvolvido por:</strong>
                    <a href="https://github.com/cyntialara-star" target="_blank" class="font-semibold hover:underline">Lara Cyntia Nanque</a>,
                    <a href="https://github.com/marcianonee" target="_blank" class="font-semibold hover:underline">Marciano Bifa Có</a> e
                    <a href="https://www.linkedin.com/in/tuian-lemos-indami-3215b8299/" target="_blank" class="font-semibold hover:underline">Tuian Indami</a>
                </div>
            </footer>
        </main>
    </div>

</body>

</html>