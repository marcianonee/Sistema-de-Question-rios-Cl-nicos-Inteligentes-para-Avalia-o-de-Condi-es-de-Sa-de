<?php

declare(strict_types=1);

require_once('conexao.php');
require_once('proteger.php');

/*
|--------------------------------------------------------------------------
| GERENCIAR USUÁRIOS
|--------------------------------------------------------------------------
| Perfis do sistema:
| - Administrador_Global
| - Super_Usuario
| - Coordenador
| - Monitor
| - Paciente
|
| Esta tela gerencia somente Super_Usuario, Coordenador e Monitor.
| Monitor e Paciente não acessam esta tela.
*/

exigirPerfis([
    'Administrador_Global',
    'Super_Usuario',
    'Coordenador'
]);

$id_logado = (int)($_SESSION['id'] ?? 0);
$nome_logado = $_SESSION['nome'] ?? 'Utilizador';
$tipo_logado = $_SESSION['tipo'] ?? '';
$ip_usuario = $_SERVER['REMOTE_ADDR'] ?? 'IP não identificado';

$tipos_gestao_validos = ['Super_Usuario', 'Coordenador', 'Monitor'];

$permissoes_gestao = [
    'Administrador_Global' => ['Super_Usuario', 'Coordenador', 'Monitor'],
    'Super_Usuario' => ['Coordenador', 'Monitor'],
    'Coordenador' => ['Monitor']
];

$tipo_gestao = $_GET['tipo'] ?? '';

if ($tipo_gestao === '') {
    if ($tipo_logado === 'Administrador_Global') {
        $tipo_gestao = 'Super_Usuario';
    } elseif ($tipo_logado === 'Super_Usuario') {
        $tipo_gestao = 'Coordenador';
    } else {
        $tipo_gestao = 'Monitor';
    }
}

if (!in_array($tipo_gestao, $tipos_gestao_validos, true)) {
    bloquearAcesso('Tipo de gestão inválido.');
}

if (!in_array($tipo_gestao, $permissoes_gestao[$tipo_logado] ?? [], true)) {
    bloquearAcesso('Seu perfil não possui permissão para gerenciar este tipo de usuário.');
}

$titulos = [
    'Super_Usuario' => 'Super Usuários',
    'Coordenador' => 'Coordenadores',
    'Monitor' => 'Monitores'
];

$titulo_pagina = $titulos[$tipo_gestao] ?? 'Usuários';
$mensagem = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

/*
|--------------------------------------------------------------------------
| Tabela de histórico de transferências
|--------------------------------------------------------------------------
| A criação automática evita erro caso a tabela ainda não exista.
| O arquivo SQL separado também foi gerado para você versionar no banco.
*/
$conn->query("CREATE TABLE IF NOT EXISTS transferencias_usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    tipo_usuario VARCHAR(30) NOT NULL,
    superior_anterior_id INT NULL,
    superior_novo_id INT NOT NULL,
    motivo TEXT NOT NULL,
    atualizou_localizacao TINYINT(1) NOT NULL DEFAULT 0,
    responsavel_id INT NOT NULL,
    ip_origem VARCHAR(45) DEFAULT NULL,
    data_transferencia DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_usuario_id (usuario_id),
    INDEX idx_responsavel_id (responsavel_id),
    INDEX idx_superior_novo_id (superior_novo_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

function h($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

function alerta(string $tipo, string $texto): string
{
    $classes = [
        'sucesso' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'erro' => 'bg-rose-50 text-rose-700 border-rose-200',
        'info' => 'bg-blue-50 text-blue-700 border-blue-200',
        'aviso' => 'bg-amber-50 text-amber-700 border-amber-200'
    ];

    $icones = [
        'sucesso' => 'fa-check-circle',
        'erro' => 'fa-triangle-exclamation',
        'info' => 'fa-circle-info',
        'aviso' => 'fa-circle-exclamation'
    ];

    $classe = $classes[$tipo] ?? $classes['info'];
    $icone = $icones[$tipo] ?? $icones['info'];

    return "<div class='{$classe} border p-4 rounded-2xl mb-6 font-semibold flex items-start gap-3'>
                <i class='fa-solid {$icone} mt-0.5'></i>
                <span>" . h($texto) . "</span>
            </div>";
}

function limparTexto(string $valor, int $limite = 255): string
{
    $valor = trim($valor);
    $valor = preg_replace('/\s+/', ' ', $valor);
    return mb_substr($valor, 0, $limite, 'UTF-8');
}

function validarData(?string $data): ?string
{
    $data = trim((string)$data);

    if ($data === '') {
        return null;
    }

    $partes = explode('-', $data);

    if (count($partes) !== 3) {
        return null;
    }

    [$ano, $mes, $dia] = $partes;

    if (!checkdate((int)$mes, (int)$dia, (int)$ano)) {
        return null;
    }

    if (strtotime($data) > strtotime(date('Y-m-d'))) {
        return null;
    }

    return $data;
}

function validarCsrf(): void
{
    $token_enviado = $_POST['csrf_token'] ?? '';
    $token_sessao = $_SESSION['csrf_token'] ?? '';

    if ($token_enviado === '' || $token_sessao === '' || !hash_equals($token_sessao, $token_enviado)) {
        bloquearAcesso('Requisição inválida. Atualize a página e tente novamente.');
    }
}

function registrarAuditoriaUsuarios(mysqli $conn, int $usuario_id, string $acao, string $detalhes): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'IP não identificado';
    $stmt = $conn->prepare("INSERT INTO auditoria (usuario_id, acao, detalhes, ip_origem) VALUES (?, ?, ?, ?)");

    if (!$stmt) {
        return;
    }

    $stmt->bind_param('isss', $usuario_id, $acao, $detalhes, $ip);
    $stmt->execute();
    $stmt->close();
}

function obterUsuarioPorId(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE id = ? AND deleted_at IS NULL LIMIT 1");

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $usuario = $resultado->fetch_assoc() ?: null;
    $stmt->close();

    return $usuario;
}

function obterIdsHierarquia(mysqli $conn, int $usuario_id): array
{
    $ids = [$usuario_id];
    $fila = [$usuario_id];
    $visitados = [];

    $stmt = $conn->prepare("SELECT id FROM usuarios WHERE superior_id = ? AND deleted_at IS NULL");

    if (!$stmt) {
        return $ids;
    }

    while (!empty($fila)) {
        $atual = array_shift($fila);

        if (isset($visitados[$atual])) {
            continue;
        }

        $visitados[$atual] = true;
        $stmt->bind_param('i', $atual);
        $stmt->execute();
        $resultado = $stmt->get_result();

        while ($row = $resultado->fetch_assoc()) {
            $id_encontrado = (int)$row['id'];

            if (!in_array($id_encontrado, $ids, true)) {
                $ids[] = $id_encontrado;
                $fila[] = $id_encontrado;
            }
        }
    }

    $stmt->close();
    return $ids;
}

function estaNoEscopo(mysqli $conn, int $usuario_alvo_id, int $id_logado, string $tipo_logado): bool
{
    if ($tipo_logado === 'Administrador_Global') {
        return true;
    }

    $ids_permitidos = obterIdsHierarquia($conn, $id_logado);
    return in_array($usuario_alvo_id, $ids_permitidos, true) && $usuario_alvo_id !== $id_logado;
}

function montarPlaceholders(int $quantidade): string
{
    return implode(',', array_fill(0, $quantidade, '?'));
}

function bindDinamico(mysqli_stmt $stmt, string $tipos, array &$valores): bool
{
    $refs = [];

    foreach ($valores as $chave => &$valor) {
        $refs[$chave] = &$valor;
    }

    return $stmt->bind_param($tipos, ...$refs);
}

function carregarSuperioresPermitidos(mysqli $conn, string $tipo_gestao, string $tipo_logado, int $id_logado, bool $para_transferencia = false): array
{
    $superiores = [];

    if ($tipo_gestao === 'Super_Usuario') {
        return [];
    }

    if ($tipo_gestao === 'Coordenador') {
        if ($tipo_logado !== 'Administrador_Global') {
            return [];
        }

        $tipo_superior = 'Super_Usuario';
        $stmt = $conn->prepare("SELECT id, nome, tipo, estado, cidade FROM usuarios WHERE tipo = ? AND status = 'ATIVO' AND deleted_at IS NULL ORDER BY nome ASC");
        if (!$stmt) {
            return [];
        }

        $stmt->bind_param('s', $tipo_superior);
        $stmt->execute();
        $resultado = $stmt->get_result();

        while ($row = $resultado->fetch_assoc()) {
            $superiores[] = $row;
        }

        $stmt->close();
        return $superiores;
    }

    if ($tipo_gestao === 'Monitor') {
        $tipo_superior = 'Coordenador';

        if ($tipo_logado === 'Administrador_Global') {
            $stmt = $conn->prepare("SELECT id, nome, tipo, estado, cidade FROM usuarios WHERE tipo = ? AND status = 'ATIVO' AND deleted_at IS NULL ORDER BY nome ASC");

            if (!$stmt) {
                return [];
            }

            $stmt->bind_param('s', $tipo_superior);
            $stmt->execute();
            $resultado = $stmt->get_result();

            while ($row = $resultado->fetch_assoc()) {
                $superiores[] = $row;
            }

            $stmt->close();
            return $superiores;
        }

        if ($tipo_logado === 'Super_Usuario') {
            $ids = obterIdsHierarquia($conn, $id_logado);

            if (empty($ids)) {
                return [];
            }

            $placeholders = montarPlaceholders(count($ids));
            $tipos = str_repeat('i', count($ids));
            $valores = $ids;
            $sql = "SELECT id, nome, tipo, estado, cidade FROM usuarios WHERE tipo = 'Coordenador' AND status = 'ATIVO' AND deleted_at IS NULL AND id IN ($placeholders) ORDER BY nome ASC";
            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                return [];
            }

            bindDinamico($stmt, $tipos, $valores);
            $stmt->execute();
            $resultado = $stmt->get_result();

            while ($row = $resultado->fetch_assoc()) {
                $superiores[] = $row;
            }

            $stmt->close();
            return $superiores;
        }

        return [];
    }

    return [];
}

function definirSuperiorCadastro(mysqli $conn, string $tipo_gestao, string $tipo_logado, int $id_logado, array $superiores_permitidos): ?int
{
    if ($tipo_gestao === 'Super_Usuario') {
        return $id_logado;
    }

    if ($tipo_gestao === 'Coordenador') {
        if ($tipo_logado === 'Super_Usuario') {
            return $id_logado;
        }

        $superior_id = (int)($_POST['superior_id'] ?? 0);
        $ids_permitidos = array_map('intval', array_column($superiores_permitidos, 'id'));
        return in_array($superior_id, $ids_permitidos, true) ? $superior_id : null;
    }

    if ($tipo_gestao === 'Monitor') {
        if ($tipo_logado === 'Coordenador') {
            return $id_logado;
        }

        $superior_id = (int)($_POST['superior_id'] ?? 0);
        $ids_permitidos = array_map('intval', array_column($superiores_permitidos, 'id'));
        return in_array($superior_id, $ids_permitidos, true) ? $superior_id : null;
    }

    return null;
}

function emailJaExiste(mysqli $conn, string $email, int $ignorar_id = 0): bool
{
    if ($ignorar_id > 0) {
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = ? AND id <> ? LIMIT 1");
        if (!$stmt) {
            return true;
        }
        $stmt->bind_param('si', $email, $ignorar_id);
    } else {
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = ? LIMIT 1");
        if (!$stmt) {
            return true;
        }
        $stmt->bind_param('s', $email);
    }

    $stmt->execute();
    $resultado = $stmt->get_result();
    $existe = $resultado->num_rows > 0;
    $stmt->close();

    return $existe;
}

function quantidadeSubordinadosAtivos(mysqli $conn, int $usuario_id): int
{
    $stmt = $conn->prepare("SELECT COUNT(id) AS total FROM usuarios WHERE superior_id = ? AND deleted_at IS NULL");

    if (!$stmt) {
        return 0;
    }

    $stmt->bind_param('i', $usuario_id);
    $stmt->execute();
    $resultado = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (int)($resultado['total'] ?? 0);
}

function podeTransferirTipo(string $tipo_usuario, string $tipo_logado): bool
{
    if ($tipo_usuario === 'Coordenador') {
        return $tipo_logado === 'Administrador_Global';
    }

    if ($tipo_usuario === 'Monitor') {
        return in_array($tipo_logado, ['Administrador_Global', 'Super_Usuario'], true);
    }

    return false;
}

$superiores_cadastro = carregarSuperioresPermitidos($conn, $tipo_gestao, $tipo_logado, $id_logado, false);
$superiores_transferencia = carregarSuperioresPermitidos($conn, $tipo_gestao, $tipo_logado, $id_logado, true);
$pode_transferir_na_tela = podeTransferirTipo($tipo_gestao, $tipo_logado) && !empty($superiores_transferencia);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();

    $acao_post = '';

    if (isset($_POST['cadastrar_usuario'])) {
        $acao_post = 'cadastrar';
    } elseif (isset($_POST['editar_usuario'])) {
        $acao_post = 'editar';
    } elseif (isset($_POST['excluir_usuario'])) {
        $acao_post = 'excluir';
    } elseif (isset($_POST['transferir_usuario'])) {
        $acao_post = 'transferir';
    }

    if ($acao_post === 'cadastrar') {
        $nome = limparTexto($_POST['nome'] ?? '', 100);
        $email = mb_strtolower(limparTexto($_POST['email'] ?? '', 50), 'UTF-8');
        $cpf = limparTexto($_POST['cpf'] ?? '', 20);
        $telefone = limparTexto($_POST['telefone'] ?? '', 20);
        $data_original = trim((string)($_POST['data_nascimento'] ?? ''));
        $data_nascimento = validarData($data_original);
        $estado = limparTexto($_POST['estado'] ?? '', 50);
        $cidade = limparTexto($_POST['cidade'] ?? '', 100);
        $endereco = limparTexto($_POST['endereco'] ?? '', 255);
        $status = $_POST['status'] ?? 'ATIVO';
        $status_permitidos = ['ATIVO', 'INATIVO', 'PENDENTE'];
        $status = in_array($status, $status_permitidos, true) ? $status : 'ATIVO';
        $superior_id = definirSuperiorCadastro($conn, $tipo_gestao, $tipo_logado, $id_logado, $superiores_cadastro);

        $erros = [];

        if (strlen($nome) < 3) {
            $erros[] = 'Informe o nome completo.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'Informe um e-mail válido.';
        }

        if ($estado === '') {
            $erros[] = 'Informe o estado/UF.';
        }

        if ($data_original !== '' && $data_nascimento === null) {
            $erros[] = 'Informe uma data de nascimento válida.';
        }

        if ($superior_id === null || $superior_id <= 0) {
            $erros[] = 'Selecione um responsável administrativo válido.';
        }

        if (emailJaExiste($conn, $email)) {
            $erros[] = 'O e-mail informado já está cadastrado.';
        }

        if (!empty($erros)) {
            $mensagem = alerta('erro', implode(' ', $erros));
        } else {
            $senha = password_hash('12345', PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO usuarios (nome, email, senha, cpf, telefone, data_nascimento, estado, cidade, endereco, tipo, status, superior_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            if (!$stmt) {
                $mensagem = alerta('erro', 'Não foi possível preparar o cadastro.');
            } else {
                $stmt->bind_param('sssssssssssi', $nome, $email, $senha, $cpf, $telefone, $data_nascimento, $estado, $cidade, $endereco, $tipo_gestao, $status, $superior_id);

                if ($stmt->execute()) {
                    registrarAuditoriaUsuarios($conn, $id_logado, 'Cadastro de usuário', "Cadastrou {$nome} como {$tipo_gestao}");
                    $mensagem = alerta('sucesso', 'Usuário cadastrado com sucesso. Senha padrão: 12345');
                } else {
                    $mensagem = alerta('erro', 'Não foi possível cadastrar o usuário.');
                }

                $stmt->close();
            }
        }
    }

    if ($acao_post === 'editar') {
        $id_edit = (int)($_POST['id_edit'] ?? 0);
        $usuario_edit = obterUsuarioPorId($conn, $id_edit);

        if (!$usuario_edit || $usuario_edit['tipo'] !== $tipo_gestao || !estaNoEscopo($conn, $id_edit, $id_logado, $tipo_logado)) {
            $mensagem = alerta('erro', 'Você não possui permissão para editar este usuário.');
        } else {
            $nome = limparTexto($_POST['nome'] ?? '', 100);
            $email = mb_strtolower(limparTexto($_POST['email'] ?? '', 50), 'UTF-8');
            $cpf = limparTexto($_POST['cpf'] ?? '', 20);
            $telefone = limparTexto($_POST['telefone'] ?? '', 20);
            $data_original = trim((string)($_POST['data_nascimento'] ?? ''));
            $data_nascimento = validarData($data_original);
            $estado = limparTexto($_POST['estado'] ?? '', 50);
            $cidade = limparTexto($_POST['cidade'] ?? '', 100);
            $endereco = limparTexto($_POST['endereco'] ?? '', 255);
            $status = $_POST['status'] ?? 'ATIVO';
            $status_permitidos = ['ATIVO', 'INATIVO', 'PENDENTE'];
            $status = in_array($status, $status_permitidos, true) ? $status : 'ATIVO';

            $erros = [];

            if (strlen($nome) < 3) {
                $erros[] = 'Informe o nome completo.';
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erros[] = 'Informe um e-mail válido.';
            }

            if ($estado === '') {
                $erros[] = 'Informe o estado/UF.';
            }

            if ($data_original !== '' && $data_nascimento === null) {
                $erros[] = 'Informe uma data de nascimento válida.';
            }

            if (emailJaExiste($conn, $email, $id_edit)) {
                $erros[] = 'O e-mail informado já está cadastrado por outro usuário.';
            }

            if (!empty($erros)) {
                $mensagem = alerta('erro', implode(' ', $erros));
            } else {
                $stmt = $conn->prepare("UPDATE usuarios SET nome = ?, email = ?, cpf = ?, telefone = ?, data_nascimento = ?, estado = ?, cidade = ?, endereco = ?, status = ? WHERE id = ? AND tipo = ? AND deleted_at IS NULL");

                if (!$stmt) {
                    $mensagem = alerta('erro', 'Não foi possível preparar a atualização.');
                } else {
                    $stmt->bind_param('sssssssssis', $nome, $email, $cpf, $telefone, $data_nascimento, $estado, $cidade, $endereco, $status, $id_edit, $tipo_gestao);

                    if ($stmt->execute()) {
                        registrarAuditoriaUsuarios($conn, $id_logado, 'Edição de usuário', "Editou os dados de {$nome} ({$tipo_gestao})");
                        $mensagem = alerta('sucesso', 'Dados atualizados com sucesso.');
                    } else {
                        $mensagem = alerta('erro', 'Não foi possível atualizar os dados.');
                    }

                    $stmt->close();
                }
            }
        }
    }

    if ($acao_post === 'excluir') {
        $id_del = (int)($_POST['id_excluir'] ?? 0);
        $usuario_del = obterUsuarioPorId($conn, $id_del);

        if (!$usuario_del || $usuario_del['tipo'] !== $tipo_gestao || !estaNoEscopo($conn, $id_del, $id_logado, $tipo_logado)) {
            $mensagem = alerta('erro', 'Você não possui permissão para inativar este usuário.');
        } elseif (quantidadeSubordinadosAtivos($conn, $id_del) > 0) {
            $mensagem = alerta('aviso', 'Este usuário possui pessoas vinculadas. Transfira os subordinados antes de inativá-lo.');
        } else {
            $stmt = $conn->prepare("UPDATE usuarios SET status = 'INATIVO', deleted_at = NOW() WHERE id = ? AND tipo = ?");

            if (!$stmt) {
                $mensagem = alerta('erro', 'Não foi possível preparar a inativação.');
            } else {
                $stmt->bind_param('is', $id_del, $tipo_gestao);

                if ($stmt->execute()) {
                    registrarAuditoriaUsuarios($conn, $id_logado, 'Inativação de usuário', "Inativou {$usuario_del['nome']} ({$tipo_gestao})");
                    $mensagem = alerta('sucesso', 'Usuário inativado com sucesso.');
                } else {
                    $mensagem = alerta('erro', 'Não foi possível inativar o usuário.');
                }

                $stmt->close();
            }
        }
    }

    if ($acao_post === 'transferir') {
        $id_transferir = (int)($_POST['id_transferir'] ?? 0);
        $novo_superior_id = (int)($_POST['novo_superior_id'] ?? 0);
        $motivo = limparTexto($_POST['motivo_transferencia'] ?? '', 1000);
        $atualizar_localizacao = isset($_POST['atualizar_localizacao']) ? 1 : 0;

        $usuario_transferir = obterUsuarioPorId($conn, $id_transferir);
        $novo_superior = obterUsuarioPorId($conn, $novo_superior_id);
        $superior_anterior_id = $usuario_transferir ? (int)($usuario_transferir['superior_id'] ?? 0) : 0;

        $tipo_superior_esperado = [
            'Coordenador' => 'Super_Usuario',
            'Monitor' => 'Coordenador'
        ][$tipo_gestao] ?? '';

        $ids_superiores_permitidos = array_map('intval', array_column($superiores_transferencia, 'id'));
        $descendentes_usuario = $usuario_transferir ? obterIdsHierarquia($conn, (int)$usuario_transferir['id']) : [];

        if (!$usuario_transferir || $usuario_transferir['tipo'] !== $tipo_gestao || !estaNoEscopo($conn, $id_transferir, $id_logado, $tipo_logado)) {
            $mensagem = alerta('erro', 'Você não possui permissão para transferir este usuário.');
        } elseif (!podeTransferirTipo($tipo_gestao, $tipo_logado)) {
            $mensagem = alerta('erro', 'Seu perfil não pode transferir este tipo de usuário.');
        } elseif (!$novo_superior || $novo_superior['tipo'] !== $tipo_superior_esperado || ($novo_superior['status'] ?? '') !== 'ATIVO') {
            $mensagem = alerta('erro', 'Selecione um novo responsável válido e ativo.');
        } elseif (!in_array($novo_superior_id, $ids_superiores_permitidos, true)) {
            $mensagem = alerta('erro', 'O novo responsável escolhido não está dentro do seu escopo administrativo.');
        } elseif ($novo_superior_id === $superior_anterior_id) {
            $mensagem = alerta('aviso', 'O usuário já está vinculado a este responsável.');
        } elseif (in_array($novo_superior_id, $descendentes_usuario, true)) {
            $mensagem = alerta('erro', 'Transferência inválida: o novo responsável não pode estar abaixo do usuário transferido.');
        } elseif (strlen($motivo) < 10) {
            $mensagem = alerta('erro', 'Informe um motivo da transferência com pelo menos 10 caracteres.');
        } else {
            if ($atualizar_localizacao === 1) {
                $novo_estado = $novo_superior['estado'] ?? '';
                $nova_cidade = $novo_superior['cidade'] ?? '';
                $stmt = $conn->prepare("UPDATE usuarios SET superior_id = ?, estado = ?, cidade = ? WHERE id = ? AND tipo = ? AND deleted_at IS NULL");

                if ($stmt) {
                    $stmt->bind_param('issis', $novo_superior_id, $novo_estado, $nova_cidade, $id_transferir, $tipo_gestao);
                }
            } else {
                $stmt = $conn->prepare("UPDATE usuarios SET superior_id = ? WHERE id = ? AND tipo = ? AND deleted_at IS NULL");

                if ($stmt) {
                    $stmt->bind_param('iis', $novo_superior_id, $id_transferir, $tipo_gestao);
                }
            }

            if (!$stmt) {
                $mensagem = alerta('erro', 'Não foi possível preparar a transferência.');
            } elseif ($stmt->execute()) {
                $stmt->close();

                $stmt_hist = $conn->prepare("INSERT INTO transferencias_usuarios (usuario_id, tipo_usuario, superior_anterior_id, superior_novo_id, motivo, atualizou_localizacao, responsavel_id, ip_origem) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

                if ($stmt_hist) {
                    $stmt_hist->bind_param('isiisiis', $id_transferir, $tipo_gestao, $superior_anterior_id, $novo_superior_id, $motivo, $atualizar_localizacao, $id_logado, $ip_usuario);
                    $stmt_hist->execute();
                    $stmt_hist->close();
                }

                registrarAuditoriaUsuarios($conn, $id_logado, 'Transferência de usuário', "Transferiu {$usuario_transferir['nome']} para {$novo_superior['nome']}. Motivo: {$motivo}");
                $mensagem = alerta('sucesso', 'Transferência realizada com sucesso.');
            } else {
                $stmt->close();
                $mensagem = alerta('erro', 'Não foi possível concluir a transferência.');
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| Listagem segura
|--------------------------------------------------------------------------
*/
$where = ["u.tipo = ?", "u.deleted_at IS NULL"];
$tipos_bind = 's';
$valores_bind = [$tipo_gestao];

if ($tipo_logado !== 'Administrador_Global') {
    $ids_permitidos = obterIdsHierarquia($conn, $id_logado);
    $placeholders = montarPlaceholders(count($ids_permitidos));
    $where[] = "u.id IN ($placeholders)";
    $tipos_bind .= str_repeat('i', count($ids_permitidos));

    foreach ($ids_permitidos as $id_permitido) {
        $valores_bind[] = (int)$id_permitido;
    }
}

$sql_lista = "SELECT u.*, sup.nome AS superior_nome, sup.tipo AS superior_tipo
              FROM usuarios u
              LEFT JOIN usuarios sup ON u.superior_id = sup.id
              WHERE " . implode(' AND ', $where) . "
              ORDER BY u.nome ASC";

$stmt_lista = $conn->prepare($sql_lista);
$usuarios = [];

if ($stmt_lista) {
    bindDinamico($stmt_lista, $tipos_bind, $valores_bind);
    $stmt_lista->execute();
    $resultado_lista = $stmt_lista->get_result();

    while ($row = $resultado_lista->fetch_assoc()) {
        $usuarios[] = $row;
    }

    $stmt_lista->close();
}

$total_registos = count($usuarios);

function linkAtivo(string $tipo_atual, string $tipo_link): string
{
    return $tipo_atual === $tipo_link
        ? 'bg-cyan-600 text-white shadow-md'
        : 'bg-slate-800/70 text-slate-300 hover:bg-slate-700 hover:text-white';
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($titulo_pagina); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 10px;
        }
    </style>
</head>

<body class="flex min-h-screen text-slate-800">

    <div id="sidebar-overlay" class="fixed inset-0 bg-slate-900/60 z-40 hidden md:hidden backdrop-blur-sm transition-opacity"></div>

    <aside id="sidebar" class="w-[280px] bg-[#0f172a] text-slate-300 p-5 flex flex-col h-screen shrink-0 fixed left-0 top-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 shadow-2xl md:shadow-none">
        <button id="btn-close-menu" class="absolute top-4 right-4 text-slate-400 hover:text-white md:hidden">
            <i class="fa-solid fa-xmark text-2xl"></i>
        </button>

        <div class="mt-6 md:mt-0 mb-6 text-center border-b border-slate-800 pb-5">
            <div class="w-14 h-14 rounded-full bg-cyan-500/20 text-cyan-300 flex items-center justify-center mx-auto mb-3 text-2xl">
                <i class="fa-solid fa-users-gear"></i>
            </div>
            <h4 class="text-white font-bold text-sm"><?php echo h($nome_logado); ?></h4>
            <p class="text-[11px] text-slate-400 mt-1"><?php echo h(str_replace('_', ' ', $tipo_logado)); ?></p>
        </div>

        <nav class="flex flex-col gap-2 overflow-y-auto custom-scrollbar pr-1">
            <a href="painel.php" class="p-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold transition flex items-center gap-3">
                <i class="fa-solid fa-arrow-left w-5 text-center"></i> Voltar ao Dashboard
            </a>

            <div class="text-[10px] font-black text-slate-500 uppercase tracking-widest mt-4 mb-1 px-3">Gestão</div>

            <?php if (in_array('Super_Usuario', $permissoes_gestao[$tipo_logado] ?? [], true)): ?>
                <a href="gerenciar_usuarios.php?tipo=Super_Usuario" class="p-3 rounded-xl transition flex items-center gap-3 <?php echo linkAtivo($tipo_gestao, 'Super_Usuario'); ?>">
                    <i class="fa-solid fa-user-shield w-5 text-center"></i> Super Usuários
                </a>
            <?php endif; ?>

            <?php if (in_array('Coordenador', $permissoes_gestao[$tipo_logado] ?? [], true)): ?>
                <a href="gerenciar_usuarios.php?tipo=Coordenador" class="p-3 rounded-xl transition flex items-center gap-3 <?php echo linkAtivo($tipo_gestao, 'Coordenador'); ?>">
                    <i class="fa-solid fa-sitemap w-5 text-center"></i> Coordenadores
                </a>
            <?php endif; ?>

            <?php if (in_array('Monitor', $permissoes_gestao[$tipo_logado] ?? [], true)): ?>
                <a href="gerenciar_usuarios.php?tipo=Monitor" class="p-3 rounded-xl transition flex items-center gap-3 <?php echo linkAtivo($tipo_gestao, 'Monitor'); ?>">
                    <i class="fa-solid fa-user-nurse w-5 text-center"></i> Monitores
                </a>
            <?php endif; ?>
        </nav>

        <div class="mt-auto pt-5 border-t border-slate-800">
            <a href="sair.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-rose-400 hover:bg-rose-500/10 transition font-bold">
                <i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> Sair com Segurança
            </a>
        </div>
    </aside>

    <main class="flex-1 w-full min-h-screen p-4 md:p-8 md:ml-[280px] overflow-y-auto">
        <header class="flex items-center gap-4 mb-6 md:hidden">
            <button id="btn-open-menu" class="text-slate-700 bg-white p-2.5 rounded-xl shadow-sm border">
                <i class="fa-solid fa-bars text-xl"></i>
            </button>
            <h1 class="text-2xl font-black text-slate-800"><?php echo h($titulo_pagina); ?></h1>
        </header>

        <div class="hidden md:flex items-center justify-between gap-4 mb-8">
            <div>
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-11 h-11 rounded-2xl bg-cyan-100 text-cyan-700 flex items-center justify-center text-xl">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <h1 class="text-3xl font-black text-slate-900"><?php echo h($titulo_pagina); ?></h1>
                </div>
                <p class="text-sm text-slate-500">Gerencie cadastros, vínculos hierárquicos e transferências com segurança.</p>
            </div>
        </div>

        <?php echo $mensagem; ?>

        <?php if (($tipo_gestao === 'Coordenador' && $tipo_logado === 'Administrador_Global' && empty($superiores_cadastro)) || ($tipo_gestao === 'Monitor' && in_array($tipo_logado, ['Administrador_Global', 'Super_Usuario'], true) && empty($superiores_cadastro))): ?>
            <?php echo alerta('aviso', 'Antes de cadastrar este tipo de usuário, cadastre ou ative o responsável administrativo necessário.'); ?>
        <?php endif; ?>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-8">
            <div class="xl:col-span-2 bg-white rounded-3xl border border-slate-200 p-4 md:p-6 shadow-sm">
                <h3 class="text-sm font-bold text-slate-800 mb-4">Ações Rápidas</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <button onclick="document.getElementById('tabela-dados').scrollIntoView({behavior: 'smooth'})" class="flex items-center gap-4 p-4 border border-cyan-100 rounded-2xl hover:bg-cyan-50 transition text-left group">
                        <div class="w-12 h-12 bg-cyan-100 text-cyan-700 rounded-2xl flex items-center justify-center text-xl group-hover:bg-cyan-600 group-hover:text-white transition shrink-0"><i class="fa-solid fa-list-check"></i></div>
                        <div class="flex-1">
                            <h4 class="font-bold text-cyan-800">Gerenciar <?php echo h($titulo_pagina); ?></h4>
                            <p class="text-[11px] text-slate-500 mt-1">Visualizar, editar, transferir ou inativar cadastros.</p>
                        </div>
                        <i class="fa-solid fa-chevron-right text-slate-300"></i>
                    </button>

                    <button onclick="abrirCadastro()" class="flex items-center gap-4 p-4 border border-emerald-100 rounded-2xl hover:bg-emerald-50 transition text-left group">
                        <div class="w-12 h-12 bg-emerald-100 text-emerald-700 rounded-2xl flex items-center justify-center text-xl group-hover:bg-emerald-600 group-hover:text-white transition shrink-0"><i class="fa-solid fa-plus"></i></div>
                        <div class="flex-1">
                            <h4 class="font-bold text-emerald-800">Cadastrar Novo</h4>
                            <p class="text-[11px] text-slate-500 mt-1">Registrar novo usuário com vínculo correto.</p>
                        </div>
                        <i class="fa-solid fa-chevron-right text-slate-300"></i>
                    </button>
                </div>
            </div>

            <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm flex flex-col justify-center">
                <h3 class="text-sm font-bold text-slate-800 mb-4">Resumo</h3>
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-slate-100 text-slate-700 rounded-2xl flex items-center justify-center text-2xl shrink-0"><i class="fa-regular fa-user"></i></div>
                    <div>
                        <h2 class="text-4xl font-black text-slate-800"><?php echo (int)$total_registos; ?></h2>
                        <p class="text-xs text-slate-500"><?php echo h($titulo_pagina); ?> ativos/listados</p>
                    </div>
                </div>
            </div>
        </div>

        <div id="tabela-dados" class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden w-full">
            <div class="p-4 md:p-6 border-b border-slate-100 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <h3 class="font-bold text-slate-800">Lista de <?php echo h($titulo_pagina); ?></h3>
                <p class="text-xs text-slate-500">Exclusão é feita como inativação lógica para preservar histórico.</p>
            </div>

            <div class="overflow-x-auto w-full custom-scrollbar">
                <table class="w-full text-sm text-left whitespace-nowrap min-w-[980px]">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px] font-bold">
                        <tr>
                            <th class="p-4 pl-6">Nome</th>
                            <th class="p-4">E-mail</th>
                            <th class="p-4">Responsável</th>
                            <th class="p-4">Estado/Cidade</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-center pr-6">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if ($total_registos > 0): ?>
                            <?php foreach ($usuarios as $row): ?>
                                <?php
                                $status = $row['status'] ?? 'PENDENTE';
                                $classe_status = $status === 'ATIVO'
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : ($status === 'INATIVO' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700');
                                $json_row = h(json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP));
                                $pode_transferir_linha = podeTransferirTipo($row['tipo'], $tipo_logado) && !empty($superiores_transferencia);
                                ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="p-4 pl-6 font-bold text-slate-800">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-9 h-9 bg-cyan-100 text-cyan-700 rounded-2xl flex items-center justify-center text-xs shrink-0"><i class="fa-solid fa-user"></i></div>
                                            <div class="min-w-0">
                                                <span class="truncate block max-w-[220px]" title="<?php echo h($row['nome']); ?>"><?php echo h($row['nome']); ?></span>
                                                <span class="text-[10px] text-slate-400 font-semibold"><?php echo h(str_replace('_', ' ', $row['tipo'])); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="p-4 text-slate-600 truncate max-w-[220px]" title="<?php echo h($row['email']); ?>"><?php echo h($row['email']); ?></td>
                                    <td class="p-4 text-slate-600">
                                        <?php if (!empty($row['superior_nome'])): ?>
                                            <span class="font-semibold"><?php echo h($row['superior_nome']); ?></span>
                                            <span class="block text-[10px] text-slate-400"><?php echo h(str_replace('_', ' ', $row['superior_tipo'])); ?></span>
                                        <?php else: ?>
                                            <span class="text-slate-400">Sem vínculo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 text-slate-600 font-medium"><?php echo h(($row['estado'] ?: 'N/A') . (!empty($row['cidade']) ? ' / ' . $row['cidade'] : '')); ?></td>
                                    <td class="p-4"><span class="px-2.5 py-1 rounded-lg text-[10px] font-bold <?php echo $classe_status; ?>"><?php echo h($status); ?></span></td>
                                    <td class="p-4 text-center pr-6">
                                        <div class="flex justify-center gap-2">
                                            <button onclick="abrirEdicao(<?php echo $json_row; ?>)" class="text-blue-600 hover:text-white border border-blue-200 hover:bg-blue-600 w-9 h-9 rounded-xl transition flex items-center justify-center" title="Editar dados cadastrais">
                                                <i class="fa-solid fa-pen text-xs"></i>
                                            </button>
                                            <?php if ($pode_transferir_linha): ?>
                                                <button onclick="abrirTransferencia(<?php echo $json_row; ?>)" class="text-cyan-700 hover:text-white border border-cyan-200 hover:bg-cyan-700 w-9 h-9 rounded-xl transition flex items-center justify-center" title="Transferir vínculo administrativo">
                                                    <i class="fa-solid fa-right-left text-xs"></i>
                                                </button>
                                            <?php endif; ?>
                                            <button onclick="abrirExclusao(<?php echo (int)$row['id']; ?>, '<?php echo h($row['nome']); ?>')" class="text-rose-600 hover:text-white border border-rose-200 hover:bg-rose-600 w-9 h-9 rounded-xl transition flex items-center justify-center" title="Inativar usuário">
                                                <i class="fa-solid fa-trash text-xs"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="p-8 text-center text-slate-400">Nenhum registro encontrado.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div id="modalCadastrar" class="fixed inset-0 bg-slate-900/60 z-50 hidden items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-3xl rounded-3xl shadow-2xl p-5 md:p-6 relative max-h-[92vh] overflow-hidden flex flex-col">
            <button onclick="fecharModal('modalCadastrar')" class="absolute top-5 right-5 text-slate-400 hover:text-slate-700 transition">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>

            <h3 class="font-black text-xl mb-1 text-slate-800 pr-8" id="tituloModal">Cadastrar Novo</h3>
            <p class="text-xs text-slate-500 mb-5" id="subtituloModal">Informe os dados cadastrais e o vínculo administrativo.</p>

            <form method="POST" id="formUsuario" class="overflow-y-auto pr-1 custom-scrollbar">
                <input type="hidden" name="csrf_token" value="<?php echo h($csrf_token); ?>">
                <input type="hidden" name="id_edit" id="id_edit">
                <input type="hidden" name="cadastrar_usuario" id="acao_form" value="1">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Nome Completo *</label>
                        <input type="text" name="nome" id="f_nome" required class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">E-mail *</label>
                        <input type="email" name="email" id="f_email" required class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">CPF</label>
                        <input type="text" name="cpf" id="f_cpf" class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100" placeholder="000.000.000-00">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Telefone</label>
                        <input type="text" name="telefone" id="f_telefone" class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100" placeholder="(00) 00000-0000">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Data de Nascimento</label>
                        <input type="date" name="data_nascimento" id="f_data" class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Estado/UF *</label>
                        <input type="text" name="estado" id="f_estado" required class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100" placeholder="Ex: SC">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Cidade</label>
                        <input type="text" name="cidade" id="f_cidade" class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100" placeholder="Nome da cidade">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Status</label>
                        <select name="status" id="f_status" class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100 bg-white">
                            <option value="ATIVO">ATIVO</option>
                            <option value="INATIVO">INATIVO</option>
                            <option value="PENDENTE">PENDENTE</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Endereço Completo</label>
                        <textarea name="endereco" id="f_endereco" rows="2" class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100 resize-none"></textarea>
                    </div>

                    <?php if (!empty($superiores_cadastro)): ?>
                        <div class="md:col-span-2" id="bloco_superior">
                            <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Responsável Administrativo *</label>
                            <select name="superior_id" id="f_superior" class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100 bg-white">
                                <option value="">Selecione o responsável</option>
                                <?php foreach ($superiores_cadastro as $sup): ?>
                                    <option value="<?php echo (int)$sup['id']; ?>">
                                        <?php echo h($sup['nome'] . ' — ' . str_replace('_', ' ', $sup['tipo']) . (!empty($sup['estado']) ? ' — ' . $sup['estado'] : '')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 mt-6 pt-4 border-t border-slate-100">
                    <button type="button" onclick="fecharModal('modalCadastrar')" class="w-full sm:w-auto px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold transition">Cancelar</button>
                    <button type="submit" class="w-full sm:w-auto px-5 py-3 bg-cyan-700 hover:bg-cyan-800 text-white rounded-xl font-bold shadow transition">Salvar Dados</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalTransferir" class="fixed inset-0 bg-slate-900/60 z-50 hidden items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-xl rounded-3xl shadow-2xl p-5 md:p-6 relative">
            <button onclick="fecharModal('modalTransferir')" class="absolute top-5 right-5 text-slate-400 hover:text-slate-700 transition">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>

            <div class="w-14 h-14 rounded-2xl bg-cyan-100 text-cyan-700 flex items-center justify-center text-2xl mb-4">
                <i class="fa-solid fa-right-left"></i>
            </div>
            <h3 class="font-black text-xl mb-1 text-slate-800 pr-8">Transferir vínculo administrativo</h3>
            <p class="text-sm text-slate-500 mb-5" id="texto_transferencia">Selecione o novo responsável.</p>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo h($csrf_token); ?>">
                <input type="hidden" name="id_transferir" id="id_transferir">

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Novo responsável *</label>
                        <select name="novo_superior_id" id="novo_superior_id" required class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100 bg-white">
                            <option value="">Selecione</option>
                            <?php foreach ($superiores_transferencia as $sup): ?>
                                <option value="<?php echo (int)$sup['id']; ?>">
                                    <?php echo h($sup['nome'] . ' — ' . str_replace('_', ' ', $sup['tipo']) . (!empty($sup['estado']) ? ' — ' . $sup['estado'] : '')); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Motivo da transferência *</label>
                        <textarea name="motivo_transferencia" required rows="3" class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100 resize-none" placeholder="Ex: Mudança de cidade/estado, reorganização da equipe, troca de responsável clínico..."></textarea>
                    </div>

                    <label class="flex items-start gap-3 bg-slate-50 border border-slate-200 rounded-2xl p-4 cursor-pointer">
                        <input type="checkbox" name="atualizar_localizacao" value="1" class="mt-1">
                        <span>
                            <span class="block text-sm font-bold text-slate-700">Atualizar estado/cidade conforme o novo responsável</span>
                            <span class="block text-xs text-slate-500 mt-1">Use esta opção quando a transferência representa mudança real de área ou região.</span>
                        </span>
                    </label>
                </div>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 mt-6 pt-4 border-t border-slate-100">
                    <button type="button" onclick="fecharModal('modalTransferir')" class="w-full sm:w-auto px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold transition">Cancelar</button>
                    <button type="submit" name="transferir_usuario" class="w-full sm:w-auto px-5 py-3 bg-cyan-700 hover:bg-cyan-800 text-white rounded-xl font-bold shadow transition">Confirmar Transferência</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalExcluir" class="fixed inset-0 bg-slate-900/60 z-50 hidden items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white w-full max-w-sm rounded-3xl shadow-2xl p-6 text-center">
            <div class="w-14 h-14 bg-rose-100 text-rose-600 rounded-2xl flex items-center justify-center text-xl mx-auto mb-4"><i class="fa-solid fa-user-slash"></i></div>
            <h3 class="text-xl font-black text-rose-600 mb-2">Inativar Registro</h3>
            <p class="text-slate-600 mb-6 text-sm" id="texto_excluir">Tem certeza de que deseja inativar este usuário?</p>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo h($csrf_token); ?>">
                <input type="hidden" name="id_excluir" id="id_excluir">
                <div class="flex flex-col-reverse sm:flex-row justify-center gap-3">
                    <button type="button" onclick="fecharModal('modalExcluir')" class="w-full sm:w-auto px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold transition">Cancelar</button>
                    <button type="submit" name="excluir_usuario" class="w-full sm:w-auto px-5 py-3 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow transition">Sim, Inativar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function abrirModal(id) {
            const modal = document.getElementById(id);
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        }

        function fecharModal(id) {
            const modal = document.getElementById(id);
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        }

        function abrirCadastro() {
            document.getElementById('formUsuario').reset();
            document.getElementById('tituloModal').innerText = 'Cadastrar Novo';
            document.getElementById('subtituloModal').innerText = 'Informe os dados cadastrais e o vínculo administrativo.';
            document.getElementById('id_edit').value = '';
            document.getElementById('acao_form').setAttribute('name', 'cadastrar_usuario');
            document.getElementById('acao_form').value = '1';

            const blocoSuperior = document.getElementById('bloco_superior');
            if (blocoSuperior) blocoSuperior.classList.remove('hidden');

            abrirModal('modalCadastrar');
        }

        function abrirEdicao(dados) {
            document.getElementById('formUsuario').reset();
            document.getElementById('tituloModal').innerText = 'Editar Registro';
            document.getElementById('subtituloModal').innerText = 'A edição altera apenas dados cadastrais. Para mudar responsável, use Transferir.';
            document.getElementById('id_edit').value = dados.id;
            document.getElementById('f_nome').value = dados.nome || '';
            document.getElementById('f_email').value = dados.email || '';
            document.getElementById('f_cpf').value = dados.cpf || '';
            document.getElementById('f_telefone').value = dados.telefone || '';
            document.getElementById('f_data').value = dados.data_nascimento || '';
            document.getElementById('f_estado').value = dados.estado || '';
            document.getElementById('f_cidade').value = dados.cidade || '';
            document.getElementById('f_endereco').value = dados.endereco || '';
            document.getElementById('f_status').value = dados.status || 'ATIVO';
            document.getElementById('acao_form').setAttribute('name', 'editar_usuario');
            document.getElementById('acao_form').value = '1';

            const blocoSuperior = document.getElementById('bloco_superior');
            if (blocoSuperior) blocoSuperior.classList.add('hidden');

            abrirModal('modalCadastrar');
        }

        function abrirTransferencia(dados) {
            document.getElementById('id_transferir').value = dados.id;
            document.getElementById('novo_superior_id').value = '';
            document.getElementById('texto_transferencia').innerText = 'Transferir ' + (dados.nome || 'usuário') + ' para outro responsável administrativo.';
            abrirModal('modalTransferir');
        }

        function abrirExclusao(id, nome) {
            document.getElementById('id_excluir').value = id;
            document.getElementById('texto_excluir').innerText = 'Tem certeza de que deseja inativar ' + nome + '? O registro será preservado para histórico.';
            abrirModal('modalExcluir');
        }

        document.getElementById('btn-open-menu')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.remove('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        });

        document.getElementById('btn-close-menu')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        });

        document.getElementById('sidebar-overlay')?.addEventListener('click', () => {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        });
    </script>
</body>

</html>