# Sprint 2.5 — Layout das telas existentes: plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. Leia antes a skill `scda-dev`.

**Goal:** Corrigir os problemas P0 e P1 da crítica impeccable de 28/11/2026 (nota 14/40), começando pelo celular, sem criar funcionalidade nova.

**Architecture:** Só camada de apresentação, mais três funções pequenas de Service que entregam texto pronto para a View (`Prazo::rotulo`, `Prazo::classe`, `Demandas::cabecalho`, `Demandas::valorLegivel`). Rótulos repetidos nos controllers passam a constantes nos Services. O CSS continua em `public/assets/css/app.css`. O único JS novo é `confirmar.js`, que pede confirmação antes de excluir. Uma tabela só (`.tabela-cartoes`) vira cartões abaixo de 1024 px, para lista de demandas, usuários, blocos e pessoas.

**Tech Stack:** PHP 8.3 no container `scda-web`, MariaDB 11.8, CSS puro com `:has()` e `env(safe-area-inset-bottom)`, `<details>` nativo para esconder formulários secundários. Sem Composer. Sem migração nova.

**Origem:** crítica salva em `.impeccable/critique/2026-11-29T01-35-04Z__app-views.md`. Decisões do PO em 28/11/2026: começar pelo celular; escopo P0 + P1; plano próprio (Sprint 2.5) antes da Sprint 3.

**Fora deste plano (não fazer):** semáforo com nível (Sprint 3, `Services\Semaforo`), Painel do Dia, duas colunas no desktop (P2), login com painel institucional (P2), origem em chips na captura, botões de transição no lugar do select de status, ícones na navegação, abas e visões salvas da lista (Sprint 5).

## Global Constraints

- PHP só no container: `docker exec scda-web php …`. O PHP do Windows não serve.
- CSP: sem `style=`, sem `onsubmit=`, sem `<script>` inline. JS só em `public/assets/js/`.
- Regra de prazo e texto de prazo vêm do Service. A View não calcula prazo.
- Toque ≥ 44 px (`var(--toque)`), foco de 3 px, texto em pt-BR, datas dd/mm/aaaa.
- Não mudar `id` nem `name` de campo da captura: `captura.js` depende deles (`form-captura`, `canal_origem`, `rotulo-referencia`, `prazo_status`, `bloco-data-prazo`, `prazo_data`, `btn-registrar`, `btn-mais-campos`, `mais-campos`, `esforco_estimado_min`, `aviso-esforco`, `solicitante_nome`, `solicitante_id`, `sugestoes-solicitante`, `titulo`, `proxima_acao`). `detalhe.js` depende de `status-destino`, `campos-motivo`, `campos-aguardando`, `campos-concluida`.
- Os testes existentes continuam verdes: `test_us075_shell_tem_cinco_destinos_e_captura` (rótulos `>Hoje`, `>Demandas`, `>Deleguei`, `>Recebi`, `>Blocos`, `>Capturar`) e `test_us011_formulario_mostra_quatro_campos` (`>Título`, `>Origem`, `Próxima ação (até 30 min)`, `Registrar demanda`, `Mais campos`).
- Commit pequeno por tarefa, mensagem em pt-BR no imperativo. Não commitar `.env`, `.cursor/`, `.superpowers/`, `.impeccable/`, `storage/`.
- **Pré-requisito:** a árvore de trabalho tem alterações de documentação não commitadas (`CLAUDE.md`, roadmap, skill `scda-dev`). Commite-as antes de começar (`docs: Sprint 2 integrada em main`) para que cada tarefa daqui tenha um diff limpo.

Comandos:

```powershell
docker exec scda-web php tests/run.php l25     # só os testes desta sprint
docker exec scda-web php tests/run.php         # todos (esperado ao fim: 0 falha(s))
```

---

## Mapa de arquivos

| Arquivo | Mudança |
|---|---|
| `app/Services/Prazo.php` | + `rotulo()`, `classe()` |
| `app/Services/StatusDemanda.php` | + `ROTULOS` |
| `app/Services/Demandas.php` | + `ROTULOS_ORIGEM`, `ROTULOS_CAMPO`, `cabecalho()`, `valorLegivel()`; `listar()` e `porId()` trazem `responsavel_nome` |
| `app/Services/Blocos.php` | + `classePaleta()` |
| `app/Services/Usuarios.php` | + `ROTULOS_PAPEL`, `ativos()` |
| `app/Controllers/Demandas.php` | usa as constantes; prazo pronto na lista; cabeçalho, responsáveis e linha do tempo legível no detalhe |
| `app/Controllers/Inicio.php` + `app/rotas.php` | `GET /deleguei` e `GET /recebi` com aviso "chega na Sprint 4" |
| `app/views/layout.php` | cabeçalho `.topo` no celular; `viewport-fit=cover`; carrega `confirmar.js` |
| `app/views/em_breve.php` | novo |
| `app/views/demandas_form.php` | ✕ fechar, prazo segmentado, barra fixa do Registrar, sem bloco duplicado |
| `app/views/demandas_lista.php` | filtros com `.campo`, `.tabela-cartoes`, estado vazio |
| `app/views/demandas_detalhe.php` | cabeçalho, `<details>`, subtarefa por nome, linha do tempo legível |
| `app/views/blocos_lista.php`, `pessoas_lista.php`, `usuarios_lista.php`, `usuarios_form.php`, `pessoas_form.php` | cartões no celular, botão de perigo com confirmação, rótulos legíveis |
| `public/assets/css/app.css` | controles base, shell, captura, tabela-cartões, detalhe, chips |
| `public/assets/js/confirmar.js` | novo |
| `tests/LayoutTest.php` | novo, testes `test_l25_*` |
| `docs/testes/sprint-2-5.md` | novo, registro manual |

---

### Task 1: Rótulos e texto de prazo no Service

**Files:**
- Modify: `app/Services/Prazo.php`, `app/Services/StatusDemanda.php`, `app/Services/Demandas.php:22-25`, `app/Services/Blocos.php`, `app/Services/Usuarios.php`, `app/Controllers/Demandas.php`
- Create: `tests/LayoutTest.php`

- [ ] **Step 1: Escrever os testes que falham**

Crie `tests/LayoutTest.php`:

```php
<?php
declare(strict_types=1);

function roteadorL25(): Http\Roteador
{
    return new Http\Roteador(require RAIZ . '/app/rotas.php');
}

function htmlL25(string $caminho, int $usuarioId): string
{
    return roteadorL25()->despachar(new Http\Requisicao('GET', $caminho, [], [], [], sessaoDe($usuarioId)))->corpo;
}

function test_l25_prazo_rotulo_tres_estados(): void
{
    igual('01/12/2026', Services\Prazo::rotulo('definido', '2026-12-01'));
    igual('Sem prazo', Services\Prazo::rotulo('sem_prazo', null));
    igual('A definir', Services\Prazo::rotulo('a_definir', null));
    igual('Data definida', Services\Prazo::rotulo('definido', null));
    igual('sem-neutro', Services\Prazo::classe('definido'));
    igual('sem-sem-prazo', Services\Prazo::classe('sem_prazo'));
    igual('sem-sem-prazo', Services\Prazo::classe('a_definir'));
}

function test_l25_rotulos_centralizados(): void
{
    igual(Services\Demandas::codigosOrigem(), array_keys(Services\Demandas::ROTULOS_ORIGEM));
    igual('1DOC', Services\Demandas::ROTULOS_ORIGEM['1doc']);
    igual('Em execução', Services\StatusDemanda::ROTULOS['em_execucao']);
    igual('bloco-3', Services\Blocos::classePaleta(3));
    igual('bloco-3', Services\Blocos::classePaleta('3'));
    igual('bloco-0', Services\Blocos::classePaleta(null));
    igual('bloco-0', Services\Blocos::classePaleta(13));
    igual('Diretor', Services\Usuarios::ROTULOS_PAPEL['diretor']);
}

function test_l25_usuarios_ativos_para_selecao(): void
{
    $ativo = criarUsuario('ativo@l25.saudeamericana.com.br', 'servidor');
    $inativo = criarUsuario('inativo@l25.saudeamericana.com.br', 'servidor', 'senha1234abcd', 0);
    $ids = array_map('intval', array_column(Services\Usuarios::ativos(), 'id'));
    confere(in_array($ativo, $ids, true), 'ativo aparece');
    confere(!in_array($inativo, $ids, true), 'inativo some');
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php l25`
Expected: FALHA em `test_l25_prazo_rotulo_tres_estados` com `Call to undefined method Services\Prazo::rotulo()`.

- [ ] **Step 3: Implementar**

Em `app/Services/Prazo.php`, acrescente dentro da classe, depois de `resolver()`:

```php
    /** Texto do prazo para a tela: dd/mm/aaaa, "Sem prazo" ou "A definir". */
    public static function rotulo(string $status, ?string $data): string
    {
        if ($status === 'definido') {
            $dt = $data !== null && $data !== '' ? \DateTimeImmutable::createFromFormat('!Y-m-d', $data) : false;

            return $dt !== false ? $dt->format('d/m/Y') : 'Data definida';
        }

        return $status === 'a_definir' ? 'A definir' : 'Sem prazo';
    }

    /** Classe do selo de prazo (.sem-*). */
    public static function classe(string $status): string
    {
        // ponytail: sem nível ainda; a Sprint 3 troca por Services\Semaforo::nivel().
        return $status === 'definido' ? 'sem-neutro' : 'sem-sem-prazo';
    }
```

Em `app/Services/StatusDemanda.php`, acrescente no topo da classe:

```php
    public const ROTULOS = [
        'entrada' => 'Entrada',
        'triagem' => 'Triagem',
        'em_execucao' => 'Em execução',
        'aguardando_terceiros' => 'Aguardando terceiros',
        'em_revisao' => 'Em revisão',
        'concluida' => 'Concluída',
        'arquivada' => 'Arquivada',
    ];
```

Em `app/Services/Demandas.php`, acrescente a constante junto das `MSG_*` e troque o corpo de `codigosOrigem()`:

```php
    public const ROTULOS_ORIGEM = [
        '1doc' => '1DOC',
        'email' => 'E-mail',
        'whatsapp' => 'WhatsApp',
        'presencial' => 'Presencial/Verbal',
        'reuniao' => 'Reunião',
        'interno' => 'Interno',
        'outro' => 'Outro',
    ];

    public static function codigosOrigem(): array
    {
        return array_keys(self::ROTULOS_ORIGEM);
    }
```

Em `app/Services/Blocos.php`, acrescente:

```php
    /** Classe de cor do bloco: bloco-1..12; qualquer outro valor vira bloco-0 (neutro). */
    public static function classePaleta(mixed $paleta): string
    {
        $n = (int) $paleta;

        return $n >= 1 && $n <= 12 ? 'bloco-' . $n : 'bloco-0';
    }
```

Em `app/Services/Usuarios.php`, acrescente:

```php
    public const ROTULOS_PAPEL = ['diretor' => 'Diretor', 'servidor' => 'Servidor', 'consulta' => 'Consulta'];

    /** @return list<array{id:int|string,nome:string}> */
    public static function ativos(): array
    {
        return db()->query('SELECT id, nome FROM usuario WHERE ativo = 1 ORDER BY nome')->fetchAll(\PDO::FETCH_ASSOC);
    }
```

Em `app/Controllers/Demandas.php`:
- acrescente `use Services\Prazo;` e `use Services\Usuarios as UsuariosService;` aos `use`;
- nos dois lugares onde existe o array literal `'origens' => ['1doc' => '1DOC', …]` (`renderLista` e `renderFormularioCaptura`), troque por `'origens' => DemandasService::ROTULOS_ORIGEM,`;
- nos dois lugares onde existe `'statusRotulos' => ['entrada' => 'Entrada', …]`, troque por `'statusRotulos' => StatusDemanda::ROTULOS,`;
- em `renderFormularioCaptura`, troque a linha `$responsaveis = db()->query('SELECT id, nome FROM usuario WHERE ativo = 1 ORDER BY nome')->fetchAll(\PDO::FETCH_ASSOC);` por `$responsaveis = UsuariosService::ativos();`.

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: todos `ok`, `0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Prazo.php app/Services/StatusDemanda.php app/Services/Demandas.php app/Services/Blocos.php app/Services/Usuarios.php app/Controllers/Demandas.php tests/LayoutTest.php
git commit -m "refactor: rotulos de status, origem, papel e prazo no Service"
```

---

### Task 2: Controles base no CSS

Corrige: radio e checkbox esticados a 100%, `[hidden]` derrotado por `.campo { display: flex }`, textarea sem estilo no escuro, botão desabilitado igual ao habilitado, classe `.botao-secundario` inexistente, campos de 1.020 px no desktop.

**Files:**
- Modify: `public/assets/css/app.css`
- Test: `tests/LayoutTest.php`

- [ ] **Step 1: Escrever o teste que falha**

Acrescente em `tests/LayoutTest.php`:

```php
function test_l25_css_controles_base(): void
{
    $css = (string) file_get_contents(RAIZ . '/public/assets/css/app.css');
    contem('[hidden] { display: none !important; }', $css);
    contem('.campo input:not([type="radio"]):not([type="checkbox"])', $css);
    contem('.botao:disabled', $css);
    contem('.botao-perigo', $css);
    contem('.segmentado', $css);
    confere(!str_contains($css, '.campo input, .campo select { width: 100%'), 'regra antiga que esticava radio');
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php l25_css`
Expected: FALHA em `contem('[hidden] { display: none !important; }'…)`.

- [ ] **Step 3: Implementar**

Em `public/assets/css/app.css`, logo depois da linha `:focus-visible { … }`, acrescente:

```css
[hidden] { display: none !important; }
.sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; border: 0; }
```

Apague estas duas linhas:

```css
.campo input, .campo select, .botao { min-height: var(--toque); font: inherit; }
.campo input, .campo select { width: 100%; padding: 8px 12px; border: 1px solid var(--campo-borda); border-radius: var(--raio); background: var(--superficie); color: var(--texto); }
```

e ponha no lugar:

```css
.campo input:not([type="radio"]):not([type="checkbox"]), .campo select, .campo textarea {
  width: 100%; padding: 8px 12px; border: 1px solid var(--campo-borda); border-radius: var(--raio);
  background: var(--superficie); color: var(--texto); font: inherit; }
.campo input:not([type="radio"]):not([type="checkbox"]), .campo select, .botao { min-height: var(--toque); font: inherit; }
.campo textarea { min-height: 88px; }
input[type="radio"], input[type="checkbox"] { width: 20px; height: 20px; margin: 0; flex: none; accent-color: var(--acao); }
```

Apague a linha `.form-captura textarea { … }` (a regra de `.campo textarea` já cobre).

No fim do arquivo, acrescente:

```css
/* Botões */
.botao:disabled, .botao-sec:disabled { background: var(--desabilitado-fundo); color: var(--desabilitado-texto); border-color: transparent; cursor: not-allowed; }
.botao-perigo { min-height: var(--toque); padding: 0 12px; border: 1px solid var(--atrasado-texto); border-radius: var(--raio);
  background: transparent; color: var(--atrasado-texto); font: inherit; font-weight: 600; cursor: pointer; }
.botao-perigo:hover { background: var(--critico-fundo); }
.botoes { display: flex; flex-wrap: wrap; gap: 8px; margin: 16px 0; }
.botoes form { margin: 0; }

/* Avisos */
.aviso-info { background: var(--info-fundo); color: var(--info-texto); border: 1px solid var(--info-borda); border-radius: var(--raio); padding: 10px 12px; }
.vazio { padding: 24px 16px; text-align: center; color: var(--texto-sec); background: var(--superficie); border: 1px dashed var(--borda); border-radius: var(--raio-grande); }

/* Controle segmentado (radio por baixo) */
.segmentado { display: flex; border: 1px solid var(--campo-borda); border-radius: var(--raio); overflow: hidden; background: var(--superficie); }
.segmentado label { flex: 1; display: flex; align-items: center; justify-content: center; min-height: var(--toque); padding: 0 8px;
  font-size: 14px; font-weight: 600; color: var(--texto-sec); text-align: center; cursor: pointer; }
.segmentado label + label { border-left: 1px solid var(--campo-borda); }
.segmentado input { position: absolute; opacity: 0; width: 1px; height: 1px; }
.segmentado label:has(input:checked) { background: var(--acao); color: var(--sobre-escuro); }
.segmentado label:has(input:focus-visible) { outline: 3px solid var(--acao-borda); outline-offset: -3px; }

/* Filtros */
.form-filtros { display: flex; flex-wrap: wrap; gap: 8px 12px; align-items: flex-end; margin-bottom: 16px; }
.form-filtros .campo { margin: 0; flex: 1 1 160px; }
.chips { display: flex; flex-wrap: wrap; gap: 8px; list-style: none; padding: 0; margin: 0 0 16px; }
.chips a { display: inline-flex; align-items: center; min-height: var(--toque); padding: 0 14px; border: 1px solid var(--borda); border-radius: 999px;
  background: var(--superficie); color: var(--texto-2); font-weight: 600; text-decoration: none; }
.chips a[aria-current="page"] { background: var(--acao); border-color: var(--acao); color: var(--sobre-escuro); }

@media (min-width: 1024px) {
  .conteudo { width: 100%; margin-inline: auto; }
  .campo, .form-captura .segmentado { max-width: 640px; }
  .form-filtros .campo { max-width: none; }
}
```

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add public/assets/css/app.css tests/LayoutTest.php
git commit -m "fix: radio, checkbox, hidden e textarea nos campos"
```

---

### Task 3: Shell do celular com uma linha só

Corrige o P0: a barra inferior tinha 122 px porque Administração e Sair formavam uma segunda linha, e o FAB cobria Recebi e Blocos. Deleguei e Recebi levavam a 404.

**Files:**
- Modify: `app/views/layout.php`, `public/assets/css/app.css`, `app/Controllers/Inicio.php`, `app/rotas.php`
- Create: `app/views/em_breve.php`, `public/assets/js/confirmar.js`
- Test: `tests/LayoutTest.php`

- [ ] **Step 1: Escrever os testes que falham**

Acrescente em `tests/LayoutTest.php`:

```php
function test_l25_topo_do_celular_tem_admin_e_sair(): void
{
    $id = criarUsuario('topo@l25.saudeamericana.com.br', 'diretor');
    $html = htmlL25('/', $id);
    contem('<header class="topo">', $html);
    igual(2, substr_count($html, 'action="/sair"'));
    igual(2, substr_count($html, 'href="/admin"'));
    contem('viewport-fit=cover', $html);
    contem('/assets/js/confirmar.js', $html);
}

function test_l25_topo_sem_admin_para_servidor(): void
{
    $id = criarUsuario('topo2@l25.saudeamericana.com.br', 'servidor');
    igual(0, substr_count(htmlL25('/', $id), 'href="/admin"'));
}

function test_l25_deleguei_e_recebi_avisam_sprint_4(): void
{
    $id = criarUsuario('breve@l25.saudeamericana.com.br', 'servidor');
    foreach (['/deleguei', '/recebi'] as $caminho) {
        $r = roteadorL25()->despachar(new Http\Requisicao('GET', $caminho, [], [], [], sessaoDe($id)));
        igual(200, $r->status);
        contem('Sprint 4', $r->corpo);
        contem('aria-current="page"', $r->corpo);
    }
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php l25`
Expected: FALHA em `test_l25_topo_do_celular_tem_admin_e_sair` (`<header class="topo">` ausente) e em `test_l25_deleguei_e_recebi_avisam_sprint_4` (status 404).

- [ ] **Step 3: Implementar**

Crie `public/assets/js/confirmar.js`:

```js
// Pede confirmação antes de enviar qualquer form com data-confirmar="mensagem".
document.addEventListener('submit', function (ev) {
  var msg = ev.target.getAttribute('data-confirmar');
  if (msg && !window.confirm(msg)) {
    ev.preventDefault();
  }
});
```

Crie `app/views/em_breve.php`:

```php
<?php
/** @var string $tituloTela @var string $mensagem */
?>
<h1><?= e($tituloTela) ?></h1>
<p class="vazio"><?= e($mensagem) ?></p>
```

Em `app/Controllers/Inicio.php`, acrescente:

```php
    // ponytail: aviso provisório; as telas reais chegam na Sprint 4 (delegação).
    public function deleguei(Requisicao $req): Resposta
    {
        return $this->emBreve($req, 'Deleguei', 'deleguei', 'O acompanhamento do que você delegou chega na Sprint 4.');
    }

    public function recebi(Requisicao $req): Resposta
    {
        return $this->emBreve($req, 'Recebi', 'recebi', 'As delegações recebidas chegam na Sprint 4.');
    }

    private function emBreve(Requisicao $req, string $titulo, string $ativo, string $mensagem): Resposta
    {
        return Resposta::html(View::pagina('em_breve', $titulo, [
            'tituloTela' => $titulo,
            'mensagem' => $mensagem,
            'usuario' => Auth::usuarioAtual($req->sessao),
            'sessao' => $req->sessao,
        ], $ativo));
    }
```

Em `app/rotas.php`, logo depois da linha `'GET /' => …`, acrescente:

```php
    'GET /deleguei' => [Controllers\Inicio::class, 'deleguei', ['papel' => ['diretor', 'servidor', 'consulta']]],
    'GET /recebi' => [Controllers\Inicio::class, 'recebi', ['papel' => ['diretor', 'servidor', 'consulta']]],
```

Em `app/views/layout.php`:
- troque `<meta name="viewport" content="width=device-width, initial-scale=1">` por `<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">`;
- logo depois de `<link rel="stylesheet" href="/assets/css/app.css">`, acrescente `<script src="/assets/js/confirmar.js" defer></script>`;
- logo depois de `<a class="pular" href="#conteudo">Pular para o conteúdo</a>`, acrescente:

```php
<?php if ($usuario !== null): ?>
<header class="topo">
  <a class="topo-marca" href="/">SCDA</a>
  <?php if ($diretor): ?>
    <a class="topo-link" href="/admin"<?= $ativo === 'admin' ? ' aria-current="page"' : '' ?>>Administração</a>
  <?php endif ?>
  <?php if ($sessao !== null): ?>
    <form class="topo-sair" method="post" action="/sair">
      <input type="hidden" name="_csrf" value="<?= e($csrfSair) ?>">
      <button type="submit" class="topo-link">Sair</button>
    </form>
  <?php endif ?>
</header>
<?php endif ?>
```

Em `public/assets/css/app.css`:
- apague o bloco inteiro `@media (max-width: 1023px) { .nav-rodape { … } … .nav-sair-btn { … } }` (as 7 linhas). Com isso a `.nav-rodape` fica só no desktop, onde já tem regra própria;
- troque a regra `.nav { position: fixed; inset: auto 0 0 0; … }` por:

```css
.nav { position: fixed; inset: auto 0 0 0; background: var(--superficie); border-top: 1px solid var(--borda); z-index: 5; padding-bottom: env(safe-area-inset-bottom); }
```

- na regra `.capturar { … bottom: 72px; … }`, troque `bottom: 72px;` por `bottom: calc(72px + env(safe-area-inset-bottom));`;
- troque `.conteudo { padding: 16px 16px 140px; max-width: 1100px; }` por `.conteudo { padding: 16px 16px calc(140px + env(safe-area-inset-bottom)); max-width: 1100px; }`;
- no fim do arquivo, acrescente:

```css
/* Cabeçalho do celular: marca, Administração e Sair fora da barra inferior */
.topo { display: flex; align-items: center; gap: 4px; padding: 4px 8px 4px 16px; background: var(--superficie); border-bottom: 1px solid var(--borda); }
.topo-marca { margin-right: auto; font: 700 18px var(--fonte-titulo); color: var(--texto); text-decoration: none; }
.topo-sair { margin: 0; }
.topo-link { display: inline-flex; align-items: center; min-height: var(--toque); padding: 0 10px; border: 0; border-radius: var(--raio);
  background: transparent; color: var(--texto-sec); font: inherit; font-size: 14px; font-weight: 600; text-decoration: none; cursor: pointer; }
.topo-link[aria-current="page"] { color: var(--acao-texto); }
@media (min-width: 1024px) { .topo { display: none; } }
```

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `0 falha(s)` (inclui `test_us075_shell_tem_cinco_destinos_e_captura`).

- [ ] **Step 5: Conferir no navegador (360×800)**

Abra `http://localhost:8083/demandas` logado. Com `resize_window` 360×800, rode no `javascript_tool`:

```js
const n = document.querySelector('.nav').getBoundingClientRect();
const f = document.querySelector('.capturar').getBoundingClientRect();
({ navAltura: Math.round(n.height), fabBaixo: Math.round(f.bottom), navTopo: Math.round(n.top),
   recebiLivre: document.elementFromPoint(document.querySelector('a[href="/recebi"]').getBoundingClientRect().x + 5, n.top + 28)?.closest('a')?.getAttribute('href') })
```

Expected: `navAltura` 56 a 57, `fabBaixo` ≤ `navTopo`, `recebiLivre` = `/recebi`.

- [ ] **Step 6: Commit**

```powershell
git add app/views/layout.php app/views/em_breve.php app/Controllers/Inicio.php app/rotas.php public/assets/css/app.css public/assets/js/confirmar.js tests/LayoutTest.php
git commit -m "fix: barra inferior de uma linha e cabecalho no celular"
```

---

### Task 4: Captura em tela cheia no celular

Corrige o P0: o Registrar ficava embaixo da barra a 360 px. No mockup, a captura no celular é tela cheia, com ✕ para fechar e Registrar fixo embaixo. Prazo vira controle segmentado. A compressão de fonte a 11–13 px sai. O select de bloco deixa de mostrar "Na triagem" e "A classificar" juntos.

**Files:**
- Modify: `app/views/demandas_form.php`, `public/assets/css/app.css`
- Test: `tests/LayoutTest.php`

- [ ] **Step 1: Escrever o teste que falha**

```php
function test_l25_captura_tela_cheia_com_registrar_fixo(): void
{
    $id = criarUsuario('cheia@l25.saudeamericana.com.br', 'diretor');
    $html = htmlL25('/demandas/nova', $id);
    contem('class="fechar"', $html);
    contem('class="segmentado"', $html);
    contem('class="barra-registrar"', $html);
    igual(1, substr_count($html, 'A classificar'));
    confere(!str_contains($html, 'Na triagem'), 'opção duplicada removida');
    contem('class="opcao-linha"><input type="checkbox" name="restrita_diretor"', $html);
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php l25_captura`
Expected: FALHA em `contem('class="fechar"'…)`.

- [ ] **Step 3: Implementar a view**

Em `app/views/demandas_form.php`:

1. Troque `<h1>Capturar demanda</h1>` por:

```php
<p class="captura-topo"><a class="fechar" href="/demandas" aria-label="Fechar a captura">✕</a></p>
<h1>Capturar demanda</h1>
```

2. Troque as três linhas `<label class="opcao-linha"><input type="radio" name="prazo_status" …` (dentro do `<fieldset class="campo">` de Prazo) por:

```php
<div class="segmentado">
<label><input type="radio" name="prazo_status" value="definido"<?= $prazoStatus === 'definido' ? ' checked' : '' ?>> Data definida</label>
<label><input type="radio" name="prazo_status" value="sem_prazo"<?= $prazoStatus === 'sem_prazo' || $prazoStatus === '' ? ' checked' : '' ?>> Sem prazo</label>
<label><input type="radio" name="prazo_status" value="a_definir"<?= $prazoStatus === 'a_definir' ? ' checked' : '' ?>> A definir</label>
</div>
```

3. No select `bloco_id`, troque:

```php
<?php if ($diretor): ?>
<option value="">Na triagem</option>
<?php endif ?>
<?php foreach ($blocos as $bloco): ?>
```

por:

```php
<?php if ($diretor): ?>
<option value="">A classificar (triagem)</option>
<?php endif ?>
<?php foreach ($blocos as $bloco): ?>
<?php if ((string) $bloco['nome'] === 'A classificar') { continue; } ?>
```

4. Troque o bloco do checkbox "Restrita ao Diretor":

```php
<div class="campo">
<label class="opcao-linha"><input type="checkbox" name="restrita_diretor" value="1"<?= !empty($entrada['restrita_diretor']) ? ' checked' : '' ?>> Restrita ao Diretor</label>
</div>
```

por (sem o `div.campo`, que punha o checkbox numa coluna flex):

```php
<p><label class="opcao-linha"><input type="checkbox" name="restrita_diretor" value="1"<?= !empty($entrada['restrita_diretor']) ? ' checked' : '' ?>> Restrita ao Diretor</label></p>
```

5. Troque o fim do formulário, de `<p class="texto-sec">Pode ficar para a triagem. A demanda entra no status Entrada.</p>` até `<?php endif ?>` antes de `</form>`, por:

```php
<div class="barra-registrar">
<p class="texto-sec">Pode ficar para a triagem. A demanda entra no status Entrada.</p>
<?php if ($duplicado): ?>
<button type="submit" class="botao">Confirmar e registrar</button>
<?php else: ?>
<button type="submit" id="btn-registrar" class="botao" disabled>Registrar demanda</button>
<?php endif ?>
</div>
```

- [ ] **Step 4: Implementar o CSS**

Em `public/assets/css/app.css`, apague o bloco inteiro que começa em `/* Captura em 360 px: caber o Registrar sem rolar (scroll 0), com todos os campos visíveis */` e termina no `}` que fecha o `@media (max-width: 480px)`. No fim do arquivo, acrescente:

```css
/* Captura: tela cheia no celular, Registrar sempre à vista */
.captura-topo { margin: 0; }
.fechar { display: inline-flex; align-items: center; justify-content: center; min-width: var(--toque); min-height: var(--toque);
  margin-left: -10px; font-size: 22px; color: var(--texto-sec); text-decoration: none; }
.form-captura fieldset.campo { border: 0; padding: 0; margin: 0 0 14px; min-inline-size: 0; }
.form-captura fieldset.campo legend { padding: 0; margin-bottom: 6px; }
.barra-registrar { position: sticky; bottom: 0; z-index: 2; margin: 16px -16px 0; padding: 8px 16px calc(12px + env(safe-area-inset-bottom));
  background: var(--fundo); border-top: 1px solid var(--divisor); }
.barra-registrar p { margin: 0 0 8px; font-size: 13.5px; }
.barra-registrar .botao { width: 100%; }
@media (max-width: 1023px) {
  body:has(.form-captura) .nav, body:has(.form-captura) .topo { display: none; }
  .conteudo:has(.form-captura) { padding-bottom: 0; }
}
@media (min-width: 1024px) {
  .barra-registrar { position: static; margin: 16px 0 0; padding: 0; border: 0; background: none; }
  .barra-registrar .botao { width: auto; }
}
```

- [ ] **Step 5: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `0 falha(s)` (inclui `test_us011_formulario_mostra_quatro_campos`).

- [ ] **Step 6: Conferir no navegador (360×800, claro e escuro)**

Em `http://localhost:8083/demandas/nova`, com `resize_window` 360×800, rode:

```js
const b = document.querySelector('#btn-registrar').getBoundingClientRect();
({ registrarTopo: Math.round(b.top), registrarBaixo: Math.round(b.bottom), innerHeight,
   tocavel: document.elementFromPoint(b.x + b.width / 2, b.y + b.height / 2)?.id,
   navVisivel: getComputedStyle(document.querySelector('.nav')).display,
   radioLargura: Math.round(document.querySelector('input[name="prazo_status"]').getBoundingClientRect().width),
   dataPrazoOculta: document.querySelector('#bloco-data-prazo').offsetParent === null,
   rotuloFonte: getComputedStyle(document.querySelector('label[for="titulo"]')).fontSize })
```

Expected: `registrarBaixo` ≤ `innerHeight`, `tocavel` = `btn-registrar`, `navVisivel` = `none`, `radioLargura` ≤ 1, `dataPrazoOculta` = `true` com "Sem prazo" marcado, `rotuloFonte` = `15px`. Clique "Data definida": a data aparece; "Mais campos": o Registrar continua visível embaixo ao rolar. Repita com `colorScheme: "dark"`.

- [ ] **Step 7: Commit**

```powershell
git add app/views/demandas_form.php public/assets/css/app.css tests/LayoutTest.php
git commit -m "fix: captura em tela cheia no celular com registrar fixo"
```

---

### Task 5: Lista de demandas em cartões e tabela

Corrige o P1: a lista era uma `<ul>` com marcadores, sem estilo, sem responsável nem protocolo, e os filtros tinham 18–21 px de altura. Mesma marcação vira cartão abaixo de 1024 px e tabela acima.

**Files:**
- Modify: `app/Services/Demandas.php` (`listar`, `porId`), `app/Controllers/Demandas.php` (`renderLista`), `app/views/demandas_lista.php`, `public/assets/css/app.css`
- Test: `tests/LayoutTest.php`

- [ ] **Step 1: Escrever os testes que falham**

```php
function test_l25_lista_em_tabela_com_prazo_bloco_e_responsavel(): void
{
    $dir = criarUsuario('lista@l25.saudeamericana.com.br', 'diretor');
    $bloco = criarBloco('Lista L25');
    db()->prepare(
        'INSERT INTO demanda (titulo, bloco_id, canal_origem, status, prazo_status, prazo_data, responsavel_id, protocolo)
         VALUES (?,?,?,?,?,?,?,?)'
    )->execute(['Ofício L25', $bloco, '1doc', 'entrada', 'definido', '2026-12-01', $dir, '2026.000.555-1']);
    $html = htmlL25('/demandas', $dir);
    contem('class="tabela tabela-cartoes"', $html);
    contem('data-rotulo="Prazo"', $html);
    contem('>01/12/2026<', $html);
    contem('2026.000.555-1', $html);
    contem('data-rotulo="Responsável">Teste<', $html);
    contem('class="form-filtros"', $html);
    confere(!str_contains($html, 'lista-demandas'), 'lista antiga removida');
}

function test_l25_lista_vazia_orienta(): void
{
    $srv = criarUsuario('vazia@l25.saudeamericana.com.br', 'servidor');
    contem('Nenhuma demanda encontrada', htmlL25('/demandas', $srv));
}

function test_l25_listar_e_porid_trazem_responsavel(): void
{
    $dir = criarUsuario('resp@l25.saudeamericana.com.br', 'diretor');
    $bloco = criarBloco('Resp L25');
    db()->prepare('INSERT INTO demanda (titulo, bloco_id, canal_origem, status, responsavel_id) VALUES (?,?,?,?,?)')
        ->execute(['Resp L25', $bloco, 'interno', 'entrada', $dir]);
    $id = (int) db()->lastInsertId();
    $usuario = ['id' => $dir, 'papel' => 'diretor'];
    $linhas = array_values(array_filter(Services\Demandas::listar($usuario, []), fn ($l) => (int) $l['id'] === $id));
    igual('Teste', $linhas[0]['responsavel_nome'] ?? null);
    igual('Teste', Services\Demandas::porId($id, $usuario, '127.0.0.1')['responsavel_nome'] ?? null);
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php l25_lista`
Expected: FALHA em `contem('class="tabela tabela-cartoes"'…)`.

- [ ] **Step 3: Implementar o Service**

Em `app/Services/Demandas.php`, substitua o método `listar` inteiro por:

```php
    /** @return list<array<string,mixed>> */
    public static function listar(array $usuario, array $filtros): array
    {
        $canalFiltro = null;
        if (array_key_exists('canal_origem', $filtros)) {
            $canal = (string) $filtros['canal_origem'];
            if (self::origemValida($canal)) {
                $canalFiltro = $canal;
            }
        }

        $base = 'SELECT d.*, u.nome AS responsavel_nome FROM demanda d LEFT JOIN usuario u ON u.id = d.responsavel_id';
        $onde = [];
        $params = [];
        if (($usuario['papel'] ?? '') !== 'diretor') {
            $visiveis = Acesso::blocosVisiveis($usuario);
            if ($visiveis === []) {
                return [];
            }
            $onde[] = 'd.restrita_diretor = 0';
            $onde[] = 'd.bloco_id IN (' . implode(',', array_fill(0, count($visiveis), '?')) . ')';
            $params = $visiveis;
        }
        if ($canalFiltro !== null) {
            $onde[] = 'd.canal_origem = ?';
            $params[] = $canalFiltro;
        }
        $sql = $base . ($onde !== [] ? ' WHERE ' . implode(' AND ', $onde) : '') . ' ORDER BY d.id';
        $st = db()->prepare($sql);
        $st->execute($params);

        return $st->fetchAll(\PDO::FETCH_ASSOC);
    }
```

Em `porId`, troque `$st = db()->prepare('SELECT * FROM demanda WHERE id = ?');` por:

```php
        $st = db()->prepare(
            'SELECT d.*, u.nome AS responsavel_nome FROM demanda d LEFT JOIN usuario u ON u.id = d.responsavel_id WHERE d.id = ?'
        );
```

- [ ] **Step 4: Implementar o controller**

Em `app/Controllers/Demandas.php`, em `renderLista`, logo antes de `$blocosPorId = [];`, acrescente:

```php
        foreach ($demandas as &$linha) {
            $prazoData = $linha['prazo_data'] !== null ? (string) $linha['prazo_data'] : null;
            $linha['prazo_rotulo'] = Prazo::rotulo((string) $linha['prazo_status'], $prazoData);
            $linha['prazo_classe'] = Prazo::classe((string) $linha['prazo_status']);
        }
        unset($linha);
```

- [ ] **Step 5: Implementar a view**

Substitua `app/views/demandas_lista.php` inteiro por:

```php
<?php
/** @var list<array<string,mixed>> $demandas @var array<int,array<string,mixed>> $blocosPorId @var string $origemFiltro @var string $busca @var bool $diretor @var string $hoje @var array<string,string> $origens @var array<string,string> $statusRotulos */
$dataBr = static function (?string $iso): string {
    $dt = $iso !== null && $iso !== '' ? \DateTimeImmutable::createFromFormat('!Y-m-d', $iso) : false;

    return $dt !== false ? $dt->format('d/m/Y') : '';
};
?>
<h1>Demandas</h1>
<form class="form-filtros" method="get" action="/demandas">
<div class="campo">
<label for="busca-protocolo">Buscar protocolo</label>
<input id="busca-protocolo" type="search" name="q" value="<?= e($busca) ?>" autocomplete="off">
</div>
<div class="campo">
<label for="filtro-origem">Origem</label>
<select id="filtro-origem" name="origem">
<option value="">Todas</option>
<?php foreach ($origens as $codigo => $rotulo): ?>
<option value="<?= e($codigo) ?>"<?= $origemFiltro === $codigo ? ' selected' : '' ?>><?= e($rotulo) ?></option>
<?php endforeach ?>
</select>
</div>
<button type="submit" class="botao">Filtrar</button>
</form>
<?php if ($demandas === []): ?>
<p class="vazio">Nenhuma demanda encontrada. Use <strong>Capturar</strong> para registrar a primeira.</p>
<?php else: ?>
<div class="cartao">
<table class="tabela tabela-cartoes">
<thead>
<tr><th>Demanda</th><th>Bloco</th><th>Status</th><th>Prazo</th><th>Próxima ação</th><th>Responsável</th></tr>
</thead>
<tbody>
<?php foreach ($demandas as $d): ?>
<?php
$bloco = $blocosPorId[(int) $d['bloco_id']] ?? null;
$sigla = $bloco !== null ? trim((string) ($bloco['sigla'] ?? '')) : '';
if ($bloco !== null && $sigla === '') {
    $sigla = (string) $bloco['nome'];
}
$referencia = (string) ($d['protocolo'] ?? $d['referencia_origem'] ?? '');
$proximaAcao = trim((string) ($d['proxima_acao'] ?? ''));
$proximaIso = (string) ($d['proxima_acao_data'] ?? '');
$acaoVencida = $proximaIso !== '' && $proximaIso < $hoje;
?>
<tr>
<td data-rotulo="Demanda"><a class="titulo-demanda" href="/demandas/<?= (int) $d['id'] ?>"><?= e((string) $d['titulo']) ?></a><?php if ($referencia !== ''): ?> <span class="texto-sec ref-demanda"><?= e($referencia) ?></span><?php endif ?><?php if ($diretor && (int) ($d['restrita_diretor'] ?? 0) === 1): ?> <span class="selo-restrita">Restrita</span><?php endif ?></td>
<td data-rotulo="Bloco"><?php if ($sigla !== ''): ?><span class="chip-bloco <?= e(Services\Blocos::classePaleta($bloco['paleta'] ?? null)) ?>"><?= e($sigla) ?></span><?php endif ?></td>
<td data-rotulo="Status"><?= e($statusRotulos[(string) $d['status']] ?? (string) $d['status']) ?></td>
<td data-rotulo="Prazo"><span class="sem <?= e((string) $d['prazo_classe']) ?>"><?= e((string) $d['prazo_rotulo']) ?></span></td>
<td data-rotulo="Próxima ação"<?= $acaoVencida ? ' class="acao-vencida"' : '' ?>><?= e($proximaAcao) ?><?php if ($proximaIso !== ''): ?><?= $proximaAcao !== '' ? ' · ' : '' ?><?= e($dataBr($proximaIso)) ?><?php endif ?></td>
<td data-rotulo="Responsável"><?= e((string) ($d['responsavel_nome'] ?? '')) ?></td>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div>
<?php endif ?>
```

Observação: não deixe espaço nem quebra de linha dentro dos `<td>` que podem ficar vazios (Bloco, Próxima ação, Responsável). O CSS usa `td:empty` para esconder a linha do cartão.

- [ ] **Step 6: Implementar o CSS**

No fim de `public/assets/css/app.css`:

```css
/* Tabela que vira cartões abaixo de 1024 px (demandas, usuários, blocos, pessoas) */
.tabela td a { display: inline-flex; align-items: center; min-height: var(--toque); }
.titulo-demanda { font-weight: 600; }
.ref-demanda { font-size: 13px; }
.selo-restrita { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12.5px; font-weight: 600;
  background: var(--neutro-fundo); color: var(--texto-2); border: 1px solid var(--neutro-borda); }
.tabela th { font-size: 13px; color: var(--texto-sec); font-weight: 600; }
@media (max-width: 1023px) {
  .cartao:has(> .tabela-cartoes) { background: none; border: 0; padding: 0; }
  .tabela-cartoes thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
  .tabela-cartoes, .tabela-cartoes tbody, .tabela-cartoes tr, .tabela-cartoes td { display: block; }
  .tabela-cartoes tr { margin-bottom: 12px; padding: 8px 16px; background: var(--superficie); border: 1px solid var(--borda); border-radius: var(--raio-grande); }
  .tabela-cartoes td { display: flex; align-items: baseline; gap: 8px; padding: 4px 0; border: 0; }
  .tabela-cartoes td::before { content: attr(data-rotulo); flex: 0 0 96px; font-size: 12.5px; color: var(--texto-sec); }
  .tabela-cartoes td:first-child { display: block; }
  .tabela-cartoes td:first-child::before { content: none; }
  .tabela-cartoes td:empty { display: none; }
}
```

> ponytail: `display: block` em `tr`/`td` faz alguns leitores de tela perderem a semântica de tabela no celular. Com 3–5 usuários internos, ficou assim; se alguém usar leitor de tela, acrescente `role="table|row|cell"` na marcação.

- [ ] **Step 7: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `0 falha(s)` (inclui `test_us012_lista_filtra_origem` e `test_us022_restrita_some_para_servidor_lista_busca_url`).

- [ ] **Step 8: Conferir no navegador**

`/demandas` a 360×800: cartões sem rolagem lateral (`document.documentElement.scrollWidth === 360`), campos de filtro com 44 px (`#busca-protocolo` e `#filtro-origem`). A 1440×900: tabela com as 6 colunas. Claro e escuro.

- [ ] **Step 9: Commit**

```powershell
git add app/Services/Demandas.php app/Controllers/Demandas.php app/views/demandas_lista.php public/assets/css/app.css tests/LayoutTest.php
git commit -m "feat: lista de demandas em cartoes no celular e tabela no desktop"
```

---

### Task 6: Detalhe com cabeçalho, ações recolhidas e linha do tempo legível

Corrige o P0 (o detalhe não mostrava bloco, origem, protocolo, prazo, solicitante nem responsável) e os P1 do detalhe: três formulários abertos ao mesmo tempo, responsável da subtarefa pedido por ID e linha do tempo com nome de coluna cru.

**Files:**
- Modify: `app/Services/Demandas.php`, `app/Controllers/Demandas.php` (`ver`, `subtarefasDaDemanda`, `linhaDoTempo`), `app/views/demandas_detalhe.php`, `public/assets/css/app.css`
- Test: `tests/LayoutTest.php`

- [ ] **Step 1: Escrever os testes que falham**

```php
function test_l25_detalhe_mostra_cabecalho_da_demanda(): void
{
    $dir = criarUsuario('det@l25.saudeamericana.com.br', 'diretor');
    $bloco = criarBloco('Detalhe L25');
    $pessoa = Services\Pessoas::criar(['nome' => 'Câmara Municipal L25', 'tipo' => 'externo'], $dir, '127.0.0.1');
    db()->prepare(
        'INSERT INTO demanda (titulo, bloco_id, canal_origem, status, prazo_status, prazo_data, responsavel_id, solicitante_id, protocolo)
         VALUES (?,?,?,?,?,?,?,?,?)'
    )->execute(['Requerimento L25', $bloco, '1doc', 'entrada', 'definido', '2026-12-05', $dir, $pessoa, '2026.000.777-2']);
    $id = (int) db()->lastInsertId();
    $html = htmlL25('/demandas/' . $id, $dir);
    contem('>Detalhe L25<', $html);
    contem('1DOC · 2026.000.777-2', $html);
    contem('Câmara Municipal L25', $html);
    contem('Prazo: 05/12/2026', $html);
    contem('<details class="painel-acao">', $html);
}

function test_l25_subtarefa_escolhe_responsavel_por_nome(): void
{
    $dir = criarUsuario('sub@l25.saudeamericana.com.br', 'diretor');
    $id = criarDemanda(criarBloco('Sub L25'));
    $html = htmlL25('/demandas/' . $id, $dir);
    contem('<select id="sub-responsavel" name="responsavel_id">', $html);
    confere(!str_contains($html, 'type="number" id="sub-responsavel"'), 'responsável por ID removido');
    contem('Nenhuma subtarefa', $html);
}

function test_l25_linha_do_tempo_com_rotulos(): void
{
    $dir = ['id' => criarUsuario('tl@l25.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $r = Services\Demandas::criar(['titulo' => 'Linha L25', 'canal_origem' => 'interno', 'prazo_status' => 'sem_prazo'], $dir, '127.0.0.1');
    Services\Demandas::atualizar((int) $r['id'], ['status' => 'triagem'], $dir, '127.0.0.1');
    $html = htmlL25('/demandas/' . (int) $r['id'], (int) $dir['id']);
    contem('Título: — → Linha L25', $html);
    contem('Status: Entrada → Triagem', $html);
    confere(!str_contains($html, '>titulo<'), 'nome de coluna cru');
}

function test_l25_valor_legivel(): void
{
    igual('—', Services\Demandas::valorLegivel('titulo', null));
    igual('Em execução', Services\Demandas::valorLegivel('status', 'em_execucao'));
    igual('Pendente', Services\Demandas::valorLegivel('status', 'pendente'));
    igual('WhatsApp', Services\Demandas::valorLegivel('canal_origem', 'whatsapp'));
    igual('A definir', Services\Demandas::valorLegivel('prazo_status', 'a_definir'));
    igual('Sim', Services\Demandas::valorLegivel('restrita_diretor', '1'));
    igual('05/12/2026', Services\Demandas::valorLegivel('prazo_data', '2026-12-05'));
    $bloco = criarBloco('Valor L25');
    igual('Valor L25', Services\Demandas::valorLegivel('bloco_id', (string) $bloco));
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php l25`
Expected: FALHA em `test_l25_detalhe_mostra_cabecalho_da_demanda` (`>Detalhe L25<` ausente) e em `test_l25_valor_legivel` (`Call to undefined method … valorLegivel()`).

- [ ] **Step 3: Implementar o Service**

Em `app/Services/Demandas.php`, acrescente junto das constantes:

```php
    public const ROTULOS_CAMPO = [
        'titulo' => 'Título',
        'descricao' => 'Descrição',
        'canal_origem' => 'Origem',
        'referencia_origem' => 'Referência de origem',
        'protocolo' => 'Protocolo',
        'bloco_id' => 'Bloco',
        'tipo_id' => 'Tipo',
        'solicitante_id' => 'Solicitante',
        'responsavel_id' => 'Responsável',
        'prazo_status' => 'Prazo',
        'prazo_data' => 'Data do prazo',
        'status' => 'Status',
        'motivo_status' => 'Motivo',
        'proxima_acao' => 'Próxima ação',
        'proxima_acao_data' => 'Data da próxima ação',
        'aguardando_pessoa_id' => 'Aguardando',
        'aguardando_cobrar_em' => 'Cobrar em',
        'evidencia_texto' => 'Evidência',
        'evidencia_protocolo_saida' => 'Protocolo de saída',
        'evidencia_data_saida' => 'Data de saída',
        'esforco_estimado_min' => 'Esforço (min)',
        'restrita_diretor' => 'Restrita ao Diretor',
    ];
```

e os métodos:

```php
    /**
     * Textos prontos do topo do detalhe.
     * @return array{bloco:string,bloco_classe:string,origem:string,referencia:string,solicitante:string,responsavel:string,prazo:string,prazo_classe:string}
     */
    public static function cabecalho(array $demanda): array
    {
        $st = db()->prepare(
            'SELECT b.nome, b.sigla, b.paleta, p.nome AS solicitante
             FROM bloco b LEFT JOIN pessoa_orgao p ON p.id = ?
             WHERE b.id = ?'
        );
        $st->execute([$demanda['solicitante_id'], (int) $demanda['bloco_id']]);
        $r = $st->fetch(\PDO::FETCH_ASSOC) ?: [];
        $sigla = trim((string) ($r['sigla'] ?? ''));
        $prazoStatus = (string) $demanda['prazo_status'];
        $prazoData = $demanda['prazo_data'] !== null ? (string) $demanda['prazo_data'] : null;
        $canal = (string) $demanda['canal_origem'];

        return [
            'bloco' => $sigla !== '' ? $sigla : (string) ($r['nome'] ?? ''),
            'bloco_classe' => Blocos::classePaleta($r['paleta'] ?? null),
            'origem' => self::ROTULOS_ORIGEM[$canal] ?? $canal,
            'referencia' => (string) ($demanda['protocolo'] ?? $demanda['referencia_origem'] ?? ''),
            'solicitante' => (string) ($r['solicitante'] ?? ''),
            'responsavel' => (string) ($demanda['responsavel_nome'] ?? ''),
            'prazo' => Prazo::rotulo($prazoStatus, $prazoData),
            'prazo_classe' => Prazo::classe($prazoStatus),
        ];
    }

    /** Valor de movimentação em texto de gente: rótulo, nome no lugar de id, data dd/mm/aaaa. */
    public static function valorLegivel(string $campo, ?string $valor): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }

        return match ($campo) {
            'status' => StatusDemanda::ROTULOS[$valor] ?? ucfirst($valor),
            'canal_origem' => self::ROTULOS_ORIGEM[$valor] ?? $valor,
            'prazo_status' => Prazo::rotulo($valor, null),
            'restrita_diretor' => $valor === '1' ? 'Sim' : 'Não',
            'bloco_id' => self::nomePorId('bloco', $valor),
            'responsavel_id' => self::nomePorId('usuario', $valor),
            'solicitante_id', 'aguardando_pessoa_id' => self::nomePorId('pessoa_orgao', $valor),
            default => preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) === 1
                && ($dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $valor)) !== false
                ? $dt->format('d/m/Y')
                : $valor,
        };
    }

    private static function nomePorId(string $tabela, string $id): string
    {
        // ponytail: $tabela vem só do match de valorLegivel(), nunca da requisição.
        $st = db()->prepare("SELECT nome FROM {$tabela} WHERE id = ?");
        $st->execute([(int) $id]);
        $nome = $st->fetchColumn();

        return $nome !== false ? (string) $nome : '#' . $id;
    }
```

- [ ] **Step 4: Implementar o controller**

Em `app/Controllers/Demandas.php`:

No método `ver`, no array passado a `View::pagina('demandas_detalhe', …)`, acrescente:

```php
            'cabecalho' => DemandasService::cabecalho($demanda),
            'responsaveis' => UsuariosService::ativos(),
```

Troque o SQL de `subtarefasDaDemanda` por:

```php
        $st = db()->prepare(
            'SELECT s.*, u.nome AS responsavel_nome
             FROM subtarefa s LEFT JOIN usuario u ON u.id = s.responsavel_id
             WHERE s.demanda_id = ? ORDER BY s.ordem, s.id'
        );
```

Em `linhaDoTempo`, logo depois de `$row['quando'] = $dt->format('d/m/Y H:i');`, acrescente:

```php
            $campo = (string) $row['campo'];
            $row['campo_rotulo'] = $row['entidade'] === 'subtarefa'
                ? 'Subtarefa'
                : (DemandasService::ROTULOS_CAMPO[$campo] ?? $campo);
            $row['antes'] = DemandasService::valorLegivel($campo, $row['valor_anterior'] !== null ? (string) $row['valor_anterior'] : null);
            $row['depois'] = DemandasService::valorLegivel($campo, $row['valor_novo'] !== null ? (string) $row['valor_novo'] : null);
```

- [ ] **Step 5: Implementar a view**

Substitua `app/views/demandas_detalhe.php` inteiro por:

```php
<?php
/** @var array<string,mixed> $demanda @var array<string,string> $cabecalho @var list<string> $destinos @var list<array<string,mixed>> $subtarefas @var array{feitas:int,total:int,minutos:int} $resumoSub @var list<array<string,mixed>> $timeline @var list<array<string,mixed>> $pessoas @var list<array<string,mixed>> $responsaveis @var bool $podeEditar @var string $csrf @var string $erro @var string $aviso @var string $hoje @var array<string,string> $statusRotulos */
$status = (string) ($demanda['status'] ?? 'entrada');
$trilha = ['entrada', 'triagem', 'em_execucao', 'aguardando_terceiros', 'em_revisao', 'concluida'];
$dataBr = static function (?string $iso): string {
    $dt = $iso !== null && $iso !== '' ? \DateTimeImmutable::createFromFormat('!Y-m-d', $iso) : false;

    return $dt !== false ? $dt->format('d/m/Y') : '';
};
$proximaIso = (string) ($demanda['proxima_acao_data'] ?? '');
$acaoVencida = $proximaIso !== '' && $proximaIso < $hoje;
$idDemanda = (int) $demanda['id'];
?>
<p class="migalha"><a href="/demandas">Demandas</a> <span aria-hidden="true">›</span> #<?= $idDemanda ?></p>
<h1><?= e((string) $demanda['titulo']) ?></h1>
<p class="meta-demanda">
<span class="chip-bloco <?= e($cabecalho['bloco_classe']) ?>"><?= e($cabecalho['bloco']) ?></span>
<span class="selo-status"><?= e($statusRotulos[$status] ?? $status) ?></span>
<span class="sem <?= e($cabecalho['prazo_classe']) ?>">Prazo: <?= e($cabecalho['prazo']) ?></span>
<?php if ((int) ($demanda['restrita_diretor'] ?? 0) === 1): ?><span class="selo-restrita">Restrita</span><?php endif ?>
</p>
<dl class="dados-demanda">
<div><dt>Origem</dt><dd><?= e($cabecalho['origem']) ?><?php if ($cabecalho['referencia'] !== ''): ?> · <?= e($cabecalho['referencia']) ?><?php endif ?></dd></div>
<div><dt>Solicitante</dt><dd><?= e($cabecalho['solicitante'] !== '' ? $cabecalho['solicitante'] : '—') ?></dd></div>
<div><dt>Responsável</dt><dd><?= e($cabecalho['responsavel'] !== '' ? $cabecalho['responsavel'] : '—') ?></dd></div>
</dl>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<?php if ($aviso !== ''): ?>
<p class="aviso-info" role="status"><?= e($aviso) ?></p>
<?php endif ?>
<?php if ($status === 'arquivada'): ?>
<p><strong>Arquivada</strong> <?= e((string) ($demanda['motivo_status'] ?? '')) ?></p>
<?php else: ?>
<nav class="trilha-status" aria-label="Progresso do status">
<ol>
<?php foreach ($trilha as $passo): ?>
<li<?= $passo === $status ? ' aria-current="step"' : '' ?>><?= e($statusRotulos[$passo] ?? $passo) ?></li>
<?php endforeach ?>
</ol>
</nav>
<?php endif ?>
<?php if ($podeEditar && $destinos !== []): ?>
<details class="painel-acao">
<summary class="botao-sec">Mudar status</summary>
<form class="form-detalhe" method="post" action="/demandas/<?= $idDemanda ?>">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="status-destino">Mudar status para</label>
<select id="status-destino" name="status">
<option value="">—</option>
<?php foreach ($destinos as $dest): ?>
<option value="<?= e($dest) ?>"><?= e($statusRotulos[$dest] ?? $dest) ?></option>
<?php endforeach ?>
</select>
</div>
<div id="campos-motivo" class="campos-condicionais" hidden>
<div class="campo">
<label for="motivo_status">Motivo</label>
<input type="text" id="motivo_status" name="motivo_status" value="<?= e((string) ($demanda['motivo_status'] ?? '')) ?>">
</div>
</div>
<div id="campos-aguardando" class="campos-condicionais" hidden>
<div class="campo">
<label for="aguardando_pessoa_id">Pessoa</label>
<select id="aguardando_pessoa_id" name="aguardando_pessoa_id">
<option value="">—</option>
<?php foreach ($pessoas as $pessoa): ?>
<?php if ((int) ($pessoa['ativo'] ?? 1) !== 1) { continue; } ?>
<option value="<?= (int) $pessoa['id'] ?>"<?= (int) ($demanda['aguardando_pessoa_id'] ?? 0) === (int) $pessoa['id'] ? ' selected' : '' ?>><?= e((string) $pessoa['nome']) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="campo">
<label for="aguardando_cobrar_em">Cobrar em</label>
<input type="date" id="aguardando_cobrar_em" name="aguardando_cobrar_em" value="<?= e((string) ($demanda['aguardando_cobrar_em'] ?? '')) ?>">
</div>
</div>
<div id="campos-concluida" class="campos-condicionais" hidden>
<div class="campo">
<label for="evidencia_texto">Evidência (texto)</label>
<textarea id="evidencia_texto" name="evidencia_texto" rows="3"><?= e((string) ($demanda['evidencia_texto'] ?? '')) ?></textarea>
</div>
<div class="campo">
<label for="evidencia_protocolo_saida">Protocolo de saída</label>
<input type="text" id="evidencia_protocolo_saida" name="evidencia_protocolo_saida" value="<?= e((string) ($demanda['evidencia_protocolo_saida'] ?? '')) ?>">
</div>
<div class="campo">
<label for="evidencia_data_saida">Data de saída</label>
<input type="date" id="evidencia_data_saida" name="evidencia_data_saida" value="<?= e((string) ($demanda['evidencia_data_saida'] ?? '')) ?>">
</div>
</div>
<button type="submit" class="botao">Salvar status</button>
</form>
</details>
<?php endif ?>
<section class="secao-detalhe">
<h2>Próximo passo</h2>
<?php if (trim((string) ($demanda['proxima_acao'] ?? '')) !== ''): ?>
<p class="proximo-passo<?= $acaoVencida ? ' acao-vencida' : '' ?>"><?= e((string) $demanda['proxima_acao']) ?><?php if ($proximaIso !== ''): ?> · <?= e($dataBr($proximaIso)) ?><?php endif ?></p>
<?php if ($podeEditar): ?>
<details class="painel-acao">
<summary class="botao">Feito, definir o próximo</summary>
<form method="post" action="/demandas/<?= $idDemanda ?>">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<input type="hidden" name="feito" value="1">
<div class="campo">
<label for="proxima_acao_nova">Nova próxima ação</label>
<input type="text" id="proxima_acao_nova" name="proxima_acao" required>
</div>
<div class="campo">
<label for="proxima_acao_data_nova">Data</label>
<input type="date" id="proxima_acao_data_nova" name="proxima_acao_data" required>
</div>
<button type="submit" class="botao">Salvar próximo passo</button>
</form>
</details>
<?php endif ?>
<?php else: ?>
<p class="texto-sec">Nenhuma ação definida.</p>
<?php endif ?>
</section>
<section class="secao-detalhe">
<h2>Subtarefas</h2>
<?php if ($subtarefas === []): ?>
<p class="texto-sec">Nenhuma subtarefa. Quebre o trabalho em passos de 15 a 30 min.</p>
<?php else: ?>
<p><?= (int) $resumoSub['feitas'] ?> de <?= (int) $resumoSub['total'] ?> · faltam <?= (int) $resumoSub['minutos'] ?> min</p>
<ul class="lista-subtarefas">
<?php foreach ($subtarefas as $sub): ?>
<?php
$subStatus = (string) ($sub['status'] ?? '');
$meta = array_values(array_filter([
    (string) ($sub['responsavel_nome'] ?? ''),
    $sub['esforco_min'] !== null ? (int) $sub['esforco_min'] . ' min' : '',
    $dataBr(isset($sub['prazo_data']) ? (string) $sub['prazo_data'] : null),
]));
?>
<li class="subtarefa<?= $subStatus === 'concluida' ? ' subtarefa-feita' : '' ?>">
<span class="subtarefa-texto"><?= e((string) $sub['descricao']) ?><?php if ($meta !== []): ?><span class="texto-sec"><?= e(implode(' · ', $meta)) ?></span><?php endif ?></span>
<?php if ($podeEditar && $subStatus !== 'concluida' && $subStatus !== 'cancelada'): ?>
<form class="form-inline" method="post" action="/demandas/<?= $idDemanda ?>/subtarefas/<?= (int) $sub['id'] ?>/concluir">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao-sec">Concluir</button>
</form>
<?php endif ?>
</li>
<?php endforeach ?>
</ul>
<?php endif ?>
<?php if ($podeEditar): ?>
<details class="painel-acao">
<summary class="botao-sec">Adicionar subtarefa de 15 a 30 min</summary>
<form method="post" action="/demandas/<?= $idDemanda ?>/subtarefas">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="sub-descricao">Descrição</label>
<input type="text" id="sub-descricao" name="descricao" required>
</div>
<div class="campo">
<label for="sub-responsavel">Responsável</label>
<select id="sub-responsavel" name="responsavel_id">
<option value="">—</option>
<?php foreach ($responsaveis as $resp): ?>
<option value="<?= (int) $resp['id'] ?>"><?= e((string) $resp['nome']) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="campo">
<label for="sub-prazo">Prazo</label>
<input type="date" id="sub-prazo" name="prazo_data">
</div>
<div class="campo">
<label for="sub-esforco">Esforço</label>
<select id="sub-esforco" name="esforco_min">
<option value="">—</option>
<option value="15">15 min</option>
<option value="30">30 min</option>
</select>
</div>
<button type="submit" class="botao">Adicionar subtarefa</button>
</form>
</details>
<?php endif ?>
</section>
<section class="secao-detalhe">
<h2>Linha do tempo</h2>
<ul class="linha-do-tempo">
<?php foreach ($timeline as $evt): ?>
<li>
<span class="timeline-quando"><?= e((string) $evt['quando']) ?> · <?= e((string) ($evt['usuario_nome'] ?? '—')) ?></span>
<span class="timeline-campo"><?= e((string) $evt['campo_rotulo']) ?>: <?= e((string) $evt['antes']) ?> → <?= e((string) $evt['depois']) ?></span>
</li>
<?php endforeach ?>
</ul>
</section>
<script src="/assets/js/detalhe.js" defer></script>
```

- [ ] **Step 6: Implementar o CSS**

No fim de `public/assets/css/app.css`:

```css
/* Detalhe da demanda */
.migalha { margin: 0; font-size: 13.5px; color: var(--texto-sec); }
.meta-demanda { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: 0 0 12px; }
.selo-status { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12.5px; font-weight: 600;
  background: var(--info-fundo); color: var(--info-texto); border: 1px solid var(--info-borda); }
.dados-demanda { display: grid; gap: 6px; margin: 0 0 16px; }
.dados-demanda div { display: flex; gap: 8px; }
.dados-demanda dt { flex: 0 0 96px; font-size: 13.5px; color: var(--texto-sec); }
.dados-demanda dd { margin: 0; }
@media (min-width: 768px) {
  .dados-demanda { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .dados-demanda div { flex-direction: column; gap: 2px; }
  .dados-demanda dt { flex: none; }
}
.painel-acao { margin: 8px 0 16px; }
.painel-acao > summary { display: inline-flex; align-items: center; list-style: none; cursor: pointer; }
.painel-acao > summary::-webkit-details-marker { display: none; }
.painel-acao[open] > summary { margin-bottom: 12px; }
.painel-acao > form { padding: 16px; background: var(--superficie); border: 1px solid var(--borda); border-radius: var(--raio-grande); }
.subtarefa { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 8px 0; border-bottom: 1px solid var(--divisor); }
.subtarefa-texto { display: flex; flex-direction: column; gap: 2px; }
.subtarefa-feita .subtarefa-texto { color: var(--texto-sec); text-decoration: line-through; }
```

- [ ] **Step 7: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `0 falha(s)`.

- [ ] **Step 8: Conferir no navegador**

Abra uma demanda de teste (no banco de desenvolvimento, ids 9–14 têm título "[UI] …") a 360×800 e 1440×900, claro e escuro. Confira: cabeçalho com chip de bloco, status e prazo; "Mudar status" fechado e, ao abrir e escolher "Arquivada", o campo Motivo aparece (`detalhe.js`); subtarefa com select de nomes; linha do tempo com "Título: — → …".

- [ ] **Step 9: Commit**

```powershell
git add app/Services/Demandas.php app/Controllers/Demandas.php app/views/demandas_detalhe.php public/assets/css/app.css tests/LayoutTest.php
git commit -m "feat: detalhe com cabecalho da demanda e linha do tempo legivel"
```

---

### Task 7: Cadastros em cartões, Excluir com confirmação e rótulos legíveis

Corrige os P1: tabelas de Usuários e Blocos estouravam a 360 px; Excluir era azul-primário e excluía sem perguntar; o papel aparecia cru ("diretor"); a matriz dizia "edicao"; o aviso de LGPD usava o estilo de erro; filtros de Pessoas sem estado visual.

**Files:**
- Modify: `app/views/usuarios_lista.php`, `app/views/usuarios_form.php`, `app/views/blocos_lista.php`, `app/views/pessoas_lista.php`, `app/views/pessoas_form.php`
- Test: `tests/LayoutTest.php`

- [ ] **Step 1: Escrever os testes que falham**

```php
function test_l25_excluir_pede_confirmacao_e_tem_estilo_de_perigo(): void
{
    $dir = criarUsuario('perigo@l25.saudeamericana.com.br', 'diretor');
    Services\Pessoas::criar(['nome' => 'Órgão L25', 'tipo' => 'externo'], $dir, '127.0.0.1');
    foreach (['/blocos', '/pessoas'] as $caminho) {
        $html = htmlL25($caminho, $dir);
        contem('data-confirmar="', $html);
        contem('class="botao-perigo"', $html);
        contem('class="tabela tabela-cartoes"', $html);
        confere(!str_contains($html, 'botao-secundario'), "classe inexistente em {$caminho}");
        confere(!str_contains($html, '<th></th>'), "cabeçalho vazio em {$caminho}");
    }
}

function test_l25_usuarios_em_cartoes_com_papel_legivel(): void
{
    $dir = criarUsuario('papel@l25.saudeamericana.com.br', 'diretor');
    $html = htmlL25('/usuarios', $dir);
    contem('class="tabela tabela-cartoes"', $html);
    contem('>Diretor<', $html);
    confere(!str_contains($html, '>diretor<'), 'papel cru');
}

function test_l25_editar_usuario_rotulos_e_botao_secundario(): void
{
    $dir = criarUsuario('edu@l25.saudeamericana.com.br', 'diretor');
    $alvo = criarUsuario('alvo@l25.saudeamericana.com.br', 'servidor');
    $html = htmlL25('/usuarios/' . $alvo, $dir);
    contem('>Edição<', $html);
    contem('class="sr-only"', $html);
    contem('class="botao-sec">Enviar link de redefinição de senha', $html);
    contem('class="opcao-linha"><input type="checkbox" name="ativo"', $html);
}

function test_l25_pessoas_filtro_em_chips_e_aviso_informativo(): void
{
    $dir = criarUsuario('chips@l25.saudeamericana.com.br', 'diretor');
    // Http\Requisicao não separa a query do caminho: a query vai no 3º argumento.
    $html = roteadorL25()->despachar(
        new Http\Requisicao('GET', '/pessoas', ['tipo' => 'externo'], [], [], sessaoDe($dir))
    )->corpo;
    contem('<ul class="chips">', $html);
    contem('href="/pessoas?tipo=externo" aria-current="page"', $html);
    contem('class="aviso-info"', $html);
    confere(!str_contains($html, 'class="alerta" role="status"'), 'LGPD com estilo de erro');
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php l25`
Expected: FALHA nos quatro testes novos.

- [ ] **Step 3: Implementar `usuarios_lista.php`**

Substitua o arquivo inteiro por:

```php
<?php
/** @var list<array<string,mixed>> $usuarios */
?>
<h1>Usuários</h1>
<p><a class="botao" href="/usuarios/novo">Novo usuário</a></p>
<div class="cartao">
<table class="tabela tabela-cartoes">
<thead>
<tr><th>Nome</th><th>E-mail</th><th>Papel</th><th>Último acesso</th></tr>
</thead>
<tbody>
<?php foreach ($usuarios as $u): ?>
<tr>
<td data-rotulo="Nome"><a href="/usuarios/<?= (int) $u['id'] ?>"><?= e((string) $u['nome']) ?></a></td>
<td data-rotulo="E-mail"><?= e((string) $u['email']) ?></td>
<td data-rotulo="Papel"><?= e(Services\Usuarios::ROTULOS_PAPEL[(string) $u['papel']] ?? (string) $u['papel']) ?></td>
<td data-rotulo="Último acesso"><?= e((string) ($u['ultimo_acesso_fmt'] ?? 'nunca')) ?></td>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div>
```

- [ ] **Step 4: Implementar `usuarios_form.php`**

1. Troque o bloco do checkbox Ativo:

```php
<div class="campo">
<label>
<input type="checkbox" name="ativo" value="1"<?= (int) ($usuario['ativo'] ?? 1) === 1 ? ' checked' : '' ?>>
Ativo
</label>
</div>
```

por:

```php
<p><label class="opcao-linha"><input type="checkbox" name="ativo" value="1"<?= (int) ($usuario['ativo'] ?? 1) === 1 ? ' checked' : '' ?>> Usuário ativo</label></p>
```

2. Na matriz, troque `<label for="matriz-<?= $bid ?>">Acesso em <?= e((string) $bloco['nome']) ?></label>` por `<label class="sr-only" for="matriz-<?= $bid ?>">Acesso em <?= e((string) $bloco['nome']) ?></label>`, e os textos das opções `>nenhum<`, `>leitura<`, `>edicao<` por `>Nenhum<`, `>Leitura<`, `>Edição<` (os `value` continuam `nenhum`, `leitura`, `edicao`).

3. Troque `<button type="submit" class="botao">Enviar link de redefinição de senha</button>` por `<button type="submit" class="botao-sec">Enviar link de redefinição de senha</button>`.

- [ ] **Step 5: Implementar `blocos_lista.php`**

1. Troque:

```php
<?php if ($diretor): ?>
<p>
<form method="post" action="/blocos/confirmar" class="form-inline">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao">Confirmar lista de blocos</button>
</form>
</p>
<?php endif ?>
```

por (form dentro de `<p>` é HTML inválido):

```php
<?php if ($diretor): ?>
<form method="post" action="/blocos/confirmar" class="botoes">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao">Confirmar lista de blocos</button>
</form>
<?php endif ?>
```

2. Troque `<table class="tabela">` por `<table class="tabela tabela-cartoes">` e `<th></th>` por `<th><span class="sr-only">Ações</span></th>`.

3. Troque as células da linha por:

```php
<td data-rotulo="Nome"><a href="/blocos/<?= (int) $b['id'] ?>"><?= e((string) $b['nome']) ?></a></td>
<td data-rotulo="Sigla"><?= e((string) ($b['sigla'] ?? '')) ?></td>
<td data-rotulo="Cor"><span class="chip-bloco <?= e(Services\Blocos::classePaleta($b['paleta'] ?? null)) ?>"><?= e((string) ($b['sigla'] ?? $b['nome'])) ?></span></td>
<?php if ($diretor): ?>
<td data-rotulo="">
<form method="post" action="/blocos/<?= (int) $b['id'] ?>/excluir" data-confirmar="Excluir o bloco <?= e((string) $b['nome']) ?>? Não dá para desfazer.">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao-perigo">Excluir</button>
</form>
</td>
<?php endif ?>
```

e apague as duas linhas PHP `$paleta = …` e `$classeBloco = …` que ficaram sem uso.

- [ ] **Step 6: Implementar `pessoas_lista.php`**

Substitua o arquivo inteiro por:

```php
<?php
/** @var list<array<string,mixed>> $pessoas @var string|null $tipoFiltro @var string $csrf @var string $erro */
$filtros = ['' => ['/pessoas', 'Todas'], 'interno' => ['/pessoas?tipo=interno', 'Internos'], 'externo' => ['/pessoas?tipo=externo', 'Externos']];
?>
<h1>Pessoas e órgãos</h1>
<p class="aviso-info">Não registre dados de pacientes nem de ouvidoria.</p>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<nav aria-label="Filtrar por tipo">
<ul class="chips">
<?php foreach ($filtros as $tipo => [$href, $rotulo]): ?>
<li><a href="<?= e($href) ?>"<?= ($tipoFiltro ?? '') === $tipo ? ' aria-current="page"' : '' ?>><?= e($rotulo) ?></a></li>
<?php endforeach ?>
</ul>
</nav>
<p><a class="botao" href="/pessoas/novo">Nova pessoa</a></p>
<?php if ($pessoas === []): ?>
<p class="vazio">Nenhuma pessoa ou órgão cadastrado neste filtro.</p>
<?php else: ?>
<div class="cartao">
<table class="tabela tabela-cartoes">
<thead>
<tr><th>Nome</th><th>Tipo</th><th>Órgão</th><th>Uso</th><th><span class="sr-only">Ações</span></th></tr>
</thead>
<tbody>
<?php foreach ($pessoas as $p): ?>
<tr>
<td data-rotulo="Nome"><a href="/pessoas/<?= (int) $p['id'] ?>"><?= e((string) $p['nome']) ?></a></td>
<td data-rotulo="Tipo"><?= e(ucfirst((string) $p['tipo'])) ?></td>
<td data-rotulo="Órgão"><?= e((string) ($p['orgao'] ?? '')) ?></td>
<td data-rotulo="Uso"><?= e('solicitante em ' . (int) $p['qtd_solicitante'] . ' demandas') ?></td>
<td data-rotulo="">
<form method="post" action="/pessoas/<?= (int) $p['id'] ?>/excluir" data-confirmar="Excluir <?= e((string) $p['nome']) ?>? Não dá para desfazer.">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao-perigo">Excluir</button>
</form>
</td>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div>
<?php endif ?>
```

Observação: o filtro "Todas" usa a chave `''`; `$tipoFiltro` chega `null` nesse caso, por isso a comparação usa `$tipoFiltro ?? ''`.

- [ ] **Step 7: Implementar `pessoas_form.php`**

Troque `class="botao botao-secundario"` por `class="botao-sec"`.

- [ ] **Step 8: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `0 falha(s)` (inclui `test_us061_pessoa_vinculada_so_desativa` e os de bloco da Sprint 1).

- [ ] **Step 9: Conferir no navegador**

`/usuarios` e `/blocos` a 360×800: `document.documentElement.scrollWidth === 360`. Em `/blocos`, clicar Excluir abre a confirmação do navegador; "Cancelar" não envia (confira em `read_network_requests` que não houve POST). Não confirme a exclusão no banco de desenvolvimento.

- [ ] **Step 10: Commit**

```powershell
git add app/views/usuarios_lista.php app/views/usuarios_form.php app/views/blocos_lista.php app/views/pessoas_lista.php app/views/pessoas_form.php tests/LayoutTest.php
git commit -m "fix: cadastros em cartoes no celular e excluir com confirmacao"
```

---

### Task 8: Verificação final e registro

**Files:**
- Create: `docs/testes/sprint-2-5.md`
- Modify: `docs/superpowers/plans/2026-11-28-roadmap-fase1.md`, `CLAUDE.md`, `.claude/skills/scda-dev/SKILL.md`

- [ ] **Step 1: Rodar todos os testes**

Run: `docker exec scda-web php tests/run.php`
Expected: `N teste(s), 0 falha(s)`, com N = 85 + os `test_l25_*`. Cole a saída no registro.

- [ ] **Step 2: Conferir o log**

Run: `docker exec scda-web tail -n 50 storage/logs/php.log`
Expected: nenhuma linha nova além de `csrf recusado em /login` (gerada pelo teste `test_us004`).

- [ ] **Step 3: Medir no navegador**

Para cada tela (`/demandas`, `/demandas/nova`, `/demandas/{id}`, `/admin`, `/usuarios`, `/usuarios/{id}`, `/blocos`, `/blocos/1`, `/pessoas`, `/pessoas/novo`, `/deleguei`), a 360×800 e 1440×900, claro e escuro (`resize_window` com `colorScheme`), rode:

```js
({ overflow: document.documentElement.scrollWidth > innerWidth,
   pequenos: [...document.querySelectorAll('a, button, input, select, summary')]
     .filter(el => el.offsetParent && !el.closest('.pular, p, td, .linha-do-tempo'))
     .map(el => el.getBoundingClientRect())
     .filter(r => r.height < 44 && r.width > 0).length })
```

Expected: `overflow` = `false` em todas; `pequenos` = 0 (links dentro de texto, lista e tabela ficam de fora: passam no WCAG 2.5.8 com 24 px). Tire um screenshot a 360 px e um a 1440 px de captura, lista e detalhe.

- [ ] **Step 4: Escrever o registro**

Crie `docs/testes/sprint-2-5.md` no formato da skill `scda-dev`:

```markdown
# Sprint 2.5 — registro de testes

Saída de `docker exec scda-web php tests/run.php`: <N> teste(s), 0 falha(s) em <dd/mm/aaaa>

| Achado da crítica | Critério | Como verifiquei | Resultado | Data |
|---|---|---|---|---|
| P0 barra cobre Registrar | Registrar tocável a 360×800 sem rolar | `elementFromPoint` no centro do botão = `btn-registrar`; `bottom` <valor> ≤ 800 | | |
| P0 FAB cobre abas | nav 56 px; FAB acima da nav | `navAltura`, `fabBaixo`, `recebiLivre` | | |
| P0 detalhe sem dados | bloco, origem, protocolo, prazo, solicitante, responsável | `test_l25_detalhe_mostra_cabecalho_da_demanda` + screenshot | | |
| P1 lista sem estilo | cartões 360 / tabela 1440 | `test_l25_lista_em_tabela_com_prazo_bloco_e_responsavel` + screenshots | | |
| P1 Excluir sem confirmação | confirmação; Cancelar não envia | `test_l25_excluir_pede_confirmacao_e_tem_estilo_de_perigo` + `read_network_requests` | | |
| P1 controles deformados | radio ≤ 1 px (segmentado), checkbox 20 px, data do prazo oculta em Sem prazo | medição JS da Task 4 | | |
| P1 tabelas estouram | `scrollWidth` = 360 em /usuarios e /blocos | medição JS | | |
| P1 Deleguei/Recebi 404 | 200 com aviso da Sprint 4 | `test_l25_deleguei_e_recebi_avisam_sprint_4` | | |
| Tema escuro | textarea e campos com superfície do tema | screenshot 360 escuro de /pessoas/novo e /demandas/nova | | |
| Log | sem erro novo | `tail -n 50 storage/logs/php.log` | | |
```

Preencha cada linha com o valor medido.

- [ ] **Step 5: Atualizar os ponteiros**

- No roadmap, acrescente antes de `## Sprint 3` uma seção `## Sprint 2.5 — Layout das telas existentes` com: plano `2026-11-28-sprint-2-5-layout.md`, origem (crítica impeccable 14/40), escopo P0 + P1, registro `docs/testes/sprint-2-5.md`. Atualize "Onde estamos" e a linha do `test_us024_niveis` da Sprint 3, lembrando que `Prazo::classe()` deve ser trocado por `Semaforo::nivel()`.
- No `CLAUDE.md` e na skill `scda-dev`, troque o "Próximo passo" para o plano da Sprint 3, citando que a Sprint 2.5 entregou `.tabela-cartoes`, `.segmentado`, `.botao-perigo`, `.chips`, `Prazo::rotulo/classe` e `Demandas::cabecalho/valorLegivel` como base para as próximas telas.

- [ ] **Step 6: Nova crítica**

Rode `/impeccable critique` nas mesmas telas e registre a nova nota ao lado de 14/40 no registro.

- [ ] **Step 7: Commit**

```powershell
git add docs/testes/sprint-2-5.md docs/superpowers/plans/2026-11-28-roadmap-fase1.md CLAUDE.md .claude/skills/scda-dev/SKILL.md
git commit -m "docs: registro da Sprint 2.5 de layout"
```
