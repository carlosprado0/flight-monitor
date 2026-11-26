<script setup>
import { Link } from '@inertiajs/vue3'
import AppLayout from '../Components/AppLayout.vue'

defineProps({ searches: Number, lastRun: Object, offers: Array, collectionPlan: Object, pausedSearches: Array, alertsToday: Number })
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
    <section class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
      <div><p class="eyebrow">Visão geral</p><h1 class="page-title mt-2">Suas próximas oportunidades</h1><p class="page-subtitle">Preços da última observação de cada itinerário. Confirme a disponibilidade antes de comprar.</p></div>
      <Link href="/searches/create" class="primary-button">+ Nova pesquisa</Link>
    </section>

    <section v-if="pausedSearches.length" class="mt-6 rounded-2xl border border-rose-200 bg-rose-50 p-5" aria-labelledby="attention-title">
      <h2 id="attention-title" class="font-bold text-rose-900">Pesquisas pausadas por falha</h2>
      <p class="mt-1 text-sm text-rose-800">Confira as pesquisas que precisam de atenção.</p>
      <ul class="mt-3 space-y-2"><li v-for="search in pausedSearches" :key="search.id"><Link :href="`/searches/${search.id}`" class="font-semibold text-rose-800 underline">{{ search.name }} · {{ search.consecutive_failures }} falha(s)</Link></li></ul>
    </section>

    <section class="mt-8" aria-labelledby="offers-title">
      <div class="flex items-end justify-between gap-4"><div><p class="eyebrow">Oportunidades</p><h2 id="offers-title" class="mt-1 text-xl font-bold">Melhores ofertas</h2><p class="mt-1 text-sm text-slate-600">Tarifas confirmadas dentro do alvo ou sem alvo definido.</p></div><Link href="/flights" class="text-sm font-semibold text-sky-700">Ver todos →</Link></div>
      <div v-if="!offers.length" class="panel mt-4 px-5 py-12 text-center"><p class="text-lg font-semibold">Nenhuma oferta confirmada disponível</p><p class="mt-2 text-sm text-slate-600">Consulte os voos encontrados para ver outras tarifas, inclusive acima do alvo.</p><Link href="/flights?show_above_target=1" class="secondary-button mt-4">Explorar voos</Link></div>
      <div v-else class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <Link v-for="offer in offers" :key="offer.id" :href="`/flights/${offer.result.id}`" class="panel block p-5 text-slate-900 no-underline transition hover:border-sky-400">
          <p class="text-sm text-slate-600">{{ offer.result.search.name }}</p><h3 class="mt-2 text-lg font-bold">{{ offer.result.itinerary.origin_iata }} → {{ offer.result.itinerary.destination_iata }}</h3>
          <p class="mt-4 text-3xl font-bold tabular-nums">{{ money(offer.total_price_brl) }}</p>
          <p v-if="offer.result.search.target_price_brl" class="mt-2 text-sm font-semibold text-emerald-700">Dentro do alvo de {{ money(offer.result.search.target_price_brl) }}</p><p v-else class="mt-2 text-sm text-slate-600">Sem preço-alvo definido</p>
          <div v-if="offer.recent_prices.length >= 2" class="mt-4"><svg viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true" class="h-10 w-full"><polyline :points="chartPoints(offer.recent_prices)" fill="none" stroke="#0284c7" stroke-width="2" vector-effect="non-scaling-stroke" /></svg><p class="mt-1 text-xs text-slate-600">{{ trend(offer.recent_prices) }} · até 7 dias, tarifas confirmadas</p></div><p class="mt-3 text-sm text-slate-600">{{ offer.result.itinerary.stops === 0 ? 'Voo direto' : `${offer.result.itinerary.stops} escala(s)` }} · Confirmada</p><p class="mt-1 text-xs text-slate-500">Coletada em {{ dateTime(offer.fetched_at) }}</p>
        </Link>
      </div>
    </section>

    <section class="panel mt-8 p-5" aria-labelledby="summary-title">
      <div class="flex flex-wrap items-center justify-between gap-3"><div><p class="eyebrow">Seu monitoramento</p><h2 id="summary-title" class="mt-1 text-lg font-bold">Resumo da operação</h2></div><Link href="/monitoring" class="text-sm font-semibold text-sky-700">Ver consumo detalhado →</Link></div>
      <dl class="mt-5 grid grid-cols-2 gap-5 sm:grid-cols-3"><div><dt class="text-sm text-slate-600">Pesquisas ativas</dt><dd class="mt-1 text-xl font-bold tabular-nums">{{ searches }}</dd></div><div><dt class="text-sm text-slate-600">Última coleta concluída</dt><dd class="mt-1 font-bold">{{ dateTime(lastRun?.completed_at) }}</dd></div><div><dt class="text-sm text-slate-600">Cota restante hoje</dt><dd class="mt-1 text-xl font-bold tabular-nums">{{ collectionPlan.available }}</dd></div></dl>
      <p class="mt-4 text-sm text-slate-600">{{ alertsToday }} alerta(s) hoje</p>
    </section>
  </AppLayout>
</template>
