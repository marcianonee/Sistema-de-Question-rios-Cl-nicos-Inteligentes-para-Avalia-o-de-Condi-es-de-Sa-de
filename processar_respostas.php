<?php

declare(strict_types=1);

include('conexao.php');
include('proteger.php');

date_default_timezone_set('America/Sao_Paulo');

exigirPerfis(['Paciente']);

$id_usuario = (int)($_SESSION['id'] ?? 0);
$ip_usuario = $_SERVER['REMOTE_ADDR'] ?? 'IP não identificado';

function redirecionarErro(string $codigo = 'validacao'): void
{
    header("Location: responder_sono.php?erro=" . urlencode($codigo));
    exit();
}

function colunaExiste(mysqli $conn, string $tabela, string $coluna): bool
{
    // MariaDB/MySQL não aceita placeholder (?) diretamente em SHOW COLUMNS.
    // Por isso usamos INFORMATION_SCHEMA, que é seguro com prepared statement.
    $sql = "SELECT COUNT(*) AS total
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND COLUMN_NAME = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("ss", $tabela, $coluna);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $linha = $resultado ? $resultado->fetch_assoc() : ['total' => 0];
    $stmt->close();

    return ((int)($linha['total'] ?? 0)) > 0;
}

function garantirEstruturaQuestionario(mysqli $conn): void
{
    $conn->query("CREATE TABLE IF NOT EXISTS respostas_questionarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        escore_total INT NOT NULL,
        escore_dims INT NOT NULL,
        escore_drs INT NOT NULL,
        escore_dd INT NOT NULL,
        escore_dtsv INT NOT NULL,
        escore_sed INT NOT NULL,
        escore_hs INT NOT NULL,
        data_envio DATETIME NOT NULL,
        horario TIME DEFAULT NULL,
        respostas_json LONGTEXT NULL,
        risco_geral VARCHAR(30) DEFAULT NULL,
        interpretacao TEXT NULL,
        INDEX idx_usuario_id (usuario_id),
        INDEX idx_data_envio (data_envio)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $colunas = [
        'horario' => "ALTER TABLE respostas_questionarios ADD COLUMN horario TIME DEFAULT NULL",
        'respostas_json' => "ALTER TABLE respostas_questionarios ADD COLUMN respostas_json LONGTEXT NULL",
        'risco_geral' => "ALTER TABLE respostas_questionarios ADD COLUMN risco_geral VARCHAR(30) DEFAULT NULL",
        'interpretacao' => "ALTER TABLE respostas_questionarios ADD COLUMN interpretacao TEXT NULL",
    ];

    foreach ($colunas as $coluna => $alterSql) {
        if (!colunaExiste($conn, 'respostas_questionarios', $coluna)) {
            $conn->query($alterSql);
        }
    }
}

function registrarAuditoriaQuestionario(mysqli $conn, int $usuario_id, string $acao, string $detalhes, string $ip): void
{
    $sql = "INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("isss", $usuario_id, $acao, $detalhes, $ip);
        $stmt->execute();
        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: responder_sono.php");
    exit();
}

$csrf_post = $_POST['csrf_token'] ?? '';
$csrf_sessao = $_SESSION['csrf_questionario_sono'] ?? '';

if ($csrf_post === '' || $csrf_sessao === '' || !hash_equals((string)$csrf_sessao, (string)$csrf_post)) {
    redirecionarErro('csrf');
}

garantirEstruturaQuestionario($conn);

/*
|--------------------------------------------------------------------------
| Validação das 26 respostas
|--------------------------------------------------------------------------
| Cada item precisa existir e estar entre 1 e 5.
*/
$respostas = [];

for ($i = 1; $i <= 26; $i++) {
    if (!isset($_POST["p$i"])) {
        redirecionarErro('incompleto');
    }

    $valor = filter_var($_POST["p$i"], FILTER_VALIDATE_INT);

    if ($valor === false || $valor < 1 || $valor > 5) {
        redirecionarErro('valor_invalido');
    }

    $respostas[$i] = $valor;
}

/*
|--------------------------------------------------------------------------
| Prevenção de duplo envio acidental
|--------------------------------------------------------------------------
*/
$hash_respostas = hash('sha256', json_encode($respostas, JSON_UNESCAPED_UNICODE));
$agora = time();

if (
    isset($_SESSION['ultimo_questionario_hash'], $_SESSION['ultimo_questionario_tempo']) &&
    $_SESSION['ultimo_questionario_hash'] === $hash_respostas &&
    ($agora - (int)$_SESSION['ultimo_questionario_tempo']) < 15
) {
    header("Location: meus_questionarios.php?duplicado=1");
    exit();
}

/*
|--------------------------------------------------------------------------
| Cálculos clínicos conforme a Escala de Distúrbios de Sono em Crianças
|--------------------------------------------------------------------------
*/
$escore_dims = $respostas[1] + $respostas[2] + $respostas[3] + $respostas[4] + $respostas[5] + $respostas[10] + $respostas[11];
$escore_drs  = $respostas[13] + $respostas[14] + $respostas[15];
$escore_dd   = $respostas[17] + $respostas[20] + $respostas[21];
$escore_dtsv = $respostas[6] + $respostas[7] + $respostas[8] + $respostas[12] + $respostas[18] + $respostas[19];
$escore_sed  = $respostas[22] + $respostas[23] + $respostas[24] + $respostas[25] + $respostas[26];
$escore_hs   = $respostas[9] + $respostas[16];

$escore_total = $escore_dims + $escore_drs + $escore_dd + $escore_dtsv + $escore_sed + $escore_hs;

$limites = [
    'Distúrbios de início e manutenção do sono' => ['valor' => $escore_dims, 'limite' => 21],
    'Distúrbios respiratórios do sono' => ['valor' => $escore_drs, 'limite' => 6],
    'Distúrbios do despertar' => ['valor' => $escore_dd, 'limite' => 11],
    'Distúrbios da transição sono-vigília' => ['valor' => $escore_dtsv, 'limite' => 23],
    'Sonolência excessiva diurna' => ['valor' => $escore_sed, 'limite' => 19],
    'Hiperhidrose do sono' => ['valor' => $escore_hs, 'limite' => 7],
];

$alertas = [];

foreach ($limites as $nome => $dados) {
    if ($dados['valor'] > $dados['limite']) {
        $alertas[] = $nome;
    }
}

$risco_geral = count($alertas) > 0 ? 'Alto Risco' : 'Baixo Risco';

if (count($alertas) > 0) {
    $interpretacao = 'A avaliação apresentou escores acima do limite aceitável em: ' . implode(', ', $alertas) . '. Recomenda-se acompanhamento profissional.';
} else {
    $interpretacao = 'Nenhum limite clínico por dimensão foi ultrapassado nesta avaliação.';
}

$data_envio = date('Y-m-d H:i:s');
$horario = date('H:i:s');
$respostas_json = json_encode($respostas, JSON_UNESCAPED_UNICODE);

/*
|--------------------------------------------------------------------------
| Salva avaliação
|--------------------------------------------------------------------------
*/
$sql = "INSERT INTO respostas_questionarios
        (usuario_id, data_envio, horario, escore_total, escore_dims, escore_drs, escore_dd, escore_dtsv, escore_sed, escore_hs, respostas_json, risco_geral, interpretacao)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    redirecionarErro('banco');
}

$stmt->bind_param(
    "issiiiiiiisss",
    $id_usuario,
    $data_envio,
    $horario,
    $escore_total,
    $escore_dims,
    $escore_drs,
    $escore_dd,
    $escore_dtsv,
    $escore_sed,
    $escore_hs,
    $respostas_json,
    $risco_geral,
    $interpretacao
);

if (!$stmt->execute()) {
    $stmt->close();
    redirecionarErro('salvar');
}

$stmt->close();

$_SESSION['ultimo_questionario_hash'] = $hash_respostas;
$_SESSION['ultimo_questionario_tempo'] = $agora;
unset($_SESSION['csrf_questionario_sono']);

registrarAuditoriaQuestionario(
    $conn,
    $id_usuario,
    'Questionário de Sono Respondido',
    "Paciente respondeu a avaliação de sono. Escore total: {$escore_total}. Risco: {$risco_geral}.",
    $ip_usuario
);

header("Location: meus_questionarios.php?sucesso=1");
exit();