-- Sprint 9: ponte MCP com OAuth 2.1. Clientes pré-cadastrados (sem DCR).
-- Códigos e tokens guardados só como SHA-256. redirect_uris separadas por espaço.
-- oauth_token.codigo_id agrupa a família de tokens de uma autorização (reuso de código ou refresh revoga a família).
CREATE TABLE IF NOT EXISTS oauth_cliente (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id VARCHAR(100) NOT NULL,
  nome VARCHAR(100) NOT NULL,
  redirect_uris TEXT NOT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_oauth_cliente_client_id (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS oauth_codigo (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo_hash CHAR(64) NOT NULL,
  cliente_id BIGINT UNSIGNED NOT NULL,
  usuario_id BIGINT UNSIGNED NOT NULL,
  redirect_uri VARCHAR(500) NOT NULL,
  escopo VARCHAR(50) NOT NULL,
  code_challenge VARCHAR(128) NOT NULL,
  expira_em DATETIME NOT NULL,
  usado_em DATETIME NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_oauth_codigo_hash (codigo_hash),
  CONSTRAINT fk_oauth_codigo_cliente_id FOREIGN KEY (cliente_id) REFERENCES oauth_cliente (id),
  CONSTRAINT fk_oauth_codigo_usuario_id FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS oauth_token (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo_id BIGINT UNSIGNED NULL DEFAULT NULL,
  cliente_id BIGINT UNSIGNED NOT NULL,
  usuario_id BIGINT UNSIGNED NOT NULL,
  escopo VARCHAR(50) NOT NULL,
  access_hash CHAR(64) NOT NULL,
  access_expira_em DATETIME NOT NULL,
  refresh_hash CHAR(64) NOT NULL,
  refresh_expira_em DATETIME NOT NULL,
  trocado_em DATETIME NULL DEFAULT NULL,
  revogado_em DATETIME NULL DEFAULT NULL,
  ultimo_uso_em DATETIME NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_oauth_token_access (access_hash),
  UNIQUE KEY uq_oauth_token_refresh (refresh_hash),
  KEY ix_oauth_token_codigo_id (codigo_id),
  KEY ix_oauth_token_usuario_id (usuario_id),
  CONSTRAINT fk_oauth_token_cliente_id FOREIGN KEY (cliente_id) REFERENCES oauth_cliente (id),
  CONSTRAINT fk_oauth_token_usuario_id FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mcp_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  token_id BIGINT UNSIGNED NULL DEFAULT NULL,
  usuario_id BIGINT UNSIGNED NULL DEFAULT NULL,
  metodo VARCHAR(60) NOT NULL,
  ferramenta VARCHAR(60) NULL DEFAULT NULL,
  ok TINYINT(1) NOT NULL DEFAULT 1,
  versao_protocolo VARCHAR(20) NULL DEFAULT NULL,
  ip VARCHAR(45) NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_mcp_log_token_criado (token_id, criado_em),
  KEY ix_mcp_log_criado_em (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE movimentacao ADD COLUMN origem VARCHAR(10) NULL DEFAULT NULL AFTER ip;

INSERT INTO oauth_cliente (client_id, nome, redirect_uris) VALUES
  ('claude-ai', 'Claude', 'https://claude.ai/api/mcp/auth_callback'),
  ('claude-code', 'Claude Code', 'http://localhost http://127.0.0.1');
