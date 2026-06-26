<?php
$host = "localhost";
$usuario = "root";
$senha = "5773055";
$banco = "db_clinica";

$conn = new mysqli($host, $usuario, $senha, $banco);

if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}
