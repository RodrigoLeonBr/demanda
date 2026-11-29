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
  inverso: "#142130"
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

### Referência visual e divergências
A especificação de interface (`tela/SCDA · Especificação de interface.pdf`, 20 telas × celular/desktop × claro/escuro) e os mockups de `tela/` são a referência de **composição**. Este arquivo vale sobre eles onde a Sprint 2.5 mediu e corrigiu. Divergências conhecidas, que não se resolvem sozinho:

| Ponto | Especificação | Regra aqui | Situação |
|---|---|---|---|
| Rótulos pequenos | 11–12,5 px | piso de 12 px | decidido (Sprint 2.5) |
| Largura do celular | desenhado a 390 px | projeto e teste a 360 px | decidido (CLAUDE.md) |
| Bordas de controle | 3:1 contra o fundo | botão secundário, chip e atalho de data usam `--campo-borda` | decidido (29/11/2026) |
| Administração no celular | pelo avatar na tela Hoje | link no `.topo` | decidido na Sprint 2.5 |
| Janela estreita no desktop (768–1023 px) | menu lateral vai para o topo | barra inferior do celular | perguntar ao PO antes de mudar |
| Painel de Controle | não existe na especificação | item de menu novo | escopo a definir com o PO |

## Telas no código (29/11/2026)

O sistema acima vale para a tela que já existe. A Fase 1 local está no ar. O que o navegador abre hoje:

| Rota | Sprint | No ar |
|---|---|---|
| `/login`, `/senha/pedir`, `/senha/nova` | 1 | login, bloqueio e redefinição de senha |
| `/` | 3 e 6 | Painel do Dia; Reunião de hoje só quando há reunião agendada |
| `/demandas`, `/demandas/nova`, `/demandas/{id}` | 2, 4 e 5 | captura, detalhe, lista com abas, delegações e anexos |
| `/deleguei`, `/recebi` | 4 | cobrança e resposta |
| `/reunioes` | 6 | lista, modo reunião e ata |
| `/admin`, `/admin/parametros`, `/admin/log`, `/admin/roteiros` | 1 e 7 | cadastros, parâmetros, log, Operação e Integrações |
| `/blocos`, `/usuarios`, `/pessoas` | 1 e 5 | cadastros; o bloco mostra abertas, atrasadas, travadas e esforço |

Os blocos "Itens do Hoje" mais abaixo descrevem o Painel que já está em `/`. O Painel de Controle continua sem sprint.

Tela nova ou revisão visual da sprint ativa passa pela skill **Impeccable** (v4.12.0, no Cursor e no Claude), em modo Operate: ela critica e dá o acabamento em cima deste sistema. O mundo visual já é "A Mesa de Despacho"; a skill não o troca. Como chamar: `AGENTS.md`.

## Colors

Paleta institucional fria: neutros cinza-azulados, um azul de ação e cores quentes reservadas a prazo.

### Primary
- **Azul-Despacho** (`--acao`): botão principal, item ativo da navegação, chip selecionado, FAB "+ Capturar", opção marcada do segmentado. No escuro vira um azul mais claro; o texto de link usa `--acao-texto`/`--acao-texto-hover`.

### Neutral
- **Fundo de Mesa** (`--fundo`): fundo da página e da barra fixa de Registrar.
- **Papel** (`--superficie`): cartões, campos, nav, topo, formulários de ação.
- **Bordas e divisores** (`--borda`, `--divisor`, `--campo-borda`): contorno de cartão, separação de linhas, contorno de campo (mais escuro, para contraste AA do controle).
- **Tinta** (`--texto` a `--texto-sec`): `--texto` no corpo, `--texto-2` e `--texto-3` em valores secundários, `--texto-sec` em rótulos, metadados e abas inativas.
- **Informação** (`--info-*`): avisos informativos (`.aviso-info`), selo de status, item ativo do menu lateral.
- **Inverso** (`--inverso` + `--sobre-escuro`): aba selecionada (abas de status com contagem) e faixa de destaque (ex.: a reunião do dia no Hoje). No escuro vira `#5F6F84`. Não é cor de ação: nunca em botão.

### Sinais de prazo (semáforo)
- **Neutro** (`--neutro-*`): prazo > D-7; "sem prazo" usa borda **tracejada**.
- **Atenção** (`--atencao-*`): D-7 a D-4.
- **Crítico** (`--critico-*`): D-3 até o dia; também o `.alerta` de erro.
- **Atrasado** (`--atrasado`): fundo cheio com texto branco; `--atrasado-texto` para texto vermelho solto (botão de perigo, ação vencida).
- **No escuro** os pares (fundo/texto) são: neutro `#232D38`/`#BCC6D1`, atenção `#332709`/`#F4D47C`, crítico `#3A2113`/`#FDBA8C`, atrasado `#B42323`/`#FFFFFF`. Já estão em `tokens.css`; não redefinir por tela.
- O semáforo tem **4 níveis** (decisão do PO): neutro > D-7, atenção D-7..D-4, crítico D-3..hoje, atrasado. O nível vem do Service (`Services\Semaforo::nivel()` a partir da Sprint 3).

### Paleta de blocos
Doze cores `--b1`…`--b12` (claro e escuro), aplicadas só pela classe `.bloco-N` (N = `bloco.paleta`, via `Services\Blocos::classePaleta()`), que define `--bloco`. `.bloco-0` é o neutro de "A classificar". A cor aparece como bolinha de 10 px antes do nome (`.chip-bloco`), nunca como fundo de cartão. A paleta **não tem vermelho, laranja nem amarelo**, para o bloco nunca competir com o semáforo; uma cor nova de bloco segue a mesma regra.

### Named Rules
**The One Accent Rule.** Só o azul-despacho indica ação. Verde, roxo ou rosa nunca são botão: são bloco.
**The Color Never Alone Rule.** Semáforo e bloco sempre vêm com texto ("Atrasada 2 dias", "Contratos"). A cor reforça; o texto informa.
**The Warm Means Deadline Rule.** Amarelo, laranja e vermelho ficam reservados a prazo e perigo. Não usar para destaque decorativo.

## Typography

**Display Font:** Space Grotesk (com Inter, system-ui)
**Body Font:** Inter (com system-ui)

**Character:** Space Grotesk dá voz aos títulos e aos **números em destaque** (contadores do Hoje, contagem de abas, "D-3"); Inter carrega corpo, formulários e tabelas com legibilidade em tela pequena. Números em coluna usam `font-variant-numeric: tabular-nums`. Ambas hospedadas em `public/assets/fonts/` (woff2, subconjunto latin), sem CDN.

### Hierarchy
- **Display** (700, 30px, 1.2): `h1` da página (nome da tela ou título da demanda). Um por tela.
- **Headline** (700, 20px, 1.2): `h2` de seção (Próximo passo, Subtarefas, Linha do tempo).
- **Body** (400, 15px, 1.5): texto, valores de campo, células.
- **Label** (600, 12.5–14px): rótulos de campo, abas da nav (12.5px), rótulo de cartão (`data-rotulo`, 12.5px), selos (12.5px), cabeçalho de tabela (13px).

### Named Rules
**The 12px Floor Rule.** Nenhum texto abaixo de 12 px. A Sprint 2.5 removeu a compressão de 11 px da captura; não reintroduzir para "caber". A especificação desenha rótulos de 11 px: aqui eles ficam com 12 px.

## Layout

- **Mobile-first, 360 px.** Um só ponto de quebra principal em **1024 px** (desktop). `768 px` só para a grade de dados do detalhe (3 colunas).
- **Celular (< 1024 px):** topo fino (`.topo`) com marca, Administração (Diretor) e Sair; conteúdo com padding de 16 px e respeito a `env(safe-area-inset-*)`; **barra inferior de 5 abas numa linha** (Hoje, Demandas, Deleguei, Recebi, Blocos), 56 px; **FAB "+ Capturar"** acima da barra (`bottom: 72px + safe-area`); `padding-bottom` de 140 px no conteúdo para nada ficar atrás da barra e do FAB.
- **Desktop (≥ 1024 px):** grade `240px 1fr`, menu lateral fixo com marca, "+ Capturar" no topo do menu e Administração/Sair no rodapé; conteúdo até 1600 px com padding 28px 32px (mockup), para aproveitar monitor wide, campos até 640 px.
- **Captura:** no celular é tela cheia — topo, nav e FAB somem (`body:has(.form-captura)`), o "✕" fecha, e o **Registrar fica numa barra fixa no rodapé**, sempre à vista; `scroll-padding-bottom` mantém o campo em foco acima dela.
- **Listas:** tabela no desktop, **cartões no celular** (mesma marcação, `.tabela-cartoes`). No desktop, tabela larga pode rolar na horizontal **dentro do próprio contêiner**, nunca a página.
- **Ritmo:** 8 / 12 / 16 / 24 px. Seções do detalhe separadas por divisor e 24 px.
- **Composições de desktop da especificação** (usar ao construir cada tela, não antes):
  - **Hoje:** duas colunas (prioridades e próximos 7 dias à esquerda; reunião, cobranças e travadas à direita), busca no cabeçalho. Contadores numa faixa no topo.
  - **Nova demanda:** campos lado a lado e barra de ação no rodapé do formulário (Registrar à direita).
  - **Detalhe:** coluna principal (status, próximo passo em `.cartao-destaque`, subtarefas, linha do tempo) + coluna lateral (dados, delegações, anexos), em `.detalhe-colunas`; cada seção é um `.cartao`. No celular, uma coluna com a linha do tempo por último (`order`). Cabeçalho `.cabeca-pagina`: título à esquerda, selo de status e "Editar dados" à direita.
  - **Cabeçalho de página** (`.cabeca-pagina`, 29/11/2026): título e subtítulo à esquerda, ações (Exportar CSV, Salvar) à direita; quebra linha no celular.
  - **Formulários de edição:** duas colunas (`.form-colunas`, `.campo-largo` ocupa a linha), Salvar no cabeçalho da tela no desktop (`.so-desktop`, `form="…"`) e no fim do formulário no celular (`.so-celular`). Ex.: `/demandas/{id}/editar`.
  - **Login:** painel institucional à esquerda, formulário à direita; no celular, só o formulário com a marca e o aviso de "adicionar à tela inicial".
  - **Modo reunião:** tela cheia, sem menu lateral nem barra inferior.
- No celular, toda composição de duas colunas vira uma coluna na ordem de leitura: o que vence primeiro vem primeiro.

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
- **Secundário** (`.botao-sec`): superfície com borda `--campo-borda` (3:1, WCAG 1.4.11), 600. Ações de apoio e `summary` dos painéis de ação.
- **Perigo** (`.botao-perigo`): contorno e texto vermelhos, fundo transparente; hover com `--critico-fundo`. Sempre num `<form data-confirmar="…">` (o `confirmar.js` pede confirmação) e com o nome do item em `.sr-only` ("Excluir<span class="sr-only"> Contratos</span>"). Nunca estilo primário para excluir.
- **Desabilitado:** `--desabilitado-fundo` / `--desabilitado-texto`.
- **Foco:** contorno de 3 px `--acao-borda`, offset 2 px, em todo elemento focável.

### Chips (filtros)
- **Estilo:** pílula com borda `--campo-borda`, superfície, 44 px, 600 (`.chips a`).
- **Ativo:** `aria-current="page"`, fundo azul-despacho, texto branco. Usado para filtros de lista (Todas / Internos / Externos).

### Abas de status (Demandas)
Abas com contagem (`.abas-status`, número em `.contagem`), selecionada em azul-despacho com `aria-current="page"` (29/11/2026: `--inverso` fica fora de controles clicáveis). A contagem vem do Service já filtrada por bloco e sem `restrita_diretor` para quem não é Diretor. No celular, rolam dentro da própria faixa, nunca a página. Itens urgentes (atrasado, crítico) aparecem no topo da lista.

### Selos (semáforo e status)
- **Semáforo** (`.sem .sem-*`): pílula de 12.5px/600 com o nível em texto. A classe vem pronta do servidor (`prazo_classe`); a view nunca calcula nível.
- **Status** (`.selo-status`): pílula informativa azul-clara.
- **Restrita** (`restrita_diretor = 1`): ícone de cadeado antes do título, com texto acessível "Restrita ao Diretor". Só o Diretor chega a ver.
- **Contagem na navegação:** número de pendências junto do item (ex.: cobranças em Deleguei), pílula pequena com o número em texto e `aria-label` completo ("3 cobranças pendentes"). Só contagem que pede ação; nada de contador decorativo.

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
- **Celular:** barra inferior (`.nav`) com Hoje, Demandas, Deleguei, Recebi, Reuniões e Blocos; item ativo com texto azul e traço de 3 px no topo; topo fino (`.topo`) para marca, Administração e Sair.
- **Desktop:** menu lateral de 240 px, item ativo com fundo `--info-fundo`.
- **Painel de Controle (novo, PO 29/11/2026):** entra como item de menu próprio; posição e conteúdo a definir com o PO. A barra do celular já tem seis destinos: não acrescentar um sétimo sem decidir o que sai ou se vai para o topo.

### Painel de ação (signature)
`<details class="painel-acao">` com `<summary class="botao-sec">`: ações menos frequentes do detalhe (Mudar status, "Feito, definir o próximo", Adicionar subtarefa) ficam fechadas até o toque, para a tela de leitura não virar um formulário longo.

### Trilha de status
Texto com separador "›" e o status atual em negrito azul (`.trilha-status`). Não usar caixas/bordas: parecem botões e não são clicáveis.

### Linha do tempo
Somente leitura (vem de `movimentacao`, append-only): data dd/mm/aaaa, quem, o quê. Nenhum botão de editar ou apagar.

### Itens do Hoje
- **Próxima ação feita:** o texto fica riscado e esmaecido, com o estado também em texto ("feita"), e oferece definir a próxima.
- **Travada** (parada há mais de 3 dias): mostra os dias parada e a ação "Definir próxima ação".
- **Cobrar:** registrar a cobrança é informar a próxima data; a tela mostra só a nova data e a movimentação guarda o registro. Rótulos `Cobrar hoje` / `Vencida N dia(s)`.
- Prioridades: no máximo 5 na tela (limite fixo da especificação).

## Do's and Don'ts

### Do:
- **Do** usar só variáveis de `tokens.css` e classes existentes antes de criar CSS novo; reusar `.tabela-cartoes`, `.segmentado`, `.chips`, `.painel-acao`, `.botao-perigo`, `.vazio`, `.aviso-info`.
- **Do** passar tela nova ou revisão visual pela skill Impeccable (modo Operate), sem criar um segundo visual.
- **Do** manter todo alvo tocável com ≥ 44 px (inclusive a marca do topo e o "✕").
- **Do** mostrar valores legíveis: rótulos vêm de constantes do Service (`StatusDemanda::ROTULOS`, `Demandas::ROTULOS_ORIGEM`, `Usuarios::ROTULOS_PAPEL`, `Demandas::valorLegivel`) — nunca código de enum, id ou nome de coluna na tela.
- **Do** receber da view valores prontos (`prazo_rotulo`, `prazo_classe`, `acao_vencida`); regra de prazo e data fica no Service/Controller.
- **Do** escapar todo dado dinâmico com `e()` e manter `_csrf` em todo POST.
- **Do** ver cada tela nova a 360×800 e 1440×900, claro e escuro, antes de dizer pronto (medição: sem rolagem lateral e nenhum controle < 44 px fora de texto/tabela).
- **Do** usar `.aviso-info` para orientação e `.alerta` só para erro.
- **Do** dar a todo estado de tela as três versões que a especificação pede quando houver: normal, erro e bloqueado/vazio (ex.: login com bloqueio após 5 tentativas por 15 min).
- **Do** manter contraste AA nos dois temas: 4,5:1 para texto, 3:1 para borda de controle e foco. Cor nova só com o par conferido nos dois temas.

### Don't:
- **Don't** usar `style=`, `onclick=`, `onsubmit=` ou `<script>` inline: a CSP bloqueia. Cor de bloco só por `.bloco-N`.
- **Don't** colocar nada fixo no rodapé do celular que cubra a ação principal; nav + FAB + barra precisam ser medidos juntos.
- **Don't** usar sombra para hierarquia (só o FAB tem).
- **Don't** usar cor sem texto, nem cores de bloco como cor de ação.
- **Don't** baixar fonte de 12 px para caber; quebre a linha ou recolha em `<details>`.
- **Don't** pôr radio/checkbox dentro de `.campo`, nem depender de `display` para esconder: `[hidden]` tem `!important`.
- **Don't** deixar Excluir sem `data-confirmar` nem permitir excluir o bloco "A classificar".
- **Don't** adicionar gamificação (pontos, badges, ranking) nem dado de paciente/ouvidoria em exemplos.
- **Don't** editar os mockups de `tela/`; eles são referência. Os nomes, números e órgãos que aparecem neles são ilustrativos: não copiar para seeds nem textos.
- **Don't** usar `--inverso` ou cor de bloco em botão; nem vermelho/laranja/amarelo numa cor de bloco nova.
- **Don't** seguir a especificação onde a tabela de divergências diz outra coisa; ponto ainda aberto vai para o PO.
