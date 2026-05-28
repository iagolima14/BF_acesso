-- ============================================================
-- Bahiafarma - Sistema de Controle de Acesso v4.0
-- Banco de dados completo - importe no phpMyAdmin
-- ============================================================
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE TABLE `usuarios` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `senha` VARCHAR(255) NOT NULL,
  `nivel` ENUM('admin','moderador','seguranca','administrativo','vigilancia') NOT NULL DEFAULT 'vigilancia',
  `status` ENUM('ativo','inativo') NOT NULL DEFAULT 'ativo',
  `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `empresas` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(150) NOT NULL,
  `cnpj` VARCHAR(20) DEFAULT NULL,
  `contato` VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cnpj` (`cnpj`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `colaboradores` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `empresa_id` INT(11) DEFAULT NULL,
  `nome` VARCHAR(150) NOT NULL,
  `cpf` VARCHAR(14) NOT NULL,
  `cargo` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('ativo','inativo') NOT NULL DEFAULT 'ativo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `cpf` (`cpf`),
  KEY `empresa_id` (`empresa_id`),
  CONSTRAINT `col_emp_fk` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `tipos_treinamentos` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `treinamentos` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `colaborador_id` INT(11) DEFAULT NULL,
  `tipo_id` INT(11) DEFAULT NULL,
  `data_realizacao` DATE NOT NULL,
  `data_validade` DATE NOT NULL,
  PRIMARY KEY (`id`),
  KEY `colaborador_id` (`colaborador_id`),
  KEY `tipo_id` (`tipo_id`),
  CONSTRAINT `tre_col_fk` FOREIGN KEY (`colaborador_id`) REFERENCES `colaboradores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tre_tipo_fk` FOREIGN KEY (`tipo_id`) REFERENCES `tipos_treinamentos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `autorizacoes` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `colaborador_id` INT(11) DEFAULT NULL,
  `autorizado_por` INT(11) DEFAULT NULL,
  `data_autorizacao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_inicio` DATETIME DEFAULT NULL,
  `data_expiracao` DATETIME DEFAULT NULL,
  `status` ENUM('pendente','autorizado','negado','concluido') NOT NULL DEFAULT 'autorizado',
  `veiculo_modelo` VARCHAR(100) DEFAULT NULL,
  `veiculo_placa` VARCHAR(20) DEFAULT NULL,
  `observacao` TEXT DEFAULT NULL,
  `eh_visitante` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `colaborador_id` (`colaborador_id`),
  KEY `autorizado_por` (`autorizado_por`),
  CONSTRAINT `aut_col_fk` FOREIGN KEY (`colaborador_id`) REFERENCES `colaboradores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `aut_usr_fk` FOREIGN KEY (`autorizado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `registro_entrada` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `autorizacao_id` INT(11) DEFAULT NULL,
  `colaborador_id` INT(11) DEFAULT NULL,
  `empresa_id` INT(11) DEFAULT NULL,
  `data_entrada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `hora_entrada` TIME DEFAULT NULL,
  `registrado_por` INT(11) DEFAULT NULL,
  `observacao_entrada` TEXT DEFAULT NULL,
  `data_saida` DATETIME DEFAULT NULL,
  `hora_saida` TIME DEFAULT NULL,
  `registrado_saida_por` INT(11) DEFAULT NULL,
  `observacao_saida` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `autorizacao_id` (`autorizacao_id`),
  KEY `colaborador_id` (`colaborador_id`),
  KEY `empresa_id` (`empresa_id`),
  KEY `registrado_por` (`registrado_por`),
  KEY `registrado_saida_por` (`registrado_saida_por`),
  CONSTRAINT `re_aut_fk` FOREIGN KEY (`autorizacao_id`) REFERENCES `autorizacoes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `re_col_fk` FOREIGN KEY (`colaborador_id`) REFERENCES `colaboradores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `re_emp_fk` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `re_usr_fk` FOREIGN KEY (`registrado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `re_sai_fk` FOREIGN KEY (`registrado_saida_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `logs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` INT(11) DEFAULT NULL,
  `acao` VARCHAR(255) NOT NULL,
  `detalhes` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `criado_em` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `log_usr_fk` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Usuários padrão (senhas: admin123 / mod123 / seg123 / port123)
INSERT INTO `usuarios` (`nome`,`email`,`senha`,`nivel`) VALUES
('Administrador',      'admin@bahiafarma.com.br',    '$2y$10$8Jh4XmjThwFXujtA13jT6OzV7Xfl9dRr5tfVX5DzvIHZ9T8.wyZGa', 'admin'),
('Moderador',          'moderador@bahiafarma.com.br', '$2y$10$ZZdxceh48ZoytCWhyfyeB.JxbnZjMzT9Z96GSbkn9ri.WKQlKzLYW', 'moderador'),
('Segurança Trabalho', 'seguranca@bahiafarma.com.br', '$2y$10$LMNF/6wMznSe.rtnG9Et5eda.TJHzeb9hGHm0E7Nhi0LsJcVczO4a', 'seguranca'),
('Vigilância Portaria','portaria@bahiafarma.com.br',  '$2y$10$FA00fiEoJhFlplo/O6r1o.iKiCYwmVH/bsP1t5obmJAahISz30sBm', 'vigilancia');

INSERT INTO `empresas` (`nome`,`cnpj`,`contato`) VALUES
('Bahiafarma','13.078.518/0001-90','3035-5647'),
('OI','00.000.000/0001-00','3636-5754'),
('Refrigeramax','00.000.000/0001-02','3030-4052'),
('Coelba','00.000.000/0001-03','0800-302-2658');

INSERT INTO `colaboradores` (`empresa_id`,`nome`,`cpf`,`cargo`) VALUES
(1,'Iago Lima','000.000.000-00','Analista'),
(1,'Lucas Vinhas','000.000.000-01','Analista'),
(1,'Emerson Alves','000.000.000-02','Analista'),
(2,'Astrogildo Bertolim','000.000.000-03','Técnico de Redes'),
(3,'Nelson Mandela','000.000.000-04','Técnico em Refrigeração'),
(1,'Flávio Santiago','000.000.000-05','Coordenador de TI'),
(4,'Adelbado de Oliveira','000.000.000-06','Eletricista');

INSERT INTO `tipos_treinamentos` (`nome`) VALUES
('Integração'),('NR-10'),('NR-12'),('NR-35');

INSERT INTO `treinamentos` (`colaborador_id`,`tipo_id`,`data_realizacao`,`data_validade`) VALUES
(1,1,'2026-03-09','2027-03-09'),
(2,1,'2025-04-09','2026-04-01'),
(3,1,'2026-03-10','2027-03-10'),
(5,1,'2026-03-10','2027-03-10'),
(6,1,'2026-03-10','2027-03-10');

COMMIT;
