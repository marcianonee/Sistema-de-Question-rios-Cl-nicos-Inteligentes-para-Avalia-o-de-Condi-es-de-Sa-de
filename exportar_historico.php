<?php
include('conexao.php');
include('proteger.php');

$id_usuario = $_SESSION['id'];
$id_relatorio = (int)$_GET['id'];
$formato = isset($_GET['formato']) ? $_GET['formato'] : 'pdf';

// Privacidade: Apenas o dono do relatório pode acessar
$sql = "SELECT r.*, u.nome, u.cpf, u.data_nascimento FROM respostas_questionarios r 
        JOIN usuarios u ON r.usuario_id = u.id 
        WHERE r.id = '$id_relatorio' AND r.usuario_id = '$id_usuario'";

$res = $conn->query($sql);
if ($res->num_rows == 0) {
    die("Acesso negado ou relatório não encontrado.");
}
$d = $res->fetch_assoc();

// Cálculos de Alerta de acordo com a tabela que o prof deu
$alertas = [];
if ($d['escore_dims'] > 21) $alertas[] = "Início e Manutenção do Sono (DIMS)";
if ($d['escore_drs'] > 6)   $alertas[] = "Distúrbios Respiratórios do Sono (DRS)";
if ($d['escore_dd'] > 11)  $alertas[] = "Distúrbios do Despertar (DD)";
if ($d['escore_dtsv'] > 23) $alertas[] = "Transição Sono-Vigília (DTSV)";
if ($d['escore_sed'] > 19)  $alertas[] = "Sonolência Excessiva Diurna (SED)";
if ($d['escore_hs'] > 7)   $alertas[] = "Hiperhidrose do Sono (HS)";

$status = (count($alertas) > 0) ? "ALTO RISCO" : "BAIXO RISCO (Aceitável)";

// LÓGICA PARA EXPORTAR CSV (EXCEL)
if ($formato === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Historico_Sono_' . date('d-m-Y', strtotime($d['data_envio'])) . '.csv');

    $output = fopen('php://output', 'w');

    // Força o encoding UTF-8 para o Excel ler acentos corretamente
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    fputcsv($output, array('Saúde+ - Relatório de Avaliação Clínica (SDSC - UNIFESP)'));
    fputcsv($output, array('Paciente', $d['nome']));
    fputcsv($output, array('Data do Envio', date('d/m/Y', strtotime($d['data_envio']))));
    fputcsv($output, array('Status Global', $status));
    fputcsv($output, array(''));
    fputcsv($output, array('Categoria do Distúrbio', 'Pontuação Obtida', 'Limite Aceitável'));
    fputcsv($output, array('Escore Global', $d['escore_total'], '87'));
    fputcsv($output, array('Início e Manutenção (DIMS)', $d['escore_dims'], '21'));
    fputcsv($output, array('Distúrbios Respiratórios (DRS)', $d['escore_drs'], '6'));
    fputcsv($output, array('Distúrbios do Despertar (DD)', $d['escore_dd'], '11'));
    fputcsv($output, array('Transição Sono-Vigília (DTSV)', $d['escore_dtsv'], '23'));
    fputcsv($output, array('Sonolência Diurna (SED)', $d['escore_sed'], '19'));
    fputcsv($output, array('Suor Noturno (HS)', $d['escore_hs'], '7'));

    fclose($output);
    exit();
}


// LÓGICA PARA EXPORTAR PDF (HTML PARA IMPRESSÃO)

if ($formato === 'pdf') {
?>
    <!DOCTYPE html>
    <html lang="pt-br">

    <head>
        <meta charset="UTF-8">
        <title>Relatório Clínico - <?php echo $d['nome']; ?></title>
        <style>
            body {
                font-family: sans-serif;
                color: #333;
                padding: 40px;
            }

            .header {
                border-bottom: 2px solid #0f766e;
                padding-bottom: 10px;
                margin-bottom: 30px;
            }

            .title {
                color: #0f766e;
                font-size: 24px;
                font-weight: bold;
            }

            .info-box {
                background: #f0fdfa;
                padding: 20px;
                border-radius: 10px;
                margin-bottom: 30px;
                border: 1px solid #ccfbf1;
            }

            .status {
                padding: 10px 20px;
                border-radius: 50px;
                font-weight: bold;
                display: inline-block;
                margin-top: 10px;
            }

            .alto-risco {
                background: #fee2e2;
                color: #b91c1c;
            }

            .baixo-risco {
                background: #d1fae5;
                color: #065f46;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 20px;
            }

            th {
                background: #134e4a;
                color: white;
                padding: 12px;
                text-align: left;
            }

            td {
                padding: 12px;
                border-bottom: 1px solid #eee;
            }

            .alert {
                color: #b91c1c;
                font-weight: bold;
            }

            .normal {
                color: #059669;
            }

            .footer {
                margin-top: 50px;
                text-align: center;
                font-size: 10px;
                color: #999;
            }

            @media print {
                .no-print {
                    display: none;
                }
            }
        </style>
    </head>

    <body onload="window.print()">
        <div class="no-print" style="background: #ffedd5; padding: 15px; text-align: center; font-weight: bold; border-radius: 5px; margin-bottom: 20px;">
            Dica: Clique no botão "Salvar como PDF" ou "Imprimir para PDF" na janela que acabou de abrir.
        </div>

        <div class="header">
            <div class="title">Saúde+ | Relatório de Avaliação</div>
            <p>Escala de Distúrbios do Sono em Crianças (SDSC - UNIFESP)</p>
        </div>

        <div class="info-box">
            <h3>Paciente: <?php echo $d['nome']; ?></h3>
            <p><strong>Data da Avaliação:</strong> <?php echo date('d/m/Y', strtotime($d['data_envio'])); ?></p>
            <p><strong>Escore Global Calculado:</strong> <?php echo $d['escore_total']; ?> pontos</p>
            <div class="status <?php echo (count($alertas) > 0) ? 'alto-risco' : 'baixo-risco'; ?>">
                CLASSIFICAÇÃO DO SISTEMA: <?php echo $status; ?>
            </div>
        </div>

        <h3>Detalhamento Clínico por Categoria</h3>
        <table>
            <thead>
                <tr>
                    <th>Categoria do Distúrbio</th>
                    <th>Sua Pontuação</th>
                    <th>Limite Aceitável</th>
                    <th>Resultado</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Início e Manutenção (DIMS)</td>
                    <td><?php echo $d['escore_dims']; ?></td>
                    <td>Até 21</td>
                    <td class="<?php echo ($d['escore_dims'] > 21) ? 'alert' : 'normal'; ?>"><?php echo ($d['escore_dims'] > 21) ? 'Acima do Limite' : 'Aceitável'; ?></td>
                </tr>
                <tr>
                    <td>Respiratórios (DRS)</td>
                    <td><?php echo $d['escore_drs']; ?></td>
                    <td>Até 6</td>
                    <td class="<?php echo ($d['escore_drs'] > 6) ? 'alert' : 'normal'; ?>"><?php echo ($d['escore_drs'] > 6) ? 'Acima do Limite' : 'Aceitável'; ?></td>
                </tr>
                <tr>
                    <td>Despertar (DD)</td>
                    <td><?php echo $d['escore_dd']; ?></td>
                    <td>Até 11</td>
                    <td class="<?php echo ($d['escore_dd'] > 11) ? 'alert' : 'normal'; ?>"><?php echo ($d['escore_dd'] > 11) ? 'Acima do Limite' : 'Aceitável'; ?></td>
                </tr>
                <tr>
                    <td>Transição Sono-Vigília (DTSV)</td>
                    <td><?php echo $d['escore_dtsv']; ?></td>
                    <td>Até 23</td>
                    <td class="<?php echo ($d['escore_dtsv'] > 23) ? 'alert' : 'normal'; ?>"><?php echo ($d['escore_dtsv'] > 23) ? 'Acima do Limite' : 'Aceitável'; ?></td>
                </tr>
                <tr>
                    <td>Sonolência Diurna (SED)</td>
                    <td><?php echo $d['escore_sed']; ?></td>
                    <td>Até 19</td>
                    <td class="<?php echo ($d['escore_sed'] > 19) ? 'alert' : 'normal'; ?>"><?php echo ($d['escore_sed'] > 19) ? 'Acima do Limite' : 'Aceitável'; ?></td>
                </tr>
                <tr>
                    <td>Suor Noturno (HS)</td>
                    <td><?php echo $d['escore_hs']; ?></td>
                    <td>Até 7</td>
                    <td class="<?php echo ($d['escore_hs'] > 7) ? 'alert' : 'normal'; ?>"><?php echo ($d['escore_hs'] > 7) ? 'Acima do Limite' : 'Aceitável'; ?></td>
                </tr>
            </tbody>
        </table>

        <div class="footer">
            Relatório gerado em <?php echo date('d/m/Y'); ?> pelo sistema Saúde+<br>
            Equipe Desenvolvedora: Lara Cyntia, Marciano Bifa e Tuian Lemos.
        </div>
    </body>

    </html>
<?php
    exit();
}
?>