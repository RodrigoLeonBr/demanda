# Sprint 2 — registro de testes

Saída de `docker exec scda-web php tests/run.php`: 83 teste(s), 0 falha(s) em 28/11/2026

| História | Critério | Como verifiquei | Resultado | Data |
|---|---|---|---|---|
| US-011 | quatro campos na captura | `test_us011_formulario_mostra_quatro_campos`; viewport 360×800: rótulos Título, Origem, Prazo, Próxima ação visíveis com `#mais-campos` oculto; `scrollWidth` 360 | ok | 28/11/2026 |
| US-011 | cria em Entrada | `test_us011_captura_cria_em_entrada` | ok | 28/11/2026 |
| US-011 | sem bloco → A classificar | `test_us011_sem_bloco_vai_para_a_classificar` | ok | 28/11/2026 |
| US-011 | servidor um bloco preenche | `test_us011_servidor_com_um_bloco_preenche` | ok | 28/11/2026 |
| US-011 | captura < 60 s (360 px) | diretor temporário: três registros só com título, origem Interno, sem prazo e próxima ação → detalhe; `Date.now()` início→fim: **2,5 s**, **3,9 s**, **3,4 s** | ok | 28/11/2026 |
| US-012 | origem obrigatória | `test_us012_sem_origem_rejeita` | ok | 28/11/2026 |
| US-012 | sete canais | `test_us012_sete_origens` | ok | 28/11/2026 |
| US-012 | filtro por origem na lista | `test_us012_lista_filtra_origem` | ok | 28/11/2026 |
| US-013 | protocolo com/sem pontuação | `test_us013_busca_protocolo_com_ou_sem_pontuacao` | ok | 28/11/2026 |
| US-014 | protocolo duplicado avisa | `test_us014_protocolo_repetido_avisa_e_permite` | ok | 28/11/2026 |
| US-015 | salvar sem mudança | `test_us015_salvar_sem_mudanca_nao_gera_movimentacao` | ok | 28/11/2026 |
| US-015 | alteração antes/depois | `test_us015_alteracao_gera_movimentacao_campo_antes_depois` | ok | 28/11/2026 |
| US-016 | destinos a partir de Entrada | `test_us016_entrada_destinos` | ok | 28/11/2026 |
| US-016 | destinos a partir de Em execução | `test_us016_execucao_destinos` | ok | 28/11/2026 |
| US-016 | transição inválida | `test_us016_transicao_invalida_rejeita` | ok | 28/11/2026 |
| US-017 | aguardando exige motivo, pessoa, data | `test_us017_aguardando_exige_motivo_pessoa_data` | ok | 28/11/2026 |
| US-017 | arquivada exige motivo | `test_us017_arquivada_exige_motivo` | ok | 28/11/2026 |
| US-018 | subtarefa concluída grava data | `test_us018_subtarefa_concluida_grava_data` | ok | 28/11/2026 |
| US-018 | concluir com pendentes avisa | `test_us018_concluir_com_pendentes_avisa` | ok | 28/11/2026 |
| US-019 | execução exige próxima ação | `test_us019_execucao_sem_proxima_acao_rejeita` | ok | 28/11/2026 |
| US-020 | rascunho local | texto em título → recarregar `/demandas/nova` restaurou; após registrar demanda, novo acesso sem rascunho (`localStorage` `scda.captura.rascunho` nulo) | ok | 28/11/2026 |
| US-021 | sugestão a partir de 3 caracteres | `test_us021_tres_caracteres_sugerem_pessoa` | ok | 28/11/2026 |
| US-022 | restrita fora da lista e URL | `test_us022_restrita_some_para_servidor_lista_busca_url`; browser: demanda `restrita_diretor=1` no bloco Contratos ausente em `/demandas` e `GET /demandas/7` = “Sem permissão” para servidor do mesmo bloco | ok | 28/11/2026 |
| US-023 | três estados de prazo | `test_us023_tres_estados` | ok | 28/11/2026 |
| US-023 | prazo nunca vazio | `test_us023_prazo_nunca_vazio` | ok | 28/11/2026 |
| US-045 | esforço > 60 exige próxima ação | `test_us045_esforco_maior_60_exige_proxima_acao`; Mais campos: campo Esforço e frase “Acima de 60 min…” visíveis | ok | 28/11/2026 |
| US-059 | linha do tempo na criação/edição | `test_us015_alteracao_gera_movimentacao_campo_antes_depois`, `test_atualizar_rejeita_antes_da_trilha_sem_gravar`; detalhe `/demandas/2`: seção “Linha do tempo” com movimento `titulo — → Captura T8-1` (sem formulário de edição na lista) | ok | 28/11/2026 |
| Detalhe | trilha, próximo, subtarefa | `/demandas/2` com diretor: navegação “Progresso do status” (Entrada…Concluída), botão “Feito, definir o próximo”, formulário de subtarefa presente; `test_us018_subtarefa_concluida_grava_data` cobre gravação | ok | 28/11/2026 |
| Captura | layout 360/1440 e temas | 360 claro: `scrollWidth` 360, fundo `rgb(243, 245, 247)`; 360 escuro: `scrollWidth` 360, fundo `rgb(15, 22, 30)`; 1440 claro/escuro: `scrollWidth` **1425** (`clientWidth` 1425, barra vertical 15 px) | ok | 28/11/2026 |
| Captura | botão Registrar na viewport | 360×800, scroll 0, claro: `#btn-registrar` `top` **701,9 px**, `height` **44 px**, `bottom` **745,9 px**; `#proxima_acao_data` `display` **flex**, `bottom` **636,1 px**; `innerHeight` **800**; todos os campos da captura visíveis; `#mais-campos` oculto; ajustes só em `@media (max-width: 480px)` | ok | 28/11/2026 |
| RNF-11 | Tab na captura | Tab injetado em `/demandas/nova` manteve `document.activeElement` = `BODY` | teclado não exercido | 28/11/2026 |
| Log | sem erro novo das telas | `tail -n 30 storage/logs/php.log`: só `csrf recusado em /login` e um `PHP Warning` antigo (19:03, `HttpTest.php`); nada novo da captura/detalhe | ok | 28/11/2026 |