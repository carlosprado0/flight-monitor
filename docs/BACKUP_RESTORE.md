# Restauração de backup

Este procedimento usa o artefato privado produzido pelo workflow **Backup database**. Execute-o ao menos uma vez por mês em um banco PostgreSQL local descartável; nunca substitua o banco de produção durante o teste.

## 1. Baixar e inspecionar

1. Abra GitHub Actions → **Backup database** → execução bem-sucedida mais recente.
2. Baixe o artefato `flight-monitor-postgres-*` e extraia `flight-monitor.dump`.
3. Confirme que o arquivo não está vazio:

```bash
pg_restore --list flight-monitor.dump | head
```

## 2. Restaurar em banco local temporário

Com o PostgreSQL local em execução, crie um banco exclusivo para o teste:

```bash
createdb flight_monitor_restore_check
pg_restore --clean --if-exists --no-owner --dbname=flight_monitor_restore_check flight-monitor.dump
DATABASE_URL='postgresql://usuario:senha@127.0.0.1:5432/flight_monitor_restore_check' php artisan migrations:check
```

Use uma URL local temporária; não cole a conexão de produção em logs, commits ou issues.

## 3. Validar e registrar

Valide ao menos as tabelas `users`, `flight_searches` e `flight_price_observations`:

```bash
psql flight_monitor_restore_check -c 'select count(*) from flight_searches;'
```

Registre a data em `docs/backup-restore-log.md`. Depois, atualize a variável de produção `FLIGHT_BACKUP_LAST_SUCCESS_AT` com uma data ISO-8601, faça redeploy e confira Configurações.

## 4. Limpeza

Após confirmar o teste:

```bash
dropdb flight_monitor_restore_check
```

O backup e o banco de teste podem conter dados pessoais. Apague o arquivo local após a verificação.
