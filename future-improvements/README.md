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

## Prioridade 2 — Dados, cota e qualidade das tarifas

- Priorizar a cota Ignav: rotas com preço-alvo próximo, viagem mais próxima ou menor preço histórico recente devem ser consultadas primeiro.
- Exibir consumo previsto antes de uma coleta, considerando pesquisas, origens e modo de datas.
- Se a Ignav disponibilizar o dado, reconciliar consumo local com consumo/custo real informado pelo provedor.
- Refinar o fingerprint do itinerário para considerar ida, volta, companhia, horários e escalas de maneira estável.
- Exibir qualidade do dado: tarifa estimada ou confirmada, moeda original, taxa PTAX, fonte e horário da cotação.
- Criar retenção de histórico: manter observações detalhadas por período definido e consolidar dados antigos por dia, preservando menor preço, maior preço e média.
- Permitir selecionar uma estratégia de coleta por pesquisa: econômica, padrão ou prioridade, sempre respeitando o teto global.

## Prioridade 3 — Interface e decisão de compra

- Mostrar indicador de decisão: preço atual, menor preço histórico, média recente e distância até o preço-alvo.
- Melhorar o Dashboard com pesquisas pausadas, cota restante, última coleta bem-sucedida, rotas mais baratas/caras e alertas do dia.
- Permitir ordenar voos por preço atual, menor histórico, duração, horário e quantidade de escalas.
- Exibir com mais clareza ida/volta, companhia, duração total, aeroportos de conexão e bagagem quando a Ignav fornecer os dados.
- Melhorar estados vazios: explicar se ainda não houve coleta, se não há tarifa, se a pesquisa está pausada ou se o limite diário foi atingido.
- Permitir escolher preferências adicionais por rota: horário, companhia, OTA e tipo de tarifa quando os dados existirem.
- Tornar o detalhe público mais enxuto e sem nomes internos de pesquisas; permitir opcionalmente definir validade para um link compartilhado.

## Prioridade 4 — Telegram e alertas

- Permitir preferências de notificação por pesquisa: apenas preço-alvo, apenas queda, resumo diário ou silencioso.
- Enriquecer alertas com contexto: menor preço desde o início, variação contra média recente e dias até a viagem.
- Reduzir alertas pouco relevantes: exigir que uma queda também seja competitiva em relação ao histórico antes de notificar.
- Incluir no alerta o motivo de uma pesquisa estar pausada e uma orientação de reativação.
- Adicionar comandos simples ao bot, somente se a coleta estiver estável: `/status`, `/pesquisas`, `/pausar` e `/retomar`.
- Registrar falhas de envio do Telegram com retry controlado, sem duplicar mensagens já entregues.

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
