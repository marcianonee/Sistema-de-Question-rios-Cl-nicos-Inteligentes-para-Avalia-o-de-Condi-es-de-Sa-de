<?php
include('conexao.php');

echo "<div style='font-family: Arial; padding: 20px;'>";
echo "<h2>Verificando o banco de dados...</h2>";

// Lista de colunas que precisamos ter na tabela usuarios
$colunas = [
    'cpf' => 'VARCHAR(20)',
    'telefone' => 'VARCHAR(20)',
    'data_nascimento' => 'DATE',
    'estado' => 'VARCHAR(50)',
    'cidade' => 'VARCHAR(100)',
    'endereco' => 'VARCHAR(255)',
    'formacao' => 'VARCHAR(255)'
];

foreach ($colunas as $coluna => $tipo) {
    // Tenta buscar a coluna
    $check = $conn->query("SHOW COLUMNS FROM usuarios LIKE '$coluna'");

    if ($check->num_rows == 0) {
        // Se a coluna não existir, o próprio PHP cria ela!
        $sql = "ALTER TABLE usuarios ADD COLUMN $coluna $tipo DEFAULT NULL";
        if ($conn->query($sql)) {
            echo "<p style='color: green;'>✅ Coluna <b>$coluna</b> criada com sucesso!</p>";
        } else {
            echo "<p style='color: red;'>❌ Erro ao criar a coluna <b>$coluna</b>: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: blue;'>ℹ️ A coluna <b>$coluna</b> já estava no banco (tudo certo).</p>";
    }
}

echo "<h3>Concluído! Se apareceram mensagens verdes ou azuis, o banco está 100% pronto.</h3>";
echo "<a href='perfil.php' style='padding: 10px 20px; background: #0f172a; color: white; text-decoration: none; border-radius: 8px;'>Voltar para o Perfil</a>";
echo "</div>";
