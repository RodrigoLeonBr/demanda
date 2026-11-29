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

<!-- impeccable:design-map -->
Name: SCDA
Colors: primary: acao #1D4E89; neutral: fundo #F3F5F7; signal: atencao-fundo #FEF3C7; neutral: superficie #FFFFFF; neutral: borda #DDE2E7; neutral: texto #142130; neutral: texto-sec #4A5766 (+4 more in the sidecar)
Fonts: Space Grotesk (display, headline); Inter (body, label)
Spacing: xs 8px, sm 12px, md 16px, lg 24px, toque 44px
Radius: md 10px, lg 16px, pill 999px
North Star: "A Mesa de Despacho"
Rules:
- The One Accent Rule. Só o azul-despacho indica ação.
- The Color Never Alone Rule. Semáforo e bloco sempre vêm com texto ("Atrasada 2 dias", "Contratos").
- The Warm Means Deadline Rule. Amarelo, laranja e vermelho ficam reservados a prazo e perigo.
- The 12px Floor Rule. Nenhum texto abaixo de 12 px.
- The Thumb Zone Rule. No celular, a ação principal da tela fica ao alcance do polegar e nunca atrás de barra fixa.
- The No Sideways Scroll Rule. Nenhuma tela rola na horizontal a 360 px.
- The Flat Desk Rule. Cartão, campo, painel e menu não têm sombra.
Don't:
- Don't usar `style=`, `onclick=`, `onsubmit=` ou `<script>` inline: a CSP bloqueia.
- Don't colocar nada fixo no rodapé do celular que cubra a ação principal; nav + FAB + barra precisam ser medidos juntos.
- Don't usar sombra para hierarquia (só o FAB tem).
- Don't usar cor sem texto, nem cores de bloco como cor de ação.
- Don't baixar fonte de 12 px para caber; quebre a linha ou recolha em `<details>`.
- Don't pôr radio/checkbox dentro de `.campo`, nem depender de `display` para esconder: `[hidden]` tem `!important`.
- Don't deixar Excluir sem `data-confirmar` nem permitir excluir o bloco "A classificar".
- Don't adicionar gamificação (pontos, badges, ranking) nem dado de paciente/ouvidoria em exemplos.
- Don't editar os mockups de `tela/`; eles são referência.
- Don't usar `--inverso` ou cor de bloco em botão; nem vermelho/laranja/amarelo numa cor de bloco nova.
- Don't seguir a especificação onde a tabela de divergências diz outra coisa; ponto ainda aberto vai para o PO.
Map: public/assets/css/tokens.css
Map: public/assets/css/app.css
Map: tela/
Map: docs/superpowers/plans/2026-11-28-roadmap-fase1.md
Map: AGENTS.md
Map: public/assets/fonts/
Full: .impeccable/design-full.md (read a section when you need its detail)
