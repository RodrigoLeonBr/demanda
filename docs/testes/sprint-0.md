# Sprint 0 — registro de testes

Saída de `docker exec scda-web php tests/run.php`: 22 teste(s), 0 falha(s) em 28/11/2026

| História | Critério | Como verifiquei | Resultado | Data |
|---|---|---|---|---|
| US-001 | raiz responde pelo front controller | `curl` no container: GET `/` = 200 | ok | 28/11/2026 |
| US-001 | .env fora do git e lido no servidor | `git check-ignore -v .env` → `.gitignore:1:.env .env`; `test_us001_env_le_arquivo_env` na suite | ok | 28/11/2026 |
| US-001 | deploy rsync em homologação | **adiado para o S8** (homologação = Docker local) | adiado | 28/11/2026 |
| US-002 | migração idempotente e registrada | `test_us002_*` na suite | ok | 28/11/2026 |
| US-058 | documento_indice com FULLTEXT | `test_us058_*` na suite | ok | 28/11/2026 |
| US-075 | shell a 360 px, claro | viewport 360×800, `scrollWidth` 360, `h1` com `font-family` iniciando em Space Grotesk, barra inferior com 5 destinos, Capturar visível sem rolar, fundo `rgb(243, 245, 247)` | ok | 28/11/2026 |
| US-075 | shell a 360 px, escuro | fundo `rgb(15, 22, 30)`, fontes Inter e Space Grotesk carregadas, nenhum recurso com status ≥ 400 | ok | 28/11/2026 |
| US-075 | desktop 1.440 px, claro e escuro | 1440 px: menu lateral sticky, marca SCDA visível, Hoje com `aria-current` | ok | 28/11/2026 |
| RNF-01 | cabeçalhos de segurança | `curl -sI` em HTTP: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Content-Security-Policy: default-src 'self'`, sem `Strict-Transport-Security` | ok | 28/11/2026 |
| RNF-11 | foco visível com 3 px | regra `:focus-visible { outline: 3px solid }` em `public/assets/css/app.css`; Tab injetado pela automação não moveu o foco (teclado real não exercido) | regra no CSS; teclado real não exercido | 28/11/2026 |