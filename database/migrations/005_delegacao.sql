-- Ajuste sobre a planilha v1.0: cobranca.canal NOT NULL.
CREATE TABLE IF NOT EXISTS delegacao (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  demanda_id BIGINT UNSIGNED NOT NULL,
  de_usuario_id BIGINT UNSIGNED NOT NULL,
  para_usuario_id BIGINT UNSIGNED NOT NULL,
  prazo_retorno DATE NOT NULL,
  status_cobranca ENUM('pendente','cobrada','devolvida','cancelada') NOT NULL DEFAULT 'pendente',
  proxima_cobranca_em DATE NULL DEFAULT NULL,
  ultima_cobranca_em DATETIME NULL DEFAULT NULL,
  devolvida_em DATETIME NULL DEFAULT NULL,
  observacao TEXT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_delegacao_demanda_id (demanda_id),
  KEY ix_delegacao_para_status (para_usuario_id, status_cobranca),
  KEY ix_delegacao_proxima_cobranca_em (proxima_cobranca_em),
  KEY ix_delegacao_de_usuario_id (de_usuario_id),
  CONSTRAINT fk_delegacao_demanda_id FOREIGN KEY (demanda_id) REFERENCES demanda (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_delegacao_de_usuario_id FOREIGN KEY (de_usuario_id) REFERENCES usuario (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_delegacao_para_usuario_id FOREIGN KEY (para_usuario_id) REFERENCES usuario (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cobranca (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  delegacao_id BIGINT UNSIGNED NOT NULL,
  data DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  autor_id BIGINT UNSIGNED NOT NULL,
  canal ENUM('whatsapp','email','presencial','1doc','sistema') NOT NULL DEFAULT 'sistema',
  observacao VARCHAR(500) NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_cobranca_delegacao_id (delegacao_id, data),
  KEY ix_cobranca_autor_id (autor_id),
  CONSTRAINT fk_cobranca_delegacao_id FOREIGN KEY (delegacao_id) REFERENCES delegacao (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_cobranca_autor_id FOREIGN KEY (autor_id) REFERENCES usuario (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
