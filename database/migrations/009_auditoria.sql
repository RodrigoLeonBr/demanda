-- Ajustes sobre a planilha v1.0: movimentacao.ip (RF-45); alerta deduplicado por
-- (tipo, chave_dedup, data_ref). A UNIQUE original falhava com delegacao_id NULL e comparava até o segundo.
CREATE TABLE IF NOT EXISTS movimentacao (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  entidade VARCHAR(40) NOT NULL,
  entidade_id BIGINT UNSIGNED NOT NULL,
  campo VARCHAR(60) NOT NULL,
  valor_anterior TEXT NULL,
  valor_novo TEXT NULL,
  usuario_id BIGINT UNSIGNED NULL DEFAULT NULL,
  ip VARCHAR(45) NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_movimentacao_entidade_entidade_id_criado_em (entidade, entidade_id, criado_em),
  KEY ix_movimentacao_campo (campo),
  KEY ix_movimentacao_usuario_id (usuario_id),
  KEY ix_movimentacao_criado_em (criado_em),
  CONSTRAINT fk_movimentacao_usuario_id FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alerta (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tipo ENUM('prazo_d7','prazo_d3','prazo_hoje','atraso','cobranca','estagnada','digest') NOT NULL,
  demanda_id BIGINT UNSIGNED NULL DEFAULT NULL,
  delegacao_id BIGINT UNSIGNED NULL DEFAULT NULL,
  -- alvo do alerta montado pelo Service, ex.: 'demanda:12', 'delegacao:5', 'usuario:3' (digest)
  chave_dedup VARCHAR(60) NOT NULL,
  data_ref DATE NOT NULL,
  data_disparo DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status_tratamento ENUM('pendente','enviado','lido','ignorado') NOT NULL DEFAULT 'pendente',
  canal ENUM('email','painel','ambos') NOT NULL DEFAULT 'painel',
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_alerta_tipo_chave_data (tipo, chave_dedup, data_ref),
  KEY ix_alerta_demanda_id (demanda_id),
  KEY ix_alerta_data_disparo (data_disparo),
  KEY ix_alerta_status_tratamento (status_tratamento),
  KEY ix_alerta_delegacao_id (delegacao_id),
  CONSTRAINT fk_alerta_demanda_id FOREIGN KEY (demanda_id) REFERENCES demanda (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_alerta_delegacao_id FOREIGN KEY (delegacao_id) REFERENCES delegacao (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tentativa_login (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(160) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  sucesso TINYINT(1) NOT NULL DEFAULT 0,
  motivo VARCHAR(60) NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_tentativa_login_email_criado_em (email, criado_em),
  KEY ix_tentativa_login_ip_criado_em (ip, criado_em),
  KEY ix_tentativa_login_sucesso (sucesso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS importacao_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  endpoint VARCHAR(120) NOT NULL,
  ip VARCHAR(45) NULL DEFAULT NULL,
  status_http SMALLINT UNSIGNED NOT NULL,
  hash_payload CHAR(64) NULL DEFAULT NULL,
  documento_id BIGINT UNSIGNED NULL DEFAULT NULL,
  mensagem VARCHAR(255) NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_importacao_log_ip (ip),
  KEY ix_importacao_log_status_http (status_http),
  KEY ix_importacao_log_hash_payload (hash_payload),
  KEY ix_importacao_log_criado_em (criado_em),
  KEY ix_importacao_log_documento_id (documento_id),
  CONSTRAINT fk_importacao_log_documento_id FOREIGN KEY (documento_id) REFERENCES documento (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
