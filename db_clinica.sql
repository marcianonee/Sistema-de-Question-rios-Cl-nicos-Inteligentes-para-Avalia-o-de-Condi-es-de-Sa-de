-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 14/07/2026 às 02:18
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `db_clinica`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `agenda`
--

CREATE TABLE `agenda` (
  `id` int(11) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `profissional_id` int(11) NOT NULL,
  `data_compromisso` date NOT NULL,
  `horario_compromisso` time NOT NULL,
  `descricao` text DEFAULT NULL,
  `data_criacao` timestamp NULL DEFAULT current_timestamp(),
  `status` varchar(20) DEFAULT 'Agendado'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `auditoria`
--

CREATE TABLE `auditoria` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `acao` varchar(255) NOT NULL,
  `detalhes` text DEFAULT NULL,
  `ip_origem` varchar(45) NOT NULL,
  `data_hora` datetime DEFAULT current_timestamp(),
  `data_registro` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `auditoria`
--

INSERT INTO `auditoria` (`id`, `usuario_id`, `acao`, `detalhes`, `ip_origem`, `data_hora`, `data_registro`) VALUES
(16, 3, 'Login efetuado com sucesso', NULL, '::1', '2026-07-11 16:22:48', '2026-07-11 16:22:48'),
(17, 3, 'Logout efetuado', NULL, '::1', '2026-07-11 16:23:39', '2026-07-11 16:23:39'),
(18, 1, 'Login efetuado com sucesso', NULL, '::1', '2026-07-11 16:23:50', '2026-07-11 16:23:50'),
(19, 1, 'Login efetuado com sucesso', NULL, '::1', '2026-07-12 01:03:43', '2026-07-12 01:03:43'),
(20, 1, 'Login efetuado com sucesso', NULL, '::1', '2026-07-12 02:19:35', '2026-07-12 02:19:35'),
(21, 1, 'Login efetuado com sucesso', 'Usuário autenticado no sistema', '::1', '2026-07-12 02:39:27', '2026-07-12 02:39:27'),
(68, 1, 'Exclusão Individual de Auditoria', 'Removeu individualmente o registro de auditoria ID #67. Registros removidos: 1.', '::1', '2026-07-13 20:43:58', '2026-07-13 20:43:58');

-- --------------------------------------------------------

--
-- Estrutura para tabela `categorias_sono`
--

CREATE TABLE `categorias_sono` (
  `id` int(11) NOT NULL,
  `nome_categoria` varchar(100) NOT NULL,
  `limite_aceitavel` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `categorias_sono`
--

INSERT INTO `categorias_sono` (`id`, `nome_categoria`, `limite_aceitavel`) VALUES
(1, 'Início e manutenção do Sono', 21),
(2, 'Distúrbios Respiratórios', 6),
(3, 'Distúrbios do Despertar', 11),
(4, 'Transição Sono-Vigília', 23),
(5, 'Sonolência Excessiva Diurna', 19),
(6, 'Hiperhidrose do Sono', 7);

-- --------------------------------------------------------

--
-- Estrutura para tabela `notificacoes`
--

CREATE TABLE `notificacoes` (
  `id` int(11) NOT NULL,
  `destinatario_id` int(11) NOT NULL,
  `remetente_id` int(11) DEFAULT NULL,
  `titulo` varchar(100) NOT NULL,
  `mensagem` text NOT NULL,
  `lida` tinyint(1) DEFAULT 0,
  `data_hora` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `perguntas_sono`
--

CREATE TABLE `perguntas_sono` (
  `id` int(11) NOT NULL,
  `numero_item` int(11) NOT NULL,
  `texto_pergunta` text NOT NULL,
  `categoria_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `perguntas_sono`
--

INSERT INTO `perguntas_sono` (`id`, `numero_item`, `texto_pergunta`, `categoria_id`) VALUES
(1, 1, 'Quantas horas a criança dorme durante a noite?', 1),
(2, 13, 'A criança não respira bem durante o sono?', 2),
(3, 15, 'A criança ronca?', 2);

-- --------------------------------------------------------

--
-- Estrutura para tabela `prontuarios`
--

CREATE TABLE `prontuarios` (
  `id` int(11) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `profissional_id` int(11) NOT NULL,
  `anotacao` text NOT NULL,
  `data_registro` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `recuperacao_senha`
--

CREATE TABLE `recuperacao_senha` (
  `id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expira_em` datetime NOT NULL,
  `usado` tinyint(1) DEFAULT 0,
  `data_solicitacao` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `relatorios_compartilhados`
--

CREATE TABLE `relatorios_compartilhados` (
  `id` int(11) NOT NULL,
  `remetente_id` int(11) NOT NULL,
  `destinatario_id` int(11) NOT NULL,
  `paciente_id` int(11) DEFAULT NULL,
  `tipo_relatorio` varchar(50) DEFAULT 'Individual',
  `data_envio` datetime NOT NULL DEFAULT current_timestamp(),
  `lido` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `respostas_questionarios`
--

CREATE TABLE `respostas_questionarios` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `escore_total` int(11) NOT NULL,
  `escore_dims` int(11) NOT NULL,
  `escore_drs` int(11) NOT NULL,
  `escore_dd` int(11) NOT NULL,
  `escore_dtsv` int(11) NOT NULL,
  `escore_sed` int(11) NOT NULL,
  `escore_hs` int(11) NOT NULL,
  `data_envio` datetime NOT NULL,
  `horario` time DEFAULT NULL,
  `respostas_json` longtext DEFAULT NULL,
  `risco_geral` varchar(30) DEFAULT NULL,
  `interpretacao` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `respostas_questionarios`
--

INSERT INTO `respostas_questionarios` (`id`, `usuario_id`, `escore_total`, `escore_dims`, `escore_drs`, `escore_dd`, `escore_dtsv`, `escore_sed`, `escore_hs`, `data_envio`, `horario`, `respostas_json`, `risco_geral`, `interpretacao`) VALUES
(1, 17, 70, 16, 10, 9, 16, 15, 4, '2026-07-10 00:00:00', '15:35:21', NULL, NULL, NULL),
(2, 5, 60, 16, 6, 6, 16, 12, 4, '2026-07-10 00:00:00', '16:02:42', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Estrutura para tabela `sessoes_ativas`
--

CREATE TABLE `sessoes_ativas` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `token_sessao` varchar(255) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `navegador` varchar(255) NOT NULL,
  `data_inicio` datetime DEFAULT current_timestamp(),
  `ultima_atividade` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `sessoes_ativas`
--

INSERT INTO `sessoes_ativas` (`id`, `usuario_id`, `token_sessao`, `ip`, `navegador`, `data_inicio`, `ultima_atividade`) VALUES
(4, 12, 'astc3ipgjldbe5ci133h4blm1l', '::1', 'Microsoft Edge', '2026-07-10 15:24:28', '2026-07-10 15:24:28'),
(6, 17, '2u6c98nu9d8t8q11ga96sor88p', '::1', 'Microsoft Edge', '2026-07-10 15:33:23', '2026-07-10 15:33:23'),
(10, 1, 'h4i4jdq9dck6jmdcrilf20g9u8', '::1', 'Microsoft Edge', '2026-07-11 16:23:50', '2026-07-11 16:23:50'),
(11, 1, '82c20s41gn8hvp1csrlr984t20', '::1', 'Microsoft Edge', '2026-07-12 01:03:43', '2026-07-12 01:03:43'),
(12, 1, 'lmsh45kr1st406p29q1eh4rd5l', '::1', 'Google Chrome', '2026-07-12 02:19:35', '2026-07-12 02:19:35'),
(13, 1, '34s48s4u5099r1nm5bgo9moud7', '::1', 'Google Chrome', '2026-07-12 02:39:27', '2026-07-12 02:39:27'),
(23, 1, 'i8bpdi4nbbr2d5kfeicomcr30o', '::1', 'Google Chrome', '2026-07-13 17:10:53', '2026-07-13 17:10:53'),
(30, 1, 'huglbs749bcrtkrm2rcm90lng8', '::1', 'Microsoft Edge', '2026-07-13 20:07:27', '2026-07-13 20:07:27'),
(36, 1, 'lg8htrfl989jn0c151e5ad794f', '::1', 'Google Chrome', '2026-07-13 20:39:29', '2026-07-13 20:39:29');

-- --------------------------------------------------------

--
-- Estrutura para tabela `transferencias_usuarios`
--

CREATE TABLE `transferencias_usuarios` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `tipo_usuario` varchar(30) NOT NULL,
  `superior_anterior_id` int(11) DEFAULT NULL,
  `superior_novo_id` int(11) NOT NULL,
  `motivo` text NOT NULL,
  `atualizou_localizacao` tinyint(1) NOT NULL DEFAULT 0,
  `responsavel_id` int(11) NOT NULL,
  `ip_origem` varchar(45) DEFAULT NULL,
  `data_transferencia` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(50) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `sexo` varchar(20) DEFAULT NULL,
  `data_nascimento` date DEFAULT NULL,
  `endereco` varchar(255) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `tipo` varchar(20) DEFAULT 'Paciente',
  `estado` varchar(50) DEFAULT NULL,
  `cidade` varchar(100) DEFAULT NULL,
  `superior_id` int(11) DEFAULT NULL,
  `formacao` varchar(255) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `cpf` varchar(20) DEFAULT NULL,
  `doenca` varchar(255) DEFAULT NULL,
  `genero` varchar(20) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'PENDENTE',
  `deleted_at` datetime DEFAULT NULL COMMENT 'Para exclusão lógica',
  `ultimo_ip` varchar(45) DEFAULT NULL,
  `ultimo_login` datetime DEFAULT NULL,
  `token_recuperacao` varchar(255) DEFAULT NULL,
  `expiracao_token` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `usuarios`
--

INSERT INTO `usuarios` (`id`, `nome`, `email`, `senha`, `sexo`, `data_nascimento`, `endereco`, `telefone`, `tipo`, `estado`, `cidade`, `superior_id`, `formacao`, `foto`, `cpf`, `doenca`, `genero`, `status`, `deleted_at`, `ultimo_ip`, `ultimo_login`, `token_recuperacao`, `expiracao_token`) VALUES
(1, 'Marciano Bifa Có', 'marciano@gmail.com', '$2y$12$Uein2cELOJFziLDngbKfw.w0A3kEpDjcUTiRSV/jUdKIfVuAaElWe', 'Masculino', '1998-04-17', 'Avenida Getúlio Vargas, 1851', '(48) 99999-1000', 'Administrador_Global', 'SC', 'Araranguá', NULL, 'Engenharia de Computação', 'uploads/perfil_1_1783797928.png', '111.111.111-11', NULL, 'Masculino', 'ATIVO', NULL, '::1', '2026-07-13 20:39:29', NULL, NULL),
(2, 'Lara Cyntia Nanque', 'lara@gmail.com', '$2y$10$4B8uIWSoXNKA3ymQcem3yOiZr0wO2W38tLzec5NheNUDxV6rwcCSa', NULL, '2008-08-12', 'Rua Pedro João Pereira, 450, Centro, Araranguá - SC', '(48) 99999-2000', 'Super_Usuario', 'SC', ' Araranguá', 1, NULL, NULL, '222.222.222-22', NULL, NULL, 'ATIVO', NULL, '::1', '2026-07-13 20:25:51', NULL, NULL),
(3, 'Tuian Indami', 'tuian@gmail.com', '$2y$12$BWECImPgs4afXRklMU3hte4Hb.j65kK6EhFvIESYZI91UY9khkY7e', 'Masculino', '1995-10-10', 'Rua Amaro José Pereira, 320', '(48) 99999-3000', 'Coordenador', 'SC', 'Araranguá', 2, 'Gestão Clínica', 'uploads/perfil_3_1783710032.png', '333.333.333-44', NULL, 'Masculino', 'ATIVO', NULL, '::1', '2026-07-13 17:00:02', NULL, NULL),
(4, 'Mamadjam Dajalo', 'mamadjam@gmail.com', '$2y$12$BWECImPgs4afXRklMU3hte4Hb.j65kK6EhFvIESYZI91UY9khkY7e', 'Masculino', '1997-06-05', 'Rua Governador Jorge Lacerda, 510', '(48) 99999-4000', 'Monitor', 'SC', 'Araranguá', 3, 'Enfermagem', NULL, '444.444.444-44', NULL, 'Masculino', 'ATIVO', NULL, '::1', '2026-07-13 16:37:52', NULL, NULL),
(5, 'Pedro Omna', 'pedro@gmail.com', '$2y$12$BWECImPgs4afXRklMU3hte4Hb.j65kK6EhFvIESYZI91UY9khkY7e', 'Masculino', '2000-03-22', 'Rua Rui Barbosa, 740', '(48) 99999-5000', 'Paciente', 'SC', 'Araranguá', 4, NULL, NULL, '555.555.555-55', 'Insônia', 'Masculino', 'ATIVO', NULL, '::1', '2026-07-13 16:39:24', NULL, NULL),
(6, 'Joana Mendes', 'joana@gmail.com', '$2y$10$4B8uIWSoXNKA3ymQcem3yOiZr0wO2W38tLzec5NheNUDxV6rwcCSa', 'Feminino', '1993-02-14', 'Rua Sete de Setembro, 220', '(48) 99999-6000', 'Coordenador', 'SC', 'Araranguá', 2, 'Administração em Saúde', NULL, '666.666.666-66', NULL, 'Feminino', 'ATIVO', NULL, NULL, NULL, NULL, NULL),
(7, 'Binta Sambú', 'binta@gmail.com', '$2y$10$4B8uIWSoXNKA3ymQcem3yOiZr0wO2W38tLzec5NheNUDxV6rwcCSa', 'Feminino', '1998-09-21', 'Rua Caetano Lummertz, 315', '(48) 99999-7000', 'Monitor', 'SC', 'Araranguá', 3, 'Enfermagem', NULL, '777.777.777-77', NULL, 'Feminino', 'ATIVO', NULL, NULL, NULL, NULL, NULL),
(8, 'Paulo Silva', 'paulo@gmail.com', '$2y$10$4B8uIWSoXNKA3ymQcem3yOiZr0wO2W38tLzec5NheNUDxV6rwcCSa', 'Masculino', '1996-05-11', 'Avenida XV de Novembro, 410', '(48) 99999-8000', 'Monitor', 'SC', 'Araranguá', 6, 'Enfermagem', NULL, '888.888.888-88', NULL, 'Masculino', 'ATIVO', NULL, NULL, NULL, NULL, NULL),
(9, 'Sofia Lopes', 'sofia@gmail.com', '$2y$10$4B8uIWSoXNKA3ymQcem3yOiZr0wO2W38tLzec5NheNUDxV6rwcCSa', 'Feminino', '2001-01-30', 'Rua Rui Barbosa, 150', '(48) 99999-9000', 'Paciente', 'SC', 'Araranguá', 4, NULL, NULL, '999.999.999-99', 'Insônia', 'Feminino', 'ATIVO', NULL, NULL, NULL, NULL, NULL),
(10, 'Carlos Gomes', 'carlos@gmail.com', '$2y$10$4B8uIWSoXNKA3ymQcem3yOiZr0wO2W38tLzec5NheNUDxV6rwcCSa', 'Masculino', '2002-07-18', 'Rua Amaro José Pereira, 525', '(48) 99999-1100', 'Paciente', 'SC', 'Araranguá', 7, NULL, NULL, '123.123.123-12', 'Apneia do sono', 'Masculino', 'ATIVO', NULL, NULL, NULL, NULL, NULL),
(11, 'Marta Costa', 'marta@gmail.com', '$2y$10$4B8uIWSoXNKA3ymQcem3yOiZr0wO2W38tLzec5NheNUDxV6rwcCSa', 'Feminino', '1999-12-03', 'Rua Pedro João Pereira, 630', '(48) 99999-1200', 'Paciente', 'SC', 'Araranguá', 8, NULL, NULL, '321.321.321-32', 'Dificuldade para dormir', 'Feminino', 'ATIVO', NULL, NULL, NULL, NULL, NULL),
(12, 'Maio Na Denhe', 'maio@gmail.com', '$2y$10$4B8uIWSoXNKA3ymQcem3yOiZr0wO2W38tLzec5NheNUDxV6rwcCSa', 'Masculino', '1990-05-15', 'Rua das Palmeiras, 120', '(19) 99999-1111', 'Super_Usuario', 'SP', 'Campinas', 1, 'Administração em Saúde', 'uploads/perfil_12_1783707905.png', '121.121.121-12', NULL, 'Masculino', 'ATIVO', NULL, '::1', '2026-07-13 16:58:58', NULL, NULL),
(13, 'Camila Ferreira', 'camila@gmail.com', '$2y$10$4B8uIWSoXNKA3ymQcem3yOiZr0wO2W38tLzec5NheNUDxV6rwcCSa', 'Feminino', '1994-08-22', 'Avenida Brasil, 350', '(19) 99999-2222', 'Coordenador', 'SP', 'Campinas', 12, 'Gestão em Saúde', NULL, '131.131.131-13', NULL, 'Feminino', 'ATIVO', NULL, NULL, NULL, NULL, NULL),
(14, 'João Batista', 'joao@gmail.com', '$2y$10$4B8uIWSoXNKA3ymQcem3yOiZr0wO2W38tLzec5NheNUDxV6rwcCSa', 'Masculino', '1997-11-10', 'Rua José Bonifácio, 85', '(19) 99999-3333', 'Monitor', 'SP', 'Campinas', 13, 'Enfermagem', NULL, '141.141.141-14', NULL, 'Masculino', 'ATIVO', NULL, '::1', '2026-07-13 20:05:58', NULL, NULL),
(15, 'Ana Souza', 'ana@gmail.com', '$2y$10$4B8uIWSoXNKA3ymQcem3yOiZr0wO2W38tLzec5NheNUDxV6rwcCSa', 'Feminino', '1992-03-08', 'Rua XV de Novembro, 600', '(41) 99999-4444', 'Super_Usuario', 'PR', 'Curitiba', 1, 'Administração em Saúde', NULL, '151.151.151-15', NULL, 'Feminino', 'ATIVO', NULL, NULL, NULL, NULL, NULL),
(16, 'Marcos Lima', 'marcos@gmail.com', '$2y$10$4B8uIWSoXNKA3ymQcem3yOiZr0wO2W38tLzec5NheNUDxV6rwcCSa', 'Masculino', '1993-09-30', 'Avenida Marechal Floriano, 700', '(41) 99999-5555', 'Coordenador', 'PR', 'Curitiba', 15, 'Gestão Clínica', NULL, '161.161.161-16', NULL, 'Masculino', 'ATIVO', NULL, '::1', '2026-07-13 20:25:15', NULL, NULL),
(17, 'Samuela Bifa Có', 'samuela@gmail.com', '$2y$10$4B8uIWSoXNKA3ymQcem3yOiZr0wO2W38tLzec5NheNUDxV6rwcCSa', 'Feminino', '2000-01-14', 'Rua Conselheiro Laurindo, 250', '(41) 99999-6666', 'Paciente', 'PR', 'Curitiba', 16, NULL, 'uploads/perfil_17_1783708439.png', '171.171.171-17', 'Insônia', 'Feminino', 'ATIVO', NULL, '::1', '2026-07-13 19:30:49', NULL, NULL);

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `agenda`
--
ALTER TABLE `agenda`
  ADD PRIMARY KEY (`id`),
  ADD KEY `paciente_id` (`paciente_id`),
  ADD KEY `profissional_id` (`profissional_id`);

--
-- Índices de tabela `auditoria`
--
ALTER TABLE `auditoria`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Índices de tabela `categorias_sono`
--
ALTER TABLE `categorias_sono`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `notificacoes`
--
ALTER TABLE `notificacoes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `destinatario_id` (`destinatario_id`);

--
-- Índices de tabela `perguntas_sono`
--
ALTER TABLE `perguntas_sono`
  ADD PRIMARY KEY (`id`),
  ADD KEY `categoria_id` (`categoria_id`);

--
-- Índices de tabela `prontuarios`
--
ALTER TABLE `prontuarios`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `recuperacao_senha`
--
ALTER TABLE `recuperacao_senha`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `relatorios_compartilhados`
--
ALTER TABLE `relatorios_compartilhados`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `respostas_questionarios`
--
ALTER TABLE `respostas_questionarios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Índices de tabela `sessoes_ativas`
--
ALTER TABLE `sessoes_ativas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Índices de tabela `transferencias_usuarios`
--
ALTER TABLE `transferencias_usuarios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_usuario_id` (`usuario_id`),
  ADD KEY `idx_responsavel_id` (`responsavel_id`),
  ADD KEY `idx_superior_novo_id` (`superior_novo_id`);

--
-- Índices de tabela `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `agenda`
--
ALTER TABLE `agenda`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `auditoria`
--
ALTER TABLE `auditoria`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT de tabela `categorias_sono`
--
ALTER TABLE `categorias_sono`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `notificacoes`
--
ALTER TABLE `notificacoes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `perguntas_sono`
--
ALTER TABLE `perguntas_sono`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `prontuarios`
--
ALTER TABLE `prontuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `recuperacao_senha`
--
ALTER TABLE `recuperacao_senha`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `relatorios_compartilhados`
--
ALTER TABLE `relatorios_compartilhados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `respostas_questionarios`
--
ALTER TABLE `respostas_questionarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `sessoes_ativas`
--
ALTER TABLE `sessoes_ativas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT de tabela `transferencias_usuarios`
--
ALTER TABLE `transferencias_usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `agenda`
--
ALTER TABLE `agenda`
  ADD CONSTRAINT `agenda_ibfk_1` FOREIGN KEY (`paciente_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `agenda_ibfk_2` FOREIGN KEY (`profissional_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `auditoria`
--
ALTER TABLE `auditoria`
  ADD CONSTRAINT `auditoria_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `notificacoes`
--
ALTER TABLE `notificacoes`
  ADD CONSTRAINT `notificacoes_ibfk_1` FOREIGN KEY (`destinatario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `perguntas_sono`
--
ALTER TABLE `perguntas_sono`
  ADD CONSTRAINT `perguntas_sono_ibfk_1` FOREIGN KEY (`categoria_id`) REFERENCES `categorias_sono` (`id`);

--
-- Restrições para tabelas `respostas_questionarios`
--
ALTER TABLE `respostas_questionarios`
  ADD CONSTRAINT `respostas_questionarios_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Restrições para tabelas `sessoes_ativas`
--
ALTER TABLE `sessoes_ativas`
  ADD CONSTRAINT `sessoes_ativas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
