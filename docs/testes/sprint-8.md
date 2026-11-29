# Sprint 8 — registro

Suíte em 29/11/2026, branch `sprint-8`: `176 teste(s), 0 falha(s)`.

Cobertos: US-069, US-070, US-071, US-072, US-073 e US-074. US-075 (shell) já estava nas sprints anteriores. O checklist RNF-01 está em `docs/operacao/rnf-01.md`. O rsync da US-001 não rodou porque não há homologação remota.

O PWA não foi instalado em Android nem iOS nesta sessão. No navegador local, em 360×800, o Painel carrega com `rel="manifest"`, `start_url` `/` e o service worker registrado no escopo `/`. `scrollWidth` 360. O worker guarda só a leitura do Painel e dos estáticos dessa página. Os ícones são quadrados de 192 e 512 na cor `#1D4E89`.
