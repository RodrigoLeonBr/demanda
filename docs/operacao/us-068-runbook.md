# US-068 — runbook local

Rascunho. O PO ainda não revisou. D2, D4, D8 e D9 seguem abertas em produção: não há cron no HostGator, não há e-mail real e o cartão Operação não inventa data de backup.

No ambiente local, dentro do container:

| O quê | Comando |
|---|---|
| Digest do dia | `docker exec scda-web php cron/digest.php` |
| Reprocessar calendário | `docker exec scda-web php cron/reprocessar.php` |
| Expurgo de 12 meses | `docker exec scda-web php -r "require 'app/bootstrap.php'; echo Services\Retencao::expurgar(date('Y-m-d'));"` |

O digest grava um `.eml` em `storage/logs/mail/` e uma linha em `alerta` (`tipo` digest, `chave_dedup` `usuario:{id}`). A segunda execução no mesmo dia não envia de novo. Servidor só recebe demandas dos blocos dele. Consulta não entra no disparo.

O expurgo apaga `alerta` e `tentativa_login` com mais de 12 meses. Não apaga `movimentacao` nem `demanda`.

Backup e restauração não têm script nesta sprint. O cartão Operação lê `backup_em`, `backup_resultado` e `restauracao_em` em `configuracao` e mostra `Sem registro` quando a chave não existe.
