<script setup>
import { Link } from '@inertiajs/vue3'
import AppLayout from '../Components/AppLayout.vue'

defineProps({ searches: Number, lastRun: Object, offers: Array, mostExpensiveOffers: Array, budget: Object, usageBySearch: Array, usageByDay: Array, usageContextReady: Boolean, collectionPlan: Object, pausedSearches: Array, alertsToday: Number })
const dateTime = value => value ? new Intl.DateTimeFormat('pt-BR', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value)) : 'Ainda não executada'
const money = value => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value)
</script>

<template>
  <AppLayout>
    <section class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
      <div><p class="eyebrow">Visão geral</p><h1 class="page-title mt-2">Acompanhe suas próximas oportunidades.</h1><p class="page-subtitle">Acompanhe suas pesquisas e as últimas tarifas verificadas.</p></div>
      <Link href="/searches/create" class="primary-button">+ Nova pesquisa</Link>
    </section>

    <section class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
      <article class="metric-card"><p class="eyebrow">Pesquisas ativas</p><p class="mt-3 text-3xl font-bold">{{ searches }}</p><Link href="/searches" class="mt-3 inline-block text-sm font-semibold text-sky-700 no-underline hover:text-sky-600">Gerenciar pesquisas →</Link></article>
      <article class="metric-card"><p class="eyebrow">Última coleta</p><p class="mt-3 text-lg font-bold">{{ dateTime(lastRun?.completed_at) }}</p><p class="mt-3 text-sm text-slate-500">{{ lastRun ? `${lastRun.request_count} observações salvas` : 'Aguardando a primeira execução' }}</p></article>
      <article class="metric-card"><p class="eyebrow">Orçamento Ignav</p><p class="mt-3 text-3xl font-bold">{{ budget ? `${budget.requests_reserved}/${budget.configured_allowance}` : '—' }}</p><div v-if="budget" class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-sky-400" :style="{ width: `${Math.min(100, budget.requests_reserved / budget.configured_allowance * 100)}%` }" /></div><p class="mt-3 text-sm text-slate-500">{{ budget?.provider_reported_consumed === null || budget?.provider_reported_consumed === undefined ? 'Chamadas reservadas hoje' : `Painel Ignav: ${budget.provider_reported_consumed}` }}</p></article>
      <article class="metric-card"><p class="eyebrow">Cota restante</p><p class="mt-3 text-3xl font-bold">{{ collectionPlan.available }}</p><p class="mt-3 text-sm text-slate-500">Antes do teto diário</p></article>
      <article class="metric-card"><p class="eyebrow">Alertas hoje</p><p class="mt-3 text-3xl font-bold">{{ alertsToday }}</p><p class="mt-3 text-sm text-slate-500">Preço-alvo ou queda</p></article>
    </section>

    <section v-if="pausedSearches.length" class="panel mt-6 p-5"><p class="eyebrow">Atenção necessária</p><h2 class="mt-1 text-lg font-bold">Pesquisas pausadas</h2><div class="mt-4 space-y-2"><Link v-for="search in pausedSearches" :key="search.id" :href="`/searches/${search.id}`" class="block text-sm font-semibold text-sky-700 no-underline">{{ search.name }} <span class="font-normal text-slate-500">· {{ search.consecutive_failures }} falha(s)</span></Link></div></section>

    <section class="panel mt-8 overflow-hidden">
      <div class="flex items-center justify-between border-b border-slate-100 px-5 py-5"><div><p class="eyebrow">Melhores ofertas</p><h2 class="mt-1 text-lg font-bold">Tarifas confirmadas</h2></div><Link href="/flights" class="text-sm font-semibold text-sky-700 no-underline">Ver todos →</Link></div>
      <div v-if="!offers.length" class="px-5 py-12 text-center"><p class="text-lg font-semibold">Ainda não há ofertas confirmadas</p><p class="mt-2 text-sm text-slate-500">Quando a próxima coleta terminar, os melhores preços aparecerão aqui.</p></div>
      <div v-else class="divide-y divide-slate-100"><article v-for="offer in offers" :key="offer.id" class="flex items-center justify-between gap-4 px-5 py-4"><div><b>{{ offer.result.itinerary.origin_iata }} → {{ offer.result.itinerary.destination_iata }}</b><p class="mt-1 text-sm text-slate-500">{{ offer.result.itinerary.stops }} escala(s) · tarifa confirmada</p></div><strong class="text-lg">{{ money(offer.total_price_brl) }}</strong></article></div>
    </section>
    <section class="panel mt-6 overflow-hidden"><div class="border-b border-slate-100 px-5 py-5"><p class="eyebrow">Maior tarifa confirmada</p><h2 class="mt-1 text-lg font-bold">Rotas mais caras</h2></div><div v-if="!mostExpensiveOffers.length" class="px-5 py-8 text-sm text-slate-500">Ainda não há tarifas confirmadas.</div><div v-else class="divide-y divide-slate-100"><div v-for="offer in mostExpensiveOffers" :key="offer.id" class="flex justify-between px-5 py-3"><span>{{ offer.result.itinerary.origin_iata }} → {{ offer.result.itinerary.destination_iata }}</span><b>{{ money(offer.total_price_brl) }}</b></div></div></section>

    <section class="mt-8 grid gap-6 xl:grid-cols-2">
      <article class="panel overflow-hidden"><div class="border-b border-slate-100 px-5 py-5"><p class="eyebrow">Próxima coleta</p><h2 class="mt-1 text-lg font-bold">Previsão de consumo</h2></div><div class="px-5 py-4"><p class="text-sm text-slate-600"><b>{{ collectionPlan.estimated }}</b> chamada(s) estimada(s) para <b>{{ collectionPlan.searches.length }}</b> pesquisa(s); <b>{{ collectionPlan.available }}</b> ainda disponível(is) hoje.</p></div><div v-if="!collectionPlan.searches.length" class="px-5 pb-6 text-sm text-slate-500">Não há pesquisas ativas na fila.</div><div v-else class="divide-y divide-slate-100"><div v-for="item in collectionPlan.searches" :key="item.id" class="flex items-center justify-between gap-3 px-5 py-3"><div><b>#{{ item.priority }} · {{ item.name }}</b><p class="mt-1 text-sm text-slate-500">{{ item.origins.join(', ') }} · {{ item.strategy === 'priority' ? 'prioridade' : item.strategy === 'economic' ? 'econômica' : 'padrão' }}</p></div><strong>{{ item.estimated_requests }}</strong></div></div></article>
      <article class="panel overflow-hidden"><div class="border-b border-slate-100 px-5 py-5"><p class="eyebrow">Consumo de hoje</p><h2 class="mt-1 text-lg font-bold">Por pesquisa e origem</h2></div><div v-if="!usageContextReady" class="px-5 py-10 text-sm text-amber-700">Aplique as migrations pendentes para habilitar esta auditoria.</div><div v-else-if="!usageBySearch.length" class="px-5 py-10 text-sm text-slate-500">Nenhuma chamada vinculada às suas pesquisas hoje.</div><div v-else class="divide-y divide-slate-100"><div v-for="usage in usageBySearch" :key="`${usage.flight_search_id}-${usage.origin_iata}`" class="flex items-center justify-between px-5 py-4"><div><b>{{ usage.search?.name || 'Pesquisa removida' }}</b><p class="mt-1 text-sm text-slate-500">Origem: {{ usage.origin_iata || 'não registrada' }}</p></div><strong>{{ usage.requests }} chamada(s)</strong></div></div></article>
      <article class="panel overflow-hidden"><div class="border-b border-slate-100 px-5 py-5"><p class="eyebrow">Últimos 7 dias</p><h2 class="mt-1 text-lg font-bold">Consumo diário</h2></div><div v-if="!usageByDay.length" class="px-5 py-10 text-sm text-slate-500">Ainda não há consumo atribuído no período.</div><div v-else class="divide-y divide-slate-100"><div v-for="usage in usageByDay" :key="usage.day" class="flex justify-between px-5 py-4"><span>{{ new Intl.DateTimeFormat('pt-BR', { dateStyle: 'medium' }).format(new Date(`${usage.day}T12:00:00`)) }}</span><strong>{{ usage.requests }} chamada(s)</strong></div></div></article>
    </section>
  </AppLayout>
</template>
