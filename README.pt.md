# ✈️ Flight Monitor

Monitor pessoal de preços de passagens. Ele acompanha tarifas nas rotas e datas que importam, mantém o histórico de preços, converte valores para BRL pela PTAX do Banco Central e envia avisos no Telegram quando uma regra de preço é atingida.

O projeto foi criado para evitar consultar sites de viagem manualmente durante o planejamento de uma mudança do Brasil para Dublin em 2027. É uma ferramenta de usuário único e não compra passagens: tarifas e links de reserva refletem apenas o retorno do provedor no momento da coleta.

<!-- TODO: captura do Dashboard (gráfico de histórico de preços) -->
<!-- TODO: captura do Telegram (resumo diário e alerta com botão da oferta) -->

## Destaques

- **Pesquisas flexíveis:** múltiplas origens, um destino, datas exatas ou flexíveis, limite de escalas, passageiros e preferências de companhia/OTA.
- **Histórico de preço:** gráfico, menor valor já observado e variação desde a primeira coleta.
- **Alertas inteligentes:** preço-alvo e queda percentual, com deduplicação e período de espera.
- **Telegram:** resumo diário e alertas de preço, com botão para abrir o detalhe da oferta.
- **Ofertas compartilháveis:** links públicos e revogáveis por voo.
- **Filtros de voos** por preço, escalas, companhia e horário de partida.
- **Proteção de custo:** limite diário de chamadas por pesquisa; toda chamada paga é reservada antes de ser feita.
- **Planejamento de coleta:** pesquisas econômicas, padrão e prioritárias são ordenadas antes de cada rodada, e o Dashboard prevê o custo esperado em chamadas.
- **Qualidade dos dados:** estado da tarifa, moeda original, conversão PTAX, fonte e horário da coleta são exibidos em cada oferta.
- **Resiliência:** chamadas auditadas por pesquisa e origem, reconciliação conservadora de execuções interrompidas e pausa automática após falhas consecutivas.

## Arquitetura

```mermaid
flowchart LR
    GH[GitHub Actions<br/>00h / 06h / 12h / 18h BRT] --> MON[flights:monitor]
    MON --> BUD[Proteção de orçamento<br/>reserva antes da chamada]
    BUD --> PRV{Provedor de voos}
    PRV --> IGN[Ignav]
    PRV --> FAKE[Provedor falso<br/>demonstração offline]
    MON --> FX[PTAX para BRL]
    MON --> DB[(PostgreSQL / Neon)]
    MON --> ALR[Regras de alerta<br/>preço-alvo, % de queda]
    ALR --> TG[Bot do Telegram]
    DB --> WEB[Dashboard<br/>Laravel + Inertia + Vue]
```

### Decisões de engenharia

- **Controle de gasto em primeiro lugar.** Chamadas pagas de API são o principal risco; cada uma é reservada no orçamento diário antes de sair da aplicação. Pesquisas flexíveis podem usar mais de uma chamada por origem; atingir o limite apenas pula a rota, sem pausá-la.
- **Reconciliação conservadora.** Chamadas interrompidas mantêm sua reserva até a reconciliação, pois uma chamada iniciada pode ter sido cobrada. O comando agendado `flights:reconcile-budget` não devolve créditos sem confirmação do provedor.
- **Histórico sem crescimento ilimitado.** Observações detalhadas ficam guardadas por um período configurável; observações antigas sem alerta viram resumos diários de mínimo, máximo e média.
- **Isolamento de falhas.** Uma falha específica de rota incrementa o contador consecutivo e eventualmente pausa somente aquela pesquisa. Falta de orçamento ou credencial inválida falha a rodada inteira.
- **Abstração de provedor.** APIs de voo mudam ou desaparecem; a fonte de dados fica atrás de uma interface, e o provedor falso permite executar o fluxo offline.
- **Seguro por padrão.** Consultas reais começam desabilitadas e segredos não vão para logs ou repositório.
- **Compartilhamento revogável.** Links públicos usam tokens aleatórios e podem ser revogados a qualquer momento.

## Stack

PHP 8.3+, Laravel 13, Inertia.js 2, Vue 3, Vite, Chart.js, PostgreSQL 16 (local) / Neon (produção), API Ignav, Bot API do Telegram, Vercel (aplicação web) e GitHub Actions (coleta agendada, CI e backup semanal).

## Executar localmente (sem credenciais)

Requisitos: PHP com extensões `xml`, `pgsql`, `mbstring` e `zip`, Composer, Node.js e Docker.

```bash
cp .env.example .env
docker compose up -d postgres
composer install
npm install
php artisan key:generate
php artisan migrate
php artisan owner:create you@example.com --name="Your Name"
```

Depois, em terminais separados:

```bash
php artisan serve
npm run dev
```

Abra `http://127.0.0.1:8000`, entre, crie uma pesquisa e gere dados de demonstração com o provedor falso (sem rede e sem alertas):

```bash
php artisan flights:monitor --provider=fake
```

## Configuração

O `.env` é local e nunca deve ser versionado. Use `.env.example` como referência e mantenha tokens, chaves, URLs de banco e IDs de chat fora de commits, issues e logs públicos.

| Variável | Finalidade |
| --- | --- |
| `APP_*`, `LOG_*` | Identidade, URL, fuso horário e logs da aplicação |
| `DB_*`, `DATABASE_URL`, `DATABASE_URL_UNPOOLED` | Conexão PostgreSQL; no Neon, use a URL direta para migrations |
| `DB_EMULATE_PREPARES` | Compatibilidade com a conexão pooled do Neon |
| `SESSION_*`, `CACHE_STORE` | Sessão e cache |
| `QUEUE_CONNECTION`, `DB_QUEUE_*` | Driver de fila; mantenha `sync` sem worker permanente |
| `FLIGHT_PROVIDER`, `FLIGHT_MONITOR_TIMEZONE` | Provedor ativo e fuso do monitoramento |
| `IGNAV_*` | Chave de API, ativação explícita de requisições reais e limites de consumo |
| `TELEGRAM_*` | Credenciais do bot e chat de destino |
| `TELEGRAM_WEBHOOK_SECRET` | Segredo usado somente pelo webhook autenticado de comandos do Telegram |
| `FLIGHT_DAILY_DIGEST_TIME`, `FLIGHT_ALERT_COOLDOWN_HOURS` | Horário do resumo e janela de deduplicação dos alertas |
| `FLIGHT_FAILURE_PAUSE_THRESHOLD` | Falhas consecutivas antes de pausar uma pesquisa |
| `FLIGHT_PRICE_DETAIL_RETENTION_DAYS` | Dias de observações detalhadas antes da consolidação diária |

### Habilitar dados reais

1. Configure uma chave válida da Ignav, habilite explicitamente as consultas reais e defina um limite diário compatível com sua conta.
2. Inicie uma conversa com o bot do Telegram e valide a integração:

   ```bash
   php artisan telegram:test --confirm
   ```

## Comandos

```bash
# Sem rede e sem escrita.
php artisan flights:monitor --dry-run

# Demonstração com dados fictícios; não envia alertas.
php artisan flights:monitor --provider=fake

# Coleta real; o resumo é enviado automaticamente na janela das 06h.
php artisan flights:monitor --provider=ignav --digest=auto

# Força um resumo em uma execução manual.
php artisan flights:monitor --provider=ignav --digest=yes --force

# Enfileira uma coleta no driver configurado.
php artisan flights:monitor --provider=ignav --digest=auto --queued

# Reconcilia reservas antigas interrompidas de forma conservadora.
php artisan flights:reconcile-budget

# Registra o total exibido no painel da Ignav para uma data.
php artisan flights:reconcile-provider-usage 42 --date=2026-11-23

# Consolida observações antigas sem alerta em resumos diários.
php artisan flights:retain-history

# Verificações de qualidade.
composer lint
composer test
npm run build
```

> Não interrompa uma coleta real com `Ctrl+C`: uma chamada já iniciada pode ter sido cobrada e continuará reservada até a reconciliação.

### Comandos do Telegram

Com `TELEGRAM_WEBHOOK_SECRET` configurado, aponte o webhook da Bot API para `/telegram/webhook` usando o mesmo token secreto. O chat proprietário poderá usar `/status`, `/pesquisas`, `/pausar ID` e `/retomar ID`. Entregas de alerta que falham são tentadas no máximo três vezes e mensagens já marcadas como enviadas não são reenviadas.

## Agendamento e fila

Eventos agendados usam o fuso configurado (`America/Sao_Paulo` por padrão):

| Horário | Ação |
| --- | --- |
| 05h, 11h, 17h | Reconcilia reservas pendentes |
| 04h30 | Consolida observações detalhadas antigas |
| 00h, 06h, 12h, 18h | Coleta voos; a rodada das 06h também envia o resumo diário |

Para execução local contínua use `php artisan schedule:work` ou cron em um servidor tradicional:

```cron
* * * * * cd /path/to/flight-monitor && php artisan schedule:run >> /dev/null 2>&1
```

Em produção, `.github/workflows/monitor-flights.yml` executa coletas às 03h, 09h, 15h e 21h UTC — equivalentes a 00h, 06h, 12h e 18h em São Paulo no UTC-3 — e avisa no Telegram se houver falha.

A fila é opcional. Para usá-la, aplique migrations, configure `QUEUE_CONNECTION=database` e mantenha um worker ativo:

```bash
php artisan queue:work --tries=2 --timeout=840
```

Na Vercel e no GitHub Actions, mantenha `QUEUE_CONNECTION=sync` sem worker persistente.

## Modelo de dados

| Tabelas | Finalidade |
| --- | --- |
| `flight_searches`, `flight_search_origins` | Regras de monitoramento e suas origens |
| `flight_itineraries`, `flight_search_results`, `flight_price_observations`, `flight_price_daily_summaries` | Ofertas, resultados por pesquisa e histórico detalhado/consolidado |
| `api_budgets`, `provider_api_usages` | Orçamento diário e auditoria de chamadas por pesquisa/origem |
| `monitoring_runs` | Status, métricas, falhas e total de ofertas por rodada |
| `price_alerts`, `notification_logs` | Deduplicação de alertas e rastreio de mensagens |
| `jobs`, `failed_jobs` | Fila de banco opcional |

O Dashboard mostra consumo por rota apenas para chamadas feitas depois da migration que adicionou o vínculo de pesquisa/origem; registros mais antigos são preservados sem essa classificação.

## Produção: Neon, Vercel e GitHub Actions

1. Configure as variáveis de produção na Vercel, incluindo `APP_URL`, `APP_KEY`, `DATABASE_URL`, sessão, Ignav e Telegram.
2. Para migrations em produção, use o workflow manual `.github/workflows/migrate-production.yml` e informe `MIGRATE` como confirmação. Ele usa a conexão direta do Neon e verifica migrations pendentes.
3. Se necessário, o comando local equivalente usa a conexão direta do Neon:

   ```bash
   flight_monitor_direct_url="$(sed -n 's/^DATABASE_URL_UNPOOLED=//p' .env | head -n 1)"
   DATABASE_URL="$flight_monitor_direct_url" php artisan migrate --force
   ```

4. Adicione os Secrets usados por `.github/workflows/monitor-flights.yml`, além de `DATABASE_URL_UNPOOLED` para o backup semanal e o workflow de migrations.
5. Faça deploy e confirme `/health`, login, Dashboard e uma página de voo antes de habilitar novas coletas.

`.github/workflows/backup-database.yml` cria um backup semanal como artefato privado de retenção curta. Baixe e guarde cópias importantes em local seguro.

## Testes

```bash
composer lint
composer test
npm run build
```

O CI executa testes de integração contra PostgreSQL isolado e Ignav simulado, sem credenciais reais. Eles cobrem autenticação, links públicos e sua revogação, orçamento, reconciliação e formato da resposta do provedor.

## Limitações conhecidas

- GitHub Actions pode atrasar ou desabilitar agendamentos após inatividade e não oferece SLA de cron.
- O orçamento é intencionalmente conservador: chamadas interrompidas não devolvem créditos sem confirmação do provedor.
- Links públicos usam tokens aleatórios e podem ser revogados, mas qualquer pessoa que receba o link poderá ver o voo enquanto ele estiver ativo.
- Disponibilidade e preços finais devem sempre ser confirmados na companhia aérea ou agência.
- A autenticação em dois fatores no GitHub, Vercel e Neon é uma etapa manual de conta; ative-a antes de depender da automação em produção.

<!-- TODO: adicionar LICENSE -->
