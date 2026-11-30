-- phpMyAdmin SQL Dump
-- Banco de dados: `projeto`


CREATE DATABASE IF NOT EXISTS `projeto` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `projeto`;



-- Tabela de usuários (atualizada)
CREATE TABLE `usuarios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nome` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `senha` VARCHAR(255) NOT NULL,
  `google_id` VARCHAR(100) NULL,
  `foto_perfil` VARCHAR(500) DEFAULT 'uploads/profiles/fotopadrao.jpg',
  `tipo_usuario` ENUM('admin', 'usuario') DEFAULT 'usuario',
  `ativo` TINYINT(1) DEFAULT 1,
  `data_cadastro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `ultimo_login` TIMESTAMP NULL,
  `token_reset` VARCHAR(100) NULL,
  `token_expira` TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Atualizar usuários existentes que não têm foto
UPDATE `usuarios` 
SET `foto_perfil` = 'uploads/profiles/fotopadrao.jpg' 
WHERE `foto_perfil` IS NULL OR `foto_perfil` = '';


-- Tabela de livros (atualizada)
CREATE TABLE `livros` (
  `idliv` INT AUTO_INCREMENT PRIMARY KEY,
  `titulo` VARCHAR(255) NOT NULL,
  `autor` VARCHAR(255) NOT NULL,
  `categoria` VARCHAR(100) NOT NULL,
  `ano` INT NOT NULL,
  `editora` VARCHAR(255) NULL,
  `isbn` VARCHAR(20) NULL,
  `descricao` TEXT NOT NULL,
  `imagem` VARCHAR(1000) NOT NULL,
  `pdf` VARCHAR(1000) NOT NULL,
  `usuario_id` INT NOT NULL,
  `ativo` TINYINT(1) DEFAULT 1,
  `visualizacoes` INT DEFAULT 0,
  `downloads` INT DEFAULT 0,
  `data_cadastro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de acessos (para controle de visualizações e downloads)
CREATE TABLE `acessos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usuario_id` INT NOT NULL,
  `livro_id` INT NOT NULL,
  `tipo_acesso` ENUM('visualizacao', 'download') NOT NULL,
  `data_acesso` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`livro_id`) REFERENCES `livros`(`idliv`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de favoritos
CREATE TABLE `favoritos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usuario_id` INT NOT NULL,
  `livro_id` INT NOT NULL,
  `data_favorito` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_favorito` (`usuario_id`, `livro_id`),
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`livro_id`) REFERENCES `livros`(`idliv`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de avaliações
CREATE TABLE `avaliacoes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usuario_id` INT NOT NULL,
  `livro_id` INT NOT NULL,
  `nota` DECIMAL(2,1) NOT NULL CHECK (nota >= 1 AND nota <= 5),
  `comentario` TEXT NULL,
  `data_avaliacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_avaliacao` (`usuario_id`, `livro_id`),
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`livro_id`) REFERENCES `livros`(`idliv`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de tópicos do fórum
CREATE TABLE `forum_topicos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `titulo` VARCHAR(255) NOT NULL,
  `descricao` TEXT NOT NULL,
  `categoria` VARCHAR(100) NOT NULL,
  `usuario_id` INT NOT NULL,
  `status` ENUM('ativo', 'fechado', 'moderacao') DEFAULT 'ativo',
  `fixado` TINYINT(1) DEFAULT 0,
  `data_criacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de mensagens do fórum
CREATE TABLE `forum_mensagens` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `topico_id` INT NOT NULL,
  `usuario_id` INT NOT NULL,
  `mensagem` TEXT NOT NULL,
  `editada` TINYINT(1) DEFAULT 0,
  `data_edicao` TIMESTAMP NULL,
  `data_criacao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`topico_id`) REFERENCES `forum_topicos`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de usuários banidos
CREATE TABLE `usuarios_banidos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usuario_id` INT NOT NULL,
  `admin_id` INT NOT NULL,
  `motivo` VARCHAR(255) NOT NULL,
  `tipo_ban` ENUM('temporario', 'permanente') DEFAULT 'temporario',
  `data_inicio` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `data_fim` TIMESTAMP NULL,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`admin_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de denúncias
CREATE TABLE `forum_denuncias` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tipo` ENUM('topico', 'mensagem') NOT NULL,
  `item_id` INT NOT NULL,
  `usuario_denunciante` INT NOT NULL,
  `motivo` VARCHAR(255) NOT NULL,
  `detalhes` TEXT NULL,
  `status` ENUM('pendente', 'analisada', 'resolvida') DEFAULT 'pendente',
  `admin_responsavel` INT NULL,
  `data_denuncia` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `data_resolucao` TIMESTAMP NULL,
  FOREIGN KEY (`usuario_denunciante`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`admin_responsavel`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

UPDATE `usuarios` 
SET `foto_perfil` = 'uploads/profiles/fotopadrao.jpg' 
WHERE `foto_perfil` IS NULL OR `foto_perfil` = '';

INSERT INTO `usuarios` (`nome`, `email`, `senha`, `tipo_usuario`) VALUES
-- Contas de demonstração: admin@biblioteca.com / admin123 e usuario@teste.com / 123456
('Administrador', 'admin@biblioteca.com', '$2y$10$XGgI.1mKpyWekFKwHN09g.pqfsVNPgxCAnwHGLg/QaaTno6tDy7u2', 'admin'),
('Usuário Teste', 'usuario@teste.com', '$2y$10$izxEN6532.HcnQXLfqdH.egZh4yYBa0eIHw6MBpxIee5pUJjoxOu2', 'usuario');

-- Criar índices para melhor performance
CREATE INDEX idx_livros_categoria ON livros(categoria);
CREATE INDEX idx_livros_ativo ON livros(ativo);
CREATE INDEX idx_usuarios_email ON usuarios(email);
CREATE INDEX idx_usuarios_google_id ON usuarios(google_id);
CREATE INDEX idx_acessos_usuario_livro ON acessos(usuario_id, livro_id);
CREATE INDEX idx_favoritos_usuario ON favoritos(usuario_id);
CREATE INDEX idx_avaliacoes_livro ON avaliacoes(livro_id);
CREATE INDEX idx_forum_topicos_categoria ON forum_topicos(categoria);
CREATE INDEX idx_forum_topicos_status ON forum_topicos(status);
CREATE INDEX idx_forum_mensagens_topico ON forum_mensagens(topico_id);
CREATE INDEX idx_usuarios_banidos_usuario ON usuarios_banidos(usuario_id);
CREATE INDEX idx_forum_denuncias_status ON forum_denuncias(status);
