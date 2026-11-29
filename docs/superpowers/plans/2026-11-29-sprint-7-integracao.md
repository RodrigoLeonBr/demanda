# Sprint 7 — Integração e comunicação: plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. Leia antes a skill `scda-dev`.

**Goal:** O digest do dia sai uma vez por usuário, o calendário é gravado atrás de um cliente que registra a falha para reprocessar, o log de auditoria fica legível e o expurgo não apaga menos de 12 meses.

**Architecture:** `Services\Digest` monta o texto e grava `alerta` tipo `digest` com `chave_dedup = usuario:{id}` e `data_ref` de hoje. O segundo disparo no mesmo dia não envia de novo. `Services\Email::enviar` já grava em `storage/logs/mail/` no ambiente local (D8). `Services\Calendario` fala com um cliente HTTP injetável; o teste usa um falso. Sem URL no `.env`, o cliente real não é chamado.

**Tech Stack:** PHP 8.3 no container `scda-web`. Sem Composer. Sem migração: `alerta` e `movimentacao` já existem.

**Histórias:** US-028, US-060, US-063, US-065, US-066. A tela de log cobre o RF-45 no recorte que cabe sem CSV se o tempo apertar; o CSV entra se a lista já existir. US-064 (spike do Apps Script) fica documentada como pendência: sem URL real não há evento no Google. D2, D4 e D8 em produção continuam abertas; no local o cron é um script CLI e o e-mail cai em arquivo.

**Fora deste plano:** OAuth do Google, parser de e-mail, push, Painel de Controle.

## Global Constraints

- PHP só no container. Não usar o PHP do Windows.
- Prepared statements quando o valor vem de fora. Sem `PDO::exec`.
- Servidor só vê o digest e o log dos blocos dele. `restrita_diretor` não entra no digest de quem não é Diretor.
- Consulta não dispara digest nem altera parâmetro.
- Sem migração nova. Não editar 001–012.
- Não commitar `.env`, `.cursor/`, `.superpowers/`, `.impeccable/`, `storage/`, `nul`, nem os docs de design sujos.
- Branch `sprint-7`, a partir de `main` com a Sprint 6 integrada (`a931578`). Sem worktree.

---

### Task 0: Plano

- [x] Branch `sprint-7` existe.

- [ ] Commit `docs: plano da sprint 7 de integracao`

Partida: `158 teste(s), 0 falha(s)`.

---

### Task 1: Digest não duplica (US-028)

`Digest::disparar(string $hoje): int` devolve quantos e-mails novos enviou.

Para cada usuário ativo diretor ou servidor:

- Monta o texto com as demandas visíveis (`Demandas::filtroVisivel`) que estão atrasadas ou com prazo até hoje, mais as delegações vencidas em que ele é `de_usuario_id`.
- Se já existe `alerta` tipo `digest`, `chave_dedup = usuario:{id}`, `data_ref = $hoje`, não envia de novo.
- Senão `Email::enviar` e INSERT do alerta com status `enviado` e canal `email`.

`cron/digest.php` chama `disparar` com a data de hoje em America/Sao_Paulo e imprime a contagem. Não entra no runner de testes.

- [ ] `test_us028_digest_nao_duplica_no_dia`: duas chamadas no mesmo dia; a segunda devolve 0 e-mails novos para aquele usuário; existe um único alerta digest.
- [ ] `test_us028_servidor_so_seus_blocos`: o texto do servidor do bloco A não contém o título de uma demanda do bloco B.
- [ ] Suíte `160 teste(s), 0 falha(s)`.
- [ ] Commit `feat: digest do dia nao repete o envio`

O teste pode ler o arquivo `.eml` e apagá-lo no fim. Não deixe lixo em `storage/logs/mail`.

---

### Task 2: Parâmetros só para o Diretor (US-063)

`GET /admin/parametros` lista `configuracao` (chave e valor) e, no POST, o Diretor atualiza `dias_prazo_atencao`, `dias_prazo_critico` e `dias_estagnacao` se forem inteiros de 1 a 30. Servidor recebe 403.

- [ ] `test_us063_servidor_parametros_403`.
- [ ] Suíte `161 teste(s), 0 falha(s)`.
- [ ] Commit `feat: parametros de prazo so o diretor altera`

---

### Task 3: Calendário com falha reprocessável (US-065, US-066)

`Services\AppsScript` é a interface `criarEvento(string $titulo, string $inicioIso, string $calendario): string`.

`Services\AppsScriptHttp` faz POST JSON em `env('APPS_SCRIPT_URL')` com o token de `env('APPS_SCRIPT_TOKEN')`. Sem URL ou sem token, lança `RuntimeException` com `Apps Script não configurado.` Falha de rede ou HTTP ≥ 400 lança; não grava o segredo no log.

`Reunioes::sincronizarCalendario(int $id, AppsScript $cliente): void` lê `calendario_destino`. `nenhum` não chama o cliente. `compartilhado` ou `pessoal` chama uma vez e grava `evento_google_id`. `ambos` chama duas vezes (`compartilhado` e `pessoal`) e grava `evento_google_id` e `evento_google_id_2`. Se o cliente lança, grava `movimentacao` entidade `reuniao`, campo `calendario_falha`, e relança. Não altera o `criar` da reunião: sem URL o agendamento continua igual.

`Reunioes::reprocessar(AppsScript $cliente): int` sincroniza reuniões com destino diferente de `nenhum` e `evento_google_id` nulo. Cada falha fica registrada e a próxima reunião segue. `cron/reprocessar.php` usa `AppsScriptHttp::doAmbiente()` e, se não houver URL, imprime `Apps Script não configurado.` e sai 0.

`.env.example` ganha `APPS_SCRIPT_URL=` e `APPS_SCRIPT_TOKEN=` vazios. Não editar `.env`.

- [ ] `test_us065_falha_registra_para_reprocessar` com um cliente falso que lança.
- [ ] `test_us066_destino_ambos_dois_eventos` com um falso que devolve ids distintos e conta duas chamadas.
- [ ] Suíte `163 teste(s), 0 falha(s)`.
- [ ] Commit `feat: calendario registra falha e grava os dois destinos`

---

### Task 4: Expurgo de 12 meses (US-060)

`Retencao::expurgar(string $hoje): int` apaga `alerta` e `tentativa_login` com `criado_em` anterior a 12 meses. Não apaga `movimentacao` nem `demanda`. Devolve a quantidade de linhas removidas.

- [ ] `test_us060_expurgo_respeita_12_meses`: um alerta de 13 meses sai; um de 11 meses fica.
- [ ] Suíte `164 teste(s), 0 falha(s)`.
- [ ] Commit `feat: expurgo remove alerta e tentativa com mais de 12 meses`

---

### Task 5: Log, operação e integrações

`GET /admin/log` só Diretor. Duas abas na mesma página, sem `style=` e sem `onclick=`:

- Alterações: últimas 100 `movimentacao`, data dd/mm/aaaa HH:MM, entidade, campo e valores via `Demandas::valorLegivel` quando couber. Filtro `?usuario=` opcional.
- Acessos: últimas 100 `tentativa_login`. Linha com `sucesso = 0` usa a classe já existente de alerta (falha em destaque).

Servidor recebe 403. CSV `GET /admin/log.csv` com as mesmas alterações visíveis, BOM e separador `;`, só Diretor.

O hub `admin.php` passa a ter os cartões que a sprint 1 deixou de fora:

- Operação: lê `configuracao` `backup_em`, `backup_resultado` e `restauracao_em`. Chave ausente ou vazia aparece como `Sem registro`. Não inventa data de backup.
- Integrações: diz se `APPS_SCRIPT_URL` está preenchida (`Configurado` ou `Não configurado`). Nunca mostra o token. Mostra quantas `movimentacao` têm campo `calendario_falha`.

`test_admin_so_tem_cadastros` hoje exige a ausência de `Operação`. Atualize essa asserção: o hub continua com Usuários, Blocos e Pessoas, e agora contém `Operação` e `Integrações`.

- [ ] Teste HTTP `test_us060_log_diretor_ve_e_servidor_nao`.
- [ ] Suíte com 0 falhas.
- [ ] Commit `feat: log de auditoria na administracao`

---

### Task 6: Registro

- [ ] Suíte final em `docs/testes/sprint-7.md`, com a frase de que o spike US-064 não rodou porque não há URL do Apps Script.
- [ ] Ponteiros no roadmap, `CLAUDE.md` e `scda-dev`: próximo passo é a Sprint 8.
- [ ] Commit `docs: registro da sprint 7 e ponteiro para a sprint 8`
- [ ] `docs/operacao/us-064-spike.md`: o spike não rodou; falta a URL do Apps Script. O que o PO precisa colar (URL e token no `.env`) e o comando `docker exec scda-web php cron/reprocessar.php`.
- [ ] `docs/operacao/us-068-runbook.md`: rascunho, sem revisão final do PO. Digest (`cron/digest.php`), reprocesso, expurgo e onde o e-mail local cai (`storage/logs/mail`). D2, D4, D8 e D9 seguem abertas em produção.
- [ ] Sem merge. O controlador integra em `main`.

## Cobertura

| Item | Task |
|---|---|
| US-028 digest | 1 |
| US-063 parâmetros | 2 |
| US-065 e US-066 calendário | 3 |
| US-060 expurgo | 4 |
| Log, Operação e Integrações | 5 |
| US-064 spike e US-068 runbook | 6, rascunho sem revisão do PO |
