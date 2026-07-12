SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Estrutura para tabela `agenda`

CREATE TABLE `agenda` (
  `id` int NOT NULL,
  `paciente_id` int NOT NULL,
  `profissional_id` int NOT NULL,
  `data_compromisso` date NOT NULL,
  `horario_compromisso` time NOT NULL,
  `descricao` text,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `status` varchar(20) DEFAULT 'Agendado'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Despejando dados para a tabela `agenda`

INSERT INTO `agenda` (`id`, `paciente_id`, `profissional_id`, `data_compromisso`, `horario_compromisso`, `descricao`, `data_criacao`, `status`) VALUES
(2, 13, 23, '2026-05-25', '16:09:00', 'Consulta medica. ', '2026-05-18 01:30:45', 'Agendado'),
(3, 12, 23, '2026-05-20', '09:30:00', 'Acompanhamento. amanha vc tem consulta.', '2026-05-18 01:35:14', 'Agendado'),
(4, 45, 43, '2026-06-14', '10:00:00', 'Você precisa comparecer ao centro de saúde pra o tratamento, porque o senhor foi diagnostico com a doença de asma. Por favor, é recomendado chegar antes de horário de seu tratamento.', '2026-06-02 20:55:40', 'Agendado'),
(5, 45, 44, '2026-06-12', '09:45:00', 'O senhor tem consulta marcada pra a data acima. \r\nRecomendado chegar uma hora antes de seu atendimento.', '2026-06-05 17:48:53', 'Concluido'),
(6, 49, 47, '2026-06-12', '10:00:00', 'Tens consulta marcada pra a data acima. É recomendado chegar 1h antes de seu atendimento. ', '2026-06-05 17:52:34', 'Concluido');


-- Estrutura para tabela `auditoria`

CREATE TABLE `auditoria` (
  `id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `acao` varchar(255) NOT NULL,
  `detalhes` text,
  `ip_origem` varchar(45) NOT NULL,
  `data_hora` datetime DEFAULT CURRENT_TIMESTAMP,
  `data_registro` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Despejando dados para a tabela `auditoria`
INSERT INTO `auditoria` (`id`, `usuario_id`, `acao`, `detalhes`, `ip_origem`, `data_hora`, `data_registro`) VALUES
(104, 23, 'Logout efetuado', NULL, '::1', '2026-06-02 17:04:12', '2026-06-02 17:04:12'),
(105, 47, 'Login efetuado com sucesso', NULL, '::1', '2026-06-02 17:05:05', '2026-06-02 17:05:05'),
(106, 47, 'Logout efetuado', NULL, '::1', '2026-06-02 17:06:49', '2026-06-02 17:06:49'),
(107, 43, 'Login efetuado com sucesso', NULL, '::1', '2026-06-02 17:07:02', '2026-06-02 17:07:02'),
(108, 43, 'Logout efetuado', NULL, '::1', '2026-06-02 17:08:34', '2026-06-02 17:08:34'),
(109, 44, 'Login efetuado com sucesso', NULL, '::1', '2026-06-02 17:08:50', '2026-06-02 17:08:50'),
(110, 44, 'Registo Clínico', 'Adicionou uma nota no prontuário do paciente Tuian Indami', '::1', '2026-06-02 17:34:24', '2026-06-02 17:34:24'),
(111, 44, 'Logout efetuado', NULL, '::1', '2026-06-02 17:38:10', '2026-06-02 17:38:10'),
(112, 43, 'Login efetuado com sucesso', NULL, '::1', '2026-06-02 17:38:27', '2026-06-02 17:38:27'),
(113, 43, 'Logout efetuado', NULL, '::1', '2026-06-02 17:56:14', '2026-06-02 17:56:14'),
(114, 45, 'Login efetuado com sucesso', NULL, '::1', '2026-06-02 17:56:23', '2026-06-02 17:56:23'),
(115, 45, 'Logout efetuado', NULL, '::1', '2026-06-02 17:57:01', '2026-06-02 17:57:01'),
(116, 23, 'Login efetuado com sucesso', NULL, '::1', '2026-06-02 17:57:08', '2026-06-02 17:57:08'),
(126, 23, 'Logout efetuado', NULL, '::1', '2026-06-03 23:29:39', '2026-06-03 23:29:39'),
(127, 45, 'Login efetuado com sucesso', NULL, '::1', '2026-06-03 23:29:52', '2026-06-03 23:29:52'),
(128, 45, 'Login efetuado com sucesso', NULL, '::1', '2026-06-03 23:32:34', '2026-06-03 23:32:34'),
(129, 44, 'Logout efetuado', NULL, '::1', '2026-06-04 00:07:52', '2026-06-04 00:07:52'),
(130, 45, 'Login efetuado com sucesso', NULL, '::1', '2026-06-04 00:08:04', '2026-06-04 00:08:04'),
(131, 45, 'Login efetuado com sucesso', NULL, '::1', '2026-06-05 13:36:27', '2026-06-05 13:36:27'),
(132, 45, 'Login efetuado com sucesso', NULL, '::1', '2026-06-05 13:40:42', '2026-06-05 13:40:42'),
(133, 45, 'Logout efetuado', NULL, '::1', '2026-06-05 13:50:24', '2026-06-05 13:50:24'),
(134, 45, 'Logout efetuado', NULL, '::1', '2026-06-05 14:03:31', '2026-06-05 14:03:31'),
(135, 45, 'Login efetuado com sucesso', NULL, '::1', '2026-06-05 14:42:47', '2026-06-05 14:42:47'),
(136, 44, 'Login efetuado com sucesso', NULL, '::1', '2026-06-05 14:44:13', '2026-06-05 14:44:13'),
(137, 45, 'Logout efetuado', NULL, '::1', '2026-06-05 14:49:40', '2026-06-05 14:49:40'),
(138, 45, 'Login efetuado com sucesso', NULL, '::1', '2026-06-05 14:49:46', '2026-06-05 14:49:46'),
(139, 45, 'Logout efetuado', NULL, '::1', '2026-06-05 14:50:28', '2026-06-05 14:50:28'),
(140, 47, 'Login efetuado com sucesso', NULL, '::1', '2026-06-05 14:50:38', '2026-06-05 14:50:38'),
(141, 49, 'Login efetuado com sucesso', NULL, '::1', '2026-06-05 14:53:25', '2026-06-05 14:53:25'),
(142, 23, 'Login efetuado com sucesso', NULL, '::1', '2026-06-05 14:54:30', '2026-06-05 14:54:30'),
(143, 47, 'Logout efetuado', NULL, '::1', '2026-06-05 14:59:27', '2026-06-05 14:59:27'),
(144, 47, 'Falha de Login', 'Tentativa de login com senha incorreta', '::1', '2026-06-05 14:59:34', '2026-06-05 14:59:34'),
(145, 47, 'Login efetuado com sucesso', NULL, '::1', '2026-06-05 14:59:53', '2026-06-05 14:59:53'),
(146, 45, 'Login efetuado com sucesso', NULL, '::1', '2026-06-05 15:00:21', '2026-06-05 15:00:21'),
(147, 45, 'Logout efetuado', NULL, '::1', '2026-06-05 16:04:36', '2026-06-05 16:04:36'),
(148, 44, 'Logout efetuado', NULL, '::1', '2026-06-05 16:06:03', '2026-06-05 16:06:03'),
(149, 45, 'Login efetuado com sucesso', NULL, '::1', '2026-06-05 16:06:11', '2026-06-05 16:06:11'),
(150, 23, 'Login efetuado com sucesso', NULL, '::1', '2026-06-05 20:10:02', '2026-06-05 20:10:02'),
(151, 23, 'Logout efetuado', NULL, '::1', '2026-06-05 20:16:06', '2026-06-05 20:16:06'),
(152, 44, 'Login efetuado com sucesso', NULL, '::1', '2026-06-05 20:16:15', '2026-06-05 20:16:15'),
(153, 44, 'Logout efetuado', NULL, '::1', '2026-06-05 20:17:59', '2026-06-05 20:17:59'),
(154, 45, 'Login efetuado com sucesso', NULL, '::1', '2026-06-05 20:18:06', '2026-06-05 20:18:06'),
(155, 45, 'Logout efetuado', NULL, '::1', '2026-06-05 20:24:15', '2026-06-05 20:24:15'),
(156, 43, 'Login efetuado com sucesso', NULL, '::1', '2026-06-05 20:24:25', '2026-06-05 20:24:25'),
(157, 43, 'Logout efetuado', NULL, '::1', '2026-06-05 20:48:53', '2026-06-05 20:48:53'),
(158, 45, 'Login efetuado com sucesso', NULL, '::1', '2026-06-05 20:49:00', '2026-06-05 20:49:00'),
(159, 45, 'Login efetuado com sucesso', NULL, '::1', '2026-06-06 00:20:32', '2026-06-06 00:20:32'),
(160, 45, 'Logout efetuado', NULL, '::1', '2026-06-06 00:30:03', '2026-06-06 00:30:03'),
(161, 23, 'Login efetuado com sucesso', NULL, '::1', '2026-06-06 00:30:11', '2026-06-06 00:30:11'),
(162, 23, 'Login efetuado com sucesso', NULL, '::1', '2026-06-07 14:44:13', '2026-06-07 14:44:13'),
(163, 45, 'Login efetuado com sucesso', NULL, '::1', '2026-06-07 15:21:37', '2026-06-07 15:21:37'),
(164, 45, 'Logout efetuado', NULL, '::1', '2026-06-07 15:34:14', '2026-06-07 15:34:14'),
(165, 23, 'Logout efetuado', NULL, '::1', '2026-06-07 15:36:43', '2026-06-07 15:36:43'),
(166, 47, 'Login efetuado com sucesso', NULL, '::1', '2026-06-07 15:36:53', '2026-06-07 15:36:53'),
(167, 43, 'Login efetuado com sucesso', NULL, '::1', '2026-06-07 15:38:51', '2026-06-07 15:38:51'),
(168, 45, 'Login efetuado com sucesso', NULL, '::1', '2026-06-07 15:49:09', '2026-06-07 15:49:09'),
(169, 23, 'Login efetuado com sucesso', NULL, '::1', '2026-06-19 14:32:05', '2026-06-19 14:32:05');


-- Estrutura para tabela `categorias_sono`
CREATE TABLE `categorias_sono` (
  `id` int NOT NULL,
  `nome_categoria` varchar(100) NOT NULL,
  `limite_aceitavel` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Despejando dados para a tabela `categorias_sono`

INSERT INTO `categorias_sono` (`id`, `nome_categoria`, `limite_aceitavel`) VALUES
(1, 'Início e manutenção do Sono', 21),
(2, 'Distúrbios Respiratórios', 6),
(3, 'Distúrbios do Despertar', 11),
(4, 'Transição Sono-Vigília', 23),
(5, 'Sonolência Excessiva Diurna', 19),
(6, 'Hiperhidrose do Sono', 7);


-- Estrutura para tabela `notificacoes`

CREATE TABLE `notificacoes` (
  `id` int NOT NULL,
  `destinatario_id` int NOT NULL,
  `remetente_id` int DEFAULT NULL,
  `titulo` varchar(100) NOT NULL,
  `mensagem` text NOT NULL,
  `lida` tinyint(1) DEFAULT '0',
  `data_hora` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Despejando dados para a tabela `notificacoes`

INSERT INTO `notificacoes` (`id`, `destinatario_id`, `remetente_id`, `titulo`, `mensagem`, `lida`, `data_hora`) VALUES
(2, 47, NULL, 'Novo utilizador vinculado', 'Camila Albuquerque das Neves (Paciente) registou-se e foi vinculado à sua estrutura de gestão.', 1, '2026-05-31 17:43:07');


-- Estrutura para tabela `perguntas_sono`

CREATE TABLE `perguntas_sono` (
  `id` int NOT NULL,
  `numero_item` int NOT NULL,
  `texto_pergunta` text NOT NULL,
  `categoria_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Despejando dados para a tabela `perguntas_sono`
INSERT INTO `perguntas_sono` (`id`, `numero_item`, `texto_pergunta`, `categoria_id`) VALUES
(1, 1, 'Quantas horas a criança dorme durante a noite?', 1),
(2, 13, 'A criança não respira bem durante o sono?', 2),
(3, 15, 'A criança ronca?', 2);


-- Estrutura para tabela `prontuarios`

CREATE TABLE `prontuarios` (
  `id` int NOT NULL,
  `paciente_id` int NOT NULL,
  `profissional_id` int NOT NULL,
  `anotacao` text NOT NULL,
  `data_registro` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Despejando dados para a tabela `prontuarios`

INSERT INTO `prontuarios` (`id`, `paciente_id`, `profissional_id`, `anotacao`, `data_registro`) VALUES
(1, 49, 47, 'A paciente relatou dores de cabeça nas últimas 24 horas. Pressão arterial aferida em 13/8.', '2026-05-31 21:32:19'),
(2, 45, 44, 'O paciente apresentou  Asma e precisa ser submetido ao tratamento.', '2026-06-02 17:34:24');

-- Estrutura para tabela `recuperacao_senha`
CREATE TABLE `recuperacao_senha` (
  `id` int NOT NULL,
  `email` varchar(150) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expira_em` datetime NOT NULL,
  `usado` tinyint(1) DEFAULT '0',
  `data_solicitacao` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Estrutura para tabela `relatorios_compartilhados`
CREATE TABLE `relatorios_compartilhados` (
  `id` int NOT NULL,
  `remetente_id` int NOT NULL,
  `destinatario_id` int NOT NULL,
  `paciente_id` int DEFAULT NULL,
  `tipo_relatorio` varchar(50) DEFAULT 'Individual',
  `data_envio` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `lido` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Despejando dados para a tabela `relatorios_compartilhados`
INSERT INTO `relatorios_compartilhados` (`id`, `remetente_id`, `destinatario_id`, `paciente_id`, `tipo_relatorio`, `data_envio`, `lido`) VALUES
(1, 23, 26, 25, 'Individual', '2026-05-16 18:30:24', 1),
(2, 43, 44, NULL, 'Geral', '2026-06-02 17:08:02', 1),
(3, 43, 44, NULL, 'Geral', '2026-06-07 15:43:49', 0);


-- Estrutura para tabela `respostas_questionarios`
CREATE TABLE `respostas_questionarios` (
  `id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `escore_total` int NOT NULL,
  `escore_dims` int NOT NULL,
  `escore_drs` int NOT NULL,
  `escore_dd` int NOT NULL,
  `escore_dtsv` int NOT NULL,
  `escore_sed` int NOT NULL,
  `escore_hs` int NOT NULL,
  `data_envio` datetime NOT NULL,
  `horario` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Despejando dados para a tabela `respostas_questionarios`
INSERT INTO `respostas_questionarios` (`id`, `usuario_id`, `escore_total`, `escore_dims`, `escore_drs`, `escore_dd`, `escore_dtsv`, `escore_sed`, `escore_hs`, `data_envio`, `horario`) VALUES
(1, 11, 70, 0, 0, 0, 0, 0, 0, '2026-03-31 05:54:19', NULL),
(2, 13, 83, 0, 0, 0, 0, 0, 0, '2026-03-31 06:16:03', NULL),
(3, 14, 75, 0, 0, 0, 0, 0, 0, '2026-04-02 01:50:14', NULL),
(4, 12, 76, 0, 0, 0, 0, 0, 0, '2026-04-23 17:55:45', NULL),
(5, 12, 83, 0, 0, 0, 0, 0, 0, '2026-04-23 17:56:46', NULL),
(6, 14, 67, 0, 0, 0, 0, 0, 0, '2026-04-24 15:10:34', NULL),
(7, 14, 71, 0, 0, 0, 0, 0, 0, '2026-05-03 12:52:41', NULL),
(8, 14, 62, 0, 0, 0, 0, 0, 0, '2026-05-03 16:06:15', NULL),
(9, 14, 49, 0, 0, 0, 0, 0, 0, '2026-05-14 23:41:04', NULL),
(10, 45, 70, 16, 10, 8, 15, 14, 7, '2026-06-04 00:00:00', '05:22:47'),
(11, 45, 57, 16, 7, 6, 14, 11, 3, '2026-06-05 00:00:00', '13:49:18'),
(12, 45, 72, 16, 12, 7, 17, 13, 7, '2026-06-05 00:00:00', '20:21:26');


-- Estrutura para tabela `sessoes_ativas`
CREATE TABLE `sessoes_ativas` (
  `id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `token_sessao` varchar(255) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `navegador` varchar(255) NOT NULL,
  `data_inicio` datetime DEFAULT CURRENT_TIMESTAMP,
  `ultima_atividade` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Despejando dados para a tabela `sessoes_ativas`
INSERT INTO `sessoes_ativas` (`id`, `usuario_id`, `token_sessao`, `ip`, `navegador`, `data_inicio`, `ultima_atividade`) VALUES
(1, 23, 'e1sq8gqpdpaek0skm124179035', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36 Edg/148.0.0.0', '2026-05-30 23:55:44', '2026-05-30 23:55:44'),
(14, 47, '8s2un3vm744q6mqkd33cj2mu51', '::1', 'Microsoft Edge', '2026-05-31 17:43:28', '2026-05-31 17:43:28'),
(36, 23, '9kgbbaafpqs323e8g8vfq89kjd', '::1', 'Microsoft Edge', '2026-06-02 01:22:05', '2026-06-02 01:22:05'),
(56, 23, 'dlpbnf2ti7b9tfg178l9oo3dd7', '::1', 'Microsoft Edge', '2026-06-02 17:57:08', '2026-06-02 17:57:08'),
(62, 45, 'op1so4l843ma91run9plpc7lkv', '::1', 'Microsoft Edge', '2026-06-03 23:29:52', '2026-06-03 23:29:52'),
(63, 45, 'op1so4l843ma91run9plpc7lkv', '::1', 'Microsoft Edge', '2026-06-03 23:32:34', '2026-06-03 23:32:34'),
(71, 49, 'gg1phmms3mg1nps190fnk8knf0', '::1', 'Google Chrome', '2026-06-05 14:53:25', '2026-06-05 14:53:25'),
(72, 23, 'gg1phmms3mg1nps190fnk8knf0', '::1', 'Google Chrome', '2026-06-05 14:54:30', '2026-06-05 14:54:30'),
(75, 45, '7a82voenmqcq081iki3a8ufr90', '::1', 'Google Chrome', '2026-06-05 16:06:11', '2026-06-05 16:06:11'),
(80, 45, '00vrme5mc7omaf9lnr2q01t916', '::1', 'Microsoft Edge', '2026-06-05 20:49:00', '2026-06-05 20:49:00'),
(82, 23, 'grd93l2333u7smoi0oa9moehvg', '::1', 'Microsoft Edge', '2026-06-06 00:30:11', '2026-06-06 00:30:11'),
(85, 47, '806hjr38efam6qv67n3098k5ou', '::1', 'Microsoft Edge', '2026-06-07 15:36:53', '2026-06-07 15:36:53'),
(86, 43, '806hjr38efam6qv67n3098k5ou', '::1', 'Microsoft Edge', '2026-06-07 15:38:51', '2026-06-07 15:38:51'),
(87, 45, 'q9ak4jjgbigsnbek2rq4tq8gkt', '::1', 'Google Chrome', '2026-06-07 15:49:09', '2026-06-07 15:49:09'),
(88, 23, '2td0pklbvia6c6tucitc8ftimo', '::1', 'Microsoft Edge', '2026-06-19 14:32:05', '2026-06-19 14:32:05');


-- Estrutura para tabela `usuarios`
CREATE TABLE `usuarios` (
  `id` int NOT NULL,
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
  `superior_id` int DEFAULT NULL,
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


-- Despejando dados para a tabela `usuarios`
INSERT INTO `usuarios` (`id`, `nome`, `email`, `senha`, `sexo`, `data_nascimento`, `endereco`, `telefone`, `tipo`, `estado`, `cidade`, `superior_id`, `formacao`, `foto`, `cpf`, `doenca`, `genero`, `status`, `deleted_at`, `ultimo_ip`, `ultimo_login`, `token_recuperacao`, `expiracao_token`) VALUES
(23, 'Marciano Bifa Có', 'marcianonee22@gmail.com', '$2y$10$u7AqgpKeQEwG578NEthQi..AIVqJjxdEVwqEwUZ1tSMGDCz7Oqxvu', 'Masculino', '2005-07-07', 'Avenida Getúlio Vargas 1851', '85996803609', 'Root', 'Santa Catarina', 'Araranguá', NULL, 'Engenharia de Computação', 'uploads/perfil_23_1780682683.png', '114.313.291-26', NULL, NULL, 'ATIVO', NULL, '::1', '2026-06-19 14:32:05', NULL, NULL),
(43, 'Ana Lopes', 'ana2026@gmail.com', '$2y$10$VuLy6ajUaz9KmNDJjOmSee6AiYFB.OGIZtgRif.pye5l9sh/C5Jc2', NULL, '1985-05-15', 'Rua Lumertz, 123 - Centro', '(48) 99999-1111', 'Coordenador', 'SC', 'Araranguá', NULL, 'Gestão Clínica', NULL, '111.111.111-11', '', 'Feminino', 'ATIVO', NULL, '::1', '2026-06-07 15:38:51', NULL, NULL),
(44, 'Carlos Silva', 'carlos2026@gmail.com', '$2y$10$BwR2lIEozMAhFcJTI8xYb.LinWkBeDfr8IcCFy2MpLHCTBBGUUleq', NULL, '1990-08-20', 'Rua B, 456 - Centro', '(48) 99999-2222', 'Monitor', 'SC', 'Araranguá', 43, 'Enfermagem', NULL, '222.222.222-22', '', 'Masculino', 'ATIVO', NULL, '::1', '2026-06-05 20:16:15', NULL, NULL),
(45, 'Tuian Indami', 'tuian2026@gmail.com', '$2y$10$OA6Ee9/LxHbA/yyPwrXuBurqdxp1YMFTizVKX2K04H0DJwMWauWCK', NULL, '1995-10-10', 'Rua C, 789 - Centro', '(48) 99999-3333', 'Paciente', 'SC', 'Araranguá', 44, '', 'uploads/perfil_45_1780677437.png', '333.333.333-33', 'Asma', 'Masculino', 'ATIVO', NULL, '::1', '2026-06-07 15:49:09', 'bb676ee6284572e906af327f8e8635d771fed424abb26faf5bd2eaf3af3ba911', '2026-06-07 16:55:15'),
(46, 'Diego Souza', 'diego2026@gmail.com', '$2y$10$.LnW0g.hFkcWKuC.v/bp/OYh/n5TUcLzSQDYv4gheaNgo7P7u7m7a', NULL, '1998-12-05', 'Rua D, 101 - Centro', '(41) 99999-4444', 'Paciente', 'PR', 'Curitiba', NULL, '', NULL, '444.444.444-44', 'Diabetes', 'Masculino', 'ATIVO', NULL, NULL, NULL, NULL, NULL),
(47, 'Ibra Bifa Có', 'ibra2026@gmail.com', '$2y$10$obw.T7ypAfhv13jn.7fFJ.WQRRtm65eKyBBaueY8uxvcobecgXx7i', NULL, '1992-02-10', 'Rua Alagoas 373', '85092399099', 'Monitor', 'PR', '', NULL, 'Sistema e Analise de Dados', 'uploads/perfil_47_1780681873.png', '114.313.291-00', '', 'Masculino', 'ATIVO', NULL, '::1', '2026-06-07 15:36:53', NULL, NULL),
(48, 'Ebenezer Mbundé', 'ebi2026@gmail.com', '$2y$10$YFdj7CyQJD.N.6Fyhmxnfed5W9QBRF4eKEU8Z8nmW5DQ50RySDXpy', NULL, '2000-04-12', 'Rua E, 20', '', 'Paciente', 'BA', '', NULL, '', 'uploads/perfil_48_1780410049.png', '999.999.999-99', 'Hipertensão', 'Masculino', 'ATIVO', NULL, '::1', '2026-06-02 12:38:42', NULL, NULL),
(49, 'Camila Albuquerque das Neves', 'camila2026@gmail.com', '$2y$10$8ouu4gGLwAsQJxNUwkOlB.vB53kf7SouS3IMEa9k7Yhfzb5sfVrn.', NULL, '1988-05-12', 'Avenida Cândido de Abreu, 456, Centro Cívico', '(41) 99999-8888', 'Paciente', 'PR', 'Curitiba', 47, '', NULL, '111.222.333-44', 'Diabetes Tipo 2 e Hipertensão', 'Feminino', 'ATIVO', NULL, '::1', '2026-06-05 14:53:25', NULL, NULL),
(50, 'Neio António Có', 'neio2026@gmail.com', '$2y$10$nMNKirybO/o5WlHslsbxe.PSL7QCXSbAq9svo.s4Ydmfnak9Hmoly', NULL, '2005-09-12', 'Rua G, 100', '85996880663', 'Paciente', 'Paraná', 'Pará', 23, NULL, NULL, '000.056.900-00', NULL, NULL, 'ATIVO', NULL, NULL, NULL, NULL, NULL);

-- Índices de tabela `agenda`
ALTER TABLE `agenda`
  ADD PRIMARY KEY (`id`),
  ADD KEY `paciente_id` (`paciente_id`),
  ADD KEY `profissional_id` (`profissional_id`);
-- Índices de tabela `auditoria`
ALTER TABLE `auditoria`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

-- Índices de tabela `categorias_sono`
ALTER TABLE `categorias_sono`
  ADD PRIMARY KEY (`id`);

-- Índices de tabela `notificacoes`
ALTER TABLE `notificacoes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `destinatario_id` (`destinatario_id`);

-- Índices de tabela `perguntas_sono`
ALTER TABLE `perguntas_sono`
  ADD PRIMARY KEY (`id`),
  ADD KEY `categoria_id` (`categoria_id`);

-- Índices de tabela `prontuarios`
ALTER TABLE `prontuarios`
  ADD PRIMARY KEY (`id`);

-- Índices de tabela `recuperacao_senha`
ALTER TABLE `recuperacao_senha`
  ADD PRIMARY KEY (`id`);

-- Índices de tabela `relatorios_compartilhados`
ALTER TABLE `relatorios_compartilhados`
  ADD PRIMARY KEY (`id`);

-- Índices de tabela `respostas_questionarios`
ALTER TABLE `respostas_questionarios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

-- Índices de tabela `sessoes_ativas`
ALTER TABLE `sessoes_ativas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

-- Índices de tabela `usuarios`
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);


-- AUTO_INCREMENT de tabela `agenda`
ALTER TABLE `agenda`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

-- AUTO_INCREMENT de tabela `auditoria`
ALTER TABLE `auditoria`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=170;

-- AUTO_INCREMENT de tabela `categorias_sono`
ALTER TABLE `categorias_sono`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

-- AUTO_INCREMENT de tabela `notificacoes`
ALTER TABLE `notificacoes`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

-- AUTO_INCREMENT de tabela `perguntas_sono`
ALTER TABLE `perguntas_sono`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

-- AUTO_INCREMENT de tabela `prontuarios`
ALTER TABLE `prontuarios`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

-- AUTO_INCREMENT de tabela `recuperacao_senha`
ALTER TABLE `recuperacao_senha`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

-- AUTO_INCREMENT de tabela `relatorios_compartilhados`
ALTER TABLE `relatorios_compartilhados`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

-- AUTO_INCREMENT de tabela `respostas_questionarios`
ALTER TABLE `respostas_questionarios`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

-- AUTO_INCREMENT de tabela `sessoes_ativas`
ALTER TABLE `sessoes_ativas`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=89;

-- AUTO_INCREMENT de tabela `usuarios`
ALTER TABLE `usuarios`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

-- Restrições para tabelas `agenda`
ALTER TABLE `agenda`
  ADD CONSTRAINT `agenda_ibfk_1` FOREIGN KEY (`paciente_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `agenda_ibfk_2` FOREIGN KEY (`profissional_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

-- Restrições para tabelas `auditoria`
ALTER TABLE `auditoria`
  ADD CONSTRAINT `auditoria_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

-- Restrições para tabelas `notificacoes`
ALTER TABLE `notificacoes`
  ADD CONSTRAINT `notificacoes_ibfk_1` FOREIGN KEY (`destinatario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

-- Restrições para tabelas `perguntas_sono`
ALTER TABLE `perguntas_sono`
  ADD CONSTRAINT `perguntas_sono_ibfk_1` FOREIGN KEY (`categoria_id`) REFERENCES `categorias_sono` (`id`);

-- Restrições para tabelas `respostas_questionarios`
ALTER TABLE `respostas_questionarios`
  ADD CONSTRAINT `respostas_questionarios_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

-- Restrições para tabelas `sessoes_ativas`
ALTER TABLE `sessoes_ativas`
  ADD CONSTRAINT `sessoes_ativas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;
COMMIT;
