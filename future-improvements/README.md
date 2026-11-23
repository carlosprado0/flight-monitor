# Melhorias implementadas

## Produto

- Conversão de moedas não-BRL com a cotação de fechamento PTAX do Banco Central, guardando taxa, fonte e data junto da observação.
- Filtros de voos por preço, escalas, companhia/código e faixa de horário de partida (UTC).
- Paginação dos resultados e gráfico de evolução de preço no detalhe quando há ao menos duas observações em BRL.
- Aba de pesquisas arquivadas com ação de reativação.

## Reserva e notificações

- Opções de reserva mostram os trechos retornados pela Ignav, identificando ida e volta quando vierem links distintos.
- Alertas e resumos do Telegram recebem botão para abrir o detalhe público de uma oferta real persistida.
- Cada pesquisa aceita uma companhia ou OTA preferida; opções compatíveis aparecem primeiro, sem ocultar as demais.

## Operação

- Cobertura automatizada para conversão, Telegram, integração simulada da Ignav, PostgreSQL e rotas autenticadas/públicas. A integração com banco roda no PostgreSQL do CI.
- O workflow agendado reconcilia reservas antes da coleta e alerta no Telegram em caso de falha. Um workflow semanal guarda backup PostgreSQL como artefato privado por prazo curto.
- Reservas pendentes antigas são reconciliadas de modo conservador: uma chamada iniciada sem resposta registrada é potencialmente cobrável e não devolve cota automaticamente.

## Pendências externas de operação

- Cadastrar `DATABASE_URL_UNPOOLED` nos Secrets do GitHub para ativar o backup semanal.
- Manter os Secrets e Variables necessários ao workflow de monitoramento configurados no repositório.
- O detalhe público usa um token aleatório na URL; não compartilhe o link de uma pesquisa que contenha informação sensível.
