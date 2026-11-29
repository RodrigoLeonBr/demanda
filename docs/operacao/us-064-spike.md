# US-064 — spike do Apps Script

O spike não rodou. Não há URL nem token do web app.

Quando o PO tiver o Apps Script publicado:

1. Coloque no `.env` (não commitar):

```
APPS_SCRIPT_URL=
APPS_SCRIPT_TOKEN=
```

2. Rode `docker exec scda-web php cron/reprocessar.php`.
3. Confira no Google Calendar um evento da reunião com destino diferente de nenhum, e no SCDA as colunas `evento_google_id` e, se o destino for ambos, `evento_google_id_2`.

Sem essas variáveis o script imprime `Apps Script não configurado.` e sai 0. A falha de uma chamada fica em `movimentacao`, campo `calendario_falha`, para o próximo reprocesso.
