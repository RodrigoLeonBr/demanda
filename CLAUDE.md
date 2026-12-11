# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Estado atual

Fase 1 aprovada em 27/11/2026. Sprints 0, 1, 2 e 2.5 concluídas e integradas em `main` (28–29/11/2026). A Sprint 1 entregou login, sessão, CSRF, redefinição de senha, permissão por bloco, cadastros e o hub de administração (`docs/testes/sprint-1.md`, 56 testes, 0 falhas). A Sprint 2 entregou captura, detalhe, lista, transições de status, subtarefas, rascunho local e movimentação (`docs/testes/sprint-2.md`, 85 testes, 0 falhas). A Sprint 2.5 corrigiu o layout das telas existentes a partir da crítica impeccable (`docs/testes/sprint-2-5.md`, 108 testes, 0 falhas) e deixou como base `.tabela-cartoes`, `.segmentado`, `.botao-perigo`, `.chips`, `.topo`, `confirmar.js`, `Prazo::rotulo/classe` e `Demandas::cabecalho/valorLegivel`. A Sprint 3 entregou semáforo de 4 níveis, contador de parada, ordenação por urgência, Painel do Dia (`/`), `tests/carga.php` e selos na lista e no detalhe (`docs/testes/sprint-3.md`, 127 testes, 0 falhas). As Sprints 4 a 8 também estão em `main`: delegação (139 testes), arquivo e lista (150), reunião (158), integração (165) e ponte documental com PWA (176). Os registros estão em `docs/testes/`. A Sprint 9 (fora da Fase 1, aprovada pelo PO em 11/12/2026, branch `sprint-9-ponte-mcp`) entregou a ponte MCP: o SCDA como servidor OAuth 2.1 próprio (PKCE S256, refresh rotativo) e `POST /mcp` com 16 ferramentas, tela `/conexoes` e `movimentacao.origem = 'mcp'` ("via Claude") (`docs/testes/sprint-9.md`, 263 testes, 0 falhas). Falta o fluxo real com o Claude Code local e a homologação no claude.ai.

**Próximo passo:** não há sprint seguinte na Fase 1. As oito sprints estão concluídas no ambiente local (`docs/testes/sprint-8.md`, 176 testes, 0 falhas). A Sprint 8 entregou a importação do planejaDOC (chave, HMAC, allowlist, taxa, 409 de hash) e o PWA do Painel. `Services\Semaforo::nivel()` substitui `Prazo::classe()`. D5 ficou em disco, atrás de `Armazenamento`. O spike do Apps Script (US-064) não rodou: falta a URL. Antes de produção continuam D1, D2, D3, D4, D6, D8 e D9, mais a allowlist da API e o rsync quando houver homologação remota.

Documentos de especificação:

| Arquivo | Conteúdo |
|---|---|
| `PRD_Sistema_Controle_Demandas_v1.0.docx` | Escopo, RF-01..RF-48, RNF-01..RNF-12, arquitetura, integrações, pendências D1–D7 |
| `Modelagem_Dados_SCDA_v1.0.xlsx` | Schema autoritativo: convenções, dicionário, enums/transições, seeds, **DDL completo** e ordem das migrações 001–010 |
| `Backlog_Historias_Usuario_SCDA_v1.0.docx` | 12 épicos, US-001..US-07x, 9 sprints, DoR/DoD |
| `tela/*.html` | Mockups navegáveis (desktop/celular, claro/escuro) — HTML empacotado, abrir no navegador, não editar |
| `tela/SCDA · Especificação de interface.pdf` | Especificação visual |

**Decisões do PO tomadas fora do PRD (28/11/2026)** — valem sobre o PRD/backlog:
- Fluxo de trabalho: superpowers (brainstorming → writing-plans por sprint → execução). Um plano por sprint do backlog.
- Repositório: https://github.com/RodrigoLeonBr/demanda.git. Homologação da Fase 1 = Docker local :8083 até haver subdomínio no HostGator.
- Senha: como no design de telas — "Esqueci minha senha" com link por e-mail (30 min, uso único) e Diretor também envia o link pela tela de usuários. Política: ≥ 12 caracteres, letras e números. Envio de e-mail atrás de uma função única; local grava em `storage/logs/mail/` (D8 aberta).
- Prazos e semáforo em **dias corridos**; sem tabela de feriados. "Dia útil" da métrica de triagem = aproximação por dias corridos. Semáforo em 4 níveis (neutro > D-7, atenção D-7..D-4, crítico D-3..hoje, atrasado).
- Captura sem bloco cai no bloco "A classificar" (só Diretor vê); triagem move. Servidor com um bloco só: vem preenchido.
- Roteiros de quebra (RF-40): Claude rascunha, PO revisa antes do Sprint 6.
- **Design de telas:** `DESIGN.md` é o mapa do sistema visual "A Mesa de Despacho" (tokens no frontmatter; regras e componentes no resumo). O texto completo está em `.impeccable/design-full.md`. `PRODUCT.md` traz usuários, princípios, restrições e o quadro do que cada sprint entrega. Os dois são a referência para **toda tela nova**, para Claude, Cursor ou outra LLM. Leia o mapa e, no detalhe, o texto completo, antes de criar ou mudar UI; reuse os componentes existentes. Se uma tela nova criar um padrão durável, atualize `.impeccable/design-full.md` e rode de novo `impeccable design-compact --write` (e atualize `.impeccable/design.json`) no mesmo sprint. O "Painel de Controle" é item de menu novo pedido pelo PO em 29/11/2026, com escopo e sprint a definir.
- **Impeccable nas telas:** a skill v4.12.0 está instalada para o Cursor (`.cursor/skills/impeccable`) e para o Claude (`.claude/skills/impeccable`). Conferida em 29/11/2026: `impeccable context` lê `PRODUCT.md` e `DESIGN.md`; `impeccable doctor` roda. No Windows o launcher é `.cursor/skills/impeccable/scripts/impeccable.cmd`. Use em modo Operate (`shape` antes de construir a tela da sprint, `critique` / `polish` / `audit` antes de dar por pronta). O mundo visual já existe: a skill refina e critica; não substitui o `DESIGN.md` nem autoriza tela fora do plano da sprint ativa. Como chamar: `AGENTS.md`.
- **Telas:** `docs/analise_telas.md` mapeia as 20 telas por sprint, regras extras do design e tokens visuais. A migração `011_ajustes_telas.sql` já foi aplicada no Sprint 0. Leia antes de planejar qualquer sprint com UI. Fontes Inter/Space Grotesk servidas de `public/` (sem CDN).
- Pendências ainda abertas e o sprint que travam: D1 blocos (seed 010 já tem os 12; confirmar antes de produção), D5 anexos ficou em disco na Sprint 5 (`Armazenamento`), D2 calendário e D4 cron continuam abertos em produção (no local há `AppsScript` e `cron/digest.php` / `cron/reprocessar.php`), D3 PHP web e D6 retenção em produção (o expurgo local é `Retencao::expurgar`), D8 envio de e-mail (redefinição de senha em produção e digest; no local, gravar em `storage/logs/mail/`), D9 dados reais do cartão Operação. D7 perfil Consulta (US-010) foi implementado na Sprint 1; um usuário real desse perfil continua opcional até a produção. A Fase 1 local não tem sprint pendente. Antes de produção continuam essas pendências, a allowlist da API e o rsync.

**Schema:** a fonte de verdade são as migrações em `database/migrations/` (001–015). As 001–010 saíram da planilha v1.0 com correções; cada arquivo alterado traz um comentário no topo. As correções foram: `alerta` deduplicado por `(tipo, chave_dedup, data_ref)`; em `demanda`, `aguardando_pessoa_id`/`aguardando_cobrar_em` e `calendario_destino`/`evento_google_id*`; `movimentacao.ip`; `documento.hash_sha256` sem UNIQUE (o 409 da importação é checado no Service); `subtarefa.atualizado_em`; `cobranca.canal` NOT NULL; `controle_migracao.versao` passou a VARCHAR(100). A 011 (`011_ajustes_telas.sql`) está aplicada no banco `scda`: sigla e paleta de bloco, "A classificar", `redefinicao_senha`, `dias_prazo_atencao` = 7. A 012 (`012_roteiros_e_descarte.sql`) acrescenta `ata_item.descarte_motivo` e os seis roteiros. A 013 traz prioridade e ordem do Painel, a 014 a demanda privada e a 015 (`015_oauth_mcp.sql`) as tabelas OAuth/MCP e `movimentacao.origem`. Próxima mudança de schema = nova migração `016_….sql`; nunca editar uma migração já aplicada.

```powershell
docker exec scda-web php database/migrar.php   # aplica pendentes; idempotente
```

```powershell
docker exec scda-web php tests/run.php          # testes: recria scda_test, migra e roda tudo (filtro opcional: ... run.php us011)
```

Antes de planejar ou implementar, use a skill `scda-dev` (`.claude/skills/scda-dev/SKILL.md`): ela traz a ordem de leitura, os comandos, o padrão de teste e o DoD. Roadmap: `docs/superpowers/plans/2026-11-28-roadmap-fase1.md`.

O executor divide cada arquivo por `;` no fim da linha. DDL no MySQL não é transacional: se uma migração falhar no meio, corrija o banco à mão antes de rodar de novo.

Para ler .docx/.xlsx: `python` com `zipfile` (docx) e `openpyxl` (xlsx) funcionam nesta máquina; `pypdf`/poppler não estão instalados.

## O que é

SCDA — sistema web para a Diretoria de Planejamento da SMS Americana/SP controlar demandas com prazo legal, delegações, reuniões e atas. 3–5 usuários, ~50 demandas ativas. Toda UI em pt-BR, datas dd/mm/aaaa, fuso America/Sao_Paulo.

**Um único código, duas formas de uso:** no desktop pelo navegador e no celular (Android/iOS) como PWA instalado na tela inicial. Não existe app nativo nem front separado. O layout é responsivo e pensado primeiro para o celular (mobile-first, a partir de 360 px), mas precisa funcionar bem também em tela grande. Os mockups em `tela/` mostram as duas versões (`…Atividades.html` = desktop, `…_celular.html` = celular, cada uma com variante `_dark`). Para o PWA bastam manifest e service worker mínimo, com cache do Painel do Dia. Escrita offline não é exigida.

Princípio que decide conflitos de UI: **captura < 60 s no celular (360 px)** vale mais que visualização bonita. Sem gamificação (pontos, badges, ranking).

## Restrições de stack (produção = HostGator compartilhado)

- PHP 8.3, PDO/MySQL 8, HTML/CSS/JS sem framework pesado. **Sem Composer, sem dependências externas na v1** (se inevitável: `vendor/` versionado).
- Sem Docker/daemons/VPS em produção; assíncrono só request/response ou cron. Deploy por git ou rsync; `.env` fora do VCS e do rsync.
- Portável para AWS: config por env, SQL padrão, armazenamento de anexos atrás de interface.
## Ambiente local (desenvolver aqui, depois deploy no HostGator)

```powershell
docker compose up -d --build      # scda-web: php:8.3-apache em http://localhost:8083
docker exec -it scda-web bash     # shell no container (PHP 8.3, igual produção)
```

- Rodar PHP **dentro do container** (`docker exec scda-web php ...`). O PHP do Windows é 8.2 e não deve ser usado.
- O projeto inteiro é montado em `/var/www/html`, e o DocumentRoot é `public/` (AllowOverride All, para `.htaccess` funcionar como no HostGator).
- Banco: decisão de usar o **MariaDB 11.8 já existente** (container `app-db`, banco `scda`), acessado do container por `host.docker.internal:3306`. Produção é MySQL 8. O DDL da planilha roda sem erro no MariaDB (testado), mas use só SQL padrão e não use recursos exclusivos de MariaDB.
- Credenciais ficam em `.env` na raiz (lido pela app tanto aqui quanto no servidor; modelo em `.env.example`). `.env` não entra no git nem no rsync.
- Windows ignora maiúsculas/minúsculas e o Linux do HostGator não: mantenha nomes de arquivo, classes e tabelas com o caso exato.

## Arquitetura

O front controller, o roteador, as views do shell, as migrações 001–012, a autenticação, os cadastros, o núcleo da demanda, o Painel, a delegação, os anexos, as reuniões e o digest já existem em `main` depois da integração de cada sprint: `Services\Prazo`, `Services\Semaforo`, `Services\Painel`, `Services\StatusDemanda`, `Services\Demandas` e `Services\Subtarefas`. `Demandas::filtroVisivel()` é o filtro de bloco e `restrita_diretor` para qualquer consulta nova de demandas. O SQL da demanda fica nesses services; não há classe `Models\Demanda`. `Auditoria::registrar` é quem grava `movimentacao`. O desenho alvo continua este:

```
public/    único webroot; public/index.php = front controller
app/       controllers, models, services, views
storage/   anexos, logs, cache (fora do webroot)
cron/      scripts agendados (digest 7h)
database/  migrações SQL puro, controladas por tabela controle_migracao
```

- Rotas declaradas em arquivo de config; middleware de autenticação por papel **e por bloco**. Nenhuma rota fora do front controller.
- Camadas: Controller (validação + autorização) → Service (regra de negócio e SQL) → View (templates PHP). Não criar Model só para espelhar a tabela. **Regra de prazo/status só no Service**, nunca na View.
- Permissão: unidade é o **bloco**, não a demanda. Toda demanda pertence a exatamente um bloco; Servidor só vê blocos alocados (`usuario_bloco`), nem por URL direta. Exceção: `restrita_diretor = 1` esconde de todos menos Diretor (inclusive buscas e contadores).
- Semáforo em 4 níveis (neutro > D-7, atenção D-7..D-4, crítico D-3..hoje, atrasado), dias sem movimentação e "travada" são **calculados na consulta**, sem cron. `Semaforo::nivel()` substitui `Prazo::classe()`.
- Toda alteração gera linha em `movimentacao` (append-only) e atualiza `demanda.ultima_movimentacao_em`.

## Regras de negócio que a validação deve impor

- `canal_origem` obrigatório; `prazo_status` sempre um de `definido|sem_prazo|a_definir` (nunca prazo vazio).
- Transições de status: ver aba "Enums e Domínios". `aguardando_terceiros` e `arquivada` exigem `motivo_status`; `concluida` exige evidência (texto+anexo ou protocolo de saída+data); `em_execucao` exige `proxima_acao` + data.
- Esforço > 60 min exige próxima ação ≤ 30 min / subtarefas de 15–30 min.
- Delegação sem `prazo_retorno` não salva.
- Protocolo duplicado = aviso, nunca bloqueio.
- Anexos: ≤ 10 MB, pdf/docx/xlsx/odt/jpg/png, gravados fora do webroot, servidos por script com checagem de permissão.

## Segurança (RNF-01, obrigatório antes de produção)

Argon2id via `password_hash`; prepared statements sempre; cookie de sessão HttpOnly/Secure/SameSite=Lax com regeneração no login/logout; limite de tentativas por e-mail e IP (`tentativa_login`); CSRF em todo POST; usuário de banco sem root; sem execução de PHP em diretórios de upload. Endpoint `POST /api/v1/documentos/importar` (para o planejaDOC): `X-Api-Key` + HMAC-SHA256 em `X-Assinatura`, allowlist de IP, rate limit, log em `importacao_log`; 201/401/409 (hash duplicado)/422.

Nunca armazenar dado de paciente nem demanda de ouvidoria (LGPD, restrição permanente).

## Fora do escopo da Fase 1 (não implementar sem decisão do PO)

Ingestão automática de e-mail/parser 1DOC, leitura de Gmail, push notifications, app nativo, busca por conteúdo documental, API direta do 1DOC. Google Calendar/Drive **só via Apps Script** (não OAuth direto) — exige spike manual antes (PRD §10.6). OAuth só existe como servidor próprio do SCDA para a ponte MCP (Sprint 9); o SCDA não é cliente OAuth de nenhum serviço externo.

## Ordem de construção e DoD

A Fase 1 local seguiu essa ordem e está concluída: schema, acesso, demandas, prazo e Painel, delegação, arquivo, reunião, integração e o endpoint. Mudança nova só com decisão do PO. O Painel de Controle continua sem sprint.

Concluído = critérios Dado/Quando/Então verificados manualmente com registro; sem erro no log PHP; regra no Service; prepared statements; validação no servidor; strings em pt-BR; tela testada a 360 px.
