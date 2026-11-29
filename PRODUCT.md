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

## Positioning

Ferramenta interna, feita para a rotina de uma diretoria pública pequena: a unidade de permissão é o **bloco** (Contratos, Convênios, TCE, Câmara…), o prazo é contado em dias corridos e o semáforo sai do próprio prazo, sem cron. Não é um gerenciador de tarefas genérico.

## Operating Context

- Captura no celular em menos de 60 s (360 px) é o princípio que decide conflitos de UI: vale mais que visualização bonita.
- Tudo começa em "Hoje" (Painel do Dia): contadores (atrasadas, vencem até D-7, cobranças, travadas), até 5 prioridades, próximos 7 dias, cobranças e travadas (> 3 dias paradas). A reunião do dia entra na Sprint 6.
- Navegação: Hoje, Demandas, Deleguei, Recebi, Blocos e "+ Capturar"; Administração só para o Diretor.
- Captura: 4 campos obrigatórios, "Mais campos" para o resto, 7 canais de origem, atalhos de prazo Hoje/+7/+15, rascunho salvo no aparelho.
- Status em 6 etapas, com linha do tempo só de leitura; demanda restrita aparece com cadeado e só para o Diretor.
- Triagem pelo Diretor: o que entra sem bloco cai em "A classificar".
- Mockups navegáveis de referência em `tela/*.html` (desktop/celular, claro/escuro) e especificação visual em `tela/SCDA · Especificação de interface.pdf`.

## Capabilities and Constraints

- Toda UI em pt-BR, datas dd/mm/aaaa, fuso America/Sao_Paulo.
- Prazos e semáforo em dias corridos, sem feriados. Semáforo em 4 níveis (neutro > D-7, atenção D-7..D-4, crítico D-3..hoje, atrasado), sempre com texto junto da cor.
- Produção em hospedagem compartilhada (HostGator): PHP 8.3 sem framework, HTML/CSS/JS puro, sem Composer, sem build de front, sem CDN. Fontes servidas de `public/`.
- CSP estrita: nada de CSS ou JS inline (`style=`, `onclick=`, `<script>` inline).
- PWA mínimo: manifest + service worker com cache do Painel do Dia. Escrita offline não é exigida.
- Fora do escopo da Fase 1: ingestão automática de e-mail/1DOC, push, app nativo, busca por conteúdo documental.
- Integrações: Google Calendar e Drive só via Apps Script (com spike antes); digest diário às 7h por cron; endpoint de importação para o planejaDOC com chave + HMAC. Exportação CSV da lista.
- Em aberto: escopo e sprint do "Painel de Controle" (item de menu novo pedido pelo PO em 29/11/2026; ver DESIGN.md).
- Premissas da especificação de interface ainda "a validar" e onde estão: blocos (D1), calendário (D2), PHP do servidor (D3), horário do digest (D4), anexos em disco ou Drive (D5), retenção (D6), usuário Consulta real (D7), envio de e-mail (D8), 2FA (Fase 1b). Bloqueio de login, política de senha e link de redefinição já foram decididos pelo PO.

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
