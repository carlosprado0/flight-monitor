# Manutenção mensal sem custo

Execute esta lista uma vez por mês, de preferência após a verificação de restauração.

## Segurança

- Revise GitHub → Settings → Secrets and variables → Actions: remova nomes de variáveis que não são mais usados e confirme que segredos não aparecem em logs.
- Revise Vercel → Settings → Environment Variables e Neon → Roles/API keys. Revogue tokens antigos ou que não pertençam mais ao projeto.
- No Telegram, gere um novo token no BotFather somente se houver suspeita de exposição; depois atualize GitHub Actions e Vercel antes de revogar o anterior.

## Dependências

Em uma branch local, sem alterar produção diretamente:

```bash
composer update
npm update
composer test
npm run build
```

Revise o diff de `composer.lock` e `package-lock.json`. Só envie para `main` se testes e build passarem. Se o update introduzir falha, descarte apenas a branch de manutenção e mantenha a versão atual.

## Operação

- Verifique `/health` e a tela Monitoramento.
- Execute `php artisan flights:diagnose`; use `--telegram` apenas quando quiser uma mensagem de teste.
- Siga [BACKUP_RESTORE.md](BACKUP_RESTORE.md), preencha o registro e atualize `FLIGHT_BACKUP_LAST_SUCCESS_AT` após uma restauração confirmada.
