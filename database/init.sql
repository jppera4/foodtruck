SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;


CREATE TABLE `auth-basic` (
  `idUser` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`idUser`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `auth-challenge` (
  `idUser` int(11) NOT NULL,
  `challenge` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `registerDate` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idUser`),
  CONSTRAINT `auth-challenge_ibfk_1` FOREIGN KEY (`idUser`) REFERENCES `auth-basic` (`idUser`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `auth-permissions` (
  `idRole` int(11) NOT NULL,
  `idUser` int(11) NOT NULL,
  PRIMARY KEY (`idRole`,`idUser`),
  KEY `idUser` (`idUser`),
  CONSTRAINT `auth-permissions_ibfk_1` FOREIGN KEY (`idRole`) REFERENCES `auth-roles` (`idRole`) ON DELETE CASCADE,
  CONSTRAINT `auth-permissions_ibfk_2` FOREIGN KEY (`idUser`) REFERENCES `auth-basic` (`idUser`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `auth-roles` (
  `idRole` int(11) NOT NULL,
  `friendlyName` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`idRole`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `email-accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `accountName` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `smtpServer` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `port` int(11) NOT NULL,
  `useSSL` tinyint(4) NOT NULL,
  `timeout` int(11) NOT NULL,
  `loginName` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `displayName` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ft_comentario` (
  `id_comentario` int(11) NOT NULL AUTO_INCREMENT,
  `id_publicacao` int(11) NOT NULL,
  `idUser` int(11) NOT NULL,
  `texto_comentario` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_hora` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_comentario`),
  KEY `id_publicacao` (`id_publicacao`),
  KEY `idUser` (`idUser`),
  CONSTRAINT `ft_comentario_ibfk_1` FOREIGN KEY (`id_publicacao`) REFERENCES `ft_publicacao` (`id_publicacao`) ON DELETE CASCADE,
  CONSTRAINT `ft_comentario_ibfk_2` FOREIGN KEY (`idUser`) REFERENCES `auth-basic` (`idUser`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ft_configuracao` (
  `chave` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ft_estatistica` (
  `id_estatistica` int(11) NOT NULL AUTO_INCREMENT,
  `id_publicacao` int(11) NOT NULL,
  `visualizacoes` int(11) DEFAULT 0,
  `interacoes` int(11) DEFAULT 0,
  `guardados` int(11) DEFAULT 0,
  PRIMARY KEY (`id_estatistica`),
  UNIQUE KEY `id_publicacao` (`id_publicacao`),
  CONSTRAINT `ft_estatistica_ibfk_1` FOREIGN KEY (`id_publicacao`) REFERENCES `ft_publicacao` (`id_publicacao`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ft_guardados` (
  `id_guardado` int(11) NOT NULL AUTO_INCREMENT,
  `idUser` int(11) NOT NULL,
  `id_publicacao` int(11) NOT NULL,
  `data_hora` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_guardado`),
  UNIQUE KEY `unique_guardado` (`idUser`,`id_publicacao`),
  KEY `id_publicacao` (`id_publicacao`),
  CONSTRAINT `ft_guardados_ibfk_1` FOREIGN KEY (`idUser`) REFERENCES `auth-basic` (`idUser`) ON DELETE CASCADE,
  CONSTRAINT `ft_guardados_ibfk_2` FOREIGN KEY (`id_publicacao`) REFERENCES `ft_publicacao` (`id_publicacao`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ft_interacao` (
  `id_interacao` int(11) NOT NULL AUTO_INCREMENT,
  `idUser` int(11) NOT NULL,
  `id_publicacao` int(11) NOT NULL,
  `data_hora` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_interacao`),
  UNIQUE KEY `unique_like` (`idUser`,`id_publicacao`),
  KEY `id_publicacao` (`id_publicacao`),
  CONSTRAINT `ft_interacao_ibfk_1` FOREIGN KEY (`idUser`) REFERENCES `auth-basic` (`idUser`) ON DELETE CASCADE,
  CONSTRAINT `ft_interacao_ibfk_2` FOREIGN KEY (`id_publicacao`) REFERENCES `ft_publicacao` (`id_publicacao`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ft_metainformacao` (
  `id_metainformacao` int(11) NOT NULL AUTO_INCREMENT,
  `id_publicacao` int(11) NOT NULL,
  `tags_pesquisa` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alergenios` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_metainformacao`),
  KEY `id_publicacao` (`id_publicacao`),
  CONSTRAINT `ft_metainformacao_ibfk_1` FOREIGN KEY (`id_publicacao`) REFERENCES `ft_publicacao` (`id_publicacao`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ft_notificacao` (
  `id_notificacao` int(11) NOT NULL AUTO_INCREMENT,
  `idUser_destinatario` int(11) NOT NULL,
  `conteudo_texto` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_evento` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lida` tinyint(1) DEFAULT 0,
  `data_hora` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_notificacao`),
  KEY `idUser_destinatario` (`idUser_destinatario`),
  CONSTRAINT `ft_notificacao_ibfk_1` FOREIGN KEY (`idUser_destinatario`) REFERENCES `auth-basic` (`idUser`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ft_objecto_media` (
  `id_media` int(11) NOT NULL AUTO_INCREMENT,
  `id_publicacao` int(11) NOT NULL,
  `formato_arquivo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tamanho_arquivo` int(11) NOT NULL,
  `duracao` int(11) DEFAULT NULL,
  `url_ficheiro` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_media`),
  KEY `id_publicacao` (`id_publicacao`),
  CONSTRAINT `ft_objecto_media_ibfk_1` FOREIGN KEY (`id_publicacao`) REFERENCES `ft_publicacao` (`id_publicacao`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ft_perfil` (
  `idUser` int(11) NOT NULL,
  `biografia` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `preferencias` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `localizacao` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_perfil` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`idUser`),
  CONSTRAINT `ft_perfil_ibfk_1` FOREIGN KEY (`idUser`) REFERENCES `auth-basic` (`idUser`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ft_publicacao` (
  `id_publicacao` int(11) NOT NULL AUTO_INCREMENT,
  `idUser` int(11) NOT NULL,
  `titulo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_comida` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_media` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `visibilidade` enum('publico','privado') COLLATE utf8mb4_unicode_ci DEFAULT 'publico',
  `data_upload` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_publicacao`),
  KEY `idUser` (`idUser`),
  CONSTRAINT `ft_publicacao_ibfk_1` FOREIGN KEY (`idUser`) REFERENCES `auth-basic` (`idUser`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ft_seguidor` (
  `id_seguidor` int(11) NOT NULL,
  `id_seguido` int(11) NOT NULL,
  `data_hora` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_seguidor`,`id_seguido`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO `auth-roles` (`idRole`, `friendlyName`) VALUES
  (1, 'Administrador'),
  (2, 'Simpatizante'),
  (3, 'Utilizador');

INSERT INTO `ft_configuracao` (`chave`, `valor`) VALUES
  ('db_host', 'db'),
  ('db_name', 'foodtruck_db'),
  ('db_user', 'foodtruck'),
  ('smtp_server', 'mailpit'),
  ('smtp_port', '1025'),
  ('smtp_email', 'noreply@foodtruck.local');
