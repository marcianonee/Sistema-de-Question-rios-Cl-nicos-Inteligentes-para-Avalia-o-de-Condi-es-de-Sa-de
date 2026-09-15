<?php
include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');
exigirPerfis(['Administrador_Global', 'Super_Usuario', 'Coordenador', 'Monitor']);

$id_logado = (int)($_SESSION['id'] ?? 0);
$tipo_logado = $_SESSION['tipo'] ?? '';
$id_relatorio = isset($_GET['id']) ? (int)$_GET['id'] : 0;

function e($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

function registrarAuditoriaVerRel(mysqli $conn, int $usuario_id, string $acao, string $detalhes): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $stmt = $conn->prepare("INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param('isss', $usuario_id, $acao, $detalhes, $ip);
        $stmt->execute();
        $stmt->close();
    }
}

function telaNegadaVerRel(string $mensagem): void
{
    http_response_code(403);
    echo "<!DOCTYPE html><html lang='pt-br'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'><title>Acesso negado</title><script src='https://cdn.tailwindcss.com'></script></head><body class='min-h-screen bg-slate-50 flex items-center justify-center p-4'><div class='max-w-md w-full bg-white border border-slate-200 rounded-2xl shadow p-8 text-center'><div class='w-14 h-14 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl'>!</div><h1 class='text-xl font-black text-slate-800 mb-2'>Acesso negado</h1><p class='text-slate-500 mb-6'>" . e($mensagem) . "</p><a href='relatorios_recebidos.php' class='inline-block bg-slate-800 text-white px-5 py-3 rounded-xl font-bold'>Voltar para a Caixa de Entrada</a></div></body></html>";
    exit();
}

if ($id_relatorio <= 0) {
    telaNegadaVerRel('Documento inválido ou não informado.');
}

$sql = "SELECT r.*, 
               remetente.nome AS remetente_nome, remetente.tipo AS remetente_tipo, remetente.email AS remetente_email,
               paciente.nome AS paciente_nome, paciente.cpf AS paciente_cpf, paciente.email AS paciente_email, paciente.estado AS paciente_estado, paciente.cidade AS paciente_cidade, paciente.doenca AS paciente_doenca
        FROM relatorios_compartilhados r
        JOIN usuarios remetente ON r.remetente_id = remetente.id
        LEFT JOIN usuarios paciente ON r.paciente_id = paciente.id
        WHERE r.id = ? AND r.destinatario_id = ?
        LIMIT 1";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    telaNegadaVerRel('Não foi possível abrir o documento neste momento.');
}
$stmt->bind_param('ii', $id_relatorio, $id_logado);
$stmt->execute();
$query = $stmt->get_result();
if ($query->num_rows !== 1) {
    $stmt->close();
    registrarAuditoriaVerRel($conn, $id_logado, 'Tentativa de acesso negado', 'Tentou abrir relatório compartilhado inexistente ou não destinado a ele. ID: ' . $id_relatorio);
    telaNegadaVerRel('Você não tem permissão para visualizar este documento ou ele foi removido.');
}
$dados = $query->fetch_assoc();
$stmt->close();

if ((int)$dados['lido'] === 0) {
    $stmt_lido = $conn->prepare("UPDATE relatorios_compartilhados SET lido = 1 WHERE id = ? AND destinatario_id = ?");
    if ($stmt_lido) {
        $stmt_lido->bind_param('ii', $id_relatorio, $id_logado);
        $stmt_lido->execute();
        $stmt_lido->close();
    }
}

$prontuario_recente = null;
$questionario_recente = null;
$categorias = [];

if (!empty($dados['paciente_id'])) {
    $paciente_id = (int)$dados['paciente_id'];

    $stmt_p = $conn->prepare("SELECT pr.*, u.nome AS profissional_nome, u.tipo AS profissional_tipo
                              FROM prontuarios pr
                              JOIN usuarios u ON pr.profissional_id = u.id
                              WHERE pr.paciente_id = ?
                              ORDER BY pr.data_registro DESC
                              LIMIT 1");
    if ($stmt_p) {
        $stmt_p->bind_param('i', $paciente_id);
        $stmt_p->execute();
        $prontuario_recente = $stmt_p->get_result()->fetch_assoc() ?: null;
        $stmt_p->close();
    }

    $stmt_q = $conn->prepare("SELECT * FROM respostas_questionarios WHERE usuario_id = ? ORDER BY data_envio DESC, horario DESC LIMIT 1");
    if ($stmt_q) {
        $stmt_q->bind_param('i', $paciente_id);
        $stmt_q->execute();
        $questionario_recente = $stmt_q->get_result()->fetch_assoc() ?: null;
        $stmt_q->close();
    }

    if ($questionario_recente) {
        $categorias = [
            ['nome' => 'DIMS - Início e manutenção', 'valor' => (int)$questionario_recente['escore_dims'], 'limite' => 21],
            ['nome' => 'DRS - Respiratórios', 'valor' => (int)$questionario_recente['escore_drs'], 'limite' => 6],
            ['nome' => 'DD - Despertar', 'valor' => (int)$questionario_recente['escore_dd'], 'limite' => 11],
            ['nome' => 'DTSV - Transição sono-vigília', 'valor' => (int)$questionario_recente['escore_dtsv'], 'limite' => 23],
            ['nome' => 'SED - Sonolência diurna', 'valor' => (int)$questionario_recente['escore_sed'], 'limite' => 19],
            ['nome' => 'HS - Hiperhidrose', 'valor' => (int)$questionario_recente['escore_hs'], 'limite' => 7],
        ];
    }
}

registrarAuditoriaVerRel($conn, $id_logado, 'Visualização de relatório compartilhado', 'Visualizou relatório compartilhado ID ' . $id_relatorio);

$cor_tema = 'bg-blue-600';
if ($tipo_logado === 'Administrador_Global') $cor_tema = 'bg-purple-600';
elseif ($tipo_logado === 'Super_Usuario') $cor_tema = 'bg-rose-600';
elseif ($tipo_logado === 'Coordenador') $cor_tema = 'bg-amber-600';
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documento Compartilhado</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: white;
            }

            .print-card {
                box-shadow: none !important;
                border: 1px solid #e2e8f0 !important;
            }
        }
    </style>
</head>

<body class="min-h-screen text-slate-800 bg-slate-50">
    <main class="w-full max-w-5xl mx-auto p-4 md:p-8">
        <div class="no-print flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full <?php echo e($cor_tema); ?> text-white flex items-center justify-center text-xl shadow-md"><i class="fa-solid fa-file-invoice"></i></div>
                <div>
                    <h1 class="text-2xl font-black text-slate-800 leading-tight">Documento Compartilhado</h1>
                    <p class="text-slate-500 font-medium text-sm mt-0.5">Relatório recebido pela sua caixa de entrada institucional.</p>
                </div>
            </div>
            <div class="flex gap-2">
                <button onclick="window.print()" class="px-4 py-2.5 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-lg font-bold shadow-sm"><i class="fa-solid fa-print mr-1"></i> Imprimir</button>
                <a href="relatorios_recebidos.php" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-900 text-white rounded-lg font-bold shadow-sm"><i class="fa-solid fa-arrow-left mr-1"></i> Voltar</a>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden print-card">
            <div class="bg-slate-800 p-6 text-white flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-1">Enviado por</p>
                    <h3 class="text-xl font-bold"><?php echo e($dados['remetente_nome']); ?></h3>
                    <p class="text-slate-300 text-sm"><i class="fa-solid fa-user-tag text-slate-400 mr-1.5"></i><?php echo e(str_replace('_', ' ', $dados['remetente_tipo'])); ?> · <?php echo e($dados['remetente_email']); ?></p>
                </div>
                <div class="text-left md:text-right">
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-1">Data do compartilhamento</p>
                    <div class="inline-flex items-center gap-2 bg-slate-700/50 px-3 py-1.5 rounded-lg border border-slate-600"><i class="fa-solid fa-calendar-day text-slate-300"></i><span class="font-bold text-sm"><?php echo date('d/m/Y \à\s H:i', strtotime($dados['data_envio'])); ?></span></div>
                </div>
            </div>

            <div class="p-4 md:p-8 space-y-6">
                <section class="bg-indigo-50 border border-indigo-100 rounded-xl p-4">
                    <div class="flex flex-col md:flex-row md:items-center gap-4">
                        <div class="w-12 h-12 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center text-xl shrink-0"><i class="fa-solid fa-bed-pulse"></i></div>
                        <div class="flex-1">
                            <p class="text-xs font-bold text-indigo-400 uppercase tracking-wider mb-0.5">Paciente relacionado</p>
                            <h4 class="font-bold text-indigo-900 text-lg"><?php echo !empty($dados['paciente_nome']) ? e($dados['paciente_nome']) : 'Relatório geral / sem paciente específico'; ?></h4>
                            <?php if (!empty($dados['paciente_cpf'])): ?><p class="text-sm text-indigo-600 font-medium">CPF: <?php echo e($dados['paciente_cpf']); ?> · <?php echo e(($dados['paciente_cidade'] ?? '-') . '/' . ($dados['paciente_estado'] ?? '-')); ?></p><?php endif; ?>
                        </div>
                        <span class="bg-indigo-600 text-white px-3 py-1.5 rounded-lg text-xs font-bold shadow-sm uppercase tracking-wide"><?php echo e($dados['tipo_relatorio'] ?? 'Relatório Clínico'); ?></span>
                    </div>
                </section>

                <?php if (!empty($dados['paciente_id'])): ?>
                    <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-slate-50 border border-slate-100 rounded-xl p-4">
                            <p class="text-xs font-bold text-slate-400 uppercase mb-1">E-mail</p>
                            <p class="font-bold text-slate-700"><?php echo e($dados['paciente_email'] ?: 'Não informado'); ?></p>
                        </div>
                        <div class="bg-slate-50 border border-slate-100 rounded-xl p-4">
                            <p class="text-xs font-bold text-slate-400 uppercase mb-1">Doença base</p>
                            <p class="font-bold text-slate-700"><?php echo e($dados['paciente_doenca'] ?: 'Não informada'); ?></p>
                        </div>
                        <div class="bg-slate-50 border border-slate-100 rounded-xl p-4">
                            <p class="text-xs font-bold text-slate-400 uppercase mb-1">Localização</p>
                            <p class="font-bold text-slate-700"><?php echo e(($dados['paciente_cidade'] ?? '-') . ' / ' . ($dados['paciente_estado'] ?? '-')); ?></p>
                        </div>
                    </section>

                    <section class="bg-white border border-slate-200 rounded-xl p-5">
                        <h3 class="text-sm font-bold text-slate-500 uppercase tracking-wider mb-4"><i class="fa-solid fa-notes-medical mr-1.5 text-emerald-500"></i> Última evolução clínica</h3>
                        <?php if ($prontuario_recente): ?>
                            <div class="bg-slate-50 border border-slate-100 rounded-xl p-4">
                                <div class="flex flex-col sm:flex-row sm:justify-between gap-2 mb-3"><strong class="text-slate-800"><?php echo e($prontuario_recente['profissional_nome']); ?> <span class="text-xs text-slate-400">(<?php echo e(str_replace('_', ' ', $prontuario_recente['profissional_tipo'])); ?>)</span></strong><span class="text-xs font-bold text-slate-400"><?php echo date('d/m/Y H:i', strtotime($prontuario_recente['data_registro'])); ?></span></div>
                                <p class="text-sm text-slate-600 leading-relaxed whitespace-pre-wrap"><?php echo e($prontuario_recente['anotacao']); ?></p>
                            </div>
                        <?php else: ?>
                            <p class="text-sm text-slate-400 italic">Nenhuma evolução clínica encontrada para este paciente.</p>
                        <?php endif; ?>
                    </section>

                    <section class="bg-white border border-slate-200 rounded-xl p-5">
                        <h3 class="text-sm font-bold text-slate-500 uppercase tracking-wider mb-4"><i class="fa-solid fa-chart-simple mr-1.5 text-indigo-500"></i> Último questionário de sono</h3>
                        <?php if ($questionario_recente): ?>
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4 bg-slate-50 border border-slate-100 rounded-xl p-4">
                                <div>
                                    <p class="text-xs font-bold text-slate-400 uppercase">Data da avaliação</p>
                                    <p class="font-bold text-slate-700"><?php echo date('d/m/Y', strtotime($questionario_recente['data_envio'])); ?> <?php echo !empty($questionario_recente['horario']) ? 'às ' . e(substr($questionario_recente['horario'], 0, 5)) : ''; ?></p>
                                </div>
                                <div class="text-left sm:text-right">
                                    <p class="text-xs font-bold text-slate-400 uppercase">Escore global</p>
                                    <p class="text-2xl font-black text-indigo-600"><?php echo (int)$questionario_recente['escore_total']; ?></p>
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm text-left min-w-[640px]">
                                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold">
                                        <tr>
                                            <th class="p-3">Categoria</th>
                                            <th class="p-3">Pontuação</th>
                                            <th class="p-3">Limite</th>
                                            <th class="p-3">Resultado</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <?php foreach ($categorias as $cat): ?><tr>
                                                <td class="p-3 font-medium"><?php echo e($cat['nome']); ?></td>
                                                <td class="p-3 font-bold"><?php echo (int)$cat['valor']; ?></td>
                                                <td class="p-3">Até <?php echo (int)$cat['limite']; ?></td>
                                                <td class="p-3"><span class="px-2 py-1 rounded-full text-[10px] font-bold <?php echo $cat['valor'] > $cat['limite'] ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700'; ?>"><?php echo $cat['valor'] > $cat['limite'] ? 'Acima do limite' : 'Aceitável'; ?></span></td>
                                            </tr><?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-sm text-slate-400 italic">Nenhum questionário de sono encontrado para este paciente.</p>
                        <?php endif; ?>
                    </section>
                <?php else: ?>
                    <section class="bg-slate-50 border border-slate-100 rounded-xl p-6">
                        <h3 class="font-bold text-slate-700 mb-2">Relatório geral compartilhado</h3>
                        <p class="text-sm text-slate-500 leading-relaxed">Este documento representa um relatório geral da estrutura administrativa. Para relatórios individuais, o remetente deve compartilhar um dossiê vinculado a um paciente específico.</p>
                    </section>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>

</html>