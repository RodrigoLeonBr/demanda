# RNF-01 — checklist

Revisão de leitura do código e da suíte em 29/11/2026. Não é pentest.

| Item | Estado | Prova |
|---|---|---|
| Senha com Argon2id | coberto | `password_hash(..., PASSWORD_ARGON2ID)` em `Usuarios` e `Redefinicao` |
| Consultas com prepared statement | coberto nas escritas novas | `app/` não usa `PDO::exec`. Valores de fora entram por `?` |
| Cookie de sessão | coberto | `Sessao::parametrosCookie`: HttpOnly, SameSite=Lax, Secure só com HTTPS (`test_cookie_seguro_so_em_https`) |
| Limite de login | coberto | `test_us005_*` |
| CSRF nos POST da interface | coberto | `Guarda` recusa POST sem token. A rota `api` da importação não usa CSRF; usa chave e HMAC |
| Anexo fora do webroot | coberto | `Armazenamento` grava em `storage/anexos`; download passa por permissão |
| API: chave, HMAC, 409, IP, taxa, corpo | coberto | `test_us069_*`, `test_us070_*`, `test_us071_*` |
| Allowlist vazia | aberto para produção | O seed `[]` não recusa IP, para o ambiente local importar. Antes de expor o endpoint, gravar os IPs em `api_ip_allowlist` |
| Usuário de banco sem root | produção | Conferir no HostGator; o `.env` local não entra no git |
| Rsync / homologação remota | não feito | Não há servidor remoto nesta fase |
| Dado de paciente ou ouvidoria | fora do sistema | Não há campo nem fluxo para isso |
