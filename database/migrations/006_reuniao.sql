CREATE TABLE IF NOT EXISTS reuniao (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  titulo VARCHAR(200) NOT NULL,
  data_hora DATETIME NOT NULL,
  local VARCHAR(160) NULL DEFAULT NULL,
  pauta TEXT NULL,
  bloco_id INT UNSIGNED NULL DEFAULT NULL,
  status ENUM('agendada','realizada','cancelada') NOT NULL DEFAULT 'agendada',
  ata_texto LONGTEXT NULL,
  calendario_destino ENUM('compartilhado','pessoal','ambos','nenhum') NOT NULL DEFAULT 'nenhum',
  evento_google_id VARCHAR(255) NULL DEFAULT NULL,
  evento_google_id_2 VARCHAR(255) NULL DEFAULT NULL,
  criado_por BIGINT UNSIGNED NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_reuniao_data_hora (data_hora),
  KEY ix_reuniao_titulo (titulo),
  KEY ix_reuniao_status (status),
  KEY ix_reuniao_bloco_id (bloco_id),
  KEY ix_reuniao_evento_google_id (evento_google_id),
  FULLTEXT KEY ft_reuniao_ata_texto (ata_texto),
  CONSTRAINT fk_reuniao_bloco_id FOREIGN KEY (bloco_id) REFERENCES bloco (id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_reuniao_criado_por FOREIGN KEY (criado_por) REFERENCES usuario (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reuniao_participante (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  reuniao_id BIGINT UNSIGNED NOT NULL,
  pessoa_id BIGINT UNSIGNED NOT NULL,
  papel VARCHAR(60) NULL DEFAULT NULL,
  presente TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reuniao_participante (reuniao_id, pessoa_id),
  KEY ix_reuniao_participante_pessoa_id (pessoa_id),
  CONSTRAINT fk_reuniao_participante_reuniao_id FOREIGN KEY (reuniao_id) REFERENCES reuniao (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_reuniao_participante_pessoa_id FOREIGN KEY (pessoa_id) REFERENCES pessoa_orgao (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ata_item (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  reuniao_id BIGINT UNSIGNED NOT NULL,
  ordem SMALLINT NOT NULL DEFAULT 0,
  texto_decisao TEXT NOT NULL,
  demanda_id BIGINT UNSIGNED NULL DEFAULT NULL,
  responsavel_id BIGINT UNSIGNED NULL DEFAULT NULL,
  prazo_data DATE NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_ata_item_reuniao_ordem (reuniao_id, ordem),
  KEY ix_ata_item_demanda_id (demanda_id),
  KEY ix_ata_item_responsavel_id (responsavel_id),
  KEY ix_ata_item_prazo_data (prazo_data),
  CONSTRAINT fk_ata_item_reuniao_id FOREIGN KEY (reuniao_id) REFERENCES reuniao (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_ata_item_demanda_id FOREIGN KEY (demanda_id) REFERENCES demanda (id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_ata_item_responsavel_id FOREIGN KEY (responsavel_id) REFERENCES usuario (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE demanda ADD CONSTRAINT fk_demanda_reuniao_id FOREIGN KEY (reuniao_id) REFERENCES reuniao (id) ON DELETE SET NULL ON UPDATE CASCADE;
