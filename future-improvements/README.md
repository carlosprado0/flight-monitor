# Melhorias futuras — Flight Monitor

## Princípio do projeto

Este é um projeto pessoal para atender uma necessidade própria. O custo mensal máximo desejado é **R$ 0**.

Antes de adotar qualquer melhoria, verificar se ela funciona com o plano gratuito atual: Vercel Hobby, Neon Free, GitHub Actions, Telegram Bot API e franquia gratuita da Ignav. Evitar Redis gerenciado, microserviços, IA paga, worker pago ou outro serviço recorrente sem uma necessidade comprovada.

## Prioridade 1 — Confiabilidade de produção — concluída

- [x] Criar fluxo de migration com workflow manual, confirmação explícita e conexão direta do Neon.
- [x] Adicionar `/health` com banco, migrations e data da última coleta bem-sucedida.
- [x] Diferenciar ausência de tarifas, indisponibilidade, credencial, rate limit, orçamento e erro de rota.
- [x] Registrar logs estruturados com `monitoring_run_id`, pesquisa, origem, provedor, duração e status.
- [x] Adicionar verificação de migrations pendentes no CI.
- [x] Adicionar lock compartilhado para impedir coletas concorrentes.
- [x] Documentar rollback seguro por redeploy e migrations corretivas.

## Prioridade 2 — Dados, cota e qualidade das tarifas — concluída

- [x] Priorizar a cota Ignav por estratégia escolhida, proximidade ao preço-alvo, data da viagem e menor preço histórico.
- [x] Exibir no Dashboard a previsão de chamadas por origem e modo de datas antes da coleta.
- [x] Registrar o consumo informado pelo painel do provedor com `flights:reconcile-provider-usage`; a Ignav não expõe endpoint público de uso da conta.
- [x] Refinar o fingerprint estável com segmentos de ida/volta, companhia, horários, aeroportos e número do voo.
- [x] Exibir estimativa/confirmação, moeda original, taxa/fonte/horário da conversão e fonte da tarifa no detalhe.
- [x] Reter detalhes por período configurável e consolidar dados antigos por dia (menor, maior e média), preservando observações vinculadas a alertas.
- [x] Permitir estratégia econômica, padrão ou prioridade por pesquisa, sempre sob o teto global.

## Prioridade 3 — Interface e decisão de compra — concluída

- [x] Mostrar indicador de decisão: preço atual, menor preço histórico, média recente e distância até o preço-alvo.
- [x] Melhorar o Dashboard com pesquisas pausadas, cota restante, última coleta bem-sucedida, rotas mais baratas/caras e alertas do dia.
- [x] Permitir ordenar voos por preço atual, menor histórico, duração, horário e quantidade de escalas.
- [x] Exibir com mais clareza ida/volta, companhia, duração total, aeroportos de conexão e bagagem quando a Ignav fornecer os dados.
- [x] Melhorar estados vazios: explicar se ainda não houve coleta, se não há tarifa, se a pesquisa está pausada ou se o limite diário foi atingido.
- [x] Permitir escolher preferências adicionais por rota: horário, companhia, OTA e tipo de tarifa quando os dados existirem.
- [x] Tornar o detalhe público mais enxuto e sem nomes internos de pesquisas; permitir opcionalmente definir validade para um link compartilhado.

## Prioridade 4 — Telegram e alertas — concluída

- [x] Permitir preferências de notificação por pesquisa: apenas preço-alvo, apenas queda, resumo diário ou silencioso.
- [x] Enriquecer alertas com contexto: menor preço desde o início, variação contra média recente e dias até a viagem.
- [x] Reduzir alertas pouco relevantes: exigir que uma queda também seja competitiva em relação ao histórico antes de notificar.
- [x] Incluir no alerta o motivo de uma pesquisa estar pausada e uma orientação de reativação.
- [x] Adicionar comandos simples ao bot: `/status`, `/pesquisas`, `/pausar` e `/retomar`.
- [x] Registrar falhas de envio do Telegram com retry controlado, sem duplicar mensagens já entregues.

## Prioridade 5 — Testes e segurança

- Cobrir cenários de limite diário por pesquisa, pausa após falhas consecutivas, links públicos revogados e priorização de coleta.
- Criar testes de contrato para payloads da Ignav usando respostas gravadas e anonimizadas.
- Testar o caminho de deploy: migrations novas, página de Dashboard e login com PostgreSQL pooled do Neon.
- Configurar rate limit para login e ações de criação/edição de pesquisas.
- Revisar periodicamente Tokens Telegram/Ignav e revogá-los ao menor sinal de exposição.
- Ativar 2FA em GitHub, Vercel e Neon.
- Usar domínio próprio somente se ele puder ser mantido gratuitamente e trouxer benefício real.

## Prioridade 6 — Escala sem custo recorrente

- Manter `QUEUE_CONNECTION=sync` enquanto GitHub Actions executar a coleta de forma confiável e o volume for pequeno.
- Usar a fila de banco já existente apenas com um worker permanente gratuito ou auto-hospedado; sem worker, Jobs ficarão pendentes.
- Quando houver muitas pesquisas, dividir a rodada em Jobs por pesquisa/origem, com timeout e retry independentes.
- Avaliar um worker dedicado gratuito ou auto-hospedado somente quando o GitHub Actions atingir timeout ou as coletas não couberem nas janelas.
- Não introduzir Redis, microserviços ou mensageria externa antes de métricas demonstrarem necessidade.

## Próxima sequência recomendada

1. Automatizar ou tornar obrigatório o passo de migration após deploy.
2. Adicionar health check de banco e última coleta.
3. Melhorar o Dashboard para apoiar a decisão de compra.
4. Implementar priorização da cota Ignav.
5. Refinar alertas Telegram com contexto histórico.
6. Só avaliar worker/fila real se a quantidade de pesquisas crescer e houver evidência de gargalo.

## Critério para aceitar uma melhoria

Uma melhoria deve entrar apenas se cumprir pelo menos uma destas condições:

- reduz risco de erro ou perda de coleta;
- melhora uma decisão real de compra;
- diminui consumo da Ignav;
- aumenta segurança sem custo recorrente;
- continua compatível com a operação gratuita atual.
