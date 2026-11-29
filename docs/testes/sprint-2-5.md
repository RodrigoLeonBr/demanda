# Sprint 2.5 — registro de testes

Saída de `docker exec scda-web php tests/run.php`: 108 teste(s), 0 falha(s) em 29/11/2026

Execução: um subagente por tarefa, com revisão de spec e revisão de qualidade em cada uma (8 tarefas, branch `sprint-2-5`). Medições no Browser pane do Claude, com usuário Diretor de desenvolvimento.

| Achado da crítica | Critério | Como verifiquei | Resultado | Data |
|---|---|---|---|---|
| P0 barra cobre Registrar | Registrar tocável a 360×800 sem rolar | Na captura, nav, topo e FAB ficam ocultos; `.barra-registrar` sticky de 687 a 800 px, botão de 744 a 788 px; página com 802 px de altura | ok | 28/11/2026 |
| P0 FAB cobre abas | nav em uma linha, FAB acima da nav | nav 57 px (56 + borda), topo 743; FAB com `bottom` 728; Recebi clicável e abre `/recebi` | ok | 28/11/2026 |
| P0 detalhe sem dados | bloco, origem, protocolo, prazo, solicitante, responsável | `test_l25_detalhe_mostra_cabecalho_da_demanda` + `/demandas/9` a 360 claro/escuro e 1440 | ok | 28/11/2026 |
| P1 lista sem estilo | cartões a 360 / tabela a 1440 | `test_l25_lista_*`; 360: cartões com rótulo, filtros de 44 px; 1440: 6 colunas, `scrollWidth` 1440 | ok | 28/11/2026 |
| P1 Excluir sem confirmação | `data-confirmar` no form, botão de perigo | `test_l25_excluir_pede_confirmacao_e_tem_estilo_de_perigo`; 13 forms com `data-confirmar` em `/blocos` | ok | 28/11/2026 |
| P1 controles deformados | segmentado de prazo, checkbox 20 px | Itens do segmentado com 44 px; rádio oculto (1 px) dentro do rótulo, de propósito | ok | 28/11/2026 |
| P1 tabelas estouram | `scrollWidth` = 360 | 11 telas a 360 sem rolagem lateral; e-mail longo em `/usuarios` quebra (`overflow-wrap: anywhere`, era 392 px) | ok | 29/11/2026 |
| P1 Deleguei/Recebi 404 | 200 com aviso da Sprint 4 | `test_l25_deleguei_e_recebi_avisam_sprint_4` + clique em Recebi a 360 | ok | 28/11/2026 |
| Alvos de toque | nenhum controle fora de texto/tabela < 44 px | Script da Task 8 em 11 telas × 360/1440: só a marca "SCDA" do topo (23 px) → corrigida para 44 px (`46b41cf`) | ok | 29/11/2026 |
| Tema escuro | campos com a superfície do tema | Screenshots 360 escuro de `/demandas/nova`, `/demandas`, `/demandas/9`, `/pessoas/novo` | ok | 29/11/2026 |
| Log | sem erro novo | `tail -n 50 storage/logs/php.log`: só `csrf recusado em /login` (teste us004) e um aviso de 23:25 do estado intermediário da Task 6; a variável não existe mais no código | ok | 29/11/2026 |

Telas medidas: `/demandas`, `/demandas/nova`, `/demandas/9`, `/admin`, `/usuarios`, `/usuarios/10`, `/blocos`, `/blocos/1`, `/pessoas`, `/pessoas/novo`, `/deleguei`.

## Defeitos achados nas revisões e corrigidos

- Bloco "A classificar" podia ser excluído (depois a captura sem bloco quebrava por FK): `Blocos::excluir` recusa e a lista esconde o botão (`test_l25_bloco_a_classificar_nao_exclui`, visto falhar sem a guarda).
- Subtarefa sem validação no servidor: esforço fora de 15–30 min e responsável inexistente ou inativo são recusados (`test_l25_subtarefa_valida_esforco_e_responsavel`).
- Sobra de CSS que derrubava `.opcao-linha`: removida; `test_l25_css_chaves_balanceadas` impede que volte.
- Campo em foco atrás da barra fixa da captura (WCAG 2.4.11): `scroll-padding-bottom`.
- "Próxima ação vencida" saiu da view para o controller (lista e detalhe).

## Pendências

- Nova crítica impeccable (nota ao lado de 14/40) ainda não rodada. Inclui a decisão do PO sobre tirar o "Excluir" da lista de blocos e deixá-lo só na edição.
- Opcionais anotados pelas revisões: N+1 leve na linha do tempo, `tipo_id` sem tradução quando passar a ser auditado, subtarefa sem identificação na linha do tempo, `/blocos` vazio sem aviso para Servidor sem bloco.
