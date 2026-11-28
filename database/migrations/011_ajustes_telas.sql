-- 011: ajustes vindos do design de telas (docs/analise_telas.md, seção 5).
-- bloco.paleta = índice 1..12 das variáveis --b1..--b12 em public/assets/css/tokens.css; NULL = neutro.
-- bloco.cor passa a guardar o tom claro do design (referência para exportações).

ALTER TABLE bloco
  ADD COLUMN sigla VARCHAR(30) NULL DEFAULT NULL AFTER nome,
  ADD COLUMN paleta TINYINT UNSIGNED NULL DEFAULT NULL AFTER cor;

UPDATE bloco SET sigla = 'Contratos', paleta = 1, cor = '#2563EB' WHERE ordem = 1;
UPDATE bloco SET sigla = 'Convênios', paleta = 2, cor = '#0891B2' WHERE ordem = 2;
UPDATE bloco SET sigla = 'Consórcios', paleta = 3, cor = '#0F766E' WHERE ordem = 3;
UPDATE bloco SET sigla = 'Fomento e Colaboração', paleta = 4, cor = '#4D7C0F' WHERE ordem = 4;
UPDATE bloco SET sigla = 'Prestação de Contas', paleta = 5, cor = '#7C3AED' WHERE ordem = 5;
UPDATE bloco SET sigla = 'Câmara', paleta = 6, cor = '#DB2777' WHERE ordem = 6;
UPDATE bloco SET sigla = 'TCE', paleta = 7, cor = '#4338CA' WHERE ordem = 7;
UPDATE bloco SET sigla = 'Conselho de Saúde', paleta = 8, cor = '#15803D' WHERE ordem = 8;
UPDATE bloco SET sigla = 'CIR RMC', paleta = 9, cor = '#A21CAF' WHERE ordem = 9;
UPDATE bloco SET sigla = 'ETP e TR', paleta = 10, cor = '#8B6B4A' WHERE ordem = 10;
UPDATE bloco SET sigla = 'Planejamento', paleta = 11, cor = '#1E3A8A' WHERE ordem = 11;
UPDATE bloco SET sigla = 'Interno / Equipe', paleta = 12, cor = '#64748B' WHERE ordem = 12;

INSERT INTO bloco (ordem, nome, sigla, descricao, cor, paleta, ativo) VALUES
(99, 'A classificar', 'A classificar', 'Demandas capturadas sem bloco. Ninguém é alocado aqui, então só o Diretor vê. A triagem move para o bloco definitivo.', '#6B7280', NULL, 1);

ALTER TABLE usuario_bloco
  ADD COLUMN responsavel TINYINT(1) NOT NULL DEFAULT 0 AFTER nivel;

ALTER TABLE usuario
  ADD COLUMN senha_alterada_em DATETIME NULL DEFAULT NULL AFTER senha_hash;

CREATE TABLE IF NOT EXISTS redefinicao_senha (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expira_em DATETIME NOT NULL,
  usado_em DATETIME NULL DEFAULT NULL,
  solicitado_por BIGINT UNSIGNED NULL DEFAULT NULL,
  ip VARCHAR(45) NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_redefinicao_senha_token_hash (token_hash),
  KEY ix_redefinicao_senha_usuario_id (usuario_id),
  KEY ix_redefinicao_senha_solicitado_por (solicitado_por),
  CONSTRAINT fk_redefinicao_senha_usuario_id FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_redefinicao_senha_solicitado_por FOREIGN KEY (solicitado_por) REFERENCES usuario (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE tentativa_login
  ADD COLUMN user_agent VARCHAR(255) NULL DEFAULT NULL AFTER ip;

ALTER TABLE delegacao
  ADD COLUMN resposta TEXT NULL AFTER observacao;

ALTER TABLE documento
  ADD COLUMN delegacao_id BIGINT UNSIGNED NULL DEFAULT NULL AFTER demanda_id,
  ADD KEY ix_documento_delegacao_id (delegacao_id),
  ADD CONSTRAINT fk_documento_delegacao_id FOREIGN KEY (delegacao_id) REFERENCES delegacao (id) ON DELETE SET NULL ON UPDATE CASCADE;

UPDATE configuracao
   SET valor = '7', descricao = 'Dias para o nível atenção do semáforo (D-7). Crítico a partir de D-3.'
 WHERE chave = 'dias_prazo_atencao';