---
name: scda-dev
description: Use ao planejar, implementar, testar ou revisar qualquer parte do SCDA (sistema de demandas da Diretoria de Planejamento, PHP 8.3 sem framework). Define ordem de leitura, comandos, convenções de camadas, como escrever e rodar testes sem Composer, e o checklist de Concluído (DoD).
---

# SCDA — desenvolvimento

## Leia antes, nesta ordem

1. `CLAUDE.md`: restrições de stack, regras de negócio e decisões do PO.
2. `docs/superpowers/plans/2026-11-28-roadmap-fase1.md`: o que cada sprint entrega e quais testes prova.
3. O plano detalhado do sprint atual em `docs/superpowers/plans/` (`*-sprint-N-*.md`).
4. Se o sprint tem tela: `DESIGN.md` (mapa) e `.impeccable/design-full.md` (texto completo: componentes e Do's/Don'ts), `PRODUCT.md`, `docs/analise_telas.md` e o mockup correspondente em `tela/`. Para ver o mockup, rode `preview_start` com o nome `mockups` (porta 8084) e leia o texto das telas pelos `iframe`. Para desenhar ou revisar a tela, use a skill Impeccable (seção "No Cursor").

Sprint sem plano detalhado: escreva-o primeiro com `superpowers:writing-plans`, usando o roadmap como spec, e só depois implemente.

Sprints 0–3 integradas na linha de trabalho atual (0–2.5 em `main`; Sprint 3 na branch `sprint-3`). Registros em `docs/testes/sprint-1.md`, `sprint-2.md`, `sprint-2-5.md` e `sprint-3.md` (127 testes, 0 falhas). A Sprint 2.5 deixou os componentes de layout (`.tabela-cartoes`, `.segmentado`, `.botao-perigo`, `.chips`, `.topo`) e `Demandas::cabecalho/valorLegivel`: reuse-os. O plano da Sprint 4 (Delegação) ainda não existe; o recorte está no roadmap. Sprints continuam sequenciais: um subagente por tarefa, sem paralelizar.

Telas da sprint ativa passam pela skill Impeccable v4.12.0 (Cursor: `.cursor/skills/impeccable`; Claude: `.claude/skills/impeccable`), em modo Operate. O mundo visual está no mapa `DESIGN.md` e, por extenso, em `.impeccable/design-full.md`: a skill critica e encaixa; não substitui o sistema nem autoriza tela fora do plano. `shape` antes de construir; `critique`, `polish` ou `audit` antes de dar por pronta. No Windows: `.cursor/skills/impeccable/scripts/impeccable.cmd`. Conferido em 29/11/2026.

## No Cursor

O `CLAUDE.md` e esta skill já entram na conversa. O plano foi escrito para o Claude Code: as skills `writing-plans`, `executing-plans`, `subagent-driven-development`, `verification-before-completion` e `finishing-a-development-branch` só carregam com o plugin Superpowers ativo (`/add-plugin superpowers`). Use o plugin do Cursor (o cache local está na 6.1.1). Não reinstale essas skills por `npx skills`: a cópia do Claude está na 5.0.7 e ficaria duplicada.

O sprint em execução é sequencial. Um subagente por tarefa, revisão da spec e depois do código. Não paralelizar as tasks.

| No plano (Claude) | No Cursor |
|---|---|
| `preview_start` dos mockups, porta 8084 | `python -m http.server 8084 --bind 127.0.0.1 --directory tela` |
| Browser pane, `resize_window`, `screenshot` | browser do Cursor: 360×800 e 1440 px, claro e escuro, screenshot |
| `javascript_tool` | `Runtime.evaluate` no browser |
| `read_console_messages` | console do browser |
| Skill tool do Claude | ler o `SKILL.md` do plugin e seguir |
| Skill Impeccable (`shape`, `critique`, `polish`, `audit`) | `.cursor/skills/impeccable`; no Windows, `scripts/impeccable.cmd` |

Não acrescentar skill genérica de PHP, Laravel ou segurança. A regra de ameaça está no `CLAUDE.md` e no DoD abaixo. No fechamento do sprint, a revisão de diff de segurança é a skill `review-security`. Ponytail encolhe o diff; não dispensa `tests/run.php` no container nem a tela a 360 px. Caveman fica desligado: a resposta do projeto é em português.

## Comandos (sempre dentro do container; o PHP do Windows é 8.2 e não serve)

```powershell
docker compose up -d --build                           # sobe scda-web em http://localhost:8083
docker exec scda-web php tests/run.php                 # recria scda_test, migra e roda todos os testes
docker exec scda-web php tests/run.php us011           # só testes cujo nome contém "us011"
docker exec scda-web php database/migrar.php           # aplica migrações pendentes no banco scda (dev)
docker exec scda-web php tests/carga.php criar         # 500 demandas de carga no banco scda (dev)
docker exec scda-web php tests/carga.php medir         # tempo de Painel::montar com a carga
docker exec scda-web php tests/carga.php limpar        # remove as demandas [CARGA]; rode sempre ao terminar
docker exec scda-web curl -s -o /dev/null -w "%{http_code}\n" http://localhost/   # smoke
```

`tests/run.php` **apaga e recria** o banco de teste. Ele recusa nomes que não terminem em `_test`. Nunca aponte `DB_NAME_TEST` para `scda`.

## Arquitetura (não invente camadas)

```
public/index.php        front controller único; .htaccess manda tudo para ele
app/bootstrap.php       env(), db(), conectar(), e(), autoload por namespace → app/<Namespace>/<Classe>.php
app/rotas.php           'MÉTODO /caminho/{id}' => [Classe::class, 'acao']
app/Http/               Requisicao, Resposta, Roteador, View
app/Controllers/        validação de entrada + autorização; devolve Resposta
app/Services/           TODA regra de negócio (prazo, status, transições, permissão por bloco)
app/Models/             SQL com prepared statements; sem regra
app/views/              templates PHP; só exibem, sempre com e() em dado dinâmico
database/migrations/    SQL puro numerado; nunca editar migração aplicada → nova NNN_*.sql
storage/                logs, anexos, e-mails de dev (fora do webroot)
tests/                  *Test.php com funções test_*; assert.php; run.php
```

- Caso exato em arquivos, classes e tabelas (produção é Linux).
- Regra de prazo e status **só no Service**: a View recebe valores prontos (ex.: `nivel_semaforo`).
- Toda alteração de demanda grava em `movimentacao` e atualiza `demanda.ultima_movimentacao_em`, na mesma transação.
- Permissão por **bloco**: a consulta já filtra por `usuario_bloco`. Nunca filtre só na tela. `restrita_diretor = 1` some para quem não é Diretor, inclusive em contagens e buscas.
- A CSP proíbe CSS e JS inline. Cor de bloco vai por classe `.bloco-N` (paleta 1–12 em `tokens.css`), nunca por `style=`.
- Sem Composer e sem dependências. JS puro, só onde a tela exige (rascunho local, atalhos de prazo, modo reunião).

## Como testar

Três níveis. Use o mais barato que prove o critério de aceite:

| Nível | Quando | Como |
|---|---|---|
| Unidade | Regra pura (semáforo, transição de status, validação) | Chama a função ou método do Service direto |
| Integração | Regra que toca o banco (permissão por bloco, movimentação) | Usa `db()`; cada teste roda numa transação desfeita no fim (rollback automático) |
| HTTP | Rota, autorização, CSRF, status code, HTML com o texto certo | `(new Http\Roteador(require RAIZ.'/app/rotas.php'))->despachar(new Http\Requisicao('GET', '/x'))` |

Padrão de teste (um critério Dado/Quando/Então por função, com o ID da história no nome):

```php
<?php
declare(strict_types=1);

function test_us016_entrada_so_vai_para_triagem_ou_arquivada(): void
{
    // Dado uma demanda em Entrada
    $destinos = Services\StatusDemanda::destinos('entrada');
    // Então os destinos possíveis são Triagem ou Arquivada
    igual(['triagem', 'arquivada'], $destinos);
}
```

Asserções disponíveis em `tests/assert.php`: `confere(bool, msg)`, `igual(esperado, obtido, contexto)` e `contem(agulha, palheiro)`.

TDD: escreva o teste e rode-o vendo **falhar pelo motivo certo**. Só depois implemente o mínimo e rode de novo até passar. Teste não pode depender da ordem nem de dados do banco `scda`: crie os dados dentro do teste. O rollback limpa.

Não dá para automatizar sem browser: tempo de captura < 60 s, layout a 360 px, tema escuro, contraste. Isso entra no **registro manual** `docs/testes/sprint-N.md`:

```markdown
| História | Critério | Como verifiquei | Resultado | Data |
|---|---|---|---|---|
| US-011 | captura < 60 s a 360 px | cronômetro, Browser pane 360×800, 3 tentativas: 41 s, 38 s, 44 s | ok | 05/12/2026 |
```

## Concluído (DoD), conferir antes de dizer "pronto"

- [ ] `docker exec scda-web php tests/run.php` termina com `0 falha(s)` (cole a saída)
- [ ] Cada critério Dado/Quando/Então da história tem teste automatizado ou linha no registro manual
- [ ] `storage/logs/php.log` sem erro novo (`docker exec scda-web tail -n 50 storage/logs/php.log`)
- [ ] Regra no Service, SQL com prepared statement, validação no servidor
- [ ] Textos em pt-BR, datas dd/mm/aaaa
- [ ] Tela vista a 360 px e em desktop, claro e escuro (`resize_window` + screenshot no Browser pane), seguindo os Do's/Don'ts do `DESIGN.md`. Medição por tela, a 360×800 e 1440×900 (esperado: `overflow` false e `pequenos` vazio):

  ```js
  ({ overflow: document.documentElement.scrollWidth > innerWidth,
     pequenos: [...document.querySelectorAll('a, button, input, select, summary')]
       .filter(e => e.offsetParent && !e.closest('.pular, p, td, .linha-do-tempo, .segmentado'))
       .filter(e => { const r = e.getBoundingClientRect(); return r.height < 44 && r.width > 0; })
       .map(e => e.tagName + ':' + (e.textContent.trim() || e.name)) })
  ```
- [ ] Padrão visual novo e durável registrado no `DESIGN.md`
- [ ] POST com CSRF; rota protegida por papel **e** por bloco
- [ ] Commit pequeno por tarefa, mensagem em pt-BR no imperativo (`feat: …`, `fix: …`, `test: …`, `docs: …`)

## Proibido sem decisão do PO

Itens "fora do escopo" do CLAUDE.md (parser 1DOC, Gmail, push, app nativo, OAuth direto), dado de paciente ou de ouvidoria, gamificação. Se o design e o PRD divergirem num ponto ainda não decidido, **pergunte**: não escolha sozinho.
