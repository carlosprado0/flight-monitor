# Melhorias futuras — Flight Monitor

## Princípio

O Flight Monitor é um projeto pessoal. O custo recorrente desejado é **R$ 0**.

Cada melhoria deve manter a operação compatível com Neon Free, Vercel Hobby, GitHub Actions, Telegram Bot API e a franquia gratuita da Ignav. Antes de criar infraestrutura, preferir ajustes no Laravel, PostgreSQL e GitHub Actions que já existem.

## Base atual

O projeto já possui:

- coleta real pela Ignav com limite diário, reserva conservadora e priorização de pesquisas;
- quatro janelas diárias de coleta: 00h, 06h, 12h e 18h em `America/Sao_Paulo`;
- histórico de preços, preço-alvo, alerta de queda e notificações Telegram com deduplicação;
- Dashboard, filtros de voos, links públicos revogáveis e links de reserva quando fornecidos pelo provedor;
- Neon em produção, Vercel para a aplicação, GitHub Actions para coleta, migrations e backup semanal;
- health check, logs estruturados, CI, retenção de histórico e backup em artefato privado.

## Prioridade 1 — Transparência da coleta e decisão de compra

### Objetivo

Deixar explícito o que a Ignav retornou e o que o preço-alvo ocultou da visão principal.

- [x] No Dashboard, exibir por execução: chamadas reservadas, ofertas salvas, ofertas dentro do alvo, ofertas acima do alvo e pesquisas ignoradas por cota.
- [x] Mostrar na lista de pesquisas: preço-alvo, menor preço registrado, último preço, última coleta e consumo do dia.
- [x] No detalhe da oferta, mostrar com clareza o preço-alvo da pesquisa associada e se a oferta está dentro ou acima dele.
- [x] Adicionar explicações curtas em estados vazios: sem coleta, sem oferta, apenas ofertas acima do alvo ou cota esgotada.

### Critério de aceite

Uma pessoa consegue entender por que uma oferta não aparece no Dashboard sem abrir logs ou banco de dados.

## Prioridade 2 — Uso justo da cota diária

### Objetivo

Evitar que a primeira coleta do dia consuma toda a franquia e deixe as janelas posteriores sem consultas.

- [x] Exibir no Dashboard a previsão por janela, não apenas o total diário.
- [x] Reservar automaticamente parte da cota para as próximas janelas e priorizar pesquisas sem chamada no dia.
- [x] Indicar quando uma pesquisa foi adiada por orçamento, sem classificá-la como erro.
- [x] Registrar o adiamento por orçamento e a ordem de prioridade no histórico de monitoramento.

### Critério de aceite

Com mais pesquisas do que chamadas disponíveis, nenhuma pesquisa ativa fica permanentemente sem chance de coleta.

## Prioridade 3 — Operação e alertas de falha

### Objetivo

Detectar rapidamente problemas reais sem gerar ruído no Telegram.

- [x] Enviar aviso Telegram somente se o backup semanal falhar; incluir link para a execução do GitHub Actions.
- [x] Exibir alerta no Dashboard quando a última coleta bem-sucedida estiver atrasada em relação à janela esperada.
- [x] Criar o comando `flights:diagnose`, que valida banco e configuração sem chamar a Ignav; Telegram só recebe mensagem com `--telegram`.
- [x] Exibir a data do último backup verificado, quando registrada na variável `FLIGHT_BACKUP_LAST_SUCCESS_AT`.

### Critério de aceite

Falhas de coleta ou backup são percebidas no mesmo dia, sem consumir chamadas extras da Ignav.

## Prioridade 4 — Pequenos ganhos de interface

### Objetivo

Reduzir erros de uso e tornar a administração das rotas mais direta.

### Direção visual aprovada

Aplicar um redesign do sistema inteiro no estilo **cockpit editorial escuro**, inspirado no processo Hallmark, sem alterar regras de negócio, rotas ou integrações existentes.

**Status: implementado em 24/12/2026.** O sistema recebeu paleta semântica compartilhada, navegação editorial escura, hierarquia de preço/rota, estados de foco e redução de movimento. As pendências abaixo continuam sendo ganhos funcionais futuros.

- Público: proprietário único do Flight Monitor.
- Ação principal: identificar rapidamente uma oportunidade e abrir a oferta correspondente.
- Assinatura visual: preço, aderência ao preço-alvo e estado da coleta lideram cada tela.
- Dashboard: oportunidade elegível em destaque, histórico de preço compacto, consumo diário e pesquisas ativas antes de informações administrativas.
- Linguagem: superfícies escuras calmas, tipografia editorial para títulos, texto de interface sóbrio, azul de aviação moderado e verde reservado para estados positivos.
- Restrições: contraste e foco acessíveis; sem emojis como ícones, gradientes chamativos, cards em excesso, métricas inventadas ou mudança de comportamento funcional.
- Método: produzir e aprovar uma prévia visual antes de modificar componentes Vue ou CSS.

- [x] Pedir confirmação antes de arquivar uma pesquisa.
- [x] Pedir confirmação antes de pausar ou restaurar uma pesquisa.
- [x] Exibir no cartão da pesquisa a estratégia, a próxima prioridade e a estimativa de chamadas.
- [x] Melhorar a navegação entre pesquisa, voo e detalhe da oferta.
- [x] Permitir filtros rápidos: apenas dentro do alvo, acima do alvo e com link de reserva disponível.

### Critério de aceite

As ações recorrentes podem ser feitas sem depender de URLs manuais ou interpretar dados técnicos.

## Prioridade 5 — Manutenção sem custo

### Objetivo

Manter o projeto recuperável e seguro sem adicionar serviços.

- [x] Criar um procedimento documentado para restaurar um artefato de backup em PostgreSQL local.
- [x] Criar registro para o teste manual mensal de restauração.
- [x] Documentar revisão mensal de tokens, permissões e variáveis de produção; a execução continua sendo uma rotina manual do proprietário.
- [x] Documentar atualização de dependências em branch, com testes e build antes do deploy.

### Critério de aceite

É possível restaurar o banco e validar o sistema sem depender de suporte externo ou de serviço pago.

## Não priorizar agora

Estas ideias só devem ser reconsideradas com evidência concreta de necessidade:

- segunda API de voos: adiciona custo, regras de normalização e possíveis resultados duplicados;
- Redis, worker permanente ou fila gerenciada: o volume atual funciona com `QUEUE_CONNECTION=sync` e GitHub Actions;
- microserviços: aumentam manutenção sem melhorar a decisão de compra;
- IA: não aumenta a qualidade da tarifa nem reduz chamadas;
- domínio próprio e monitoramento pago: o domínio padrão HTTPS e `/health` já cobrem a necessidade atual.

## Regra de priorização

Uma proposta só entra no projeto se cumprir pelo menos uma condição:

- reduz risco de perda de coleta ou de dados;
- melhora uma decisão real de compra;
- reduz ou distribui melhor o consumo da Ignav;
- aumenta segurança sem custo recorrente;
- pode ser operada pela própria aplicação e plataformas já utilizadas.
