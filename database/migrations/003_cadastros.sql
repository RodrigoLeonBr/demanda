CREATE TABLE IF NOT EXISTS tipo_demanda (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(60) NOT NULL,
  escopo ENUM('demanda','documento','ambos') NOT NULL DEFAULT 'ambos',
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  ordem SMALLINT NOT NULL DEFAULT 0,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tipo_demanda_nome (nome),
  KEY ix_tipo_demanda_escopo (escopo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pessoa_orgao (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(160) NOT NULL,
  tipo ENUM('interno','externo') NOT NULL DEFAULT 'externo',
  orgao VARCHAR(160) NULL DEFAULT NULL,
  cargo VARCHAR(100) NULL DEFAULT NULL,
  email VARCHAR(160) NULL DEFAULT NULL,
  telefone VARCHAR(30) NULL DEFAULT NULL,
  observacao TEXT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_pessoa_orgao_nome (nome),
  KEY ix_pessoa_orgao_tipo (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS configuracao (
  chave VARCHAR(60) NOT NULL,
  valor TEXT NULL,
  tipo ENUM('texto','inteiro','booleano','json') NOT NULL DEFAULT 'texto',
  descricao VARCHAR(255) NULL DEFAULT NULL,
  atualizado_em DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (chave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
