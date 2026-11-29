# Sprint 8 — Ponte documental e acabamento: plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. Leia antes a skill `scda-dev`.

**Goal:** O planejaDOC importa um documento com chave e HMAC, o Painel do Dia fica instalável com cache só da leitura, e a revisão RNF-01 fica escrita com o que o código prova.

**Architecture:** `POST /api/v1/documentos/importar` é rota pública com `'api' => true`: sem sessão e sem CSRF. `Services\Importacao` confere tamanho, allowlist, taxa, chave, HMAC, campos, hash e grava `documento` + `documento_indice`. Toda resposta grava `importacao_log`. O service worker só guarda o GET de `/` e os estáticos que a página do Painel pede.

**Tech Stack:** PHP 8.3 no container `scda-web`. Sem Composer. Sem migração: `documento`, `documento_indice` e `importacao_log` já existem.

**Histórias:** US-069, US-070, US-071, US-072, US-073 (manifest), US-074 (cache do Painel). US-075 (shell) já está nas sprints anteriores; não refazer o menu. US-001 (rsync) não roda: não há homologação remota. RNF-01 vira checklist, não um pentest.

**Fora deste plano:** OAuth, parser de e-mail, push, Painel de Controle, ícone de marca desenhado. Os PNGs do manifest são um quadrado chapado para o instalador reconhecer o app.

## Global Constraints

- PHP só no container. Não usar o PHP do Windows.
- Prepared statements. Sem `PDO::exec`.
- A chave e o segredo vêm de `env('API_CHAVE')` e `env('API_SEGREDO')`. Não gravar segredo em código, teste commitado com valor de produção, nem no `.env`.
- `.env.example` ganha as duas chaves vazias. Não editar `.env`.
- Allowlist vazia (`[]`, o seed) não bloqueia IP: o ambiente local precisa importar. Lista não vazia recusa IP de fora. O checklist de produção manda preencher a lista antes de abrir o endpoint.
- `restrita_diretor` não entra por esta API. Sugestão sem bloco cai em "A classificar".
- Não commitar `.env`, `.cursor/`, `.superpowers/`, `.impeccable/`, `storage/`, `nul`, nem os docs de design sujos.
- Branch `sprint-8`, a partir de `main` com a Sprint 7 integrada.

Partida: `165 teste(s), 0 falha(s)`.

---

### Task 1: Chave e HMAC (US-069)

`Http\Guarda`: se a rota tem `'api' => true`, não exige CSRF nem sessão.

`Http\Requisicao` ganha `public readonly string $bruto = ''`. `doAmbiente()` preenche `$bruto` com `php://input` só quando o `CONTENT_TYPE` contém `application/json`.

Rota `POST /api/v1/documentos/importar` → `Controllers\Importacao::importar`, `['publico' => true, 'api' => true]`.

`Services\Importacao::receber(string $bruto, array $cabecalhos, string $ip): array{status:int,corpo:array}`

Ordem desta tarefa, só o bastante para os 401:

1. Sem `API_CHAVE` ou `API_SEGREDO` no ambiente: status 401, corpo `{"erro":"Não autorizado."}`.
2. Cabeçalho `X-Api-Key` diferente da chave: 401, a mesma mensagem.
3. Chave certa e `X-Assinatura` diferente de `hash_hmac('sha256', $bruto, $segredo)`: 401, a mesma mensagem.

Cada resposta insere `importacao_log` (endpoint, ip, status_http, mensagem). Não grave a chave nem o segredo na mensagem.

Os testes fazem `putenv('API_CHAVE=chave-teste')` e `putenv('API_SEGREDO=segredo-teste')` e restauram o valor anterior no fim. A assinatura de um corpo válido é `hash_hmac('sha256', $json, 'segredo-teste')`.

- [ ] `test_us069_401_chave`
- [ ] `test_us069_401_hmac`
- [ ] Suíte `167 teste(s), 0 falha(s)`.
- [ ] Commit `feat: importacao exige chave e hmac`

---

### Task 2: Documento e índice (US-069)

Corpo JSON:

- `titulo` (string, 1–200)
- `nome_arquivo` (string)
- `conteudo_base64` (PDF, DOCX, XLSX, ODT, JPEG ou PNG, até 10 MB depois de decodificar)
- `texto` (string, pode ser vazia; vai para `documento_indice.texto_extraido`)
- `bloco_id` opcional. Ausente ou vazio: a demanda nasce em "A classificar". Presente: o bloco tem de existir e estar ativo.

Decodifique o base64 para um arquivo temporário e passe por `Armazenamento::aceitar` (tamanho, depois MIME). MIME recusado ou base64 inválido: 422 `{"erro":"Documento inválido."}`.

Se passar: crie a demanda com `Demandas::criar` usando um usuário diretor ativo (o primeiro `papel = diretor` e `ativo = 1`) como autor, título do JSON, `canal_origem` `outro`. Sem diretor ativo: 422 `{"erro":"Não há diretor para receber a importação."}`.

Grave o arquivo com `Armazenamento::gravar` nesse usuário. Preencha `documento.hash_sha256` com o SHA-256 dos bytes. Insira `documento_indice` (`documento_id`, `texto_extraido`, `indexado_em` = agora).

Resposta 201: `{"id": <documento_id>, "demanda_id": <id>}`.

- [ ] `test_us069_201_cria_documento_e_indice` com um PDF mínimo válido ou o JPEG 1×1 que a Sprint 5 já usou, se `aceitar` o reconhecer. Se o JPEG não passar, use um PDF mínimo que o finfo do container aceite.
- [ ] Suíte `168 teste(s), 0 falha(s)`.
- [ ] Commit `feat: importacao grava documento e indice`

---

### Task 3: Campo obrigatório e hash repetido (US-069, US-071)

Falta `titulo`, `nome_arquivo` ou `conteudo_base64`: 422 `{"erro":"Campo obrigatório ausente."}`.

`hash_sha256` já existente em `documento`: 409 `{"erro":"Documento já importado."}`. Não cria outra demanda. A checagem é no Service, porque a coluna não é UNIQUE.

- [ ] `test_us069_422_campo`
- [ ] `test_us071_hash_repetido_409`
- [ ] Suíte `170 teste(s), 0 falha(s)`.
- [ ] Commit `feat: importacao recusa campo vazio e hash repetido`

---

### Task 4: IP, taxa e corpo (US-070)

Antes da chave:

- Corpo com mais de 1 MiB (`1048576` bytes): 413 `{"erro":"Corpo grande demais."}`. Não lê o JSON.
- `configuracao.api_ip_allowlist` com JSON de lista não vazia e IP fora dela: 403 `{"erro":"IP não autorizado."}`. Lista `[]` não recusa.
- `importacao_log` do mesmo IP na última hora... não: no último minuto, contagem `>=` o inteiro de `api_limite_req_min` (seed 60): 429 `{"erro":"Muitas requisições."}`.

O teste de taxa abaixa o parâmetro para `1`, dispara duas vezes e restaura `60`. O teste de IP grava `["10.0.0.1"]` e restaura `[]`.

- [ ] `test_us070_ip_fora_rejeita`
- [ ] `test_us070_rate_limit`
- [ ] `test_us070_corpo_grande`
- [ ] Suíte `173 teste(s), 0 falha(s)`.
- [ ] Commit `feat: importacao limita ip, taxa e tamanho`

---

### Task 5: Sem bloco cai em A classificar (US-072)

Já é o comportamento da Task 2 quando `bloco_id` vem vazio. O teste prova: importar sem `bloco_id` cria demanda cujo `bloco_id` é o de nome `A classificar`, e o `documento.demanda_id` aponta para ela.

- [ ] `test_us072_sugestao_sem_bloco_vai_para_a_classificar`
- [ ] Suíte `174 teste(s), 0 falha(s)`.
- [ ] Commit `feat: importacao sem bloco cai em a classificar`

---

### Task 6: PWA do Painel (US-073, US-074)

`public/manifest.webmanifest`: `name` e `short_name` `SCDA`, `start_url` `/`, `scope` `/`, `display` `standalone`, `lang` `pt-BR`, `background_color` e `theme_color` lidos do token já usado no CSS (não inventar outra paleta). Ícones `assets/icone-192.png` e `assets/icone-512.png`.

Gere os dois PNG no container com GD se `imagecreatetruecolor` existir: retângulo da cor de `--acao`. Se GD não existir, grave um PNG válido mínimo e o teste só exige a assinatura `\x89PNG`.

`public/sw.js`: no `install`, cacheia `/`, `/assets/css/app.css`, `/assets/css/tokens.css` e os dois ícones, com um nome de cache `scda-painel-v1`. No `fetch`, só responde do cache para GET desses URLs. Não intercepta POST. Não guarda `/demandas`.

`app/views/layout.php` ganha `<link rel="manifest" href="/manifest.webmanifest">` e `<script src="/assets/js/sw-registro.js" defer></script>`. O script só chama `navigator.serviceWorker.register('/sw.js')` quando o navegador tem service worker. Sem script inline.

- [ ] `test_us073_manifest_aponta_o_painel`: o HTML do layout, com um diretor, contém `rel="manifest"` e o arquivo do manifest contém `"start_url": "/"`.
- [ ] `test_us074_sw_so_cacheia_o_painel`: `sw.js` contém `/` e não contém a string `demandas`.
- [ ] Suíte `176 teste(s), 0 falha(s)`.
- [ ] Commit `feat: painel instalavel com cache so da leitura`

---

### Task 7: Registro e RNF-01

- [ ] `docs/operacao/rnf-01.md`: checklist do que a suíte já cobre (Argon2id, prepared statements nas escritas novas, CSRF nas rotas que não são `api`, cookie HttpOnly, limite de login, anexo fora do webroot, chave + HMAC, 409 de hash) e do que fica para a produção (cookie Secure só em HTTPS, usuário de banco sem root, allowlist preenchida, rsync). Sem afirmar pentest.
- [ ] `docs/testes/sprint-8.md` com a suíte final, a frase de que o PWA não foi instalado em Android nem iOS nesta sessão, e a frase de que o rsync da US-001 não rodou porque não há homologação remota.
- [ ] Ponteiros no roadmap, `CLAUDE.md` e `scda-dev`: Fase 1 local encerrada nas oito sprints; pendências de produção continuam D1, D2, D3, D4, D6, D8 e D9.
- [ ] Commit `docs: registro da sprint 8 e fechamento da fase 1 local`
- [ ] Sem merge. O controlador integra em `main`.

## Cobertura

| Item | Task |
|---|---|
| US-069 chave, HMAC, 201, 422 | 1, 2, 3 |
| US-070 IP, taxa, corpo | 4 |
| US-071 hash 409 | 3 |
| US-072 A classificar | 5 |
| US-073 e US-074 PWA | 6 |
| US-075 | já entregue; não refazer |
| RNF-01 | 7, checklist |
| US-001 rsync | fora; registrado na Task 7 |
