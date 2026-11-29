# Sprint 7 — registro

Suíte em 29/11/2026, branch `sprint-7`: `165 teste(s), 0 falha(s)`.

Cobertos: US-028, US-060, US-063, US-065 e US-066. O log de auditoria lista alterações e acessos e exporta CSV. O hub mostra Operação e Integrações. O spike US-064 não rodou porque não há URL do Apps Script. O runbook US-068 é rascunho, sem revisão final do PO. D2, D4, D8 e D9 seguem abertas em produção: o e-mail local cai em `storage/logs/mail/` e o calendário só grava evento quando o cliente recebe uma URL.

## Navegador (360×800)

Diretor local. Parâmetros com atenção 7, crítico 3 e travar 3.

| Passo | O que apareceu |
|---|---|
| Administração | Cadastros, Operação com "Sem registro" e Integrações com "Não configurado" e zero falhas. `scrollWidth` 360. |
| Log | Alterações com data dd/mm/aaaa e rótulos (Agendada, Realizada). Acessos com Ok. Sem overflow. |
| Parâmetros | Salvar dias para travar em 4 gravou e a tela voltou com 4; o valor foi restaurado para 3. A lista de demais parâmetros quebra a linha e fica em `scrollWidth` 360. |
