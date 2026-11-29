# Sprint 4 — registro

Suíte em 29/11/2026, branch `sprint-4`: `139 teste(s), 0 falha(s)`.

Cobertos: US-029, US-030, US-031, US-032, US-033, US-034 e o fechamento de US-006. A fila do Painel inclui delegação vencida (`test_us027_delegacao_vencida_entra_na_fila_do_painel`).

## Navegador (360×800, claro)

Diretor local com uma delegação vencida.

| Tela | O que apareceu |
|---|---|
| Hoje | Contador 1 em Cobranças hoje. Item `Delegação`, `Vencida 1 dia`, botão Cobrar para `/deleguei`. |
| Deleguei | Grupos Cobrar hoje, Em dia e Devolvidas na semana. Badge `1` com `aria-label` `1 cobranças pendentes`. `scrollWidth` 360, sem overflow. |
| Cobrar | Canal WhatsApp, próxima cobrança 06/12/2026 e observação. A delegação saiu de Cobrar hoje, foi para Em dia e o badge sumiu. |
| Recebi | `Nenhuma delegação recebida.` para quem delegou. Sem overflow a 360. |
| Detalhe | Seção Delegações com `Cobrada` e o formulário Delegar. |

Alvos abaixo de 44 px nessa medição: o link "Pular para o conteúdo" (some até o foco) e `.titulo-demanda` a 23 px, o mesmo componente do Painel. O restante dos controles da tela nova passou de 44 px.
