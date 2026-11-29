# Sprint 6 — Antitravamento e reunião: plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. Leia antes a skill `scda-dev`.

**Goal:** Quebrar uma demanda a partir de um roteiro sem alterar o modelo, e registrar uma reunião cujas decisões viram demandas com responsável e prazo, ou um descarte justificado.

**Architecture:** `Services\Roteiros` lê `template_quebra` e copia as etapas para subtarefas. `Services\Reunioes` cria a reunião, ordena os itens da ata e converte cada item em demanda com `canal_origem = reuniao`. O evento do Google Calendar não entra: a Sprint 7 grava `calendario_destino`, que nesta sprint só é um campo salvo.

**Tech Stack:** PHP 8.3 no container `scda-web`, MariaDB 11.8. Sem Composer. A única migração nova é `012_roteiros_e_descarte.sql`.

**Histórias:** US-046, US-049, US-050, US-051, US-052 e RF-30. US-048 (cartões de bloco) já saiu na Sprint 5. US-053 grava só `calendario_destino`. A ata em .docx (US-052 Could) fica de fora.

**Roteiros:** o PO ainda não revisou o texto. A migração grava seis rascunhos curtos, editáveis na tela. Não são o texto final.

**Fora deste plano:** digest, Apps Script, evento no Google Calendar, ata .docx, Painel de Controle.

## Global Constraints

- PHP só no container: `docker exec scda-web php …`. O PHP do Windows (8.2) não serve.
- PDO: `query()` só sem valor externo; `prepare()`/`execute()` quando o valor vem de fora. Sem `PDO::exec`.
- Permissão por bloco via `Demandas::filtroVisivel`. Reunião sem bloco só o Diretor vê. Reunião com bloco segue o bloco.
- Consulta lê. Não cria reunião, não converte, não aplica roteiro.
- CSP: sem `style=`, sem `<script>` inline. Texto visível com `e()`.
- Texto em pt-BR, datas dd/mm/aaaa, fuso America/Sao_Paulo.
- Não editar migrações 001–011. O migrador corta no `;` no fim da linha: nenhum `;` no fim de uma linha que não seja o fim do comando.
- Commit pequeno por tarefa, em pt-BR, no imperativo. Não commitar `.env`, `.cursor/`, `.superpowers/`, `.impeccable/`, `storage/`, `nul`, nem os docs de design ainda sujos.
- Docker monta esta pasta. A branch é `sprint-6`, criada a partir de `main` depois do merge da Sprint 5. Sem worktree.

---

### Task 0: Branch

- [x] A branch `sprint-6` já existe, a partir de `main` com a Sprint 5 integrada (`db0a25e`).

- [ ] **Commit do plano**

```powershell
git add docs/superpowers/plans/2026-11-29-sprint-6-reuniao.md
git commit -m "docs: plano da sprint 6 de reuniao"
```

Partida esperada: `150 teste(s), 0 falha(s)`.

---

### Task 1: Seis roteiros e o motivo de descarte

**Files:**
- Create: `database/migrations/012_roteiros_e_descarte.sql`
- Test: `tests/ReuniaoTest.php` função `test_m012_seis_roteiros_e_descarte`

A migração:

```sql
ALTER TABLE ata_item
  ADD COLUMN descarte_motivo VARCHAR(500) NULL DEFAULT NULL AFTER prazo_data;

INSERT INTO template_quebra (nome, etapas_json) VALUES
('Contrato', '[{"descricao":"Ler o pedido","esforco_min":15},{"descricao":"Conferir a minuta","esforco_min":30},{"descricao":"Registrar o próximo passo","esforco_min":15}]'),
('Convênio', '[{"descricao":"Ler o plano de trabalho","esforco_min":30},{"descricao":"Conferir a vigência","esforco_min":15},{"descricao":"Registrar o próximo passo","esforco_min":15}]'),
('Prestação de contas', '[{"descricao":"Separar os documentos","esforco_min":30},{"descricao":"Conferir os valores","esforco_min":30},{"descricao":"Registrar o próximo passo","esforco_min":15}]'),
('Câmara', '[{"descricao":"Ler o requerimento","esforco_min":15},{"descricao":"Levantar a resposta","esforco_min":30},{"descricao":"Registrar o próximo passo","esforco_min":15}]'),
('Tribunal de contas', '[{"descricao":"Ler o ofício","esforco_min":15},{"descricao":"Juntar a evidência","esforco_min":30},{"descricao":"Registrar o próximo passo","esforco_min":15}]'),
('Planejamento', '[{"descricao":"Ler a meta","esforco_min":15},{"descricao":"Quebrar em passos de 30 min","esforco_min":30},{"descricao":"Registrar o próximo passo","esforco_min":15}]');
```

- [ ] O teste confere 6 linhas em `template_quebra` e que `SHOW COLUMNS FROM ata_item LIKE 'descarte_motivo'` devolve uma linha.
- [ ] `docker exec scda-web php tests/run.php` aplica a 012 ao recriar `scda_test`. Esperado: `151 teste(s), 0 falha(s)`.
- [ ] Commit `feat: seis roteiros de quebra e motivo de descarte na ata`

---

### Task 2: Aplicar roteiro sem alterar o modelo (US-046)

**Interfaces:**
- `Roteiros::aplicar(int $demandaId, int $templateId, array $usuario, string $ip): int` devolve quantas subtarefas criou.
- Lê `etapas_json`. Cada etapa vira `Subtarefas::adicionar` com `descricao` e `esforco_min`.
- Depois, `etapas_json` do modelo é o mesmo de antes.
- Demanda invisível: `RuntimeException`.
- Modelo inativo ou inexistente: `InvalidArgumentException` `Roteiro não encontrado.`

- [ ] **Teste** `test_us046_roteiro_gera_subtarefas_editaveis_sem_alterar_modelo`: aplica o roteiro `Contrato`, confere 3 subtarefas, altera a descrição de uma, e o JSON do modelo continua igual.
- [ ] Suíte `152 teste(s), 0 falha(s)`.
- [ ] Commit `feat: roteiro gera subtarefas sem alterar o modelo`

---

### Task 3: Decisões em ordem (US-050)

**Interfaces:**
- `Reunioes::MSG_TITULO = 'Informe o título da reunião.'`
- `Reunioes::criar(array $entrada, array $usuario, string $ip): int` exige título e `data_hora` (`Y-m-d H:i:s` ou `Y-m-d\TH:i`). Grava `criado_por` e status `agendada`. `calendario_destino` aceita `compartilhado|pessoal|ambos|nenhum`; outro valor vira `nenhum`.
- `Reunioes::adicionarDecisao(int $reuniaoId, string $texto, array $usuario): int` grava `ata_item` com `ordem` = maior ordem + 1.
- `Reunioes::decisoes(int $reuniaoId, array $usuario): array` na ordem de `ordem`. Quem não vê a reunião recebe lista vazia.

- [ ] **Teste** `test_us050_decisoes_em_ordem` adiciona "Segunda" e "Primeira" (a primeira inserida fica na frente) e confere a ordem.
- [ ] Suíte `153 teste(s), 0 falha(s)`.
- [ ] Commit `feat: decisoes da reuniao ficam na ordem em que foram ditas`

---

### Task 4: Converter em demanda (US-051)

**Interfaces:**
- `Reunioes::MSG_CONVERTER = 'Informe o responsável e o prazo para converter a decisão.'`
- `Reunioes::converter(int $itemId, array $entrada, array $usuario, string $ip): int`
- Exige `responsavel_id` de usuário ativo e `prazo_data` válida. Sem um dos dois, lança `MSG_CONVERTER` e não cria demanda.
- Cria a demanda com `canal_origem = reuniao`, `reuniao_id` da reunião, título = texto da decisão (cortado em 200), bloco da reunião ou "A classificar", status `entrada`, `prazo_status = definido`.
- Grava `ata_item.demanda_id`, `responsavel_id` e `prazo_data`.

- [ ] **Testes** `test_us051_converter_sem_responsavel_ou_prazo_rejeita` e `test_us051_origem_reuniao`.
- [ ] Suíte `155 teste(s), 0 falha(s)`.
- [ ] Commit `feat: decisao vira demanda com origem reuniao`

---

### Task 5: Encerrar (RF-30)

**Interfaces:**
- `Reunioes::MSG_ENCERRAR = 'Toda decisão precisa virar demanda ou ter um descarte justificado.'`
- `Reunioes::descartar(int $itemId, string $motivo, array $usuario): void` grava `descarte_motivo`. Motivo vazio lança `InvalidArgumentException` `Informe o motivo do descarte.` Item que já tem demanda não descarta.
- `Reunioes::encerrar(int $reuniaoId, array $usuario, string $ip): void` só segue se cada item tem `demanda_id` ou `descarte_motivo` não vazio. Senão lança `MSG_ENCERRAR` e o status continua `agendada`. Sucesso: status `realizada`.

- [ ] **Teste** `test_rf30_encerrar_exige_demanda_ou_descarte_justificado`.
- [ ] Suíte `156 teste(s), 0 falha(s)`.
- [ ] Commit `feat: encerrar reuniao exige demanda ou descarte`

---

### Task 6: Ata com o status atual (US-052)

`Reunioes::ata(int $reuniaoId, array $usuario): array` devolve título, data, itens na ordem, e em cada item com demanda o `status` atual (`StatusDemanda::ROTULOS`) e o título da demanda. Item descartado traz o motivo e status vazio.

- [ ] **Teste** `test_us052_ata_mostra_status_atual`: converte uma decisão, muda o status da demanda para `triagem` direto no service, e a ata mostra `Triagem`.
- [ ] Suíte `157 teste(s), 0 falha(s)`.
- [ ] Commit `feat: ata mostra o status atual da demanda`

---

### Task 7: Telas

Rotas novas, todas com papel diretor|servidor para POST e os três papéis para GET:

- `GET /reunioes` e `GET /reunioes/nova`, `POST /reunioes`
- `GET /reunioes/{id}` modo reunião: pauta, formulário de nova decisão (texto), cada item com converter (responsável + prazo) ou descartar (motivo), e botão Encerrar
- `GET /admin/roteiros` lista os seis e permite aplicar a uma demanda (`POST /demandas/{id}/roteiro` com `template_id`)
- No Painel, a seção `Reunião de hoje` só aparece se existir reunião visível com `DATE(data_hora) = hoje` e status `agendada`. Sem reunião, a seção não é renderizada.

Reusar `.campo`, `.botao`, `.vazio`, `.lista-painel`. Sem `style=`. A página da reunião usa um título `Modo reunião` e o h1 é o título da reunião.

- [ ] Teste HTTP `test_us050_modo_reuniao_lista_decisoes` confere as duas decisões no HTML, na ordem.
- [ ] Suíte com 0 falhas.
- [ ] Commit `feat: modo reuniao, ata e reuniao de hoje no painel`

---

### Task 8: Registro e ponteiros

- [ ] Suíte final com 0 falhas em `docs/testes/sprint-6.md`.
- [ ] Medir `/reunioes/{id}` a 360×800: três decisões cabem, overflow false. Sem número inventado.
- [ ] Atualizar o roadmap, `CLAUDE.md` e `.claude/skills/scda-dev/SKILL.md`: Sprint 6 concluída; próximo passo é o plano da Sprint 7. Preservar as frases do Impeccable e do mapa `DESIGN.md`.
- [ ] Commit `docs: registro da sprint 6 e ponteiro para a sprint 7`
- [ ] Não fazer merge. A integração em `main` fica com o controlador depois da revisão.

## Cobertura

| Item | Task |
|---|---|
| US-046 roteiro | 1, 2 |
| US-050 ordem | 3, 7 |
| US-051 converter | 4 |
| RF-30 encerrar | 5 |
| US-052 ata | 6, 7 |
| US-053 campo de calendário | 3 |
| US-049 telas | 7 |
