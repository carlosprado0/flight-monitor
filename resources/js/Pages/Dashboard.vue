<script setup>
import { Link } from '@inertiajs/vue3'
import AppLayout from '../Components/AppLayout.vue'

defineProps({ searches: Number, lastRun: Object, monitoringStale: Boolean, offers: Array, collectionPlan: Object, pausedSearches: Array, alertsToday: Number })
const dateTime = value => value ? new Intl.DateTimeFormat('pt-BR', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value)) : 'Ainda não executada'
const money = value => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value)
const chartPoints = prices => {
  const values = prices.map(item => Number(item.total_price_brl))
  const min = Math.min(...values), max = Math.max(...values)
  return values.map((value, index) => `${index * 100 / (values.length - 1)},${28 - (value - min) / (max - min || 1) * 24}`).join(' ')
}
const trend = prices => {
  const first = Number(prices[0].total_price_brl), last = Number(prices[prices.length - 1].total_price_brl)
  if (!first) return 'Histórico recente disponível'
  const change = (last - first) / first * 100
  return change === 0 ? 'Sem variação entre as coletas exibidas' : `${change < 0 ? 'Caiu' : 'Subiu'} ${Math.abs(change).toFixed(1).replace('.', ',')}% entre as coletas exibidas`
}
</script>

<template>
  <AppLayout>
    <section class="flex flex-col justify-between gap-5 border-b border-white/10 pb-8 sm:flex-row sm:items-end">
      <div><p class="eyebrow">Visão geral</p><h1 class="page-title mt-2">Decisões melhores, com menos ruído.</h1><p class="page-subtitle">Acompanhe apenas as tarifas mais recentes e confirme a disponibilidade antes de reservar.</p></div>
      <Link href="/searches/create" class="primary-button">Criar pesquisa</Link>
    </section>

    <section v-if="pausedSearches.length" class="mt-6 rounded-2xl border border-rose-200 bg-rose-50 p-5" aria-labelledby="attention-title">
      <h2 id="attention-title" class="font-bold text-rose-900">Pesquisas pausadas por falha</h2>
      <p class="mt-1 text-sm text-rose-800">Confira as pesquisas que precisam de atenção.</p>
      <ul class="mt-3 space-y-2"><li v-for="search in pausedSearches" :key="search.id"><Link :href="`/searches/${search.id}`" class="font-semibold text-rose-800 underline">{{ search.name }} · {{ search.consecutive_failures }} falha(s)</Link></li></ul>
    </section>
    <section v-if="monitoringStale" class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-5" aria-labelledby="stale-title"><h2 id="stale-title" class="font-semibold text-amber-700">A coleta pode estar atrasada</h2><p class="mt-1 text-sm text-slate-600">Ainda não há coleta concluída dentro da janela esperada. Consulte Monitoramento e os logs do GitHub Actions.</p><Link href="/monitoring" class="quiet-link mt-3 inline-block">Ver monitoramento</Link></section>

    <section class="mt-8" aria-labelledby="offers-title">
      <div class="flex items-end justify-between gap-4"><div><p class="eyebrow">Oportunidades</p><h2 id="offers-title" class="mt-1 font-serif text-2xl font-semibold">Ofertas que merecem atenção</h2><p class="mt-2 text-sm text-slate-600">Tarifas confirmadas dentro do alvo ou sem alvo definido.</p></div><Link href="/flights" class="quiet-link">Ver todos</Link></div>
      <div v-if="!offers.length" class="panel mt-5 px-5 py-12 text-center"><p class="font-serif text-xl font-semibold">Nenhuma oferta confirmada agora</p><p class="mt-2 text-sm text-slate-600">{{ !lastRun ? 'A primeira coleta ainda não terminou.' : lastRun.metrics?.offers_above_target ? `${lastRun.metrics.offers_above_target} oferta(s) da última coleta ficaram acima do alvo.` : 'A última coleta não encontrou tarifas elegíveis.' }}</p><Link href="/flights?show_above_target=1" class="secondary-button mt-5">Explorar todas as tarifas</Link></div>
      <div v-else class="mt-5 grid gap-px overflow-hidden rounded-[18px] border border-[var(--fm-line)] bg-[var(--fm-line)] md:grid-cols-2 xl:grid-cols-3">
        <Link v-for="offer in offers" :key="offer.id" :href="`/flights/${offer.result.id}`" class="block bg-[var(--fm-surface)] p-6 text-slate-900 no-underline hover:bg-[var(--fm-surface-raised)]">
          <div class="flex items-start justify-between gap-4"><div><p class="text-sm text-slate-600">{{ offer.result.search.name }}</p><h3 class="mt-2 font-serif text-2xl font-semibold">{{ offer.result.itinerary.origin_iata }} <span class="text-sky-500">→</span> {{ offer.result.itinerary.destination_iata }}</h3></div><span class="status status-success">confirmada</span></div>
          <p class="mt-7 font-serif text-4xl font-semibold tabular-nums">{{ money(offer.total_price_brl) }}</p>
          <p v-if="offer.result.search.target_price_brl" class="mt-2 text-sm font-semibold text-emerald-700">Dentro do alvo de {{ money(offer.result.search.target_price_brl) }}</p><p v-else class="mt-2 text-sm text-slate-600">Sem preço-alvo definido</p>
          <div v-if="offer.recent_prices.length >= 2" class="mt-6 border-t border-slate-100 pt-4"><svg viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true" class="h-10 w-full"><polyline :points="chartPoints(offer.recent_prices)" fill="none" stroke="var(--fm-accent)" stroke-width="2" vector-effect="non-scaling-stroke" /></svg><p class="mt-2 text-xs text-slate-600">{{ trend(offer.recent_prices) }}</p></div><p class="mt-5 text-sm text-slate-600">{{ offer.result.itinerary.stops === 0 ? 'Voo direto' : `${offer.result.itinerary.stops} escala(s)` }} · coletada em {{ dateTime(offer.fetched_at) }}</p>
        </Link>
      </div>
    </section>

    <section class="mt-10 border-t border-white/10 pt-7" aria-labelledby="summary-title">
      <div class="flex flex-wrap items-center justify-between gap-3"><div><p class="eyebrow">Operação</p><h2 id="summary-title" class="mt-1 font-serif text-2xl font-semibold">Como o monitor está hoje</h2></div><Link href="/monitoring" class="quiet-link">Ver monitoramento</Link></div>
      <dl class="mt-6 grid gap-6 border-y border-white/10 py-6 sm:grid-cols-2 lg:grid-cols-4"><div><dt class="data-label">Pesquisas ativas</dt><dd class="data-value">{{ searches }}</dd></div><div><dt class="data-label">Última coleta</dt><dd class="mt-2 font-semibold">{{ dateTime(lastRun?.completed_at) }}</dd></div><div><dt class="data-label">Cota restante hoje</dt><dd class="data-value">{{ collectionPlan.available }}</dd></div><div><dt class="data-label">Alertas hoje</dt><dd class="data-value">{{ alertsToday }}</dd></div></dl>
      <dl v-if="lastRun" class="mt-5 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-5"><div><dt class="data-label">Chamadas reservadas</dt><dd class="mt-1 font-semibold">{{ lastRun.reserved_requests || 0 }}</dd></div><div><dt class="data-label">Ofertas salvas</dt><dd class="mt-1 font-semibold">{{ lastRun.metrics?.offers_saved || 0 }}</dd></div><div><dt class="data-label">Dentro do alvo</dt><dd class="mt-1 font-semibold text-emerald-700">{{ lastRun.metrics?.offers_within_target || 0 }}</dd></div><div><dt class="data-label">Acima do alvo</dt><dd class="mt-1 font-semibold">{{ lastRun.metrics?.offers_above_target || 0 }}</dd></div><div><dt class="data-label">Adiadas por cota</dt><dd class="mt-1 font-semibold">{{ (lastRun.metrics?.deferred_by_window_budget || 0) + (lastRun.metrics?.skipped_by_limit || 0) }}</dd></div></dl>
    </section>
  </AppLayout>
</template>
