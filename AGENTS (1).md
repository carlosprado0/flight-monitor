# AGENTS.md — Flight Monitor

> Instruções obrigatórias para agentes de IA responsáveis por implementar, testar, documentar e entregar este repositório. Leia este documento inteiro antes de alterar arquivos.

## 0. Missão e decisões imutáveis

Construir **Flight Monitor**, uma aplicação pessoal e pronta para portfólio que monitora preços de passagens aéreas, registra histórico em PostgreSQL, apresenta um dashboard JavaScript e envia notificações para Telegram. O projeto deve funcionar **com o computador do proprietário desligado**, executando monitoramentos remotos via GitHub Actions, **sem contratar serviços pagos**.

**Decisões do proprietário:**
- Backend: **Laravel 13**, PHP >= 8.3.
- Frontend: **Vue 3 + JavaScript (sem TypeScript)**, Inertia.js, Vite, Tailwind CSS. Preferir componentes acessíveis e reutilizáveis; biblioteca de componentes opcional se compatível. Gráficos com Chart.js ou equivalente leve.
- Banco: **PostgreSQL** em desenvolvimento; **Neon Free PostgreSQL** nas execuções remotas. Nunca SQLite como banco principal.
- Alertas: **Telegram Bot API**, resumo e alerta de queda de preço.
- Fonte inicial de voos: **Ignav API** por meio de adapter substituível.
- Monitoramento: **2x por dia, às 08:00 e às 18:00**, fuso **America/Sao_Paulo**.
- Exibição de preços: **BRL (R$)**; manter moeda original e metadados da conversão.
- Bagagem: **considerar todas as modalidades**, indicando o que está incluído, o custo adicional quando conhecido e `não informado` quando desconhecido.
- Busca: origem(s), destino, somente ida ou ida e volta, datas exatas ou mês inteiro, filtros e preço-alvo.
- Resumo: **até 10 opções por dia**, com origem, destino, data, hora, valor, escalas, bagagens e link de reserva/busca quando disponível.
- Uso exclusivamente pessoal: **sem cadastro aberto, sem multi-tenant, sem funcionalidades de compra**.
- **Orçamento operacional de R$ 0**. Não habilitar faturamento ou exceder limites gratuitos deliberadamente.
- Rota inicial: **BSB / GYN → DUB**, qualquer dia de **julho/2027**, somente ida como configuração inicial editável. Não fixar a rota no código.

**Regra de ouro:** priorizar a confiabilidade do monitoramento remoto antes de construir uma implantação pública do dashboard. **Nunca supor que Inertia.js funciona na Vercel sem um servidor Laravel online.** O dashboard Inertia será local na primeira versão; GitHub Actions executa comandos Laravel de forma efêmera no servidor do GitHub. A Vercel NÃO é necessária no MVP. Explicar isso no README.

## 1. Modo de trabalho do agente

1. Inspecionar arquivos antes de criar ou modificar, respeitando decisões já implementadas.
2. Desenvolver o produto end-to-end, não só gerar boilerplate. Criar migrations, código, telas, testes, workflows, seeders e documentação.
3. Implementar em fases pequenas, executáveis e testáveis; ao fim de cada fase, rodar testes e reportar resultados reais.
4. Não inventar credenciais, preços, voos, disponibilidade, custos de API nem URLs de reserva.
5. Não bloquear o desenvolvimento por falta de credenciais: fornecer `FakeFlightProvider`, fixtures, seeders e modo de demonstração para desenvolvimento e testes. Integração real opt-in.
6. Não pedir ou registrar chaves em chat, commits ou logs. Credenciais só em `.env` local e GitHub Actions Secrets.
7. Se documentação externa conflitar com este arquivo, preservar requisitos de produto e adaptar a implementação à API atual, documentando a diferença.
8. Não iniciar cobrança, cadastrar cartão, comprar passagem, enviar mensagens em massa nem publicar dados privados.
9. Nunca executar migrations destrutivas em banco remoto sem confirmação explícita. Não usar `migrate:fresh` no Neon.
10. Ao concluir, explicar como instalar, rodar localmente, agendar no GitHub, configurar os segredos, testar Telegram, verificar custos e interpretar falhas.

## 2. Arquitetura-alvo

```text
[Vue 3 / Inertia dashboard LOCAL]
            | HTTP local
[Laravel 13: controllers, form requests, policies]
            |
[Application services: pesquisas, ranking, preços, alertas]
            |                    |
[FlightProviderInterface]   [PostgreSQL]
            |                    ^
[Ignav | FakeProvider]            |
            |              [GitHub Actions]
       [API externa]     (08h e 18h São Paulo)
                                 |
                        [php artisan flights:monitor]
                                 |
                         [TelegramNotifier]
                                 |
                          [Telegram do dono]
```

- Monólito Laravel com separação clara de responsabilidade (Controllers finos, FormRequests, Services/Actions, DTOs, contracts, Jobs ou Commands).
- **Não depender de processo web, Redis, Supervisor, fila persistente ou cron do sistema operacional para o monitoramento remoto.** Um comando Artisan síncrono deve executar tudo e encerrar em um job do GitHub Actions.
- Para desenvolvimento web local, filas com driver `database` são opcionais; **fluxo remoto deve rodar também com `QUEUE_CONNECTION=sync`**.
- Banco de dados Neon será persistente entre execuções. O dashboard local pode conectar no Neon por variável de ambiente; usar PostgreSQL local no desenvolvimento inicial.
- Desenvolvimento com Docker Compose (PHP/app, PostgreSQL e Node/Vite conforme viável), sem impedir execução nativa Linux.
- Projetar adapters, mas não montar microserviços nem frontend/API separados no MVP.

### Estrutura sugerida

```text
app/
  Console/Commands/MonitorFlights.php
  Contracts/FlightProviderInterface.php
  Data/ (DTOs normalizados)
  Enums/
  Http/Controllers/{Dashboard,FlightSearch,FlightResult,Settings}Controller.php
  Http/Requests/
  Models/
  Services/Flights/{IgnavFlightProvider,FakeFlightProvider,FlightSearchService}.php
  Services/Pricing/{PriceHistoryService,PriceAlertEvaluator,RankingService}.php
  Services/Notifications/{TelegramNotifier,DailyDigestBuilder}.php
  Services/Budget/{ApiUsageLimiter,ApiUsageRecorder}.php
  Services/Monitoring/MonitoringOrchestrator.php
resources/js/
  Components/
  Layouts/
  Pages/{Dashboard,Searches,Flights,History,Settings}/
  Composables/
  Utilities/
database/{migrations,seeders,factories}/
tests/{Feature,Unit}/
.github/workflows/{ci.yml,monitor-flights.yml}
config/{flights,services}.php
```

## 3. Requisitos funcionais

### RF01 — Painel e autenticação
- Dashboard responsivo e acessível, tema claro/escuro opcional, idioma da interface pt-BR.
- Exibir pesquisas ativas, status da última execução, próximas janelas, melhor tarifa disponível, gráfico temporal, últimos alertas e consumo registrado da Ignav.
- Instalação de conta **única** via comando/setup local; desabilitar cadastro público. Login com e-mail e senha hashada; sessão, CSRF e logout; não inserir credenciais default no repo.
- Não colocar segredo Ignav/Telegram nos props Inertia, HTML, JavaScript ou respostas do frontend.
- Mostrar claramente `dados da última coleta` e timestamp; nunca afirmar preço atualizado em tempo real sem consulta.

### RF02 — CRUD de pesquisas
- Criar, listar, visualizar, editar, pausar, reativar e arquivar pesquisas.
- Campos: nome, origem(s) IATA (1 ou mais), destino IATA, `one_way` ou `round_trip`, período (`exact_dates` / `month`), data(s) de ida, data/intervalo de retorno ou duração mínima/máxima, quantidade de adultos (padrão 1), máximo de escalas opcional, preço-alvo em BRL opcional, percentual de queda opcional, ativo/inativo.
- Validar IATA (três letras), origem != destino, mês futuro, datas futuras, datas de retorno posteriores à ida, limites de duração, preço positivo e campos condicionais.
- Códigos são aeroportos, não cidades genéricas. Inicialmente BSB, GYN, DUB no seeder de demonstração; permitir outros.
- Mês inteiro significa cobrir **todas as datas possíveis ao longo do tempo**, sem multiplicar automaticamente o número de requisições por 28–31 a cada rodada; consultar janela de datas flexível e confirmar um subconjunto promissor conforme orçamento.
- Datas de retorno: se `round_trip`, suportar data exata ou intervalo de permanência; não inventar retorno quando não informado.
- Possibilitar execução manual no modo local, mas **antes de chamar API real** mostrar aviso sobre uso de cota e exigir configuração explícita.

### RF03 — Coleta de voos
- Implementar `FlightProviderInterface` com métodos para consulta por datas específicas, mês/datas flexíveis e busca de links sob demanda.
- Implementar `IgnavFlightProvider` usando cliente HTTP Laravel, timeout, retry pequeno com backoff **somente quando seguro**, tratamento de 401/403/429/5xx, tipagem/validação de respostas e logs sem dados sensíveis.
- A Ignav autentica por cabeçalho `X-Api-Key`. Ver documentação atual antes de escrever payload ou fazer parsing: https://ignav.com/docs , https://ignav.com/docs/cheapest-dates , https://ignav.com/docs/booking-links , https://ignav.com/docs/faq .
- `cheapest-dates` traz **estimativas por data**, não garante voo específico reservado; refazer busca exata para obter itinerary e validar preço/detalhes antes de alertar.
- Booking links são solicitados separadamente via `ignav_id` e podem custar chamadas extras. Não inventar deep links nem assumir que um resultado de pesquisa é uma reserva garantida.
- Considerar deduplicação e mudanças de itinerário; armazenar operadora, aeroportos, horários com timezone, segmentos/escalas, duração, preço, moeda, franquias de bagagem quando presentes, `ignav_id`, instante da coleta e validade conhecida.
- Quando bagagem não for devolvida pela API, representar `unknown`, sem imputar franquias ou custos. Não adicionar tarifa de bagagem estimada sem fonte.
- API real desabilitada por padrão em testes e demonstração; fixtures determinísticas.

### RF04 — Histórico de preços e ranking
- Registrar observações sem sobrescrever histórico anterior, mesmo que um itinerário tenha preço novo.
- Guardar `observed_at` informado pelo provedor quando existir e `fetched_at`/`recorded_at` próprios. Respostas em cache podem ter `observed_at` antigo; diferenciar cache de preço novo.
- Guardar moeda original, `price_original` em DECIMAL/NUMERIC e `price_brl` somente se conversão verificável for obtida, com taxa/fonte/timestamp. Não usar floats nem assumir EUR=BRL. Preferir requisitar mercado/moeda BRL quando oficialmente suportado.
- Se conversão não estiver disponível, mostrar preço original e sinalizar que não é comparável em BRL; excluir da classificação estritamente em BRL sem conversão.
- Ranking: tarifa total para 1 adulto por padrão, depois escalas, duração e horários, somente entre resultados comparáveis e confirmados; não confundir `preço por passageiro` com `total da viagem`.
- Filtros: origem, destino, mês, preço, escalas, bagagem incluída/indisponível, tipo de viagem. Gráficos mínimo, máximo, evolução e última cotação. Intervalos com dados insuficientes devem aparecer como tal.

### RF05 — Alertas e resumo Telegram
- **08:00:** executar monitoramento e então **enviar um resumo diário de até 10 opções confirmadas disponíveis**; uma execução controla ambos sem agendar terceira rodada. Se houver falha ou nenhuma cotação nova, resumo explicará que os resultados podem ser antigos ou que não há ofertas verificadas. Não reaproveitar cotação desatualizada como se fosse atual.
- **18:00:** executar monitoramento e emitir **apenas alertas de oportunidades** (não segundo resumo obrigatório).
- Em **ambas** as rodadas, avaliar alertas de preço-alvo e queda percentual em relação a uma referência definida (por exemplo último preço comparável validado ou menor preço da janela — escolher uma regra clara, documentar e testar).
- Anti-spam: chave de deduplicação por pesquisa + itinerário + tipo de alerta + faixa/valor; cooldown configurável; reemitir somente se melhora relevante ou vencer janela configurada.
- Mensagem por voo: origem → destino, data de partida, horário local e timezone, chegada se possível, preço R$, escalas, bagagem (ou `não informado`), data da observação e link válido quando disponível. Se não há link específico, dizer `link indisponível`, sem URL fabricada.
- Texto compacto, links escapados corretamente, limites de tamanho e quebra de mensagens do Telegram; falhas não devem apagar histórico.
- Implementar `php artisan telegram:test` para envio de mensagem de teste **apenas com confirmação/flag explícita**, nunca durante `composer install` ou CI.
- Garantir que registro de alerta enviado seja idempotente: falhas/retries não resultam em duplicidade óbvia. Registrar status de tentativa, resposta sanitizada e horário.

### RF06 — Monitoramento manual, auditoria e orçamentos
- Comando central `php artisan flights:monitor` com flags `--dry-run`, `--provider=fake|ignav`, `--digest=auto|yes|no`, `--force` (não ultrapassa limites de segurança) e exit codes úteis.
- O comando deve funcionar **sem servidor HTTP ativo** e finalizar sozinho no runner GitHub.
- Registrar cada `monitoring_run`: início, fim, status, consultas, economias por cache, API requests feitas, erros resumidos e resultado do envio.
- Permitir configurar limites diários/mensais e um **saldo restante estimado de créditos gratuitos** com abordagem conservadora. O plano gratuito Ignav oferece crédito inicial de requisições e pode não renová-lo; **não pressupor gratuidade mensal**.
- **Orçamento padrão de chamadas reais = 0 até configuração manual do proprietário.** Exigir `IGNAV_ENABLE_REAL_REQUESTS=true` e `IGNAV_MAX_REQUESTS_PER_DAY` e `IGNAV_REMAINING_FREE_REQUESTS` explícitos. Falhar fechado se ausentes, inválidos ou exauridos.
- Contador persistente transacional no PostgreSQL (evitar duas execuções concorrentes), incluindo alocação pré-chamada e reconciliação prudente após retorno. Não afirmar que se pode conhecer o consumo real total da conta sem API de usage. A segurança total requer também **não ativar faturamento no painel da Ignav**.
- Para cada data de execução, impor teto rígido inclusive de buscas de detalhes, booking links e retries. Priorizar 2 origens e datas promissoras, com cota redistribuída. Avisar no dashboard/Telegram quando o monitoramento estiver suspenso por limite/cadastro ausente.
- Não fazer repetição massiva de pedidos para simular ou contornar limites de plano.

## 4. Modelo de dados PostgreSQL

Usar migrations Laravel com integridade referencial, índices e exclusões seguras. Preferir UUID para entidades de domínio; timestamps `timestamptz` em UTC, e converter na apresentação. Campos monetários `numeric(12,2)` (ou precisão maior justificadamente). Modelos sugeridos:

1. `users`: id, name, email unique, password hash, timestamps. Uma única conta administradora, registro público bloqueado.
2. `flight_searches`: id, user_id, name, destination_iata, trip_type, date_mode, departure_date nullable, departure_month nullable (`YYYY-MM` ou `date` no primeiro dia), return_date nullable, min_stay_days/max_stay_days nullable, passengers, max_stops nullable, target_price_brl nullable, drop_threshold_pct nullable, is_active, timestamps.
3. `flight_search_origins`: id, flight_search_id, origin_iata, unique(search_id, origin_iata).
4. `monitoring_runs`: id, origin (`schedule|manual|test`), started_at, completed_at, status, provider, request_count, error_code nullable, error_summary sanitized nullable, metrics JSONB, timestamps.
5. `flight_itineraries`: id, provider, provider_itinerary_id nullable, fingerprint, trip_type, origin_iata, destination_iata, departure_at, arrival_at, return_departure_at nullable, airline_codes JSONB, segments JSONB, stops, duration_minutes nullable, baggage JSONB nullable, last_seen_at, timestamps; unique adequada para provider/fingerprint, evitando confiança cega em ID efêmero.
6. `flight_search_results`: id, flight_search_id, flight_itinerary_id, last_seen_at, timestamps; unique(search_id,itinerary_id).
7. `flight_price_observations`: id, flight_search_result_id, monitoring_run_id, observed_at nullable, fetched_at, total_price_original numeric, original_currency char(3), total_price_brl numeric nullable, fx_rate numeric nullable, fx_source nullable, fx_observed_at nullable, is_estimate boolean, is_confirmed boolean, raw_metadata JSONB minimal/sanitized, timestamps; index(search_result_id, fetched_at).
8. `provider_api_usage`: id, provider, request_category, requested_at, success_status, billable_assumed, reserved_units, units_reconciled, monitoring_run_id nullable, provider_http_status nullable, timestamps. Guardar orçamento agregado com lock transacional em tabela `api_budgets` (provider, effective_date, requests_reserved, requests_consumed, configured_allowance, timestamps).
9. `price_alerts`: id, flight_search_id, flight_itinerary_id, observation_id, alert_type (`target|drop|budget|failure`), dedupe_key unique, previous_price_brl nullable, current_price_brl nullable, threshold metadata JSONB, status, timestamps.
10. `notification_logs`: id, alert_id nullable, monitoring_run_id nullable, channel (`telegram`), message_kind (`daily_digest|price_alert|system`), dedupe_key nullable unique, status, attempted_at, sent_at nullable, error_summary sanitized nullable, timestamps.
11. `app_settings`: key unique, value_json JSONB, timestamps. **Nunca guardar API secrets em app_settings.**
12. `flight_booking_links` opcional: itinerary_id, url (validada), provider, fetched_at, expires_at nullable; nunca gerar links falsos.

Refinar naming, constraints e normalização conforme implementação, mas cobrir todos os requisitos e evitar dados duplicados. Escrever diagrama ER em Mermaid no README ou docs/architecture.md. Não guardar JSON da API contendo tokens ou dados pessoais desnecessários.

## 5. Telas obrigatórias do frontend

**Identidade visual:** aplicação limpa, moderna e responsiva; cores neutras com destaque azul/verde suave, hierarquia clara, tipografia legível, estados de loading/empty/error. Acessibilidade por teclado e rótulos. Sem chamadas diretas à Ignav ou Telegram no browser.

- `/login`: autenticação única, sem registro público.
- `/dashboard`: indicadores, última/ próxima coleta, top ofertas, gráfico histórico, status do orçamento e alerta de dados antigos.
- `/searches`: listagem e cards de pesquisas com filtros e ações de pausar/editar/arquivar.
- `/searches/create` e `/searches/{id}/edit`: formulário com múltiplas origens, data exata/mês, só ida/ida e volta, filtros, validação e feedback.
- `/searches/{id}`: detalhes, resultados recentes e histórico por pesquisa.
- `/flights`: tabela/cards de itinerários, ordenação e filtros, detalhes de escalas/bagagens e links verificáveis.
- `/history`: gráficos temporais com seleção de pesquisa/rota e indicação de estimativa/confirmado.
- `/settings`: moeda BRL, horários fixados, timezone, limiar de preço, anti-spam, status das integrações (sem exibir secrets), instruções de configuração do GitHub; aviso de que mudança de configuração web é salva no banco e lida pelo workflow remoto.
- `/monitoring`: execuções, erros, chamadas e limite do provedor.

Implementar skeleton loaders, validação server-side, paginação e feedback claro para falha de conexão Neon ou ausência de dados. Para demo/portfólio, prover modo fixture local com dados explicitamente fictícios.

## 6. Workflow GitHub Actions — horários exatos solicitados

Criar `.github/workflows/monitor-flights.yml`:

```yaml
name: Monitor flights
on:
  schedule:
    - cron: '0 8,18 * * *'
      timezone: 'America/Sao_Paulo'
  workflow_dispatch:
permissions:
  contents: read
concurrency:
  group: flight-monitor-production
  cancel-in-progress: false
```

**Verificar contra a sintaxe atual dos workflows GitHub Actions antes de commitar** (o suporte a timezone no schedule existe nas docs atuais). Se runner/repositório não aceitar `timezone`, usar UTC `0 11,21 * * *` como fallback documentado para America/Sao_Paulo em 2026 (UTC-3). Observar possíveis mudanças legais de fuso no futuro. Não criar agendamento duplicado de digest.

Workflow deve:
1. Rodar no branch padrão habilitado, checkout, setup-php >= 8.3, instalar extensões `pdo_pgsql`, dependências Composer `--no-dev` e executar `php artisan flights:monitor --provider=ignav --digest=auto` com `APP_ENV=production`, `APP_DEBUG=false`, `QUEUE_CONNECTION=sync`.
2. Carregar `APP_KEY`, `DATABASE_URL` (SSL exigido conforme Neon), `IGNAV_API_KEY`, `IGNAV_ENABLE_REAL_REQUESTS`, limites, `TELEGRAM_BOT_TOKEN` e `TELEGRAM_CHAT_ID` exclusivamente de **GitHub Actions Secrets/Variables**, nunca escrever em output.
3. Configurar timeout, concurrency, permissões mínimas; falhar de forma explícita quando secrets obrigatórios faltarem. Manter logs resumidos e sanitizados.
4. **Não** instalar aplicação como serviço remoto nem executar `php artisan serve` no runner.
5. Não executar migrations automaticamente em cada agendamento; executar migrations explicitamente por workflow manual protegido ou local via conexão segura.
6. Enviar digest uma única vez quando a rodada é de 08h no fuso configurado. Em `workflow_dispatch`, não enviar digest por engano: flag explícita necessária.
7. Usar idempotência por `slot` (`YYYY-MM-DD` + `08`/`18` em America/Sao_Paulo) armazenada no PostgreSQL; duplicatas/reexecuções não duplicam mensagens; atrasos do GitHub não mudam a identidade da janela.
8. Anotar no README: schedule pode sofrer atrasos ou eventualmente ser pulado, e pode ser desativado por inatividade; não prometer SLA 24/7.

Criar também `.github/workflows/ci.yml` com `push`, `pull_request`, PostgreSQL service, Composer, npm build, Pint, análise estática e testes. CI **sempre usa FakeFlightProvider e não acessa Ignav/Telegram**.

## 7. Regras técnicas e qualidade

- Preferir padrões nativos Laravel 13 e documentação oficial; PHP 8.3+, PSR-12, Pint, testes Pest ou PHPUnit (escolher Pest se compatível), análise estática Larastan/PHPStan se viável.
- Laravel HTTP Client com request/response DTOs, validação de payload, exceptions sem segredos e explicit timeout.
- Nunca escrever SQL concatenando entrada do usuário; Eloquent/query builder + constraints.
- Índices para histórico por rota/pesquisa/data; consultas paginadas; evitar N+1; não listar o histórico bruto ilimitado.
- Proteger acesso local com auth + CSRF, throttle em login, sessões seguras, validação server-side e sanitização de links externos. Aceitar links apenas https e destinos confiáveis quando possível. Nunca abrir redirects arbitrários.
- Persistir horário UTC, apresentar `America/Sao_Paulo` no dashboard e horário de partida **no fuso local do aeroporto** quando a fonte informar. Identificar os dois claramente.
- Requisições remotas com timeout, limites de taxa e tratamento de falhas parciais; um erro em GYN não deve cancelar BSB inteira sem necessidade.
- Idempotência em jobs/commands, budgets, observações e notificações, com transações e locks no Postgres para execução concorrente.
- Configuração por `.env.example`, `config/flights.php` e variáveis GitHub; nunca `env()` em serviços/controladores.
- Logging estruturado sanitizado; proibir dumps de headers, token, credenciais DB ou números completos sensíveis.
- **Não fazer scraping não oficial de Google Flights** nem burlar API/rate limits.

## 8. Testes obrigatórios e aceitação

Criar testes de unidade e integração (com PostgreSQL quando necessário):

1. Validação de origens múltiplas, datas, janela mensal, ida/volta e passageiros.
2. Adapter Ignav: sucesso, payload incompleto, 401, 429, 5xx, timeout, fake fixtures, preço estimado vs confirmado e links ausentes.
3. Cálculo monetário com DECIMAL, BRL e moeda estrangeira sem FX — não comparar valores incorretamente.
4. Histórico mantém observações anteriores e distingue dados cacheados por `observed_at`.
5. Ranking limita a 10, só considera ofertas elegíveis e não fabrica bagagens ou links.
6. Alertas preço-alvo, queda, cooldown, dedupe e recuperação de falha.
7. Budget: default zero, reserva transacional, teto diário, teto total, concorrência, e nenhuma chamada real com variáveis ausentes.
8. Monitor 08h e 18h: duas execuções diárias, **digest uma vez às 08h**, alertas nas duas; reexecução do mesmo slot não envia novamente.
9. Login obrigatório e registro público bloqueado; proteção das telas e inputs.
10. Workflow com teste de smoke CLI e migrações usando Postgres de CI; sem dependência de rede Ignav/Telegram em testes.
11. API fake fornece dados fictícios no dashboard; interface responsiva e acessível (testar estados principais).

**Critérios de conclusão:**
- `composer test` ou comando de testes documentado passa; `npm run build` passa.
- `php artisan migrate` cria todas as tabelas em Postgres local.
- Uma pesquisa BSB+GYN→DUB, julho/2027, somente ida, pode ser criada e visualizada no frontend.
- `php artisan flights:monitor --provider=fake` gera histórico e relatório sem qualquer rede externa.
- Monitoramento real, quando habilitado com credenciais próprias, efetua consultas dentro do orçamento configurado e registra resultados.
- Com bot válido, `telegram:test --confirm` envia mensagem; digest limita a 10 e previne repetições.
- GitHub Actions consegue rodar o comando sem PC, e consulta o mesmo banco Neon persistente.
- README explica limitações, custos potenciais, setup e como desativar automações.

## 9. Ordem de implementação — executar integralmente

### Fase 1 — Fundação
Criar Laravel 13, Vue 3 (JavaScript), Inertia, Tailwind, Docker Compose PostgreSQL, `.env.example`, auth única, layouts, rotas protegidas e CI básico. Confirmar PHP >=8.3. Entregar tela inicial funcional.

### Fase 2 — Dados e CRUD
Migrations, models, factories, seeders de demonstração, relacionamentos, constraints, endpoints/controllers Inertia, criação/edição/pausa e validação de pesquisas. Construir telas correspondentes e testes.

### Fase 3 — Motor de buscas
DTOs, interface de provedores, FakeProvider, IgnavProvider, mecanismo de orçamento, cache e auditoria, serviço de monitoramento e comando Artisan. Testes de falhas e custos.

### Fase 4 — Histórico, análise e UI
Observações e ranking, gráficos reais a partir de PostgreSQL, cards de voos, filtros, detalhes de escalas/bagagens, estado de freshness, status de execução e orçamento no painel.

### Fase 5 — Telegram
Notifier, templates de mensagem, resumo das 08h (máximo 10), alertas de limiar/queda, deduplicação, logs e comando de teste.

### Fase 6 — Automação remota
Workflow GitHub Actions 08h/18h America/Sao_Paulo, Neon, segredos, concurrency/idempotência, smoke tests, documentação de configuração e manutenção de orçamento.

### Fase 7 — Acabamento para portfólio
Documentação completa, diagrama arquitetural e ER, prints com dados falsos, GitHub Actions CI, UX responsiva, acessibilidade, lint, testes, revisão de segurança e instruções para demonstração sem credenciais.

## 10. Configuração e comandos documentados

Gerar `.env.example` sem valores secretos:

```dotenv
APP_NAME="Flight Monitor"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=America/Sao_Paulo
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=flight_monitor
DB_USERNAME=flight_monitor
DB_PASSWORD=
# Para Neon remoto, usar DATABASE_URL compatível com Laravel + SSL
FLIGHT_PROVIDER=fake
IGNAV_API_KEY=
IGNAV_ENABLE_REAL_REQUESTS=false
IGNAV_MAX_REQUESTS_PER_DAY=0
IGNAV_REMAINING_FREE_REQUESTS=0
TELEGRAM_BOT_TOKEN=
TELEGRAM_CHAT_ID=
FLIGHT_MONITOR_TIMEZONE=America/Sao_Paulo
FLIGHT_DAILY_DIGEST_TIME=08:00
FLIGHT_ALERT_COOLDOWN_HOURS=24
QUEUE_CONNECTION=sync
```

Definir também proteção de saldo total para impedir consumo acima da cota efetivamente disponível. Documentar que as variáveis de saldo configuradas manualmente **não conhecem o saldo real da conta Ignav** e devem refletir outras consultas realizadas fora do projeto.

README com comandos comprovadamente válidos para este repositório:
- instalação PHP/Composer/Node, Docker Compose e Postgres;
- copiar `.env`, gerar `APP_KEY`, migrar, criar usuário proprietário via comando protegido, iniciar servidor web + Vite;
- execução de demonstração (`--provider=fake`), testes, lint e build;
- configurar Neon e migrar uma única vez com cautela;
- configurar GitHub Actions Secrets e habilitar workflow;
- testar Telegram com flag de confirmação;
- ativar/desativar Ignav real e inspecionar consumo;
- consultar logs de execução, reexecutar manualmente e recuperar falhas;
- desabilitar schedule (desativar workflow) para suspender monitoramento;
- explicar que o dashboard Inertia **não é publicado automaticamente na Vercel** e só abre localmente no MVP, mas monitoramento acontece remotamente.

## 11. Fora do escopo, explicitamente

- Nenhuma compra/reserva automática ou garantia de preço disponível.
- Nenhuma aplicação mobile nativa.
- Nenhum SaaS/multiusuário ou onboarding aberto.
- Nenhum pagamento, cartão, assinatura ou upgrade automático.
- Nenhum scraping de sites de companhias ou integrações não oficiais do WhatsApp.
- Nenhuma hospedagem paga nem exigência de manter computador ligado.
- Nenhuma promessa de execução no segundo exato ou 100% de uptime via GitHub Actions.
- Nenhuma URL de voo gerada a partir de suposição se a API não retornar link confiável.

## 12. Referências oficiais — verificar novamente durante a implementação

- Laravel 13: https://laravel.com/docs/13.x e https://laravel.com/docs/13.x/releases
- Inertia + Laravel: https://inertiajs.com/
- Vue 3: https://vuejs.org/
- PostgreSQL: https://www.postgresql.org/docs/
- Ignav: https://ignav.com/docs , https://ignav.com/docs/cheapest-dates , https://ignav.com/docs/booking-links , https://ignav.com/pricing
- GitHub Actions schedule: https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows
- Neon Free: https://neon.com/pricing
- Telegram Bot API: https://core.telegram.org/bots/api

**Conclusão exigida do agente:** entregar um produto executável end-to-end, não apenas um plano; demonstrar telas, migrations, testes e workflows; relatar limitações reais da API e cotas, e listar separadamente quaisquer etapas que exigem ação do proprietário (criar Neon DB, configurar GitHub Secrets e fornecer tokens localmente). Não declarar integração remota validada sem testes reais e credenciais autorizadas.
