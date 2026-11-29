# AGENTS.md

Instruções para qualquer agente de código (Claude, Cursor, Codex e outros) neste repositório.

1. Leia `CLAUDE.md`: stack, regras de negócio, segurança, decisões do PO e comandos. Vale para todos os agentes, não só para o Claude.
2. Antes de criar ou mudar qualquer tela, leia `DESIGN.md` (mapa do sistema visual "A Mesa de Despacho") e, para o detalhe de componentes e Do's/Don'ts, `.impeccable/design-full.md`. Leia também `PRODUCT.md` (usuários, princípios e restrições). Reuse os componentes que já existem em `public/assets/css/app.css`. Padrão novo e durável entra no texto completo; depois rode `impeccable design-compact --write` para o mapa não ficar atrás.
3. Processo, testes e checklist de pronto: `.claude/skills/scda-dev/SKILL.md`.
4. Plano da sprint ativa: `docs/superpowers/plans/` (o "Próximo passo" do `CLAUDE.md` diz qual). Em 29/11/2026 as Sprints 0 a 8 estão concluídas e integradas em `main` (176 testes, 0 falhas). Não há sprint seguinte na Fase 1. Mudança nova só com decisão do PO. O Painel de Controle continua sem sprint.
5. Tela nova ou revisão visual usa a skill **Impeccable** (v4.12.0), no Cursor e no Claude. O mundo visual já é "A Mesa de Despacho" (`DESIGN.md`): a skill trabalha em modo Operate e não cria outro visual. Não desenha tela sem plano.
   - Cursor, no Windows: `.cursor/skills/impeccable/scripts/impeccable.cmd`
   - Claude: `.claude/skills/impeccable/scripts/impeccable`
   - Antes de construir a tela da sprint: `shape`. Antes de dar a tela por pronta: `critique`, `polish` ou `audit`.
   - Conferido em 29/11/2026: `context` carrega `PRODUCT.md` e `DESIGN.md`; `doctor` roda.
