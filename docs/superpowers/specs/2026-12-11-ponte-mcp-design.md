# Sprint 9 — Ponte MCP (SCDA no chat do Claude)

Aprovado pelo PO em 11/12/2026. Mudança nova, fora da Fase 1 original. Atualizado no fim da sprint para refletir o que foi construído (registro em `docs/testes/sprint-9.md`).

## Objetivo

Operar demandas a partir de um chat com LLM (Claude no celular, web, Desktop e Code): criar demanda, mudar status, definir próxima ação, consultar, criar e concluir subtarefas, delegar e cobrar, marcar e remarcar reunião. A identificação é o login do próprio SCDA, via OAuth.

## Decisões do PO (11/12/2026)

| Tema | Decisão |
|---|---|
| Cliente | Celular já na primeira entrega, portanto OAuth 2.1 desde o início |
| Restritas e privadas | Saem pela ponte com as mesmas regras da tela (`Demandas::filtroVisivel`) |
| `canal_origem` | Continua obrigatório; o LLM pergunta a origem real. Sem mudança no ENUM. A movimentação registra "via Claude" |
| Quem usa | Diretor e Servidor com escopo `ler` e `escrever`; Consulta só `ler` |

## Arquitetura

O SCDA é servidor de autorização OAuth e servidor de recurso MCP ao mesmo tempo. Tudo passa pelo front controller (`public/index.php`); só requisição/resposta, sem daemon, compatível com o HostGator.

```
cliente MCP
  POST /mcp sem token        → 401 + WWW-Authenticate: Bearer resource_metadata="<base>/.well-known/oauth-protected-resource"
  GET  /.well-known/oauth-protected-resource   (RFC 9728)
  GET  /.well-known/openid-configuration       (metadados do servidor OAuth)
  GET  /oauth/autorizar      → login do SCDA, se preciso → tela de consentimento
  POST /oauth/autorizar      → redirect_uri?code=…&state=…
  POST /oauth/token          → authorization_code (+PKCE) ou refresh_token
  POST /mcp  Authorization: Bearer …   → Services\Mcp → Services existentes
```

`<base>` vem de config (`APP_URL`): `http://localhost:8083` no local e `https://radl.com.br/demanda` em produção.

### Descoberta em subdiretório

Em produção o app fica em `/demanda/`. Pela RFC 8414, `/.well-known/oauth-authorization-server` ficaria na raiz do domínio, fora do app. Por isso:

- o 401 aponta `resource_metadata` direto para `<base>/.well-known/oauth-protected-resource`;
- o issuer é `<base>`, e os metadados do servidor de autorização são servidos em `<base>/.well-known/openid-configuration`, que a especificação MCP obriga o cliente a tentar. A mesma resposta também sai em `<base>/.well-known/oauth-authorization-server`, sem custo.

A regra do `.htaccess` (`!-f` → `index.php`) já leva `/.well-known/...` ao front controller. Conferir no deploy que o HostGator não intercepta `.well-known` (AutoSSL usa `/.well-known/acme-challenge`, que não conflita).

## Protocolo MCP

- Transporte Streamable HTTP, só POST, resposta `application/json` (sem SSE). `GET /mcp` → 405.
- Versões aceitas: 2026-07-28, 2025-11-25 e 2025-06-18. Para as anteriores a 2026-07-28 o servidor atende o handshake `initialize` e devolve `Mcp-Session-Id` inerte (o servidor não guarda estado). Versão desconhecida → 400 com a lista das suportadas. Na implementação, registrar em `mcp_log` a versão que o claude.ai envia e ajustar se preciso.
- Métodos: `initialize`, `notifications/initialized` (202), `ping`, `tools/list`, `tools/call`. Outro método → 404 com JSON-RPC `-32601`.
- Sem resources, prompts, sampling ou subscriptions.

## OAuth

- OAuth 2.1, authorization code com PKCE S256 obrigatório; `plain` é recusado.
- Clientes pré-cadastrados em `oauth_cliente` pela migração (seed). Sem registro dinâmico (DCR, obsoleto na especificação) e sem CIMD. Se o claude.ai exigir um dos dois na prática, entra nesta mesma sprint.
  - `claude-ai`: redirect `https://claude.ai/api/mcp/auth_callback`. O client_id é informado nas configurações avançadas do conector no claude.ai.
  - `claude-code`: redirect `http://localhost` com qualquer porta (loopback, RFC 8252), aceito só por regex estrita: sem userinfo, barra invertida, fragmento ou nova linha. Comparação exata nos demais casos.
  - Clientes públicos, sem segredo.
- O código de autorização vale 10 minutos, tem uso único e fica amarrado a cliente, `redirect_uri`, usuário, escopo e `code_challenge`. Código reusado revoga os tokens emitidos a partir dele (a família é `oauth_token.codigo_id`).
- Tokens opacos (`random_bytes(32)`, base64url). O banco guarda só o SHA-256.
  - access: 1 hora;
  - refresh: 30 dias, rotativo. Usar um refresh já trocado revoga a família inteira (todos os tokens com o mesmo `codigo_id`).
- Escopos: `ler`, `escrever`. Consulta pedindo `escrever` recebe só `ler`. Sem escopo pedido = `ler escrever` para Diretor e Servidor. A cada uso, o escopo efetivo é o escopo gravado ∩ o que o papel atual permite (rebaixar o papel corta a escrita na hora).
- Os metadados anunciam `authorization_response_iss_parameter_supported: true` e o retorno leva `iss`.
- `resource` (RFC 8707) é aceito e conferido contra `<base>/mcp` quando vier.
- A tela de consentimento exige sessão do SCDA. Sem sessão, o usuário vai para `/login` e volta para a mesma URL de autorização, que precisa ficar guardada em sessão; não pode haver redirecionamento aberto.
- A CSP global (`form-action 'self'`) bloquearia um 302 para fora depois do POST de consentimento. Em vez de CSP por rota, o POST responde página 200 com header `Refresh: 0; url=<redirect_uri validado>?code=…`, que navega sem passar pelo `form-action`.
- Usuário inativo ou com senha redefinida: access, refresh e troca de código passam a ser recusados (a conexão cai). Revogação manual na tela "Conexões".
- `/mcp`, `/oauth/token` e `/api/v1/*` não abrem sessão PHP (autenticação própria, sem cookie).
- Limite: 60 chamadas por minuto por token, contadas em `mcp_log`; acima disso, 429.

## Ferramentas

Cada ferramenta tem nome, descrição em pt-BR, `inputSchema` JSON, escopo exigido e uma chamada de Service. A ponte não tem regra de negócio: valida o formato e repassa a `$usuario` (o dono do token) e ao IP.

| Ferramenta | Escopo | Service |
|---|---|---|
| `painel_do_dia` | ler | `Painel::montar` |
| `listar_demandas` (`aba` e busca por texto em `q`; substitui `buscar_demandas`) | ler | `Demandas::listar` |
| `ver_demanda` (com subtarefas e delegações; sem movimentações) | ler | `Demandas::porId`, `Delegacoes::listarDaDemanda` |
| `listar_blocos` | ler | `Acesso::blocosVisiveis` |
| `listar_usuarios` | ler | `Usuarios::ativos` |
| `sugerir_pessoa` | ler | `Pessoas` (mesma consulta de `/pessoas/sugerir`) |
| `listar_delegacoes` (deleguei/recebi) | ler | `Delegacoes::listarDeleguei/listarRecebi` |
| `listar_reunioes` | ler | `Reunioes::listar` |
| `criar_demanda` | escrever | `Demandas::criar` |
| `atualizar_demanda` (status, motivo, próxima ação e data, prazo, evidência) | escrever | `Demandas::atualizar` |
| `criar_subtarefa` | escrever | `Subtarefas::adicionar` |
| `concluir_subtarefa` | escrever | `Subtarefas::concluir` |
| `delegar` | escrever | `Delegacoes::criar` |
| `cobrar_delegacao` | escrever | `Delegacoes::cobrar` |
| `marcar_reuniao` (bloco obrigatório para quem não é Diretor) | escrever | `Reunioes::criar`; sincroniza com o calendário pelo cron, como a tela (não na hora) |
| `remarcar_reuniao` | escrever | `Reunioes::atualizar` |

- `destructiveHint: true` em `atualizar_demanda` (pode concluir ou arquivar), `delegar` e `cobrar_delegacao`, para o cliente pedir confirmação. As de leitura levam `readOnlyHint: true`.
- Datas de entrada em `aaaa-mm-dd` (o LLM converte); saída com datas dd/mm/aaaa e nível do semáforo em texto.
- Saída como `content` de texto (JSON compacto e legível) e `structuredContent` com o mesmo objeto.
- Toda escrita grava `movimentacao` por `Auditoria::registrar`, como hoje. `movimentacao` não tem campo livre, então a 015 acrescenta `movimentacao.origem VARCHAR(10) NULL` (`NULL` = tela, `mcp` = ponte). `Services\Mcp` liga a origem num estado estático de `Auditoria` durante o `tools/call` e desliga no `finally`; os Services não mudam de assinatura. O histórico da demanda mostra "via Claude" quando `origem = 'mcp'`. A reunião passou a gravar `movimentacao` também na tela: criar registra `titulo`; remarcar registra `data_hora`.
- `Subtarefas::concluir/cancelar` respondem "Subtarefa não encontrada" também quando a subtarefa está fora do alcance do usuário (vale na tela).
- São 16 ferramentas (8 de leitura, 8 de escrita), definidas em `app/config/mcp_ferramentas.php`.

## Erros

| Situação | Resposta |
|---|---|
| Sem token, token inválido ou expirado | HTTP 401 + `WWW-Authenticate` |
| Escopo insuficiente | HTTP 403 + `WWW-Authenticate: Bearer error="insufficient_scope", scope="escrever"` |
| JSON inválido | HTTP 400, JSON-RPC `-32700` |
| Envelope inválido ou `id` que não é int nem string | HTTP 400, `-32600` |
| `params` com formato errado | `-32602` |
| Método desconhecido | HTTP 404, `-32601` |
| Ferramenta desconhecida ou argumento fora do schema (campo a mais, tipo ou enum errado) | resultado com `isError: true` e mensagem pt-BR; nada é gravado |
| `InvalidArgumentException` de Service (regra de negócio) | resultado com `isError: true` e a mensagem do Service |
| Demanda, subtarefa, delegação ou reunião fora do alcance do usuário | `isError: true`, "… não encontrada" (não revela que existe) |
| Erro inesperado | `isError: true` genérico; detalhe só no log PHP |

## Dados — migração `015_oauth_mcp.sql`

- `oauth_cliente` (`id`, `client_id` UNIQUE, `nome`, `redirect_uris` TEXT com as URIs separadas por espaço, `ativo`, `criado_em`) + seed dos dois clientes.
- `oauth_codigo` (`id`, `codigo_hash` UNIQUE, `cliente_id`, `usuario_id`, `redirect_uri`, `escopo`, `code_challenge`, `expira_em`, `usado_em`, `criado_em`).
- `oauth_token` (`id`, `codigo_id` (família: a autorização que originou o token), `cliente_id`, `usuario_id`, `escopo`, `access_hash` UNIQUE, `access_expira_em`, `refresh_hash` UNIQUE, `refresh_expira_em`, `trocado_em`, `revogado_em`, `ultimo_uso_em`, `criado_em`).
- `mcp_log` (`id`, `token_id`, `usuario_id`, `metodo`, `ferramenta`, `ok`, `versao_protocolo`, `ip`, `criado_em`), com índice `(token_id, criado_em)` para o limite de taxa. `Retencao::expurgar` passa a apagar `mcp_log`, `oauth_codigo` e `oauth_token` vencidos há mais de 12 meses, como já faz com `alerta` e `tentativa_login`.
- `ALTER TABLE movimentacao ADD COLUMN origem VARCHAR(10) NULL` (ver Ferramentas).

Só SQL padrão (MySQL 8 / MariaDB). A migração nunca é editada depois de aplicada.

## Telas

- **Consentimento** (`oauth_autorizar.php`, layout de entrada): "Claude quer acessar o SCDA como <nome>", lista do que cada escopo permite, botões Autorizar / Cancelar. Segue o `DESIGN.md` e é testada a 360 px.
- **Conexões** (página `/conexoes`, para todos os papéis; não há página de perfil): cliente, escopo, criado em, último uso, botão Revogar (com `confirmar.js`). Link na navegação e no topo do celular. O Diretor vê e revoga ali as conexões de todos os usuários.

## Componentes

| Arquivo | Papel |
|---|---|
| `app/Services/OAuth.php` | metadados, validação do pedido, emissão e consumo de código, PKCE, emissão, rotação e revogação de token, `usuarioDoBearer()` |
| `app/Services/Mcp.php` | despacho JSON-RPC, negociação de versão, tabela de ferramentas, chamada dos Services, limite de taxa, `mcp_log` |
| `app/Controllers/OAuth.php` | rotas `/.well-known/*`, `/oauth/autorizar`, `/oauth/token`, `/conexoes` e revogação |
| `app/config/mcp_ferramentas.php` | as 16 ferramentas (schema, escopo, anotações, chamada do Service) |
| `app/views/conexoes.php` | tela Conexões |
| `app/Controllers/Mcp.php` | `POST /mcp` |
| `app/views/oauth_autorizar.php` | consentimento |
| `app/rotas.php` | rotas novas; `/mcp` e `/oauth/token` são públicas para a sessão e sem CSRF (autenticação própria) |


## Testes

Padrão `tests/run.php` (sem Composer):

- OAuth: PKCE certo e errado, código expirado, código reusado (revoga), `redirect_uri` divergente, rotação de refresh, refresh reusado (revoga a família), revogação manual, usuário inativo, Consulta limitado a `ler`.
- MCP: `initialize`/`tools/list` por versão, versão desconhecida, método desconhecido, 401/403, limite 429.
- Ferramentas: cada uma com caminho feliz e um erro de regra; um Servidor não vê nem altera demanda de outro bloco; restrita aparece só para o Diretor; escrita gera `movimentacao`.
- Manual local: Claude Code apontado para `http://localhost:8083/mcp` faz o fluxo OAuth completo e executa uma ferramenta de cada tipo. Registro em `docs/testes/sprint-9.md`.
- Homologação (fora do DoD local): conector personalizado no claude.ai e no app do celular contra `https://radl.com.br/demanda/mcp`.

## Fora do escopo

Registro dinâmico de cliente, CIMD, SSE/notificações, resources e prompts MCP, anexos pela ponte, parser de e-mail/1DOC, qualquer LLM rodando dentro do SCDA.

## Riscos

- O claude.ai pode exigir DCR/CIMD ou outra versão do protocolo: só aparece em HTTPS público. Mitigação: `mcp_log` registra o que chega; ajuste rápido no deploy.
- Conteúdo de demandas vai para o provedor do LLM: a restrição permanente (sem dado de paciente, sem ouvidoria) continua valendo.
- Prompt injection por texto de demanda: escrita exige escopo `escrever`, as ações sensíveis levam `destructiveHint` e tudo fica em `movimentacao` e `mcp_log`.
