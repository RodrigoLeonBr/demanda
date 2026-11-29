# Sprint 3 — registro de testes

Saída de `docker exec scda-web php tests/run.php`: 127 teste(s), 0 falha(s) em 29/11/2026

Dados de UI no banco dev (29/11/2026): **6** demandas com título `[UI]` (abaixo dos 10–20 sugeridos no plano). **Nenhuma** em `aguardando_terceiros` (`SELECT` dev = 0). **Nenhuma** travada no Painel (contador Travadas = 0; seção “Nenhuma demanda travada”).

| História | Critério | Como verifiquei | Resultado | Data |
|---|---|---|---|---|
| US-024 | 4 níveis, texto junto da cor | `test_us024_niveis`, `test_us024_limite_vem_da_configuracao` | ok | 29/11/2026 |
| US-024 | semáforo na lista e no detalhe | `test_us024_lista_usa_semaforo`, `test_us024_detalhe_usa_semaforo`; detalhe `/demandas/9` mostra selo **D-1** no cabeçalho | ok | 29/11/2026 |
| US-025 | contador na listagem; destaque acima do limite | `test_us025_lista_mostra_contador_destacado`, `test_us025_destaque_acima_do_limite` | ok | 29/11/2026 |
| US-025 | movimentação reinicia (inclusive subtarefa) | `test_us025_contador_reinicia_com_movimentacao`, `test_us025_subtarefa_reinicia_contador` | ok | 29/11/2026 |
| US-026 | atrasadas, hoje, D-3, D-7, resto | `test_us026_ordem_atrasada_hoje_d3_d7_resto` | ok | 29/11/2026 |
| US-027 | aguardando com cobrança vencida na fila | `test_us027_aguardando_com_cobranca_vencida_entra_na_fila` | ok | 29/11/2026 |
| US-027 | cobrança registrada sai até a nova data | `test_us027_nova_data_tira_da_fila`; **não há** demanda `aguardando_terceiros` no banco dev — fila no browser não exercitada | ok (só teste) | 29/11/2026 |
| US-035 | cinco blocos numa página | `test_us035_painel_tem_cinco_secoes` | ok | 29/11/2026 |
| US-035 | 360 px: sem rolagem lateral, até 2 telas, FAB sem rolar | medição JS (script do plano, CDP `setDeviceMetricsOverride` 360×800 + `prefers-color-scheme`, diretor logado): `/` claro **overflow** false, **telas** 1,66, **fabVisivel** true, **pequenos** 0; idem escuro 1,66/0; `/demandas` claro/escuro 2,41/0; `/demandas/9` claro/escuro 1,43/0 | ok | 29/11/2026 |
| US-036 | exatamente cinco por criticidade; sexto assume | `test_us036_exatamente_cinco_por_criticidade`, `test_us036_sexto_assume_vaga` | ok | 29/11/2026 |
| US-036 | vazio orienta a triagem | `test_us036_vazio_orienta_triagem` | ok | 29/11/2026 |
| US-040 | parâmetro muda a lista | `test_us040_parametro_muda_lista` | ok | 29/11/2026 |
| US-040 | item abre a próxima ação em destaque | `test_us040_link_abre_proxima_acao_em_destaque`; browser: `GET /demandas/9?foco=proxima#proximo-passo` com `#proximo-passo.em-foco` **true** | ok | 29/11/2026 |
| US-047 | travada e marca removida com movimentação | `test_us047_travada_sem_movimentacao_e_sem_primeiro_passo`; **não há** demanda travada nos dados dev (Painel sem itens na seção Travadas) | ok (só teste) | 29/11/2026 |
| Permissão | bloco e restrita no Painel, inclusive contadores | `test_painel_respeita_bloco_e_restrita` | ok | 29/11/2026 |
| Desempenho | Painel < 1,5 s com 500 demandas | `tests/carga.php medir` **47 ms** (pior de 5); navegação `performance.getEntriesByType('navigation')[0].duration` **476,4 ms** com carga ativa; `carga.php limpar` executado ao final | ok | 29/11/2026 |
| Temas | Hoje, lista e detalhe claro/escuro a 360 e 1440 | screenshots em `%AppData%\Cursor\browser-screenshots\`: `sprint-3-hoje-*`, `sprint-3-demandas-360-claro.png`, `sprint-3-demandas-360-escuro.png`, `sprint-3-demandas-1440-claro.png`, `sprint-3-demandas-1440-escuro.png`, `sprint-3-detalhe-360-claro.png`, `sprint-3-detalhe-360-escuro.png`, `sprint-3-detalhe-1440-claro.png`, `sprint-3-detalhe-1440-escuro.png`; medição JS em `/`, `/demandas`, `/demandas/9` — **overflow** false em 12 combinações (2 viewports × 2 temas × 3 rotas); 360 **pequenos** 0; 1440 **pequenos** 1 (`.nav-marca` ~28 px, Minor conhecido) | ok | 29/11/2026 |
| Log | sem erro novo | `tail -n 50 storage/logs/php.log`: linhas `csrf recusado em /login` e um `PHP Warning` antigo (28/11, `demandas_detalhe.php` `$exibirValorTimeline`); nada novo desta sprint | ok | 29/11/2026 |