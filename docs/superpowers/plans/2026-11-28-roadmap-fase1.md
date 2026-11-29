# SCDA Fase 1 — Roadmap de sprints

> **For agentic workers:** este é o mapa da Fase 1, não um plano executável. Cada sprint ganha um plano detalhado próprio (`superpowers:writing-plans`) **no início do sprint**, salvo como `docs/superpowers/plans/AAAA-MM-DD-sprint-N-<tema>.md`. O código de um sprint depende do que o anterior deixou, por isso não se escreve código com antecedência. Execute os planos com `superpowers:subagent-driven-development` (recomendado) ou `superpowers:executing-plans`. Convenções e comandos: skill `scda-dev`.

**Goal:** Entregar a Fase 1 do SCDA (PRD v1.0 + decisões do PO de 28/11/2026) em 9 sprints, cada um encerrado por testes automatizados verdes e pelo registro manual dos critérios que precisam de navegador.

**Architecture:** PHP 8.3 puro, com front controller → Controller → Service (regra e SQL) → View. Permissão por bloco aplicada na consulta. Prazo, semáforo e estagnação calculados na consulta, sem cron. PWA mínimo. Sem Composer.

**Tech Stack:** PHP 8.3 (php:8.3-apache em Docker local; HostGator em produção), MariaDB 11.8 local / MySQL 8 em produção, HTML/CSS/JS sem framework, testes com um runner PHP próprio (`tests/run.php`) em banco `scda_test`.

**Fontes:** PRD v1.0, `Backlog_Historias_Usuario_SCDA_v1.0.docx` (US-001..075), `docs/analise_telas.md`, CLAUDE.md (decisões do PO).

**Onde estamos (29/11/2026):** Sprints 0 a 5 concluídas na branch `sprint-5` (Sprints 0–4 integradas em `main`). Registros: `docs/testes/sprint-1.md` (56), `sprint-2.md` (85), `sprint-2-5.md` (108), `sprint-3.md` (127), `sprint-4.md`, `sprint-5.md`. Planos executados: `2026-11-29-sprint-4-delegacao.md` e `2026-11-29-sprint-5-arquivo.md`. **Próximo passo:** plano da Sprint 6 — Antitravamento e reunião (ainda não escrito; só o recorte abaixo). Sprints 7 e 8 têm só o recorte; o plano detalhado de cada uma se escreve no início dela.

**Telas:** o sistema visual é o `DESIGN.md` ("A Mesa de Despacho"). A skill Impeccable v4.12.0 (Cursor e Claude) critica e encaixa tela nova em modo Operate; não cria outro visual. Conferida em 29/11/2026. Como chamar: `AGENTS.md`. O quadro do que cada sprint entrega também está no `PRODUCT.md`.

---

## Desvios do backlog original (decididos aqui, revisáveis pelo PO)

| Item | Backlog | Aqui | Motivo |
|---|---|---|---|
| US-045 (esforço > 60 min exige próxima ação ≤ 30 min) | Sprint 6 | Sprint 2 | É validação do salvamento da demanda, e a tela de captura já a exibe. Os roteiros (US-046) continuam no S6 |
| US-059 (linha do tempo) | Sprint 7 | Sprint 2 | O CLAUDE.md exige movimentação em toda alteração desde a primeira demanda |
| US-024 (semáforo) | atenção 15–7 dias | atenção D-7..D-4, crítico D-3..hoje | Design aprovado pelo PO (`dias_prazo_atencao` = 7 na migração 011) |
| Redefinição de senha | não existe | Sprint 1 (US-R1, US-R2) | Telas do design; decisão do PO |
| US-001 (deploy rsync em homologação) | Sprint 0 | Sprint 8, ou quando existir subdomínio | Homologação = Docker local até lá |
| 2FA | Fase 1b | fora da Fase 1a (D10) | Sem sprint no backlog |

## Histórias novas

- **US-R1 — Pedir redefinição de senha.** Dado o e-mail informado, quando enviado, então a resposta é a mesma para e-mail existente ou não. Se o e-mail existe e está ativo, cria token (hash SHA-256 no banco) válido por 30 min e "envia" o e-mail (em dev, grava em `storage/logs/mail/`). O Diretor também dispara o link pela tela Editar usuário.
- **US-R2 — Criar nova senha.** Dado um token válido e não usado, quando a senha tem ≥ 12 caracteres, letras e números, e a confirmação é igual, então troca o hash (Argon2id), marca o token usado, grava `usuario.senha_alterada_em` (encerra as outras sessões) e registra no log. Token vencido ou já usado → mensagem e link para pedir outro.

---

## Sprint 0 — Fundação técnica

**Plano detalhado:** `2026-11-28-sprint-0-fundacao.md`. **Status:** concluída em 28/11/2026.

| | |
|---|---|
| Histórias | US-001 (sem rsync), US-002, US-058 (verificação), shell de navegação da US-075 |
| Schema | Migração `011_ajustes_telas.sql` |
| Telas | Shell: barra inferior + FAB / menu lateral; tokens claro/escuro; fontes locais |
| Saída verificável | `tests/run.php` verde; `GET /` 200 com o shell; `GET /saude` 200; 360 px ok nos dois temas |

**Testes automatizados:** `test_us002_*` (tabelas InnoDB/utf8mb4, idempotência, versão registrada, FULLTEXT em `documento_indice`), `test_m011_*` (colunas novas, 13 blocos, "A classificar", config 7), `test_http_*` (200, 404, parâmetro `{id}`, escape), `test_us001_*` (`env()` prioriza variável de ambiente).
**Manual:** shell a 360 px e 1.440 px, claro/escuro; cabeçalhos de segurança via `curl -I`.

## Sprint 1 — Acesso e estrutura

**Plano detalhado:** `2026-11-28-sprint-1-acesso.md`. **Status:** concluída em 28/11/2026 e integrada em `main`. Registro: `docs/testes/sprint-1.md` (56 testes, 0 falhas).

| | |
|---|---|
| Histórias | US-003, 004, 005, 006, 007, 008, 009, 010, 060 (gravação), 061, US-R1, US-R2 |
| Peças novas | `Http\Sessao` (wrapper de `$_SESSION`, injetável em teste); `Services\Auth` (login, bloqueio, Argon2id); `Services\Csrf`; `Services\Acesso` (`blocosVisiveis(usuario)`, `podeEditar(usuario, bloco)`); terceiro elemento opcional nas rotas: `['papel' => [...], 'bloco' => true]`; `Services\Email::enviar()` (dev → arquivo; produção depende da D8); `Services\Auditoria` (grava `movimentacao` de cadastros) |
| Telas | Login (3 estados), Redefinir senha, Nova senha, Administração (hub só com cadastros), Usuários, Editar usuário (matriz por bloco), Cadastro de blocos, Editar bloco, Pessoas e órgãos |
| Pendências | D7 implementado (perfil Consulta existe; usuário real segue opcional) |
| Saída verificável | Login funcional; Servidor do bloco A recebe 403 em URL do bloco B; 6ª tentativa bloqueada |

**Testes automatizados (mínimo):**
- `test_us003_login_ok_redireciona_para_hoje`, `test_us003_senha_errada_msg_generica`, `test_us003_inativo_negado`, `test_us003_dominio_fora_de_saudeamericana_rejeitado`
- `test_us004_login_regenera_id`, `test_us004_post_sem_csrf_403_e_loga`, `test_us004_form_tem_token`
- `test_us005_sexta_tentativa_em_15min_bloqueia`, `test_us005_bloqueio_expira`, `test_us005_bloqueio_por_ip`, `test_us005_tentativa_grava_email_ip_ua_resultado`
- `test_us006_servidor_em_usuarios_403`, `test_us006_novo_usuario_nasce_servidor_sem_bloco`, `test_us006_desativar_avisa_delegacoes_abertas`
- `test_us007_bloco_com_demanda_nao_exclui_sugere_desativar`, `test_us007_bloco_inativo_fora_das_opcoes`, `test_us007_bloco_com_abertas_nao_desativa`
- `test_us008_leitura_nao_edita`, `test_us009_servidor_bloco_b_403_e_registra`, `test_us009_diretor_ve_todos`, `test_us009_a_classificar_so_diretor`, `test_us009_diretor_reabre_bloco_inativo`
- `test_us010_consulta_post_rejeitado`
- `test_r1_resposta_igual_email_inexistente`, `test_r1_token_expira_30min`, `test_r2_politica_senha`, `test_r2_token_uso_unico`, `test_r2_sessao_anterior_a_troca_cai`
- `test_us061_pessoa_vinculada_so_desativa`

**Manual:** cookie com HttpOnly/SameSite=Lax (Secure só em HTTPS); telas a 360 px; e-mail gravado em `storage/logs/mail/` contendo o link.

## Sprint 2 — Núcleo da demanda

**Plano detalhado:** `2026-11-28-sprint-2-demanda.md`. **Status:** concluída em 28/11/2026 e integrada em `main`. **Registro:** `docs/testes/sprint-2.md` (85 testes, 0 falhas).

| | |
|---|---|
| Histórias | US-011..022, US-023, US-045, US-059 |
| Peças novas | `Services\Demandas`, `Services\StatusDemanda` (matriz em `app/config/status_demanda.php`), `Services\Prazo`, `Services\Subtarefas`. SQL no Service; sem `Models\Demanda`. Movimentação só por `Auditoria::registrar`. Protocolo comparado por dígitos |
| Telas | Captura rápida (4 campos + Mais campos, atalhos Hoje/+7/+15, rascunho em `localStorage`), Detalhe (status, próximo passo, subtarefas, linha do tempo), lista Demandas simples |
| Saída verificável | Demanda criada, editada e movimentada por status, com subtarefas e próxima ação |

**Testes automatizados (mínimo):**
- `test_us011_captura_cria_em_entrada`, `test_us011_sem_bloco_vai_para_a_classificar`, `test_us011_servidor_com_um_bloco_preenche`
- `test_us012_sem_origem_rejeita`, `test_us012_sete_origens`
- `test_us013_busca_protocolo_com_ou_sem_pontuacao`
- `test_us014_protocolo_repetido_avisa_e_permite`
- `test_us015_salvar_sem_mudanca_nao_gera_movimentacao`, `test_us015_alteracao_gera_movimentacao_campo_antes_depois`
- `test_us016_entrada_destinos`, `test_us016_execucao_destinos`, `test_us016_transicao_invalida_rejeita`
- `test_us017_aguardando_exige_motivo_pessoa_data`, `test_us017_arquivada_exige_motivo`
- `test_us018_subtarefa_concluida_grava_data`, `test_us018_concluir_com_pendentes_avisa`
- `test_us019_execucao_sem_proxima_acao_rejeita`
- `test_us022_restrita_some_para_servidor_lista_busca_url`
- `test_us023_prazo_nunca_vazio`, `test_us023_tres_estados`
- `test_us045_esforco_maior_60_exige_proxima_acao`
- `test_concluida_exige_evidencia_texto_ou_protocolo_saida` (RF-14; a variante com anexo entra no S5)

**Manual:** captura < 60 s a 360 px (3 cronometragens); o rascunho sobrevive a recarregar a página e some após salvar.

## Sprint 2.5 — Layout das telas existentes

**Plano detalhado:** `2026-11-28-sprint-2-5-layout.md`. **Origem:** crítica impeccable de 28/11/2026 (14/40, fidelidade aos mockups ~25%). **Decisão do PO:** P0 + P1, começando pelo celular, em plano próprio antes da Sprint 3.

| | |
|---|---|
| Corrige | Registrar coberto pela barra a 360 px; FAB sobre as abas; detalhe sem dados da demanda; lista sem estilo; Excluir sem confirmação; radio/checkbox esticados; tabelas estourando a 360 px; Deleguei/Recebi em 404 |
| Peças novas | `Prazo::rotulo/classe`, `Demandas::cabecalho/valorLegivel`, constantes de rótulo; CSS `.tabela-cartoes`, `.segmentado`, `.botao-perigo`, `.chips`, `.topo`; `confirmar.js` |
| Fora | Semáforo com nível (S3), duas colunas no desktop, login institucional, origem em chips, botões de transição |
| Registro | `docs/testes/sprint-2-5.md` (108 testes, 0 falhas; concluída em 29/11/2026) |

Na Sprint 3, `Services\Semaforo::nivel()` substitui `Prazo::classe()` nos selos de prazo da lista e do detalhe.

## Sprint 3 — Prazo e leitura diária

**Plano detalhado:** `2026-11-28-sprint-3-prazo.md`. **Status:** concluída em 29/11/2026. Registro: `docs/testes/sprint-3.md` (127 testes, 0 falhas).

**Respostas do PO (28/11/2026), conforme o plano:** itens 3, 4, 6 e 8 confirmados pelo PO (travada com **>** N dias; basta tempo parado; próxima ação sem minutos; cobrança grava só a nova data). Itens 1, 2, 5, 7, 9 e 10 seguem a recomendação do plano até nova decisão (prioridade só em execução; atrasada fora de execução em “Próximos 7 dias”; status traváveis; sem checkbox no Painel; sem corte nas filas; rótulos do mockup celular).

| | |
|---|---|
| Histórias | US-024, 025, 026, 027 (parte "aguardando terceiros"), 035, 036, 040, 047 |
| Peças novas | `Services\Semaforo::nivel(prazo_status, prazo_data, hoje)` → neutro/atencao/critico/atrasado + dias; ordenação de urgência em SQL (`CASE`); `Services\Painel` |
| Telas | Hoje (resumo de 4 contadores, 5 prioridades, próximos 7 dias, cobranças, travadas); semáforo nas listas |
| Saída verificável | Painel do Dia operacional, com semáforo e escalonamento calculados em tempo real |

**Testes automatizados (mínimo):**
- `test_us024_niveis` (tabela: D-8 neutro, D-7 atenção, D-4 atenção, D-3 crítico, D-0 crítico, D+1 atrasado com 1 dia, sem_prazo neutro tracejado)
- `test_us025_contador_reinicia_com_movimentacao`
- `test_us026_ordem_atrasada_hoje_d3_d7_resto`
- `test_us027_aguardando_com_cobranca_vencida_entra_na_fila`
- `test_us036_exatamente_cinco_por_criticidade`, `test_us036_sexto_assume_vaga`, `test_us036_vazio_orienta_triagem`
- `test_us040_parametro_muda_lista`, `test_us047_travada_sem_movimentacao_e_sem_primeiro_passo`
- `test_painel_respeita_bloco_e_restrita`

**Manual:** Painel em até 2 telas de rolagem a 360 px, FAB visível sem rolar; resposta < 1,5 s com 500 demandas (seed de carga: `tests/carga.php`, criado neste sprint).

## Sprint 4 — Delegação

| | |
|---|---|
| Histórias | US-029..034 (US-033 sem digest, que entra no S7) |
| Peças novas | `Services\Delegacoes` (criar, cobrar, responder/devolver), `cobranca` com canal; a fila de cobrança do dia passa a incluir delegações |
| Telas | Deleguei (cobrar hoje / em dia / devolvidas na semana; histórico), Recebi (responder com texto; o anexo entra no S5), bloco de delegações no Detalhe, badges na navegação |
| Saída verificável | Delegação nos dois sentidos, cobrança registrada, visibilidade correta por perfil |

**Testes automatizados (mínimo):** `test_us029_sem_prazo_retorno_rejeita`, `test_us030_vencida_no_topo`, `test_us031_recebi_so_do_usuario`, `test_us031_responder_devolve`, `test_us032_cobranca_registra_canal_obs_autor`, `test_us032_nova_data_tira_da_fila_ate_la`, `test_us033_servidor_outro_bloco_nao_ve`, `test_us034_sem_responsavel_rejeita`, `test_us006_desativar_lista_delegacoes_abertas` (fecha a pendência do S1).

**Manual:** Deleguei e Recebi a 360 px; badge com a contagem certa.

## Sprint 5 — Contexto e arquivo

| | |
|---|---|
| Histórias | US-037, 038, 039, 041, 042, 043 (Should), 044, 048, 054, 055, 056 (Should), 057 (anexo) |
| Peças novas | `Services\Armazenamento` (interface + implementação em disco, por exigência do RNF-08); download por script com checagem de bloco; `visao_salva`; CSV com BOM UTF-8 e `;` |
| Telas | Demandas completa (abas com contagem, filtros, visões salvas, CSV), Blocos (cartões + semana), anexos no Detalhe e no Recebi |
| Pendências | **D5** (disco × Drive): decidir antes de começar |
| Saída verificável | Visões por bloco, prazo e status, busca, filtros salvos e anexos funcionando |

**Testes automatizados (mínimo):** `test_us038_contadores_batem_com_filtro`, `test_us038_bloco_vazio_zero`, `test_us041_busca_titulo_protocolo_solicitante`, `test_us042_visao_salva_reaplica`, `test_us044_csv_igual_a_lista_e_utf8`, `test_us054_rejeita_tipo_e_tamanho`, `test_us054_grava_fora_do_webroot`, `test_us055_sem_sessao_nega`, `test_us055_outro_bloco_nega_e_registra`, `test_us057_concluir_com_anexo`.

**Manual:** busca < 2 s com 500 demandas; CSV aberto no Excel com acentos e datas corretos; upload real de pdf/docx/jpg.

## Sprint 6 — Antitravamento e reunião

| | |
|---|---|
| Histórias | US-046 (+ migração seed dos 6 roteiros, **rascunho do Claude revisado pelo PO**), 048 (se não saiu no S5), 049, 050, 051, 052 (.docx só se sobrar tempo: Could), 053 (só o campo; o evento entra no S7) |
| Telas | Modo reunião (tela cheia), cadastro de reunião, conversão de decisões, ata; cartão "Reunião de hoje" no Painel; roteiros em Parâmetros |
| Saída verificável | Quebra assistida ativa; reunião gerando tarefas; ata vinculada |

**Testes automatizados (mínimo):** `test_us046_roteiro_gera_subtarefas_editaveis_sem_alterar_modelo`, `test_us050_decisoes_em_ordem`, `test_us051_converter_sem_responsavel_ou_prazo_rejeita`, `test_us051_origem_reuniao`, `test_rf30_encerrar_exige_demanda_ou_descarte_justificado`, `test_us052_ata_mostra_status_atual`.

**Manual:** registrar 3 decisões no celular durante uma reunião simulada; encerrar e converter.

## Sprint 7 — Integração e comunicação

| | |
|---|---|
| Histórias | US-028 (digest), 060 (retenção/expurgo), 062, 063, 064..068 (Calendar), tela Log de auditoria, Administração (Operação/Integrações) |
| Pendências | **D2** e **spike US-064** antes da US-065..067; **D4** (intervalo de cron); **D8** (envio de e-mail); **D9** (dados do cartão Operação) |
| Peças novas | `cron/digest.php` (idempotente por dia via `alerta`), `Services\AppsScript` (cliente HTTPS com token; falha grava para reprocessar), `cron/reprocessar.php` |
| Saída verificável | Eventos escritos no Google Calendar; digest diário enviado; auditoria completa |

**Testes automatizados (mínimo):** `test_us028_digest_nao_duplica_no_dia`, `test_us028_servidor_so_seus_blocos`, `test_us063_servidor_parametros_403`, `test_us065_falha_registra_para_reprocessar` (cliente HTTP falso), `test_us066_destino_ambos_dois_eventos`, `test_us060_expurgo_respeita_12_meses`.

**Manual:** spike documentado (US-064); `curl` no web app; e-mail real recebido (depende da D8); runbook (US-068) revisado pelo PO.

## Sprint 8 — Ponte documental e acabamento

| | |
|---|---|
| Histórias | US-069..072 (API), US-073, 074, 075, revisão de segurança RNF-01, US-001 (rsync, se houver homologação remota) |
| Peças novas | `api/v1/documentos/importar` (X-Api-Key + HMAC, allowlist, rate limit, limite de corpo, `importacao_log`); `public/manifest.webmanifest`; `public/sw.js` (cache só do Painel); checklist RNF-01 |
| Saída verificável | Endpoint ativo e protegido; PWA instalável; revisão de segurança concluída |

**Testes automatizados (mínimo):** `test_us069_201_cria_documento_e_indice`, `test_us069_401_chave`, `test_us069_401_hmac`, `test_us069_422_campo`, `test_us070_ip_fora_rejeita`, `test_us070_rate_limit`, `test_us070_corpo_grande`, `test_us071_hash_repetido_409`, `test_us072_sugestao_sem_bloco_vai_para_a_classificar`.

**Manual:** instalar o PWA no Android e no iOS; abrir o Painel offline; escrita offline bloqueada; Lighthouse PWA; checklist RNF-01 item a item.

---

## Critérios globais da Fase 1 (PRD §17) → onde são provados

| # | Critério | Sprint | Prova |
|---|---|---|---|
| 1 | Captura < 60 s no celular | 2 | manual |
| 2 | Painel responde "o que fazer hoje" | 3 | manual + `test_us036_*` |
| 3 | Delegação sem prazo impossível e visível ao responsável | 4 | `test_us029_*`, `test_us033_*` |
| 4 | D-7 sobe ao topo | 3 | `test_us026_*` |
| 5 | Toda alteração na linha do tempo | 2 | `test_us015_*` |
| 6 | Bloco A não acessa B por URL | 1 | `test_us009_*` |
| 7 | Reunião gera tarefas e evento | 6 + 7 | `test_us051_*`, `test_us066_*` |
| 8 | Login limitado e registrado | 1 | `test_us005_*` |
| 9 | Backup diário e restauração testada | 8 | manual (depende da hospedagem) |
| 10 | Endpoint rejeita sem HMAC e 409 em duplicado | 8 | `test_us069_*`, `test_us071_*` |
