CREATE TABLE IF NOT EXISTS template_quebra (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tipo_id INT UNSIGNED NULL DEFAULT NULL,
  nome VARCHAR(100) NOT NULL,
  etapas_json JSON NOT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_template_quebra_nome (nome),
  KEY ix_template_quebra_tipo_id (tipo_id),
  CONSTRAINT fk_template_quebra_tipo_id FOREIGN KEY (tipo_id) REFERENCES tipo_demanda (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS visao_salva (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id BIGINT UNSIGNED NOT NULL,
  nome VARCHAR(80) NOT NULL,
  filtros_json JSON NOT NULL,
  ordem SMALLINT NOT NULL DEFAULT 0,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_visao_salva_usuario_nome (usuario_id, nome),
  CONSTRAINT fk_visao_salva_usuario_id FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
