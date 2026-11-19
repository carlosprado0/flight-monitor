# Publicação em produção

## Arquitetura

- Vercel hospeda a aplicação Laravel e os assets Vue.
- Neon fornece o PostgreSQL persistente.
- GitHub Actions executa as coletas agendadas; não dependa do processo web da Vercel para cron.

## Variáveis de produção

Configure na Vercel as variáveis presentes em `.env.example`, com valores de produção. Em especial, defina `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` com o domínio HTTPS final, `DATABASE_URL` do Neon (a URL com pool), `DB_SSLMODE=require`, `SESSION_DRIVER=database`, `CACHE_STORE=database` e `SESSION_SECURE_COOKIE=true`.

No GitHub, configure os Secrets e Variables usados em `.github/workflows/monitor-flights.yml`. Nunca envie arquivos `.env` ou valores de segredo para o repositório.

## Ordem de ativação

1. Crie o banco PostgreSQL no Neon e copie apenas a URL de conexão para os ambientes autorizados.
2. Importe o repositório privado na Vercel e configure as variáveis de Production antes do primeiro deploy.
3. Faça o primeiro deploy e valide `/up`, login e criação de pesquisa.
4. Execute uma única vez `php artisan migrate --force` com `DATABASE_URL` temporariamente apontando para `DATABASE_URL_UNPOOLED` do Neon. A URL sem pool é a apropriada para migrations; a Vercel usa a URL com pool no tráfego web.
5. Configure os Secrets/Variables do GitHub Actions e dispare manualmente o workflow sem habilitar consultas reais, para validar a conexão.
6. Habilite as consultas reais somente após conferir orçamento, Telegram e a URL pública.

## Verificação após deploy

- Acesse o domínio HTTPS e confirme que não há tela de debug.
- Faça login e crie/edite/arquive uma pesquisa.
- Consulte uma opção de reserva de um voo Ignav, conscientemente consumindo uma chamada.
- Execute `telegram:test --confirm` pelo ambiente de produção apenas uma vez.
- Confira uma execução do workflow e seus logs no GitHub.

## Arquivos de deploy

`Dockerfile`, `Caddyfile` e `vercel.json` usam o runtime de container da Vercel com FrankenPHP. A imagem constrói os assets Vue, instala somente dependências PHP de produção e recebe todas as variáveis no runtime. Não execute `php artisan optimize` durante o build: o cache de configuração congelaria os valores de ambiente.
