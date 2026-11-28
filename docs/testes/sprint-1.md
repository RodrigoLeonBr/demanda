# Sprint 1 — registro de testes

Saída de `docker exec scda-web php tests/run.php`: 55 teste(s), 0 falha(s) em 28/11/2026

| História | Critério | Como verifiquei | Resultado | Data |
|---|---|---|---|---|
| US-001 | raiz exige sessão | `test_us001_raiz_responde_pelo_front_controller`: GET `/` sem sessão = 302 `/login`; com sessão = 200 | ok | 28/11/2026 |
| US-003 | login ok redireciona para Hoje | `test_us003_login_ok_redireciona_para_hoje` | ok | 28/11/2026 |
| US-003 | senha errada mensagem genérica | `test_us003_senha_errada_msg_generica` | ok | 28/11/2026 |
| US-003 | inativo negado | `test_us003_inativo_negado` | ok | 28/11/2026 |
| US-003 | domínio fora rejeitado | `test_us003_dominio_fora_de_saudeamericana_rejeitado` | ok | 28/11/2026 |
| US-003 | login grava sessão | `test_us003_login_ok_grava_sessao` | ok | 28/11/2026 |
| US-004 | login regenera id | `test_us004_login_regenera_id` | ok | 28/11/2026 |
| US-004 | POST sem CSRF 403 e log | `test_us004_post_sem_csrf_403_e_loga` | ok | 28/11/2026 |
| US-004 | formulário com token | `test_us004_form_tem_token` | ok | 28/11/2026 |
| US-005 | 6ª tentativa bloqueia | `test_us005_sexta_tentativa_em_15min_bloqueia` | ok | 28/11/2026 |
| US-005 | bloqueio expira | `test_us005_bloqueio_expira` | ok | 28/11/2026 |
| US-005 | bloqueio por IP | `test_us005_bloqueio_por_ip` | ok | 28/11/2026 |
| US-005 | tentativa grava auditoria | `test_us005_tentativa_grava_email_ip_ua_resultado` | ok | 28/11/2026 |
| US-006 | servidor em usuários 403 | `test_us006_servidor_em_usuarios_403` | ok | 28/11/2026 |
| US-006 | novo usuário servidor sem bloco | `test_us006_novo_usuario_nasce_servidor_sem_bloco` | ok | 28/11/2026 |
| US-006 | desativar avisa delegações | `test_us006_desativar_avisa_delegacoes_abertas` | ok | 28/11/2026 |
| US-007 | bloco com demanda não exclui | `test_us007_bloco_com_demanda_nao_exclui_sugere_desativar` | ok | 28/11/2026 |
| US-007 | bloco inativo fora das opções | `test_us007_bloco_inativo_fora_das_opcoes` | ok | 28/11/2026 |
| US-007 | bloco com abertas não desativa | `test_us007_bloco_com_abertas_nao_desativa` | ok | 28/11/2026 |
| US-008 | leitura não edita | `test_us008_leitura_nao_edita` | ok | 28/11/2026 |
| US-009 | servidor bloco B 403 | `test_us009_servidor_bloco_b_403_e_registra` | ok | 28/11/2026 |
| US-009 | diretor vê todos | `test_us009_diretor_ve_todos` | ok | 28/11/2026 |
| US-009 | A classificar só diretor | `test_us009_a_classificar_so_diretor` | ok | 28/11/2026 |
| US-010 | consulta POST rejeitado | `test_us010_consulta_post_rejeitado` | ok | 28/11/2026 |
| US-060 | cadastro grava movimentação | `test_us060_cadastro_grava_movimentacao` | ok | 28/11/2026 |
| US-061 | pessoa vinculada só desativa | `test_us061_pessoa_vinculada_so_desativa` | ok | 28/11/2026 |
| US-R1 | resposta igual e-mail inexistente | `test_r1_resposta_igual_email_inexistente` | ok | 28/11/2026 |
| US-R1 | token expira 30 min | `test_r1_token_expira_30min` | ok | 28/11/2026 |
| US-R2 | política de senha | `test_r2_politica_senha` | ok | 28/11/2026 |
| US-R2 | token uso único | `test_r2_token_uso_unico` | ok | 28/11/2026 |
| US-R2 | sessão anterior cai após troca | `test_r2_sessao_anterior_a_troca_cai` | ok | 28/11/2026 |
| Hub | administração só cadastros | `test_admin_so_tem_cadastros` | ok | 28/11/2026 |
| US-075 | shell cinco destinos e Capturar | `test_us075_shell_tem_cinco_destinos_e_captura` (autenticado) | ok | 28/11/2026 |
| RNF-01 | cookie de sessão em HTTP | `curl.exe -sI http://localhost:8083/login` → `Set-Cookie: PHPSESSID=…; path=/; HttpOnly; SameSite=Lax` (sem `Secure`) | ok | 28/11/2026 |
| RNF-11 | foco visível 3 px | regra CSS mantida do Sprint 0 | ok | 28/11/2026 |
| US-075 | login a 360 px claro | não medido nesta sessão | pendente medição | 28/11/2026 |
| US-075 | login a 360 px escuro | não medido nesta sessão | pendente medição | 28/11/2026 |
| US-075 | login/desktop 1440 px | não medido nesta sessão | pendente medição | 28/11/2026 |
| RNF-11 | Tab real no login | não medido nesta sessão | pendente medição | 28/11/2026 |