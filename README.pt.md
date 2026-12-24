# ✈️ Flight Monitor

[Read in English](README.md)

Monitor pessoal de preços de passagens, para um único usuário. Coleta tarifas reais pela Ignav, mantém o histórico em BRL e envia alertas no Telegram quando uma oportunidade atende às regras configuradas. Nunca compra passagens: preço e disponibilidade devem ser confirmados no provedor de reserva.

## Destaques

- Pesquisas flexíveis: múltiplas origens, datas exatas ou mensais, limite de escalas, passageiros e preferências de viagem.
- Prioridade por pesquisa, janelas específicas de coleta, limite diário e silenciamento temporário de alertas.
- Histórico com preço atual, menor, maior e média recente.
- Alertas Telegram para preço-alvo, queda percentual, novo menor histórico e mudanças relevantes no itinerário.
- Dashboard, filtros, links de reserva quando disponíveis e links públicos revogáveis de ofertas.
- Proteção de orçamento, auditoria de chamadas, reconciliação conservadora e pausa automática após falhas repetidas por rota.
- GitHub Actions para coletas agendadas, CI, migrations e artefatos privados de backup semanal.

## Stack

PHP **8.4+**, Laravel 13, Inertia.js 2, Vue 3, Vite, Chart.js, PostgreSQL 16, Neon, API Ignav, Telegram Bot API, Vercel e GitHub Actions.

## Arquitetura

```mermaid
flowchart LR
    GH[GitHub Actions] --> MON[flights:monitor]
    MON --> BUD[Proteção de orçamento diário]
    BUD --> IGN[Ignav]
    MON --> DB[(PostgreSQL / Neon)]
    MON --> ALR[Avaliador de alertas]
    ALR --> TG[Telegram]
    DB --> WEB[Laravel + Inertia + Vue]
```

As coletas de produção ocorrem às **00h, 06h, 12h e 18h**, no fuso `America/Sao_Paulo`. Uma pesquisa pode limitar-se a uma ou mais janelas; vazia, ela participa de todas.

## Execução local

Requisitos: PHP 8.4+ com `xml`, `pgsql`, `mbstring` e `zip`; Composer; Node.js; Docker.

```bash
cp .env.example .env
docker compose up -d postgres
composer install
npm install
php artisan key:generate
php artisan migrate
php artisan owner:create voce@exemplo.com --name="Seu Nome"
```

Inicie a aplicação em terminais separados:

```bash
php artisan serve
npm run dev
```

Use o provedor offline para validar o fluxo local inteiro sem gastar chamadas da API:

```bash
php artisan flights:monitor --provider=fake
```

## Configuração

Nunca versione o `.env`. Use `.env.example` como referência dos nomes das variáveis.

| Grupo de variáveis | Finalidade |
| --- | --- |
| `APP_*`, `LOG_*` | Identidade, URL, fuso e logs da aplicação |
| `DB_*`, `DATABASE_URL`, `DATABASE_URL_UNPOOLED` | Conexão PostgreSQL/Neon; use a URL unpooled para migrations e backup |
| `SESSION_*`, `CACHE_STORE`, `QUEUE_CONNECTION` | Comportamento de sessão, cache e fila |
| `FLIGHT_PROVIDER`, `FLIGHT_MONITOR_TIMEZONE` | Provedor e fuso do monitoramento |
| `IGNAV_*` | Ativação explícita de consultas reais, chave, cota e timeout |
| `TELEGRAM_*` | Bot, chat de destino e webhook autenticado de comandos |
| `FLIGHT_DAILY_DIGEST_TIME`, `FLIGHT_ALERT_COOLDOWN_HOURS` | Resumo diário e cooldown de deduplicação |
| `FLIGHT_FAILURE_PAUSE_THRESHOLD`, `FLIGHT_MONITOR_LOCK_SECONDS` | Limite de falhas e lock de execução concorrente |
| `FLIGHT_HEALTH_MAX_LAST_SUCCESS_HOURS`, `FLIGHT_MONITOR_STALE_AFTER_HOURS` | Limites do health check e de coleta atrasada |
| `FLIGHT_PRICE_DETAIL_RETENTION_DAYS` | Retenção do histórico detalhado antes da consolidação diária |
| `FLIGHT_BACKUP_LAST_SUCCESS_AT` | Data opcional de backup verificado manualmente |

### Dados reais

Habilite a coleta real somente após configurar as variáveis da Ignav e do Telegram. Depois valide o Telegram explicitamente:

```bash
php artisan telegram:test --confirm
```

## Comandos

```bash
# Segurança e diagnóstico: não consulta a Ignav.
php artisan flights:diagnose
php artisan flights:diagnose --telegram

# Monitoramento.
php artisan flights:monitor --dry-run
php artisan flights:monitor --provider=fake
php artisan flights:monitor --provider=ignav --digest=auto
php artisan flights:monitor --provider=ignav --digest=yes --force

# Orçamento, retenção e recuperação de notificações.
php artisan flights:reconcile-budget
php artisan flights:reconcile-provider-usage 42 --date=AAAA-MM-DD
php artisan flights:retain-history
php artisan telegram:retry-failed

# Banco e qualidade.
php artisan migrations:check
composer lint
composer test
npm run build
```

Não interrompa uma coleta real com `Ctrl+C`: uma chamada que já começou pode ser cobrada e permanecerá reservada de forma conservadora até a reconciliação.

## Regras de coleta e alertas

- O alerta de preço-alvo é enviado quando a tarifa atual em BRL está no alvo ou abaixo dele.
- O alerta de queda percentual exige um preço anterior válido e respeita o percentual configurado.
- O alerta de menor histórico só é emitido quando a tarifa fica estritamente abaixo das observações anteriores daquele resultado.
- O alerta de mudança de itinerário identifica alterações relevantes em escalas, duração ou companhias.
- Os alertas são deduplicados dentro da janela de cooldown. `silent` ou `muted_until` futuro suprime alertas imediatos, mas a coleta continua.
- O planejador divide a cota diária restante entre as janelas restantes e favorece pesquisas com menos chamadas no dia; depois aplica a prioridade explícita.

## Produção

1. Configure as variáveis de ambiente de produção na Vercel.
2. Salve os valores necessários como Secrets do repositório no GitHub Actions para os workflows de monitoramento, migration e backup.
3. Execute manualmente `.github/workflows/migrate-production.yml` após cada nova migration; ele exige a confirmação `MIGRATE`.
4. Após o deploy, valide `/health`, login, Dashboard e o detalhe de uma oferta.
5. Use `.github/workflows/monitor-flights.yml` para as coletas agendadas; o cron do GitHub Actions é best-effort e pode sofrer atraso.

O workflow de backup semanal cria um artefato privado. Veja o procedimento de restauração em [docs/BACKUP_RESTORE.md](docs/BACKUP_RESTORE.md).

## Testes

```bash
composer lint
composer test
npm run build

# Requer o PostgreSQL local configurado no .env.
CACHE_STORE=array SESSION_DRIVER=array php vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php --group integration tests
```

A CI executa verificações unitárias, testes de integração com PostgreSQL isolado, build do frontend, migrations e formatação. Nenhuma chamada real à Ignav ocorre na CI.

## Limites operacionais

- A cota da Ignav é protegida intencionalmente de forma conservadora.
- Timeout ou indisponibilidade temporária do provedor ainda podem falhar uma coleta; consulte Monitoramento e a execução do GitHub Actions antes de forçar outra rodada.
- Links públicos de ofertas são revogáveis, mas qualquer pessoa com um link ativo poderá visualizar aquele voo.
- Preço final, bagagem e disponibilidade sempre devem ser confirmados na companhia aérea ou agência.
