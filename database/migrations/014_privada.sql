-- Visibilidade privada: demanda visível apenas ao criador e ao responsável
ALTER TABLE demanda ADD COLUMN privada TINYINT(1) NOT NULL DEFAULT 0 AFTER restrita_diretor;
ALTER TABLE demanda ADD KEY ix_demanda_privada (privada);
