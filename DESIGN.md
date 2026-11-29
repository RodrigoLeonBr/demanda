---
name: SCDA
description: Mesa de despacho da Diretoria de Planejamento — demandas com prazo legal, no celular e na mesa.
colors:
  acao: "#1D4E89"
  acao-texto-hover: "#163C6A"
  sobre-escuro: "#FFFFFF"
  fundo: "#F3F5F7"
  superficie: "#FFFFFF"
  borda: "#DDE2E7"
  divisor: "#E6EAEE"
  campo-borda: "#8A95A2"
  texto: "#142130"
  texto-2: "#2B3846"
  texto-3: "#3E4A57"
  texto-sec: "#4A5766"
  neutro-fundo: "#EEF1F4"
  neutro-borda: "#D5DBE1"
  desabilitado-fundo: "#D5DBE1"
  desabilitado-texto: "#56636F"
  info-fundo: "#E8EEF6"
  info-texto: "#1F3550"
  info-borda: "#C5D3E6"
  atencao-fundo: "#FEF3C7"
  atencao-texto: "#854D0E"
  atencao-borda: "#F2D27A"
  critico-fundo: "#FFE4CC"
  critico-texto: "#9A3412"
  critico-borda: "#F5B385"
  atrasado: "#B91C1C"
typography:
  display:
    fontFamily: "Space Grotesk, Inter, system-ui, sans-serif"
    fontSize: "30px"
    fontWeight: 700
    lineHeight: 1.2
  headline:
    fontFamily: "Space Grotesk, Inter, system-ui, sans-serif"
    fontSize: "20px"
    fontWeight: 700
    lineHeight: 1.2
  body:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: "15px"
    fontWeight: 400
    lineHeight: 1.5
  label:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: "13px"
    fontWeight: 600
    lineHeight: 1.4
rounded:
  md: "10px"
  lg: "16px"
  pill: "999px"
spacing:
  xs: "8px"
  sm: "12px"
  md: "16px"
  lg: "24px"
  toque: "44px"
components:
  button-primary:
    backgroundColor: "{colors.acao}"
    textColor: "{colors.sobre-escuro}"
    rounded: "{rounded.md}"
    padding: "0 16px"
    height: "{spacing.toque}"
  button-secondary:
    backgroundColor: "{colors.superficie}"
    textColor: "{colors.texto}"
    rounded: "{rounded.md}"
    padding: "0 12px"
    height: "{spacing.toque}"
  button-danger:
    backgroundColor: "transparent"
    textColor: "{colors.atrasado}"
    rounded: "{rounded.md}"
    padding: "0 12px"
    height: "{spacing.toque}"
  button-danger-hover:
    backgroundColor: "{colors.critico-fundo}"
    textColor: "{colors.atrasado}"
  input:
    backgroundColor: "{colors.superficie}"
    textColor: "{colors.texto}"
    rounded: "{rounded.md}"
    padding: "8px 12px"
    height: "{spacing.toque}"
  chip:
    backgroundColor: "{colors.superficie}"
    textColor: "{colors.texto-2}"
    rounded: "{rounded.pill}"
    padding: "0 14px"
    height: "{spacing.toque}"
  chip-active:
    backgroundColor: "{colors.acao}"
    textColor: "{colors.sobre-escuro}"
  card:
    backgroundColor: "{colors.superficie}"
    rounded: "{rounded.lg}"
    padding: "16px"
  selo-neutro:
    backgroundColor: "{colors.neutro-fundo}"
    textColor: "{colors.texto-3}"
    rounded: "{rounded.pill}"
    padding: "2px 8px"
  selo-atencao:
    backgroundColor: "{colors.atencao-fundo}"
    textColor: "{colors.atencao-texto}"
    rounded: "{rounded.pill}"
    padding: "2px 8px"
  selo-critico:
    backgroundColor: "{colors.critico-fundo}"
    textColor: "{colors.critico-texto}"
    rounded: "{rounded.pill}"
    padding: "2px 8px"
  selo-atrasado:
    backgroundColor: "{colors.atrasado}"
    textColor: "{colors.sobre-escuro}"
    rounded: "{rounded.pill}"
    padding: "2px 8px"
---

# Design System: SCDA

Fonte da verdade dos valores: `public/assets/css/tokens.css` (claro e escuro) e `public/assets/css/app.css`. Este arquivo descreve **como** usá-los. Em código, use sempre a variável CSS (`var(--acao)`), nunca o hex.

## Overview

**Creative North Star: "A Mesa de Despacho"**

O SCDA é a mesa de despacho de uma diretoria pública pequena: cada demanda chega, recebe bloco, prazo e próxima ação, e sai despachada. O visual é sóbrio e institucional, denso o bastante para caber o dia inteiro numa tela, e calmo o bastante para que a única coisa que chame atenção seja o que vence. A cor não decora: sinaliza (ação em azul-despacho, semáforo de prazo, a bolinha do bloco).

A mesa tem uma gaveta nova: o **Painel de Controle**, um item de menu próprio (decisão do PO em 29/11/2026) para ler o estado do trabalho de relance — contadores, semáforo e filas. Ele segue este mesmo sistema; não é um segundo visual. Escopo e sprint ainda a definir com o PO; não construir sem plano.

Duas situações de uso moldam tudo: no **celular** (360 px, um polegar, entre reuniões) a prioridade é capturar em menos de 60 s e consultar; na **mesa** (≥ 1024 px) é triar, delegar e despachar com menu lateral fixo.

**Key Characteristics:**
- Plano, sem sombras, com camadas tonais: fundo cinza-azulado, superfície branca, bordas finas.
- Um só acento (azul-despacho) para ação; semáforo e paleta de blocos só como sinal, sempre com texto.
- Alvos de toque de 44 px em tudo que se toca.
- Tema claro e escuro automáticos (`prefers-color-scheme`), com os mesmos papéis de cor.
- Português claro e curto nos rótulos.

## Colors

Paleta institucional fria: neutros cinza-azulados, um azul de ação e cores quentes reservadas a prazo.

### Primary
- **Azul-Despacho** (`--acao`): botão principal, item ativo da navegação, chip selecionado, FAB "+ Capturar", opção marcada do segmentado. No escuro vira um azul mais claro; o texto de link usa `--acao-texto`/`--acao-texto-hover`.

### Neutral
- **Fundo de Mesa** (`--fundo`): fundo da página e da barra fixa de Registrar.
- **Papel** (`--superficie`): cartões, campos, nav, topo, formulários de ação.
- **Bordas e divisores** (`--borda`, `--divisor`, `--campo-borda`): contorno de cartão, separação de linhas, contorno de campo (mais escuro, para contraste AA do controle).
- **Tinta** (`--texto` a `--texto-sec`): `--texto` no corpo, `--texto-2/3` em valores secundários, `--texto-sec` em rótulos, metadados e abas inativas.
- **Informação** (`--info-*`): avisos informativos (`.aviso-info`), selo de status, item ativo do menu lateral.

### Sinais de prazo (semáforo)
- **Neutro** (`--neutro-*`): prazo > D-7; "sem prazo" usa borda **tracejada**.
- **Atenção** (`--atencao-*`): D-7 a D-4.
- **Crítico** (`--critico-*`): D-3 até o dia; também o `.alerta` de erro.
- **Atrasado** (`--atrasado`): fundo cheio com texto branco; `--atrasado-texto` para texto vermelho solto (botão de perigo, ação vencida).

### Paleta de blocos
Doze cores `--b1`…`--b12` (claro e escuro), aplicadas só pela classe `.bloco-N` (N = `bloco.paleta`, via `Services\Blocos::classePaleta()`), que define `--bloco`. `.bloco-0` é o neutro de "A classificar". A cor aparece como bolinha de 10 px antes do nome (`.chip-bloco`), nunca como fundo de cartão.

### Named Rules
**The One Accent Rule.** Só o azul-despacho indica ação. Verde, roxo ou rosa nunca são botão: são bloco.
**The Color Never Alone Rule.** Semáforo e bloco sempre vêm com texto ("Atrasada 2 dias", "Contratos"). A cor reforça; o texto informa.
**The Warm Means Deadline Rule.** Amarelo, laranja e vermelho ficam reservados a prazo e perigo. Não usar para destaque decorativo.

## Typography

**Display Font:** Space Grotesk (com Inter, system-ui)
**Body Font:** Inter (com system-ui)

**Character:** Space Grotesk dá voz aos títulos e números (geométrica, técnica, levemente institucional); Inter carrega o corpo com legibilidade em tela pequena. Ambas hospedadas em `public/assets/fonts/` (woff2, subconjunto latin), sem CDN.

### Hierarchy
- **Display** (700, 30px, 1.2): `h1` da página (nome da tela ou título da demanda). Um por tela.
- **Headline** (700, 20px, 1.2): `h2` de seção (Próximo passo, Subtarefas, Linha do tempo).
- **Body** (400, 15px, 1.5): texto, valores de campo, células.
- **Label** (600, 12.5–14px): rótulos de campo, abas da nav (12.5px), rótulo de cartão (`data-rotulo`, 12.5px), selos (12.5px), cabeçalho de tabela (13px).

### Named Rules
**The 12px Floor Rule.** Nenhum texto abaixo de 12 px. A Sprint 2.5 removeu a compressão de 11 px da captura; não reintroduzir para "caber".

## Layout

- **Mobile-first, 360 px.** Um só ponto de quebra principal em **1024 px** (desktop). `768 px` só para a grade de dados do detalhe (3 colunas).
- **Celular (< 1024 px):** topo fino (`.topo`) com marca, Administração (Diretor) e Sair; conteúdo com padding de 16 px e respeito a `env(safe-area-inset-*)`; **barra inferior de 5 abas numa linha** (Hoje, Demandas, Deleguei, Recebi, Blocos), 56 px; **FAB "+ Capturar"** acima da barra (`bottom: 72px + safe-area`); `padding-bottom` de 140 px no conteúdo para nada ficar atrás da barra e do FAB.
- **Desktop (≥ 1024 px):** grade `240px 1fr`, menu lateral fixo com marca, "+ Capturar" no topo do menu e Administração/Sair no rodapé; conteúdo até 1100 px, campos até 640 px.
- **Captura:** no celular é tela cheia — topo, nav e FAB somem (`body:has(.form-captura)`), o "✕" fecha, e o **Registrar fica numa barra fixa no rodapé**, sempre à vista; `scroll-padding-bottom` mantém o campo em foco acima dela.
- **Listas:** tabela no desktop, **cartões no celular** (mesma marcação, `.tabela-cartoes`).
- **Ritmo:** 8 / 12 / 16 / 24 px. Seções do detalhe separadas por divisor e 24 px.

### Named Rules
**The Thumb Zone Rule.** No celular, a ação principal da tela fica ao alcance do polegar e nunca atrás de barra fixa. Teste: `document.elementFromPoint` no centro do botão devolve o próprio botão a 360×800.
**The No Sideways Scroll Rule.** Nenhuma tela rola na horizontal a 360 px. Texto longo (e-mail, protocolo) quebra com `overflow-wrap: anywhere`.

## Elevation & Depth

Plano por padrão. A profundidade vem de camadas tonais (fundo → superfície → borda de 1 px) e não de sombra. A única sombra do sistema é a do FAB no celular (`0 4px 14px rgb(0 0 0 / .25)`), porque ele flutua sobre o conteúdo; no desktop ele vira botão estático, sem sombra.

### Named Rules
**The Flat Desk Rule.** Cartão, campo, painel e menu não têm sombra. Se algo precisa se destacar, use borda, superfície ou o acento — não sombra.

## Shapes

Cantos suavemente arredondados e consistentes: **10px** (`--raio`) em botões, campos, avisos, segmentado e itens de menu; **16px** (`--raio-grande`) em cartões, cartões de lista e painéis de ação; **pílula** (999px) em chips, selos de semáforo/status e FAB. Bordas de 1 px; tracejada só para "sem prazo" e estado vazio.

## Components

### Buttons
- **Primário** (`.botao`): azul-despacho, texto branco, 700, 44 px. Uma ação principal por área.
- **Secundário** (`.botao-sec`): superfície com borda, 600. Ações de apoio e `summary` dos painéis de ação.
- **Perigo** (`.botao-perigo`): contorno e texto vermelhos, fundo transparente; hover com `--critico-fundo`. Sempre num `<form data-confirmar="…">` (o `confirmar.js` pede confirmação) e com o nome do item em `.sr-only` ("Excluir<span class="sr-only"> Contratos</span>"). Nunca estilo primário para excluir.
- **Desabilitado:** `--desabilitado-fundo` / `--desabilitado-texto`.
- **Foco:** contorno de 3 px `--acao-borda`, offset 2 px, em todo elemento focável.

### Chips (filtros)
- **Estilo:** pílula com borda, superfície, 44 px, 600 (`.chips a`).
- **Ativo:** `aria-current="page"`, fundo azul-despacho, texto branco. Usado para filtros de lista (Todas / Internos / Externos).

### Selos (semáforo e status)
- **Semáforo** (`.sem .sem-*`): pílula de 12.5px/600 com o nível em texto. A classe vem pronta do servidor (`prazo_classe`); a view nunca calcula nível.
- **Status** (`.selo-status`): pílula informativa azul-clara.

### Cards / Containers
- **Cartão** (`.cartao`): superfície, borda, 16px de raio, 16px de padding.
- **Tabela-cartões** (`.tabela-cartoes`): `<table>` normal no desktop; abaixo de 1024 px cada `<tr>` vira cartão e cada `<td data-rotulo="…">` mostra o rótulo à esquerda (96 px). A primeira célula é o título, sem rótulo. Células vazias somem (`td:empty`), por isso **nenhum espaço ou quebra de linha dentro de `<td>` que pode ficar vazio**. Ações em `<td data-rotulo="">` (sem rótulo).
- **Estado vazio** (`.vazio`): caixa tracejada, centralizada, com frase que orienta o próximo passo.

### Inputs / Fields
- **Campo** (`.campo` > `label` + controle): borda `--campo-borda`, 10px, 44 px de altura; textarea 88 px.
- **Checkbox/radio:** 20 px com `accent-color`, sempre em `<p><label class="opcao-linha"><input …> Texto</label></p>` — **nunca** dentro de `.campo` (que estica o controle).
- **Segmentado** (`.segmentado`): 2–4 opções exclusivas (ex.: prazo Data definida / Sem prazo / A definir) com rádios reais por baixo, dentro de `<fieldset class="campo">` com `<legend>`. Marcado = azul-despacho; foco visível também no item marcado.
- **Filtros** (`.form-filtros`): campos lado a lado que quebram linha, botão Filtrar alinhado embaixo.

### Navigation
- **Celular:** barra inferior de 5 abas (`.nav`), ativa com texto azul e traço de 3 px no topo; topo fino (`.topo`) para marca, Administração e Sair.
- **Desktop:** menu lateral de 240 px, item ativo com fundo `--info-fundo`.
- **Painel de Controle (novo, PO 29/11/2026):** entra como item de menu próprio; posição e conteúdo a definir no plano da sprint que o trouxer. No celular, a barra já tem 5 abas: não acrescentar uma 6ª sem decidir com o PO o que sai ou se vai para o topo.

### Painel de ação (signature)
`<details class="painel-acao">` com `<summary class="botao-sec">`: ações menos frequentes do detalhe (Mudar status, "Feito, definir o próximo", Adicionar subtarefa) ficam fechadas até o toque, para a tela de leitura não virar um formulário longo.

### Trilha de status
Texto com separador "›" e o status atual em negrito azul (`.trilha-status`). Não usar caixas/bordas: parecem botões e não são clicáveis.

## Do's and Don'ts

### Do:
- **Do** usar só variáveis de `tokens.css` e classes existentes antes de criar CSS novo; reusar `.tabela-cartoes`, `.segmentado`, `.chips`, `.painel-acao`, `.botao-perigo`, `.vazio`, `.aviso-info`.
- **Do** manter todo alvo tocável com ≥ 44 px (inclusive a marca do topo e o "✕").
- **Do** mostrar valores legíveis: rótulos vêm de constantes do Service (`StatusDemanda::ROTULOS`, `Demandas::ROTULOS_ORIGEM`, `Usuarios::ROTULOS_PAPEL`, `Demandas::valorLegivel`) — nunca código de enum, id ou nome de coluna na tela.
- **Do** receber da view valores prontos (`prazo_rotulo`, `prazo_classe`, `acao_vencida`); regra de prazo e data fica no Service/Controller.
- **Do** escapar todo dado dinâmico com `e()` e manter `_csrf` em todo POST.
- **Do** ver cada tela nova a 360×800 e 1440×900, claro e escuro, antes de dizer pronto (medição: sem rolagem lateral e nenhum controle < 44 px fora de texto/tabela).
- **Do** usar `.aviso-info` para orientação e `.alerta` só para erro.

### Don't:
- **Don't** usar `style=`, `onclick=`, `onsubmit=` ou `<script>` inline: a CSP bloqueia. Cor de bloco só por `.bloco-N`.
- **Don't** colocar nada fixo no rodapé do celular que cubra a ação principal; nav + FAB + barra precisam ser medidos juntos.
- **Don't** usar sombra para hierarquia (só o FAB tem).
- **Don't** usar cor sem texto, nem cores de bloco como cor de ação.
- **Don't** baixar fonte de 12 px para caber; quebre a linha ou recolha em `<details>`.
- **Don't** pôr radio/checkbox dentro de `.campo`, nem depender de `display` para esconder: `[hidden]` tem `!important`.
- **Don't** deixar Excluir sem `data-confirmar` nem permitir excluir o bloco "A classificar".
- **Don't** adicionar gamificação (pontos, badges, ranking) nem dado de paciente/ouvidoria em exemplos.
- **Don't** editar os mockups de `tela/`; eles são referência.
