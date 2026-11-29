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

O trabalho é feito em duas situações: no celular, entre reuniões e no corredor, para capturar e consultar; no desktop, na mesa, para triar, delegar e despachar.

## Product Purpose

Controlar demandas com prazo legal (1DOC, e-mail, WhatsApp, presencial, reunião, Câmara, TCE), as delegações, as reuniões e as atas, para que nenhum prazo vença sem ninguém ver. Sucesso = toda demanda tem bloco, prazo (ou "sem prazo"/"a definir" explícito) e próxima ação, e o Painel do Dia mostra o que vence e o que está travado.

## Positioning

Ferramenta interna, feita para a rotina de uma diretoria pública pequena: a unidade de permissão é o **bloco** (Contratos, Convênios, TCE, Câmara…), o prazo é contado em dias corridos e o semáforo sai do próprio prazo, sem cron. Não é um gerenciador de tarefas genérico.

## Operating Context

- Captura no celular em menos de 60 s (360 px) é o princípio que decide conflitos de UI: vale mais que visualização bonita.
- Rotina diária: abrir "Hoje" (Painel do Dia), ver contadores, prioridades, próximos 7 dias, cobranças e travadas.
- Triagem pelo Diretor: o que entra sem bloco cai em "A classificar".
- Mockups navegáveis de referência em `tela/*.html` (desktop/celular, claro/escuro) e especificação visual em `tela/SCDA · Especificação de interface.pdf`.

## Capabilities and Constraints

- Toda UI em pt-BR, datas dd/mm/aaaa, fuso America/Sao_Paulo.
- Prazos e semáforo em dias corridos, sem feriados. Semáforo em 4 níveis (neutro > D-7, atenção D-7..D-4, crítico D-3..hoje, atrasado), sempre com texto junto da cor.
- Produção em hospedagem compartilhada (HostGator): PHP 8.3 sem framework, HTML/CSS/JS puro, sem Composer, sem build de front, sem CDN. Fontes servidas de `public/`.
- CSP estrita: nada de CSS ou JS inline (`style=`, `onclick=`, `<script>` inline).
- PWA mínimo: manifest + service worker com cache do Painel do Dia. Escrita offline não é exigida.
- Fora do escopo da Fase 1: ingestão automática de e-mail/1DOC, push, app nativo, busca por conteúdo documental.
- Em aberto: escopo e sprint do "Painel de Controle" (item de menu novo pedido pelo PO em 29/11/2026; ver DESIGN.md).

## Brand Commitments

- Nome: **SCDA** (Sistema de Controle de Demandas e Atividades).
- Tom: institucional, direto, em pt-BR claro; rótulos curtos ("Capturar", "Feito, definir o próximo"); nenhuma gíria nem tom promocional.
- Sem gamificação: nada de pontos, badges ou ranking.

## Evidence on Hand

- Mockups: `tela/` (não editar). Mapa das 20 telas por sprint: `docs/analise_telas.md`.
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
