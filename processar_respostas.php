<?php
include('conexao.php');
include('proteger.php');

// =========================================================================
// CORRIGE A HORA ERRADA NO HISTÓRICO
// =========================================================================
date_default_timezone_set('America/Sao_Paulo');

// =========================================================================
// CORREÇÃO AUTOMÁTICA DO BANCO DE DADOS (Resolve o erro da coluna 'horario')
// =========================================================================
$check_horario = $conn->query("SHOW COLUMNS FROM respostas_questionarios LIKE 'horario'");
if ($check_horario && $check_horario->num_rows == 0) {
    // Se a coluna 'horario' não existir, o sistema cria ela silenciosamente
    $conn->query("ALTER TABLE respostas_questionarios ADD COLUMN horario TIME DEFAULT NULL");
}
// =========================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_usuario = $_SESSION['id'];
    $data_envio = date('Y-m-d');
    
    // Agora vai capturar a hora exata baseada no fuso de São Paulo
    $horario = date('H:i:s');

    // Capturando as 26 respostas e forçando que sejam números inteiros
    for ($i = 1; $i <= 26; $i++) {
        ${"p$i"} = isset($_POST["p$i"]) ? (int)$_POST["p$i"] : 0;
    }

    // -------------------------------------------------------------------------
    // CÁLCULOS CLÍNICOS - BASEADOS NA ESCALA DE DISTÚRBIOS DE SONO (UNIFESP)
    // -------------------------------------------------------------------------

    // 1. DIMS - Distúrbios de Início e Manutenção do Sono (Itens: 1,2,3,4,5,10,11)
    $escore_dims = $p1 + $p2 + $p3 + $p4 + $p5 + $p10 + $p11;

    // 2. DRS - Distúrbios Respiratórios do Sono (Itens: 13,14,15)
    $escore_drs = $p13 + $p14 + $p15;

    // 3. DD - Distúrbios do Despertar (Itens: 17,20,21)
    $escore_dd = $p17 + $p20 + $p21;

    // 4. DTSV - Distúrbios da Transição Sono-Vigília (Itens: 6,7,8,12,18,19)
    $escore_dtsv = $p6 + $p7 + $p8 + $p12 + $p18 + $p19;

    // 5. SED - Sonolência Excessiva Diurna (Itens: 22,23,24,25,26)
    $escore_sed = $p22 + $p23 + $p24 + $p25 + $p26;

    // 6. HS - Hiperhidrose do Sono (Itens: 9,16)
    $escore_hs = $p9 + $p16;

    // Escore Total Global
    $escore_total = $escore_dims + $escore_drs + $escore_dd + $escore_dtsv + $escore_sed + $escore_hs;

    // Salvando no Banco de Dados
    $sql = "INSERT INTO respostas_questionarios 
            (usuario_id, data_envio, horario, escore_total, escore_dims, escore_drs, escore_dd, escore_dtsv, escore_sed, escore_hs) 
            VALUES 
            ('$id_usuario', '$data_envio', '$horario', '$escore_total', '$escore_dims', '$escore_drs', '$escore_dd', '$escore_dtsv', '$escore_sed', '$escore_hs')";

    if ($conn->query($sql)) {
        header("Location: meus_questionarios.php?sucesso=1");
        exit();
    } else {
        die("Erro ao salvar avaliação clínica: " . $conn->error);
    }
} else {
    header("Location: responder_sono.php");
    exit();
}

?>