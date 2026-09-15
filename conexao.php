<?php
/*
|--------------------------------------------------------------------------
| CONEXÃO COM O BANCO DE DADOS
|--------------------------------------------------------------------------
| Configuração local para XAMPP/MariaDB.
*/

date_default_timezone_set('America/Sao_Paulo');

mysqli_report(MYSQLI_REPORT_OFF);

// Configurações do banco de dados
$host = "127.0.0.1";
$usuario = "root";
$senha = ""; // Altere localmente com a senha do meu MySQL 

// Banco usado para teste de importação
$banco = "db_clinica";

// Cria conexão com MySQL/MariaDB
$conn = new mysqli($host, $usuario, $senha, $banco);

// Verifica erro de conexão
if ($conn->connect_error) {
    error_log("Erro de conexão MySQL: " . $conn->connect_error);
    die("Não foi possível conectar ao banco de dados. Verifique se o MySQL está ligado no XAMPP.");
}

// Define charset para aceitar acentos e caracteres especiais corretamente
if (!$conn->set_charset("utf8mb4")) {
    error_log("Erro ao definir charset utf8mb4: " . $conn->error);
}
?>