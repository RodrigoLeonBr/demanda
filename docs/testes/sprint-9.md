# Sprint 9 — registro (ponte MCP + OAuth)

Suíte em 11/12/2026, branch `sprint-9-ponte-mcp`: `263 teste(s), 0 falha(s)`.

Spec: `docs/superpowers/specs/2026-12-11-ponte-mcp-design.md`. Plano: `docs/superpowers/plans/2026-12-11-sprint-9-ponte-mcp.md`. Testes novos em `tests/OAuthTest.php`, `tests/McpTest.php` e `tests/McpFerramentasTest.php`.

## Critérios

### OAuth

| Dado | Quando | Então |
|---|---|---|
| cliente MCP sem configuração | pede `/.well-known/oauth-protected-resource` e `/.well-known/openid-configuration` | recebe os metadados com issuer `<base>`, PKCE S256 e `authorization_response_iss_parameter_supported` |
| usuário sem sessão | abre `/oauth/autorizar` | vai ao `/login` e volta à mesma autorização, sem redirecionamento aberto |
| usuário logado | autoriza na tela de consentimento | volta ao `redirect_uri` com `code`, `state` e `iss` (página 200 com header `Refresh`) |
| `redirect_uri` loopback do `claude-code` | vem com userinfo, barra invertida, fragmento ou nova linha | é recusado; só passa `http://localhost:<porta>/…` pela regex estrita |
| pedido de autorização com `plain` ou sem PKCE | chega a `/oauth/autorizar` | recusado; só S256 |
| código emitido | é trocado com `code_verifier` errado, depois de 10 min ou com outro `redirect_uri` | `invalid_grant` |
| código já usado | é trocado de novo | recusado e os tokens dessa autorização (`codigo_id`) são revogados |
| refresh válido | é trocado | sai novo par; o antigo fica `trocado_em` |
| refresh já trocado | é usado de novo | a família inteira é revogada |
| senha redefinida ou usuário inativo | o cliente usa access, refresh ou troca código | todos recusados; a conexão cai |
| usuário Consulta | pede `ler escrever` | recebe só `ler`; o escopo efetivo é sempre o gravado ∩ papel atual |

### MCP (`POST /mcp`)

| Dado | Quando | Então |
|---|---|---|
| sem token ou token inválido | chama `/mcp` | 401 com `WWW-Authenticate: Bearer resource_metadata="…"` |
| token só `ler` | chama ferramenta de escrita | 403 com `error="insufficient_scope", scope="escrever"` |
| mais de 60 chamadas no minuto | chama de novo | 429 |
| versão 2026-07-28, 2025-11-25 ou 2025-06-18 | `initialize` | 200 com `Mcp-Session-Id` inerte; versão desconhecida → 400 com as suportadas |
| `notifications/initialized` | chega | 202 sem corpo |
| JSON inválido / envelope inválido / `id` que não é int nem string / params errados | chega | `-32700` / `-32600` / `-32600` / `-32602`; método desconhecido → 404 `-32601` |
| `GET /mcp` | chega | 405 |

### Ferramentas (16: 8 de leitura, 8 de escrita)

| Dado | Quando | Então |
|---|---|---|
| Servidor com um bloco | `listar_demandas`, `ver_demanda`, `painel_do_dia` | só vê o bloco dele; restrita só para o Diretor; privada só para quem pode vê-la na tela |
| demanda, subtarefa, delegação ou reunião fora do alcance | qualquer ferramenta | `isError` "… não encontrada" (não revela que existe) |
| argumento fora do schema (campo a mais, tipo ou enum errado) | `tools/call` | `isError` com mensagem pt-BR, nada gravado |
| escrita válida | `criar_demanda`, `atualizar_demanda`, `criar_subtarefa`, `concluir_subtarefa`, `delegar`, `cobrar_delegacao`, `marcar_reuniao`, `remarcar_reuniao` | grava `movimentacao` com `origem = 'mcp'`; o histórico mostra "via Claude" |
| regra de negócio violada | escrita | `isError` com a mensagem do Service |

### Telas e retenção

| Dado | Quando | Então |
|---|---|---|
| qualquer papel | abre `/conexoes` | vê as próprias conexões e revoga com `confirmar.js`; o Diretor vê e revoga as de todos |
| `Retencao::expurgar` | roda | apaga `mcp_log`, `oauth_codigo` e `oauth_token` vencidos há mais de 12 meses |

## Conferido à mão

- Telas de consentimento e Conexões a 360 px (tema escuro) e no desktop. "Conexões" entrou no topo do celular; o topo do Diretor cabe em 360 px.
- Ponta a ponta pelo Apache em `:8083`, com token temporário: `initialize` 200 com `Mcp-Session-Id`; `tools/list` com 16 ferramentas; `tools/call listar_blocos` ok; escrita com escopo `ler` → 403; sem token → 401; `/.well-known/openid-configuration` → 200.
- Bug achado nesse teste e corrigido (`db9cd9f`): o PHP forçava 401 ao enviar `WWW-Authenticate`, e o 403 de escopo saía como 401. `Resposta::enviar` agora define o status depois dos cabeçalhos.

## Pendente

- **Precisa do usuário (local):** fluxo OAuth real com o Claude Code: `claude mcp add --transport http scda-local http://localhost:8083/mcp --client-id claude-code`, login, autorizar, usar ferramentas e revogar em `/conexoes`.
- **Homologação:** conector no claude.ai (web e app do celular) contra `https://radl.com.br/demanda/mcp`, com client_id `claude-ai` nas configurações avançadas. Conferir no HostGator que `/demanda/.well-known/*` chega ao PHP e que o `Authorization` passa (`.htaccess`). Se o claude.ai exigir DCR/CIMD, abrir item.
- **Decisões do PO** (regras que já existem na tela; a ponte não mudou):
  - (a) quem pode editar o bloco consegue tornar privada a demanda pública de outra pessoa;
  - (b) nível só leitura no bloco consegue delegar e marcar reunião (`Delegacoes::criar` e `Reunioes::criar` checam ver, não editar);
  - (c) o destinatário de uma delegação vê o título de demanda privada.
