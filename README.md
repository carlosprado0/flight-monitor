# Flight Monitor

Monitor pessoal de passagens aéreas feito com Laravel, Inertia/Vue, PostgreSQL, Ignav e Telegram. Cada pesquisa pode ter várias origens, um destino, período, escalas, preço-alvo e percentual mínimo de queda. As coletas persistem itinerários e histórico de preços; ofertas elegíveis geram alerta e o ciclo matinal envia um resumo pelo Telegram.

O projeto não compra passagens e não faz consultas reais por padrão. Preços exibidos representam a última coleta concluída, não cotações em tempo real.

## Instalação local

```bash
cp .env.example .env
docker compose up -d postgres
composer install
npm install
php artisan key:generate
php artisan migrate
php artisan owner:create voce@exemplo.com --name='Seu nome'
```

Em dois terminais:

```bash
npm run dev
php artisan serve
```

Abra `http://127.0.0.1:8000`, entre com o proprietário e crie uma pesquisa. Use `docker compose up -d postgres` sempre que o PostgreSQL local não estiver em execução.

## Configuração e segurança

Copie apenas os valores locais para `.env`; este arquivo não deve ser versionado. A lista e explicação das variáveis está em `.env.example`.

Para habilitar Ignav, configure uma chave válida, habilite explicitamente as consultas reais e defina limites diários compatíveis com a sua conta. Cada chamada é reservada antes de sair e registrada em `provider_api_usages`; o limite é deliberadamente conservador quando uma execução é interrompida.

Para Telegram, configure o token do bot e o chat do usuário que iniciou conversa com ele. Valide com:

```bash
php artisan telegram:test --confirm
```

Nunca envie credenciais, tokens ou IDs de chat por commit, issue, log público ou conversa.

## Comandos úteis

```bash
# Não faz rede nem altera banco.
php artisan flights:monitor --dry-run

# Demonstração local: grava ofertas fictícias; não envia alertas.
php artisan flights:monitor --provider=fake

# Coleta real; consome o orçamento local configurado e pode enviar resumo.
php artisan flights:monitor --provider=ignav --digest=auto

# Envia a coleta para uma fila configurada (requer worker ativo).
php artisan flights:monitor --provider=ignav --digest=auto --queued

# Valida o envio do bot de forma explícita.
php artisan telegram:test --confirm

# Qualidade.
composer lint
composer test
npm run build
```

Não interrompa uma coleta real com `Ctrl+C`: a reserva de orçamento fica registrada para não correr o risco de exceder a cota do provedor.

## Agendamento

O Laravel agenda `flights:monitor --provider=ignav --digest=auto` às 06h, 12h e 18h no fuso de `FLIGHT_MONITOR_TIMEZONE`. Para manter o processo local ativo, execute em um terminal próprio:

```bash
php artisan schedule:work
```

Em servidor, use cron a cada minuto:

```cron
* * * * * cd /caminho/flight-monitor && php artisan schedule:run >> /dev/null 2>&1
```

O workflow em `.github/workflows/monitor-flights.yml` também pode executar a coleta via GitHub Actions. Antes de ativá-lo, configure os Secrets e Variables indicados no workflow e migre o banco remoto. Schedules do GitHub podem atrasar ou ser desativados por inatividade; não há SLA.

Para usar fila de banco, defina `QUEUE_CONNECTION=database` e mantenha um worker ativo:

```bash
php artisan queue:work --tries=2 --timeout=840
```

## Banco e comportamento

- `flight_searches` guarda regras de monitoramento; arquivar preserva histórico e interrompe novas consultas.
- `flight_itineraries`, `flight_search_results` e `flight_price_observations` guardam a oferta e cada preço observado.
- `api_budgets` limita o uso por dia e `provider_api_usages` audita cada tentativa por pesquisa e origem.
- `price_alerts` e `notification_logs` deduplicam alertas e resumos enviados.

Alertas de preço exigem valor em BRL: são disparados ao atingir o preço-alvo ou quando a queda em relação à observação anterior alcança o percentual configurado. A repetição é limitada por `FLIGHT_ALERT_COOLDOWN_HOURS`.

## Limitações atuais

- A fila é opcional: GitHub Actions continua executando coletas síncronas, pois não mantém worker permanente.
- A reconciliação de chamadas interrompidas é auditável e conservadora: créditos não são liberados automaticamente.
- Execute uma coleta real completa, sem interrupção, antes de confiar nos alertas em produção.
