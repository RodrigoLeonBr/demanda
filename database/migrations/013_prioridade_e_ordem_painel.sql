-- 013: ajusta coluna prioridade (enum antigo baixa/normal/alta/critica -> alta/media/baixa nullable)
-- + tabela de ordem manual do Painel do Dia

ALTER TABLE demanda MODIFY COLUMN prioridade ENUM('alta','media','baixa','normal','critica') NULL DEFAULT NULL;

UPDATE demanda SET prioridade = NULL WHERE prioridade = 'normal' OR prioridade = 'critica';

ALTER TABLE demanda MODIFY COLUMN prioridade ENUM('alta','media','baixa') NULL DEFAULT NULL;

CREATE TABLE painel_ordenacao (
    usuario_id   BIGINT UNSIGNED NOT NULL,
    demanda_id   BIGINT UNSIGNED NOT NULL,
    posicao      SMALLINT        NOT NULL,
    data_ref     DATE            NOT NULL,
    PRIMARY KEY (usuario_id, demanda_id, data_ref),
    CONSTRAINT fk_po_usuario FOREIGN KEY (usuario_id) REFERENCES usuario(id) ON DELETE CASCADE,
    CONSTRAINT fk_po_demanda FOREIGN KEY (demanda_id) REFERENCES demanda(id) ON DELETE CASCADE
);
