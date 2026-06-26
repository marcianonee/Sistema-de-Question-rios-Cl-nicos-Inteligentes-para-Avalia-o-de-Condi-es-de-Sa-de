<?php
include('conexao.php');
include('proteger.php');


if(isset($_POST['id'])) {

   
    $id = (int)$_POST['id'];
    $nome = $conn->real_escape_string($_POST['nome']);
    $email = $conn->real_escape_string($_POST['email']);
    $telefone = $conn->real_escape_string($_POST['telefone']);
    $sexo = $conn->real_escape_string($_POST['sexo']);
    $endereco = $conn->real_escape_string($_POST['endereco']);

    $sql_update = "UPDATE usuarios SET 
                    nome = '$nome', 
                    email = '$email', 
                    telefone = '$telefone', 
                    sexo = '$sexo', 
                    endereco = '$endereco' 
                   WHERE id = '$id'";

    if($conn->query($sql_update)) {
        echo "<script>
                alert('Dados atualizados com sucesso!');
                window.location.href='gerenciar_pacientes.php';
              </script>";
    } else {
        echo "<script>
                alert('Erro ao atualizar: " . $conn->error . "');
                window.location.href='gerenciar_pacientes.php';
              </script>";
    }
} else {
    header("Location: gerenciar_pacientes.php");
}
?>