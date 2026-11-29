ALTER TABLE ata_item
  ADD COLUMN descarte_motivo VARCHAR(500) NULL DEFAULT NULL AFTER prazo_data;

INSERT INTO template_quebra (nome, etapas_json) VALUES
('Contrato', '[{"descricao":"Ler o pedido","esforco_min":15},{"descricao":"Conferir a minuta","esforco_min":30},{"descricao":"Registrar o próximo passo","esforco_min":15}]'),
('Convênio', '[{"descricao":"Ler o plano de trabalho","esforco_min":30},{"descricao":"Conferir a vigência","esforco_min":15},{"descricao":"Registrar o próximo passo","esforco_min":15}]'),
('Prestação de contas', '[{"descricao":"Separar os documentos","esforco_min":30},{"descricao":"Conferir os valores","esforco_min":30},{"descricao":"Registrar o próximo passo","esforco_min":15}]'),
('Câmara', '[{"descricao":"Ler o requerimento","esforco_min":15},{"descricao":"Levantar a resposta","esforco_min":30},{"descricao":"Registrar o próximo passo","esforco_min":15}]'),
('Tribunal de contas', '[{"descricao":"Ler o ofício","esforco_min":15},{"descricao":"Juntar a evidência","esforco_min":30},{"descricao":"Registrar o próximo passo","esforco_min":15}]'),
('Planejamento', '[{"descricao":"Ler a meta","esforco_min":15},{"descricao":"Quebrar em passos de 30 min","esforco_min":30},{"descricao":"Registrar o próximo passo","esforco_min":15}]');