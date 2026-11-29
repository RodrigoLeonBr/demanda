# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

Web responsiva com um único código: no desktop pelo navegador e no celular (Android/iOS) como PWA instalado na tela inicial. Não existe app nativo nem front separado. Mobile-first a partir de 360 px; desktop a partir de 1024 px.

## Users

Diretoria de Planejamento da Secretaria Municipal de Saúde de Americana/SP: de 3 a 5 usuários, com cerca de 50 demandas ativas.

- **Diretor:** vê tudo, faz a triagem (bloco "A classificar"), delega, administra usuários, blocos e pessoas.
- **Servidor:** trabalha só nas demandas dos blocos alocados a ele.
- **Consulta:** só leitura dos blocos alocados.

Acesso: login só com e-mail `@saudeamericana.com.br`; 5 tentativas erradas bloqueiam por 15 min; "Esqueci minha senha" manda link por e-mail (30 min, uso único). Administração (usuários, blocos, pessoas, parâmetros) é só do Diretor e toda mudança fica auditada. Verificação em duas etapas fica para a Fase 1b, entre o login e o Painel.

O trabalho é feito em duas situações: no celular, entre reuniões e no corredor, para capturar e consultar; no desktop, na mesa, para triar, delegar e despachar.

## Product Purpose

Controlar demandas com prazo legal (1DOC, e-mail, WhatsApp, presencial, reunião, Câmara, TCE), as delegações, as reuniões e as atas, para que nenhum prazo vença sem ninguém ver. Sucesso = toda demanda tem bloco, prazo (ou "sem prazo"/"a definir" explícito) e próxima ação, e o Painel do Dia mostra o que vence e o que está travado.

## Estado da Fase 1

Conferido no código e nos registros em 29/11/2026. O ponteiro vivo é o `CLAUDE.md` e `docs/superpowers/plans/2026-11-28-roadmap-fase1.md`; este quadro se atualiza no fechamento de cada sprint.

| Situação | Sprint | O que o produto já faz |
|---|---|---|
| Concluída (28/11) | 0 | Shell (barra inferior, FAB, menu lateral), tokens claro/escuro, fontes locais. A rota `/` passou a ser o Painel do Dia na Sprint 3 |
| Concluída (28/11) | 1 | Login, sessão, CSRF, redefinição de senha, permissão por bloco, usuários, blocos, pessoas e hub de administração. Suíte: 56 testes, 0 falhas (`docs/testes/sprint-1.md`) |
| Concluída (28/11) | 2 | Captura, detalhe, lista simples, transições de status, subtarefas, rascunho no aparelho e linha do tempo. Suíte: 85 testes, 0 falhas (`docs/testes/sprint-2.md`) |
| Concluída (29/11) | 2.5 | Layout das telas já existentes (cartões no celular, segmentado, botão de perigo, chips, topo). Suíte: 108 testes, 0 falhas (`docs/testes/sprint-2-5.md`) |
| Concluída (29/11) | 3 | Painel do Dia, semáforo de 4 níveis e ordenação por urgência. Suíte: 127 testes, 0 falhas (`docs/testes/sprint-3.md`) |
| Concluída (29/11) | 4 | Deleguei, Recebi, cobrança e fila no Painel. Suíte: 139 testes, 0 falhas (`docs/testes/sprint-4.md`) |
| Concluída (29/11) | 5 | Abas, busca, visão salva, CSV, cartões de bloco e anexos em disco. Suíte: 150 testes, 0 falhas (`docs/testes/sprint-5.md`) |
| Concluída (29/11) | 6 | Roteiros (rascunho), modo reunião, ata e o cartão Reunião de hoje. Suíte: 158 testes, 0 falhas (`docs/testes/sprint-6.md`) |
| Concluída (29/11) | 7 | Digest, parâmetros, calendário atrás de `AppsScript`, expurgo, log e cartões Operação e Integrações. Suíte: 165 testes, 0 falhas (`docs/testes/sprint-7.md`) |
| Concluída (29/11) | 8 | Importação do planejaDOC e PWA do Painel. Suíte: 176 testes, 0 falhas (`docs/testes/sprint-8.md`) |

Não há sprint seguinte na Fase 1. O que falta é de produção: D1, D2, D3, D4, D6, D8, D9, a allowlist da API e o rsync quando houver servidor.

Em aberto, sem sprint: o **Painel de Controle** (item de menu pedido pelo PO em 29/11/2026). Não construir sem plano.

## Positioning

Ferramenta interna, feita para a rotina de uma diretoria pública pequena: a unidade de permissão é o **bloco** (Contratos, Convênios, TCE, Câmara…), o prazo é contado em dias corridos e o semáforo sai do próprio prazo, sem cron. Não é um gerenciador de tarefas genérico.

## Operating Context

- Captura no celular em menos de 60 s (360 px) é o princípio que decide conflitos de UI: vale mais que visualização bonita.
- O dia de trabalho começa em "Hoje" (Painel do Dia): contadores (atrasadas, vencem até D-7, cobranças, travadas), até 5 prioridades, próximos 7 dias, cobranças e travadas (> 3 dias paradas). Se houver reunião agendada para o dia, aparece o cartão Reunião de hoje.
- Navegação: Hoje, Demandas, Deleguei, Recebi, Reuniões, Blocos e "+ Capturar"; Administração só para o Diretor.
- Captura: 4 campos obrigatórios, "Mais campos" para o resto, 7 canais de origem, atalhos de prazo Hoje/+7/+15, rascunho salvo no aparelho.
- Status em 6 etapas, com linha do tempo só de leitura; demanda restrita aparece com cadeado e só para o Diretor.
- Triagem pelo Diretor: o que entra sem bloco cai em "A classificar".
- Mockups navegáveis de referência em `tela/*.html` (desktop/celular, claro/escuro) e especificação visual em `tela/SCDA · Especificação de interface.pdf`.

## Capabilities and Constraints

- Toda UI em pt-BR, datas dd/mm/aaaa, fuso America/Sao_Paulo.
- Prazos e semáforo em dias corridos, sem feriados. Semáforo em 4 níveis (neutro > D-7, atenção D-7..D-4, crítico D-3..hoje, atrasado), sempre com texto junto da cor.
- Produção em hospedagem compartilhada (HostGator): PHP 8.3 sem framework, HTML/CSS/JS puro, sem Composer, sem build de front, sem CDN. Fontes servidas de `public/`.
- CSP estrita: nada de CSS ou JS inline (`style=`, `onclick=`, `<script>` inline).
- PWA mínimo entregue no local: manifest e service worker com cache só do Painel do Dia. Escrita offline não é exigida. A instalação em Android e iOS ainda não foi feita.
- Fora do escopo da Fase 1: ingestão automática de e-mail/1DOC, push, app nativo, busca por conteúdo documental.
- Integrações no local: digest grava o e-mail em `storage/logs/mail/`; o calendário fala com um cliente HTTPS e, sem URL, não chama o Google; a importação do planejaDOC exige chave e HMAC. Exportação CSV da lista existe. Anexos ficam em disco (`Armazenamento`).
- Em aberto: escopo do "Painel de Controle" (item de menu pedido pelo PO em 29/11/2026; ver DESIGN.md). Não tem sprint.
- Premissas ainda abertas para produção: blocos (D1), calendário real (D2), PHP do servidor (D3), horário do cron (D4), retenção no servidor (D6), usuário Consulta real (D7, o perfil já existe), envio de e-mail (D8), dados de backup do cartão Operação (D9), 2FA (Fase 1b). D5 ficou em disco. Bloqueio de login, política de senha e link de redefinição já foram decididos pelo PO.

## Brand Commitments

- Nome: **SCDA** (Sistema de Controle de Demandas e Atividades).
- Tom: institucional, direto, em pt-BR claro; rótulos curtos ("Capturar", "Feito, definir o próximo"); nenhuma gíria nem tom promocional.
- Sem gamificação: nada de pontos, badges ou ranking.

## Evidence on Hand

- Mockups: `tela/` (não editar) e `tela/SCDA · Especificação de interface.pdf` (20 telas em 5 grupos: acesso, Hoje e captura, demandas e delegação, administração, desktop; celular e desktop, claro e escuro). Os dados dos mockups são ilustrativos. Mapa das telas por sprint: `docs/analise_telas.md`. Onde a especificação diverge do que foi medido, vale o `DESIGN.md`.
- Dados reais de demanda não entram no repositório. **Nunca** armazenar dado de paciente nem demanda de ouvidoria (LGPD, restrição permanente); a tela de pessoas mostra esse aviso.
- Não inventar números, órgãos ou nomes de pessoas em telas de exemplo além dos 12 blocos do seed.

## Product Principles

1. Captura rápida no celular vence qualquer refinamento visual.
2. Prazo e próxima ação sempre à vista; nada de prazo vazio.
3. Permissão por bloco em tudo o que se vê, inclusive contadores e buscas; `restrita_diretor` some para quem não é Diretor.
4. Regra de prazo e status mora no servidor; a tela só exibe valores prontos.
5. Toda alteração deixa rastro (linha do tempo).

## Accessibility & Inclusion

WCAG 2.2 AA: contraste AA nos dois temas (46 pares conferidos), alvos de toque ≥ 44 px, foco visível com contorno de 3 px, rótulo em todo campo, foco nunca encoberto por barra fixa, cor nunca sozinha (semáforo e bloco sempre com texto).
