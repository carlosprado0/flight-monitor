# Flight Monitor

Monitor pessoal de passagens com Laravel 13, Inertia/Vue, PostgreSQL, Ignav e Telegram. O dashboard é local neste MVP; o GitHub Actions executa somente o comando Laravel e persiste no Neon. Não há Vercel, compra de passagens, cadastro público ou consultas reais habilitadas por padrão.

## Instalação local

```bash
cp .env.example .env
docker compose up -d postgres
composer install && npm install
php artisan key:generate
php artisan migrate
php artisan owner:create voce@exemplo.com --name='Seu nome'
npm run dev # outro terminal: php artisan serve
php artisan flights:monitor --provider=fake
```

Para verificar: `composer test`, `composer lint` e `npm run build`. O modo `fake` cria dados fictícios e não faz rede. O comando é síncrono e funciona sem servidor HTTP.

## Integrações e segurança

Ignav permanece bloqueada até que **todas** as variáveis sejam explicitamente configuradas: `IGNAV_API_KEY`, `IGNAV_ENABLE_REAL_REQUESTS=true`, `IGNAV_MAX_REQUESTS_PER_DAY` maior que zero e `IGNAV_REMAINING_FREE_REQUESTS` maior que zero. O contador diário é transacional. Não habilite faturamento no painel Ignav: os valores informados são apenas estimativas locais e devem incluir uso fora deste projeto. A implementação não inventa resultados nem links; a adaptação do payload Ignav deve ser confirmada contra a documentação atual antes da primeira ativação.

Para Telegram, configure `TELEGRAM_BOT_TOKEN` e `TELEGRAM_CHAT_ID`, então execute `php artisan telegram:test --confirm`. Nunca use esse comando no CI.

O proprietário precisa criar o projeto Neon, o bot Telegram e as credenciais Ignav; não é possível nem apropriado criar esses recursos sem acesso às respectivas contas. Nenhuma credencial deve ser enviada por chat.

No Neon, preencha `DATABASE_URL` com SSL e execute `php artisan migrate --force` uma única vez e com cuidado; nunca `migrate:fresh` em produção.

## GitHub Actions

Crie os Secrets `APP_KEY`, `DATABASE_URL`, `IGNAV_API_KEY`, `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID` e as Variables de orçamento Ignav. O workflow usa 11:00 e 21:00 UTC, equivalentes a 08:00 e 18:00 em São Paulo em 2026 (UTC−3). Schedules do GitHub podem atrasar, ser ignorados e ser desativados por inatividade: não há SLA. Desative o workflow para parar o monitoramento.

## Limitações conhecidas

É necessária uma confirmação prática do formato atual dos endpoints Ignav com credenciais autorizadas; até isso, o adapter falha fechado. As credenciais, banco Neon e bot são responsabilidades do proprietário e nunca devem ir ao repositório.
