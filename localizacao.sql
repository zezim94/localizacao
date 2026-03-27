-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 27-Mar-2026 às 11:46
-- Versão do servidor: 10.4.32-MariaDB
-- versão do PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `localizacao`
--

-- --------------------------------------------------------

--
-- Estrutura da tabela `caminhoes`
--

CREATE TABLE `caminhoes` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) DEFAULT NULL,
  `placa` varchar(20) DEFAULT NULL,
  `motorista` varchar(100) DEFAULT NULL,
  `lat_base` decimal(10,8) DEFAULT NULL,
  `lng_base` decimal(11,8) DEFAULT NULL,
  `raio_atendimento` int(11) DEFAULT NULL,
  `status` varchar(20) DEFAULT NULL,
  `dias_funcionamento` varchar(20) DEFAULT '1,2,3,4,5,6',
  `rota_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `caminhoes`
--

INSERT INTO `caminhoes` (`id`, `nome`, `placa`, `motorista`, `lat_base`, `lng_base`, `raio_atendimento`, `status`, `dias_funcionamento`, `rota_id`) VALUES
(1, 'Caminhão 1', 'FXU-6C15', 'Sarah', -23.89500000, -46.42460000, 2, 'Ativo', '1,2,3,4,5,6', NULL),
(2, 'Caminhão 2', 'FXU-6C18', 'Zezim', -23.95933260, -46.32385254, 6, 'Ativo', '1,2,3,4,5,6', NULL);

-- --------------------------------------------------------

--
-- Estrutura da tabela `gps_caminhao`
--

CREATE TABLE `gps_caminhao` (
  `id` int(11) NOT NULL,
  `caminhao_id` int(11) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `data_hora` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura da tabela `pontos_cidade`
--

CREATE TABLE `pontos_cidade` (
  `id` int(11) NOT NULL,
  `tipo` enum('lixo_irregular','reciclagem') NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `descricao` text DEFAULT NULL,
  `fotos` text DEFAULT NULL,
  `status` enum('pendente','resolvido','ativo') DEFAULT 'pendente',
  `data_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `pontos_cidade`
--

INSERT INTO `pontos_cidade` (`id`, `tipo`, `latitude`, `longitude`, `descricao`, `fotos`, `status`, `data_registro`) VALUES
(2, 'reciclagem', -23.97127377, -46.30920766, 'Local de recebimento de garrafas pet', NULL, 'ativo', '2026-03-26 03:25:30'),
(3, 'lixo_irregular', -23.92356913, -46.38460779, 'Descarte ilegal de lixo', NULL, 'pendente', '2026-03-26 04:16:31'),
(4, 'lixo_irregular', -23.88807435, -46.41965032, 'Descarte de lixo enfrente ao parque', '69c65f34030e1_0.png,69c65f340341f_1.png,69c65f34035de_2.png,69c65f34039be_3.png', 'pendente', '2026-03-27 10:43:00');

-- --------------------------------------------------------

--
-- Estrutura da tabela `rotas`
--

CREATE TABLE `rotas` (
  `id` int(11) NOT NULL,
  `nome_rota` varchar(100) DEFAULT NULL,
  `descricao` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `rotas`
--

INSERT INTO `rotas` (`id`, `nome_rota`, `descricao`) VALUES
(1, 'Centro Cubatão', 'Toda segunda e quarta');

-- --------------------------------------------------------

--
-- Estrutura da tabela `rota_pontos`
--

CREATE TABLE `rota_pontos` (
  `id` int(11) NOT NULL,
  `rota_id` int(11) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `ordem` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `rota_pontos`
--

INSERT INTO `rota_pontos` (`id`, `rota_id`, `latitude`, `longitude`, `ordem`) VALUES
(1, 1, -23.88987934, -46.41983271, 1),
(2, 1, -23.88222759, -46.41871691, 2);

-- --------------------------------------------------------

--
-- Estrutura da tabela `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) DEFAULT NULL,
  `usuario` varchar(50) DEFAULT NULL,
  `senha` varchar(255) DEFAULT NULL,
  `nivel` enum('admin','motorista','usuario') DEFAULT NULL,
  `caminhao_id` int(11) DEFAULT NULL,
  `status` enum('ativo','inativo') DEFAULT 'ativo',
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Índices para tabelas despejadas
--

--
-- Índices para tabela `caminhoes`
--
ALTER TABLE `caminhoes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_rota` (`rota_id`);

--
-- Índices para tabela `gps_caminhao`
--
ALTER TABLE `gps_caminhao`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_caminhao_gps` (`caminhao_id`);

--
-- Índices para tabela `pontos_cidade`
--
ALTER TABLE `pontos_cidade`
  ADD PRIMARY KEY (`id`);

--
-- Índices para tabela `rotas`
--
ALTER TABLE `rotas`
  ADD PRIMARY KEY (`id`);

--
-- Índices para tabela `rota_pontos`
--
ALTER TABLE `rota_pontos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_rota_pontos` (`rota_id`);

--
-- Índices para tabela `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuario` (`usuario`),
  ADD KEY `fk_usuario_caminhao` (`caminhao_id`);

--
-- AUTO_INCREMENT de tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `caminhoes`
--
ALTER TABLE `caminhoes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `gps_caminhao`
--
ALTER TABLE `gps_caminhao`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `pontos_cidade`
--
ALTER TABLE `pontos_cidade`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de tabela `rotas`
--
ALTER TABLE `rotas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `rota_pontos`
--
ALTER TABLE `rota_pontos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Restrições para despejos de tabelas
--

--
-- Limitadores para a tabela `caminhoes`
--
ALTER TABLE `caminhoes`
  ADD CONSTRAINT `fk_rota` FOREIGN KEY (`rota_id`) REFERENCES `rotas` (`id`) ON DELETE SET NULL;

--
-- Limitadores para a tabela `gps_caminhao`
--
ALTER TABLE `gps_caminhao`
  ADD CONSTRAINT `fk_caminhao_gps` FOREIGN KEY (`caminhao_id`) REFERENCES `caminhoes` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `rota_pontos`
--
ALTER TABLE `rota_pontos`
  ADD CONSTRAINT `fk_rota_pontos` FOREIGN KEY (`rota_id`) REFERENCES `rotas` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_usuario_caminhao` FOREIGN KEY (`caminhao_id`) REFERENCES `caminhoes` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
