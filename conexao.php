<?php
$host = "localhost";
$usuario = "root";
$senha = ""; // A senha fica vazia para o padrão do XAMPP
$banco = "db_clinica";

$conn = new mysqli($host, $usuario, $senha, $banco);

if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}
