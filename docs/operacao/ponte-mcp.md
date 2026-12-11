# Ponte MCP — usar o SCDA pelo chat de uma LLM

A partir da Sprint 9, o SCDA tem um servidor MCP. Com ele, o Claude (ou outra LLM com suporte a MCP remoto e OAuth) consulta e altera demandas em seu nome. Para isso, a LLM precisa se conectar ao endereço do SCDA e você autoriza o acesso com o seu login do SCDA.

| Ambiente | Endereço do servidor MCP |
|---|---|
| Produção (HostGator) | `https://radl.com.br/demanda/mcp` |
| Local (Docker) | `http://localhost:8083/mcp` |

O endereço local só funciona no Claude Code ou no Claude Desktop rodando no mesmo computador. O claude.ai e o app do celular precisam do endereço de produção, em HTTPS.

## Como funciona a identificação

1. A LLM tenta usar o SCDA e recebe "não autorizado".
2. Ela abre a tela de login do SCDA. Você entra com o seu e-mail e a sua senha.
3. O SCDA mostra **"Autorizar Claude?"**, com o que a LLM poderá fazer:
   - **Ler:** ver demandas, subtarefas, delegações e reuniões.
   - **Ler e alterar:** criar e alterar demandas, subtarefas, delegações e reuniões em seu nome. O perfil Consulta só recebe leitura.
4. Ao clicar em **Autorizar**, a LLM recebe um token que age **como você**. As permissões são as mesmas da tela: os seus blocos, as restritas ao Diretor e as privadas.

A sua senha nunca passa pela LLM. O token de acesso vale 1 hora e é renovado sozinho por até 30 dias. A conexão cai na hora em três casos:

- você revoga o acesso em **Conexões**;
- a senha é redefinida;
- o usuário é desativado.

Tudo o que a LLM altera aparece no histórico da demanda com a marca **"via Claude"**.

## Claude no navegador e no celular (claude.ai)

1. No claude.ai, abra **Configurações → Conectores → Adicionar conector personalizado**.
2. Preencha:
   - **Nome:** `SCDA`
   - **URL:** `https://radl.com.br/demanda/mcp`
   - Em **Configurações avançadas**, o **OAuth Client ID** é `claude-ai` e o **Client Secret** fica em branco.
3. Salve e clique em **Conectar**. Vai abrir a tela de login do SCDA: entre e clique em **Autorizar**.
4. Numa conversa, ative o conector SCDA no menu de ferramentas.

O conector adicionado no claude.ai também aparece no app do celular (Android e iOS) e no Claude Desktop logado na mesma conta.

## Claude Code

No terminal, conecte o servidor de produção:

```powershell
claude mcp add --transport http scda https://radl.com.br/demanda/mcp --client-id claude-code
```

Ou o servidor local:

```powershell
claude mcp add --transport http scda-local http://localhost:8083/mcp --client-id claude-code
```

Dentro do Claude Code, rode `/mcp`, escolha o servidor e autentique. O navegador abre a tela de login do SCDA.

Se a sua versão do Claude Code não aceitar `--client-id`, rode `claude mcp add --help` e use a opção de "client id" de OAuth que ela listar. O cliente `claude-code` aceita retorno em `http://localhost` ou `http://127.0.0.1`, em qualquer porta.

## O que pedir no chat

Exemplos de pedidos, em linguagem natural:

- "Mostra meu Painel do Dia."
- "Quais demandas estão aguardando terceiros?"
- "Cria uma demanda: 'Parecer sobre o convênio X', veio pelo 1DOC número 12345, bloco Convênios, prazo 20/12."
- "Coloca a demanda 42 em execução, com a próxima ação 'ligar para a secretaria' amanhã."
- "Cria uma subtarefa de 20 minutos na demanda 42: revisar a minuta."
- "Delega a demanda 42 para a Ana, com retorno até sexta."
- "Marca uma reunião de alinhamento na terça às 14h, bloco Contratos, sala 2."
- "Muda a reunião 7 para quarta às 9h30."

Regras que continuam valendo, as mesmas da tela:

- **Criar demanda:** a LLM pergunta o canal de origem real (1DOC, e-mail, WhatsApp, presencial, reunião, interno, outro). Não existe canal "chat".
- **Concluir:** exige protocolo de saída e data.
- **Aguardando terceiros ou arquivada:** exige motivo.
- **Em execução:** exige próxima ação e data.
- **Delegação:** exige prazo de retorno.
- **Subtarefa:** tem de 15 a 30 minutos.
- **Reunião:** quem não é Diretor precisa informar o bloco.
- **Ações sensíveis:** antes de concluir, arquivar, delegar ou cobrar, o Claude pede confirmação.

### Ferramentas disponíveis

| Leitura | Escrita |
|---|---|
| `painel_do_dia` | `criar_demanda` |
| `listar_demandas` (filtro por aba e busca `q`) | `atualizar_demanda` (status, próxima ação, prazo, prioridade, responsável) |
| `ver_demanda` (com subtarefas e delegações) | `criar_subtarefa` |
| `listar_blocos` | `concluir_subtarefa` |
| `listar_usuarios` | `delegar` |
| `sugerir_pessoa` (solicitante) | `cobrar_delegacao` |
| `listar_delegacoes` (deleguei / recebi) | `marcar_reuniao` |
| `listar_reunioes` | `remarcar_reuniao` |

## Revogar o acesso

No SCDA, abra **Conexões** (no menu lateral do desktop, ou no topo da tela no celular). A página lista cada app autorizado, com o nível de acesso e o último uso. Clique em **Revogar**: a próxima chamada da LLM é recusada, e ela precisará pedir autorização de novo. O Diretor vê e revoga as conexões de todos os usuários.

## Outras LLMs

Qualquer cliente pode usar a ponte se tiver estas três coisas:

1. Suporte a **servidor MCP remoto** (transporte "Streamable HTTP").
2. Suporte a **OAuth 2.1 com PKCE (S256)**.
3. Um campo para informar um **client_id pré-cadastrado**.

A ponte não tem registro dinâmico de cliente (DCR) nem chave de API fixa. Um cliente que só aceita DCR ou só aceita "API key" não consegue conectar, a menos que essa parte seja acrescentada depois.

Para liberar um cliente novo, é preciso cadastrá-lo no banco: um nome, um `client_id` e o endereço de retorno (redirect URI) que esse cliente usa, informado na documentação dele. Rode no phpMyAdmin do ambiente, trocando os valores:

```sql
INSERT INTO oauth_cliente (client_id, nome, redirect_uris)
VALUES ('nome-do-cliente', 'Nome que aparece na tela Autorizar', 'https://exemplo.com/callback');
```

- `redirect_uris` aceita vários endereços separados por espaço. A comparação é exata, exceto `http://localhost` e `http://127.0.0.1`, que aceitam qualquer porta e caminho.
- No cliente, configure a URL do servidor MCP, o `client_id` cadastrado e nenhum client secret (o cliente é público).
- Para bloquear um cliente: `UPDATE oauth_cliente SET ativo = 0 WHERE client_id = '...';`

Se a tela de autorização mostrar **"redirect_uri não autorizada para este cliente"**, o endereço de retorno usado pelo cliente não está cadastrado. Acrescente-o ao `redirect_uris` dele. O claude.ai, por exemplo, pode passar a usar `https://claude.com/api/mcp/auth_callback`. Nesse caso:

```sql
UPDATE oauth_cliente
SET redirect_uris = 'https://claude.ai/api/mcp/auth_callback https://claude.com/api/mcp/auth_callback'
WHERE client_id = 'claude-ai';
```

## Problemas comuns

| Sintoma | Causa provável | O que fazer |
|---|---|---|
| A conexão pede login de novo a cada chamada (401 depois de autorizar) | O servidor não repassa o cabeçalho `Authorization` ao PHP | Conferir a linha `RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]` no `.htaccess` da raiz e no de `public/` |
| O login abre `https://radl.com.br/authorize` (404) | O cliente não validou os metadados em `/demanda/.well-known/openid-configuration` e caiu no padrão da raiz do domínio | Conferir que o JSON traz `jwks_uri`, `subject_types_supported` e `id_token_signing_alg_values_supported`; depois remover e adicionar o servidor no cliente, para limpar a descoberta em cache |
| "redirect_uri não autorizada" | Endereço de retorno do cliente não cadastrado | Ver "Outras LLMs" acima |
| "Escopo insuficiente" / 403 | Conexão autorizada só para leitura, ou usuário com perfil Consulta | Revogar e autorizar de novo com "Ler e alterar" (perfil Consulta só lê) |
| "Demanda não encontrada" para uma demanda que existe | A demanda está fora dos seus blocos, é restrita ao Diretor ou é privada de outra pessoa | É o comportamento esperado, igual à tela |
| "Muitas chamadas; aguarde um minuto" | Mais de 60 chamadas por minuto na mesma conexão | Esperar um minuto |

As chamadas ficam registradas na tabela `mcp_log` (usuário, ferramenta, resultado, versão do protocolo, IP). O expurgo apaga os registros com mais de 12 meses.

## Atualizar o HostGator (Sprint 9)

Em 29/11/2026 a produção tinha as migrações 001 a 012. Este deploy aplica três:

| Migração | O que faz |
|---|---|
| `013_prioridade_e_ordem_painel.sql` | prioridade da demanda e ordem do Painel |
| `014_privada.sql` | visibilidade privada |
| `015_oauth_mcp.sql` | tabelas do OAuth e da ponte, `movimentacao.origem` e os clientes `claude-ai` e `claude-code` |

As três usam só SQL compatível com o MySQL < 8.0.13 do HostGator: sem expressão em `DEFAULT`, só `CURRENT_TIMESTAMP`.

### 1. Backup do banco

No cPanel, abra **phpMyAdmin**, selecione o banco `radlc849_scda`, vá em **Exportar** e escolha **Rápido / SQL**. Guarde o arquivo. Em MySQL, DDL não é transacional: se uma migração falhar no meio, o backup é o caminho de volta.

### 2. Atualizar o código

No **cPanel → Terminal**, rode um comando por vez:

```bash
cd /home/radlc849/public_html/demanda
```

```bash
git status
```

O `git status` deve mostrar a árvore limpa: só o `.env` existe fora do git, e ele não aparece porque está no `.gitignore`. Se aparecer arquivo modificado, não continue: veja o que é antes.

```bash
git pull
```

Outra opção é o botão **cPanel → Git Version Control → Manage → Pull or Deploy → Update from Remote**.

### 3. Conferir a versão do PHP

```bash
php -v
```

O projeto é desenvolvido e testado em PHP 8.3. Use 8.3 no Terminal e no site. A versão do site fica em **cPanel → MultiPHP Manager**, para `radl.com.br`.

### 4. Aplicar as migrações

```bash
php database/migrar.php
```

Saída esperada (pode faltar a 013 ou a 014, se já tiverem sido aplicadas):

```
aplicada: 013_prioridade_e_ordem_painel
aplicada: 014_privada
aplicada: 015_oauth_mcp
3 migração(ões) aplicada(s).
```

Para conferir no phpMyAdmin:

```sql
SELECT versao, aplicada_em FROM controle_migracao ORDER BY versao;
```

```sql
SELECT client_id, redirect_uris FROM oauth_cliente;
```

Se uma migração falhar, o executor para nela. Leia o erro, corrija o banco à mão (ou restaure o backup) e rode de novo. Nunca edite um arquivo de migração já aplicado.

### 5. Conferir o `.env` de produção

Pelo **Gerenciador de Arquivos**, abra `/home/radlc849/public_html/demanda/.env`. A ponte não precisa de variável nova, mas estas duas têm de estar exatamente assim:

```
APP_URL=https://radl.com.br/demanda
APP_BASE=/demanda
```

`APP_URL` vai sem barra no final. Sem ele, a ponte não funciona: os endereços de descoberta saem errados e `/mcp` dá erro.

### 6. Permissão da pasta e log

```bash
chmod 755 /home/radlc849/public_html/demanda
```

```bash
tail -30 storage/logs/php.log
```

### 7. Testar de fora

No seu computador, em PowerShell:

```powershell
curl.exe -s https://radl.com.br/demanda/.well-known/oauth-protected-resource
```

Esperado: um JSON com `"resource":"https://radl.com.br/demanda/mcp"`.

```powershell
curl.exe -s -i -X POST https://radl.com.br/demanda/mcp
```

Esperado: `401` com o cabeçalho `WWW-Authenticate: Bearer resource_metadata="https://radl.com.br/demanda/.well-known/oauth-protected-resource"`.

```powershell
curl.exe -s -o NUL -w "%{http_code}" https://radl.com.br/demanda/mcp
```

Esperado: `405`.

```powershell
curl.exe -s -o NUL -w "%{http_code}" https://radl.com.br/demanda/login
```

Esperado: `200`.

### 8. Conectar o Claude e validar

1. Siga "Claude no navegador e no celular" acima.
2. Peça "Mostra meu Painel do Dia." Se vier o Painel, o cabeçalho `Authorization` está chegando ao PHP. Se o Claude pedir login de novo em seguida, veja "Problemas comuns".
3. Crie uma demanda de teste pelo chat e confira no SCDA que ela aparece, com "via Claude" no histórico.
4. Abra **Conexões** no SCDA e revogue a conexão. O próximo pedido no chat deve exigir nova autorização.
5. Arquive a demanda de teste.

### 9. Se algo der errado

- **Erro 500 no site:** veja `storage/logs/php.log`.
- **403 em tudo:** a pasta está sem `chmod 755`.
- **Para voltar o código:** `git log --oneline -5`, e depois `git checkout <commit anterior>`. As migrações não voltam sozinhas; restaure o backup do passo 1 se precisar.
