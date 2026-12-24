# Melhorias futuras — Flight Monitor

## Princípio

O Flight Monitor é um projeto pessoal e deve continuar sem custo recorrente. As melhorias abaixo priorizam decisões de compra melhores, coletas confiáveis e uma interface clara, usando a infraestrutura já existente: Laravel, PostgreSQL/Neon, Vercel, GitHub Actions, Telegram e Ignav.

Não introduzir Redis, filas gerenciadas, microserviços ou IA sem uma necessidade real comprovada.

## 1. Coleta e alertas

- [ ] Permitir escolher manualmente quais pesquisas são prioritárias quando a cota diária não for suficiente para todas.
- [ ] Mostrar no painel quais pesquisas foram adiadas e em qual próxima janela de coleta serão consideradas.
- [ ] Permitir configurar horários de coleta por pesquisa, além da agenda global.
- [ ] Criar alerta de novo menor preço histórico para a rota, independente do preço-alvo.
- [ ] Alertar mudanças relevantes de duração, número de escalas ou companhia, mesmo que o preço não tenha caído.
- [ ] Permitir silenciar uma rota até uma data definida pelo usuário.

### Critério de aceite

O proprietário entende quais rotas serão consultadas, quais foram adiadas e por que recebeu cada alerta, sem precisar consultar logs.

## 2. Dados de voos

- [ ] Exibir gráfico simples do histórico de preço por rota para os períodos de 7, 30 e 90 dias.
- [ ] Comparar o preço atual com menor, maior e média dos preços observados.
- [ ] Estruturar melhor os detalhes de duração total, escalas, aeroportos de conexão e companhias.
- [ ] Adicionar indicadores como “melhor preço”, “abaixo da média” e “próximo do alvo”.
- [ ] Separar adequadamente ida e volta quando o provedor retornar informações confiáveis para cada trecho.

### Critério de aceite

Uma oferta pode ser avaliada no detalhe sem abrir outro site apenas para entender preço, rota e contexto histórico.

## 3. Interface e experiência de uso

- [ ] Adicionar ao Dashboard um gráfico de evolução e um resumo do que mudou desde a última coleta.
- [ ] Exibir de forma inequívoca se uma pesquisa está priorizada, pausada, arquivada ou adiada por orçamento.
- [ ] Melhorar estados vazios para explicar se ainda não houve coleta, se não há resultados ou se nada está dentro do alvo.
- [ ] Permitir pausar, retomar ou arquivar várias pesquisas em uma única ação.
- [ ] Criar uma linha do tempo de preços na página de detalhe da oferta.
- [ ] Refinar tabela, filtros e cartões para telas pequenas, priorizando a consulta em dispositivos móveis.

### Critério de aceite

As ações recorrentes e a descoberta de oportunidades funcionam bem em desktop e celular, sem depender de URLs manuais ou informações técnicas.

## 4. Confiabilidade operacional

- [ ] Exibir no painel uma causa segura e legível para falhas de coleta, sem expor segredos ou configurações internas.
- [ ] Diferenciar timeout, resposta inválida, indisponibilidade temporária do provedor e erro de configuração.
- [ ] Repetir automaticamente somente falhas transitórias, preservando a deduplicação e sem gastar chamadas em duplicidade.
- [ ] Ampliar o health check para validar banco, migrations, última coleta, orçamento diário e disponibilidade de configuração do Telegram.
- [ ] Tornar o backup mais simples de restaurar e testar periodicamente a restauração em ambiente local.
- [ ] Notificar falhas persistentes, evitando repetição de avisos no Telegram para o mesmo incidente.

### Critério de aceite

Uma falha operacional é detectada, explicada e recuperável sem mensagens repetidas nem consultas extras à Ignav.

## 5. Testes

- [ ] Cobrir pausa, arquivamento, restauração e edição de pesquisas.
- [ ] Cobrir limites de orçamento e a distribuição de coletas entre pesquisas ativas.
- [ ] Cobrir deduplicação de alertas para impedir notificações repetidas da mesma oferta e condição.
- [ ] Cobrir timeout e indisponibilidade da Ignav, incluindo reexecução segura de falhas transitórias.
- [ ] Cobrir filtros avançados de voos e a separação entre tarifas dentro e acima do alvo.

### Critério de aceite

Cada regra relevante de monitoramento possui teste automatizado que pode ser executado no GitHub Actions antes do deploy.

## Fora de escopo por enquanto

- Segunda API de voos: aumenta custo, normalização e risco de duplicidade.
- Redis, worker permanente e fila gerenciada: o volume atual não justifica a complexidade.
- Microserviços: aumentariam o trabalho de manutenção sem melhorar a decisão de compra.
- IA: não torna a tarifa mais barata nem reduz o número de chamadas ao provedor.
