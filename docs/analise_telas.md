# Análise das telas × PRD × backlog

Fonte: `tela/SCDA · Especificação de interface.pdf` (10 págs) e os 4 mockups em `tela/` (20 telas cada: celular/desktop × claro/escuro). Análise de 28/11/2026. Os mockups usam dados fictícios.

**Situação em 29/11/2026:** as telas 0 a 20 da Fase 1 estão no ar, no recorte de cada sprint (registros em `docs/testes/`). `/` é o Painel do Dia. Deleguei, Recebi, lista com abas, anexos, modo reunião, parâmetros, log e os cartões Operação e Integrações existem. O 2FA (tela 4) continua na Fase 1b. O sistema visual que vale sobre os mockups é o `DESIGN.md`.

## 1. Telas por sprint

O desktop tem as mesmas telas e regras do celular; muda só o layout: menu lateral no lugar da barra inferior, tabelas no lugar de cartões e duas colunas no detalhe e nas edições. O layout é fluido e foi desenhado a 1.440 px. O celular foi desenhado a 390 px, mas o DoD exige teste a 360 px.

| # | Tela | Sprint | Histórias / RF | Observação |
|---|---|---|---|---|
| 0 | Shell: barra inferior (Hoje, Demandas, Deleguei, Recebi, Reuniões, Blocos) + FAB Capturar / menu lateral | 0 e 6 | §13 PRD | Reuniões entrou na Sprint 6. Badge de cobranças em Deleguei e de itens em Recebi |
| 1 | Login | 1 | US-003..005 | Só aceita `@saudeamericana.com.br`; estados normal, erro ("faltam N tentativas") e bloqueado (mostra a hora de nova tentativa) |
| 2 | Redefinir senha | 1 | **nova** | Mesma resposta para e-mail cadastrado ou não; o Diretor também pode enviar o link |
| 3 | Nova senha | 1 | **nova** | Mínimo de 12 caracteres, letras e números; encerra as outras sessões; grava no log |
| 4 | Verificação em 2 etapas | 1b | RNF-02 | **Não entra na Fase 1a** |
| 5 | Usuários | 1 | US-006 | Ativos/inativos; último acesso |
| 6 | Editar usuário | 1 | US-006, 008, 010 | Matriz por bloco: nenhum/leitura/edição. Consulta não tem edição; para Diretor a matriz some. Desativar avisa as delegações abertas |
| 7 | Cadastro de blocos | 1 | US-007 | Botão "Confirmar lista de blocos" (D1) |
| 8 | Editar bloco | 1 | US-007, 008 | Responsáveis, usuários autorizados, últimas alterações. Bloco com demandas abertas não pode ser desativado. Paleta sem vermelho, laranja ou amarelo |
| 9 | Pessoas e órgãos | 1 | RF-46 | Filtro interno/externo; contagem "solicitante em N demandas"; aviso de que não se registram dados de pacientes |
| 10 | Administração (hub) | 1 e 7 | — | Cadastros desde a Sprint 1. Operação e Integrações desde a Sprint 7: sem registro de backup, a tela mostra "Sem registro" |
| 11 | Captura rápida | 2 | US-011..014, 020, 023 | O rótulo da referência muda com a origem; atalhos de prazo Hoje/+7d/+15d; esforço > 60 min pede roteiro; rascunho local; Registrar fica desabilitado até preencher os obrigatórios |
| 12 | Detalhe da demanda | 2, 4 e 5 | US-015..019 | Trilha de status em 6 etapas; "Feito, definir o próximo"; subtarefas; linha do tempo; delegações e anexos |
| 13 | Demandas (lista) | 2 e 5 | RF-12, 13, 19, 20, 48 | Abas com contagem, busca, visão salva e CSV. Cadeado nas restritas |
| 14 | Hoje (Painel do Dia) | 3 e 6 | US-035, 036 | Resumo de 4 contadores, 5 prioridades, próximos 7 dias, cobranças, travadas. Reunião de hoje só quando há reunião agendada no dia |
| 15 | Deleguei | 4 | RF-23 | Grupos: cobrar hoje / em dia / devolvidas na semana. Equipe e externos juntos. Cobrar pede observação curta e canal |
| 16 | Recebi | 4 | RF-24, 25 | "Responder ao solicitante" com texto e anexo; a delegação volta como devolvida |
| 17 | Blocos (cartões + semana) | 5 | RF-34, 35, 43 | Cartão: abertas, atrasadas, travadas e esforço restante |
| 18 | Modo reunião | 6 | RF-28..31 | Tela cheia; ao encerrar, toda decisão precisa de responsável e prazo ou de descarte justificado |
| 19 | Parâmetros e tipos | 1 → 7 | RF-37, 40, 47 | Dias para travar (parâmetro), tipos e roteiros. Escalonamento e limite de 5 são **fixos**. Digest no S7 |
| 20 | Log de auditoria | 7 | RF-45 | Abas Alterações/Acessos; filtro por período e usuário; CSV; falhas de login em destaque |

## 2. Sistema visual (CSS do Sprint 0, em `public/assets/css/`)

- Os tokens claro/escuro estão na pág. 3 do PDF: fundo, superfície, texto, texto-sec, borda, campo-borda, ação, ação-texto, inverso, info-fundo. O tema segue o `prefers-color-scheme`.
- Semáforo em **4 níveis**, sempre com texto junto da cor:

  | Nível | Quando |
  |---|---|
  | neutro | mais de 7 dias; "sem prazo" usa borda tracejada |
  | atenção | D-7 a D-4 |
  | crítico | D-3 até o dia do prazo |
  | atrasado | fundo cheio |

  A trilha 30/15/7/3/1 do detalhe é só informativa.
- Doze cores de bloco (pág. 3–4), cada uma com variante clara e escura.
- Fontes: Inter (texto) e Space Grotesk (títulos e números), ambas com licença OFL. Vão **hospedadas em `public/`** (woff2, só o subconjunto latin): sem CDN do Google, pela LGPD e para o PWA funcionar offline.
- Acessibilidade: AA (46 pares conferidos), toque ≥ 44 px, foco com contorno de 3 px, rótulo em todo campo.

## 3. Regras que só existem nas telas (entram nos critérios de aceite)

1. O login aceita só o domínio `@saudeamericana.com.br`. Após 5 falhas, a conta fica bloqueada 15 min, contando por usuário **e** por IP.
2. Política de senha: ≥ 12 caracteres, com letras e números. Trocar a senha encerra as outras sessões.
3. O link de redefinição expira em 30 min e só vale uma vez. A resposta é a mesma para e-mail existente ou não.
4. Usuário novo nasce Servidor e sem blocos, portanto não vê nenhuma demanda.
5. Desativar usuário avisa sobre as delegações abertas, que precisam ser reatribuídas.
6. Bloco com demandas abertas não pode ser desativado.
7. Bloco tem **responsáveis** e um **rótulo curto** (TCE, Câmara, ETP e TR, CIR RMC…).
8. Ir para Aguardando terceiros exige motivo, responsável externo e data de cobrança.
9. A cobrança registra canal (WhatsApp etc.) e observação.
10. Prioridades do Painel: com 5 itens cheios, incluir outra exige retirar uma.
    > ⚠ Isso sugere escolha **manual**. A US-036 diz que a seleção é automática por criticidade. Premissa adotada: automática, como na US-036; a frase da tela vira só um texto informativo.
11. "Feito, definir o próximo": concluir a próxima ação obriga a definir a seguinte quando o status é Em execução.

## 4. Decisões do PO nesta análise

- **Senha: como no design.** "Esqueci minha senha" envia o link por e-mail, e o Diretor também pode disparar o link pela tela de usuários. Isso substitui a decisão anterior ("Diretor reseta, sem e-mail").
- **Bloco "A classificar"** entra no seed. A captura sem bloco cai nele. Ninguém é alocado a ele, então só o Diretor o vê. A triagem move a demanda para o bloco definitivo.
  - Para o Servidor, o bloco vem preenchido quando ele tem um só bloco. Com mais de um, a escolha é obrigatória. Isso evita que a demanda capturada suma da visão de quem a registrou.
- **Roteiros de quebra:** Claude rascunha as etapas dos 6 roteiros, batendo os totais do mockup (2h, 2h45, 4h, 1h45, 3h30, 3h20), e o PO revisa antes do Sprint 6.

## 5. Lacunas no schema → migração `011_ajustes_telas.sql` (aplicada no Sprint 0)

| Tabela | Mudança | Motivo |
|---|---|---|
| `bloco` | `sigla VARCHAR(30)` + seed dos rótulos curtos | Rótulos das listas/cartões |
| `bloco` | INSERT "A classificar" | Captura sem bloco |
| `usuario_bloco` | `responsavel TINYINT(1) NOT NULL DEFAULT 0` | "Responsáveis" do bloco |
| `usuario` | `senha_alterada_em DATETIME NULL` | Sessão iniciada antes dessa data é encerrada (derruba as outras sessões) |
| nova `redefinicao_senha` | `id, usuario_id, token_hash, expira_em, usado_em, solicitado_por NULL, ip, criado_em` | Link de 30 min, uso único |
| `tentativa_login` | `user_agent VARCHAR(255) NULL` | "Dispositivo" na aba Acessos |
| `delegacao` | `resposta TEXT NULL` | Recebi → responder com texto |
| `documento` | `delegacao_id NULL` FK | Anexo da resposta à delegação |
| `configuracao` | `dias_prazo_atencao` 15 → **7** | Semáforo do design (atenção a partir de D-7) |

A migração `012_roteiros_e_descarte.sql` já gravou os seis roteiros e `ata_item.descarte_motivo`. O texto dos roteiros é rascunho: o PO ainda não deu a revisão final.

## 6. Pendências novas

| ID | Pendência | Trava |
|---|---|---|
| **D8** | Como enviar e-mail em produção. No local, `Services\Email::enviar` grava em `storage/logs/mail/`. O domínio `saudeamericana.com.br` provavelmente está no Google Workspace: `mail()` do HostGator com remetente `@saudeamericana.com.br` tende a falhar no SPF. As opções continuam SMTP autenticado, `MailApp` via Apps Script ou outro domínio. | Redefinição de senha e digest em produção |
| D9 | Fonte dos dados do cartão Operação. A tela já lê `backup_em`, `backup_resultado` e `restauracao_em` e mostra "Sem registro" quando a chave não existe. Falta o script de backup gravar esses valores. | Produção |
| D10 | O 2FA tem tela pronta, mas é Fase 1b e não tem sprint no backlog. | Fase 1b |
