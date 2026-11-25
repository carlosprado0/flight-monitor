# Publicação em produção

Este guia usa Vercel para a aplicação web, Neon para PostgreSQL e GitHub Actions para as coletas. Não registre valores de variáveis, tokens, URLs de banco ou IDs de chat neste documento, em commits ou nos logs.

## Arquitetura

- **Vercel:** aplicação Laravel, autenticação, páginas Inertia/Vue e assets compilados.
- **Neon:** PostgreSQL persistente. A aplicação web usa conexão com pool; migrations usam a conexão direta.
- **GitHub Actions:** coleta real às 00h, 06h, 12h e 18h de São Paulo; reconciliação e retenção do histórico antes de cada janela e alerta Telegram caso o workflow falhe.
- **GitHub Actions:** backup semanal PostgreSQL, salvo como artefato privado de retenção curta.

Não dependa do processo web da Vercel para cron ou worker: Functions não são processos persistentes.

## Variáveis da Vercel

Cadastre em **Production** os nomes de `.env.example` com valores adequados ao ambiente. Os campos essenciais são:

| Grupo | Requisitos |
| --- | --- |
| Aplicação | `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` e `APP_URL` com domínio HTTPS público. |
| Banco | `DATABASE_URL` com a URL **pooled** do Neon e `DB_EMULATE_PREPARES=true` para compatibilidade com o pooler. |
| Sessão e cache | `SESSION_DRIVER=database`, `CACHE_STORE=database`, `SESSION_SECURE_COOKIE=true`. |
| Provedor | `FLIGHT_PROVIDER`, `IGNAV_API_KEY`, `IGNAV_ENABLE_REAL_REQUESTS`, `IGNAV_MAX_REQUESTS_PER_DAY` e `IGNAV_REMAINING_FREE_REQUESTS`. |
| Histórico | `FLIGHT_PRICE_DETAIL_RETENTION_DAYS` define quantos dias de observações detalhadas ficam antes da consolidação diária. |
| Telegram | `TELEGRAM_BOT_TOKEN` e `TELEGRAM_CHAT_ID`. |
| Comandos Telegram | Opcionalmente, `TELEGRAM_WEBHOOK_SECRET` como Secret e webhook HTTPS apontando para `/telegram/webhook`. |
| Fila | Mantenha `QUEUE_CONNECTION=sync` na Vercel. |

Marque chaves, tokens, URLs de banco e identificadores privados como **Secret**. Valores operacionais não secretos, como limites e flags, podem ser **Plain Text**.

## Segurança operacional sem custo

- Ative 2FA nas contas GitHub, Vercel e Neon; esta é uma ação manual de conta e não pode ser feita pelo repositório.
- Revogue e substitua imediatamente credenciais Telegram ou Ignav que tenham sido expostas. Nunca cole valores em issues, commits ou logs.
- O login, pesquisas, links públicos e consulta de links de reserva possuem rate limit no Laravel. Ajustes exigem mudança de código e revisão do impacto para o uso pessoal.
- Só use domínio próprio quando ele for gratuito e trouxer benefício concreto; o domínio padrão HTTPS da Vercel é suficiente para a operação pessoal.

## Variáveis e Secrets do GitHub

O workflow `.github/workflows/monitor-flights.yml` lê os Secrets e Variables definidos nele. Em resumo:

- Secrets: `APP_KEY`, `DATABASE_URL`, `IGNAV_API_KEY`, `TELEGRAM_BOT_TOKEN` e `TELEGRAM_CHAT_ID`.
- Variables: `IGNAV_ENABLE_REAL_REQUESTS`, `IGNAV_MAX_REQUESTS_PER_DAY`, `IGNAV_REMAINING_FREE_REQUESTS` e, opcionalmente, `FLIGHT_PRICE_DETAIL_RETENTION_DAYS`.
- Backup: adicione `DATABASE_URL_UNPOOLED` como Secret para `.github/workflows/backup-database.yml`.

O banco da produção e os tokens nunca devem ser configurados no arquivo versionado `.env.example`.

## Primeira publicação

1. Crie o projeto e a branch de produção no Neon.
2. Importe o repositório privado na Vercel e configure as variáveis de Production antes do primeiro deploy.
3. Faça o deploy e valide `https://seu-dominio/up` e `https://seu-dominio/health`.
4. Aplique migrations usando a conexão direta do Neon:

   ```bash
   flight_monitor_direct_url="$(sed -n 's/^DATABASE_URL_UNPOOLED=//p' .env | head -n 1)"
   DATABASE_URL="$flight_monitor_direct_url" php artisan migrate --force
   ```

5. Faça login no domínio de produção e valide Dashboard, pesquisas e página de voos.
6. Configure os Secrets/Variables no GitHub e dispare o workflow manualmente com consultas reais desabilitadas para validar a infraestrutura.
7. Valide Telegram com uma mensagem de teste e somente então habilite consultas reais.

## Deploys posteriores e migrations

Para aplicar migrations em produção, use o workflow **Migrate production database** no GitHub Actions e informe `MIGRATE` no campo de confirmação. Ele usa `DATABASE_URL_UNPOOLED`, executa `php artisan migrate --force` e falha se ainda houver migration pendente.

Quando uma alteração incluir migration e código que depende dela, use duas entregas compatíveis:

1. Publique primeiro uma migration aditiva e compatível com o código antigo.
2. Execute o workflow de migration em produção.
3. Publique o código que passa a usar a nova coluna ou tabela.
4. Confirme `/health`, Dashboard, `/searches` e `/flights`.

Evite alterações destrutivas na mesma entrega, como remover coluna, tabela ou dado ainda usado por uma revisão anterior.

## Rollback

Se a nova revisão apresentar erro:

1. Faça rollback da Vercel para a última implantação saudável.
2. Consulte `/health`, os logs da Vercel e o último workflow para identificar se o problema é aplicação, schema ou variável.
3. Prefira uma migration corretiva para schema já aplicado.
4. Execute `migrate:rollback` em produção apenas se a migration for comprovadamente reversível e nenhuma migration posterior depender dela.

Não reverta banco de forma automática durante incidentes: preservar dados é mais importante do que restaurar a versão do código rapidamente.

## Rotina de verificação

Após cada publicação relevante:

- Confirme login, criação/edição/pausa/arquivamento de uma pesquisa.
- Abra Dashboard e Monitoramento; confira orçamento e métricas da última execução.
- Abra um voo e valide histórico, gráfico, link de reserva e criação/revogação de link público.
- Execute `php artisan telegram:test --confirm` apenas quando precisar validar uma mudança no Telegram.
- Confira o último workflow de monitoramento no GitHub Actions.
- Confira periodicamente o artefato do workflow de backup e armazene cópias importantes em local seguro.

## Coletas, orçamento e falhas

As coletas acontecem em 00h, 06h, 12h e 18h em `America/Sao_Paulo` — 03h, 09h, 15h e 21h UTC no GitHub Actions. O resumo automático é enviado na janela das 06h.

Cada chamada Ignav é reservada antes da requisição. Pesquisas podem ter limite diário próprio e estratégia econômica, padrão ou prioridade; o Dashboard prevê as chamadas por origem e modo de datas antes da rodada. Ao atingir o limite, a rota é pulada sem ser pausada. Chamadas interrompidas são reconciliadas de forma conservadora e continuam contabilizadas como potencialmente cobradas.

A Ignav não expõe endpoint público de consumo por chave. Para auditar o valor exibido no painel, registre-o manualmente com `php artisan flights:reconcile-provider-usage TOTAL --date=AAAA-MM-DD`; a aplicação preserva o total local e o total informado pelo provedor sem gerar novas chamadas.

O workflow também executa `flights:retain-history`: detalhes antigos sem alerta associado são consolidados por dia (menor, maior, média e quantidade) e removidos, reduzindo uso do Neon sem perder a série de preços.

Uma pesquisa que falha repetidamente é pausada conforme `FLIGHT_FAILURE_PAUSE_THRESHOLD`, e o Telegram é notificado. Falha de credencial ou orçamento global encerra a execução do workflow e também gera alerta operacional.

Para comandos do bot, defina um segredo aleatório em `TELEGRAM_WEBHOOK_SECRET` e registre o webhook do Telegram com esse mesmo segredo. O endpoint aceita apenas o chat configurado e os comandos `/status`, `/pesquisas`, `/pausar ID` e `/retomar ID`. Falhas de entrega são tentadas até três vezes por `telegram:retry-failed`, sem reenviar notificações já confirmadas.

## Fila opcional

O projeto suporta fila com banco via `QUEUE_CONNECTION=database`, tabelas `jobs` e `failed_jobs` e o comando `flights:monitor --queued`. Ative isso somente onde exista worker persistente:

```bash
php artisan queue:work --tries=2 --timeout=840
```

Não ative esse driver apenas na Vercel ou no GitHub Actions: sem worker, Jobs ficarão pendentes. Mantenha `sync` nesses ambientes até usar um serviço de worker dedicado.

## Escala sem custo recorrente

Enquanto as rodadas couberem no timeout do GitHub Actions, mantenha `QUEUE_CONNECTION=sync`: é a opção mais simples e confiável sem worker pago. O lock compartilhado impede coletas sobrepostas e o orçamento limita o volume.

Se houver evidência de gargalo — timeout recorrente, muitas pesquisas ativas ou coleta fora da janela — a próxima evolução é dividir a rodada em Jobs por pesquisa/origem, com timeout e retry independentes. Só faça isso junto de um worker permanente gratuito ou auto-hospedado; não introduza Redis, microserviços ou mensageria externa antes dessa necessidade.

## Diagnóstico rápido

| Sintoma | Verificação inicial |
| --- | --- |
| Tela `500` após deploy | Confira logs da Vercel e aplique migrations pendentes no Neon. |
| Login retorna `500` | Confirme `DATABASE_URL` pooled e `DB_EMULATE_PREPARES=true`. |
| Coleta não acontece | Confira o workflow no GitHub Actions, as Variables da Ignav e o teto diário. |
| Bot não envia mensagem | Confira as variáveis Telegram e se o usuário já iniciou conversa com o bot. |
| Job fica pendente | Confirme `QUEUE_CONNECTION=database` e worker persistente em execução. |

## Arquivos de deploy

`Dockerfile`, `Caddyfile` e `vercel.json` definem o runtime de container da Vercel com FrankenPHP. A imagem compila assets Vue e instala dependências PHP de produção. Não execute `php artisan optimize` durante o build: o cache de configuração pode congelar variáveis de ambiente.
