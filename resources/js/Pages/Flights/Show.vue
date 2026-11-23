<script setup>
import { Link } from '@inertiajs/vue3'
import { Chart, CategoryScale, LineController, LineElement, LinearScale, PointElement, Tooltip } from 'chart.js'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import AppLayout from '../../Components/AppLayout.vue'

Chart.register(LineController, LineElement, PointElement, LinearScale, CategoryScale, Tooltip)

const props = defineProps({ result: Object, bookingStatus: String, publicView: Boolean })
const bookingOptions = computed(() => props.result.itinerary.booking_options || (props.result.itinerary.booking_url ? [{ provider_name: 'Opção encontrada', url: props.result.itinerary.booking_url }] : []))
const dateTime = value => value ? new Intl.DateTimeFormat('pt-BR', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'UTC' }).format(new Date(value)) : 'Não informado'
const currency = value => value === null || value === undefined ? '—' : new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value)
const money = observation => observation.total_price_brl ? currency(observation.total_price_brl) : `${observation.original_currency} ${observation.total_price_original}`
const optionPrice = option => option.price_amount && option.price_currency ? `${option.price_currency} ${option.price_amount}` : null
const optionLegs = option => option.legs?.length ? option.legs.map(leg => Number(leg) === 0 ? 'Ida' : Number(leg) === 1 ? 'Volta' : `Trecho ${Number(leg) + 1}`).join(' · ') : null
const sharePath = computed(() => props.result.share_token ? `/shared/flights/${props.result.share_token}` : null)
const variation = computed(() => props.result.price_stats?.variation_from_first_pct)
const chart = ref(null)
let graph

onMounted(() => {
  const points = [...props.result.observations].reverse().filter(item => item.total_price_brl)
  if (!chart.value || points.length < 2) return
  graph = new Chart(chart.value, {
    type: 'line',
    data: {
      labels: points.map(item => new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(item.fetched_at))),
      datasets: [{ data: points.map(item => item.total_price_brl), borderColor: '#0ea5e9', backgroundColor: '#0ea5e9', tension: 0.25 }],
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { ticks: { callback: value => `R$ ${value}` } } } },
  })
})
onBeforeUnmount(() => graph?.destroy())
</script>

<template>
  <component :is="publicView ? 'div' : AppLayout" :class="publicView ? 'min-h-screen bg-slate-50 px-4 py-8 text-slate-900 sm:px-8' : ''">
    <section class="mx-auto max-w-6xl">
      <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div><p class="eyebrow">Detalhe da oferta</p><h1 class="page-title mt-2">{{ result.itinerary.origin_iata }} <span class="text-sky-500">→</span> {{ result.itinerary.destination_iata }}</h1><p class="page-subtitle">Pesquisa: {{ result.search.name }} · {{ result.itinerary.provider }}</p></div>
        <Link v-if="!publicView" href="/flights" class="secondary-button">← Voltar aos voos</Link>
      </div>

      <section class="mt-8 grid gap-4 md:grid-cols-3 xl:grid-cols-5">
        <article class="metric-card"><p class="eyebrow">Partida</p><p class="mt-3 font-bold">{{ dateTime(result.itinerary.departure_at) }}</p></article>
        <article class="metric-card"><p class="eyebrow">Chegada</p><p class="mt-3 font-bold">{{ dateTime(result.itinerary.arrival_at) }}</p></article>
        <article class="metric-card"><p class="eyebrow">Conexões</p><p class="mt-3 font-bold">{{ result.itinerary.stops === 0 ? 'Voo direto' : `${result.itinerary.stops} escala(s)` }}</p></article>
        <article class="metric-card"><p class="eyebrow">Menor preço</p><p class="mt-3 font-bold">{{ currency(result.price_stats?.lowest_brl) }}</p></article>
        <article class="metric-card"><p class="eyebrow">Variação</p><p class="mt-3 font-bold" :class="variation !== null && variation <= 0 ? 'text-emerald-600' : 'text-rose-600'">{{ variation === null ? '—' : `${variation > 0 ? '+' : ''}${variation}%` }}</p><p class="mt-1 text-xs text-slate-500">Desde a primeira coleta</p></article>
      </section>

      <section v-if="!publicView" class="panel mt-6 p-5"><p class="eyebrow">Link público</p><div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"><p class="text-sm text-slate-600">{{ sharePath ? 'Qualquer pessoa com este link poderá abrir somente este detalhe.' : 'Crie um link somente se quiser compartilhar esta oferta.' }}</p><div class="flex flex-wrap gap-2"><a v-if="sharePath" :href="sharePath" target="_blank" rel="noopener" class="secondary-button">Abrir link público</a><Link v-if="!sharePath" as="button" method="post" :href="`/flights/${result.id}/share`" class="primary-button">Criar link público</Link><Link v-else as="button" method="delete" :href="`/flights/${result.id}/share`" class="secondary-button border-rose-200 text-rose-700">Revogar link</Link></div></div></section>

      <section class="mt-8 grid gap-6 lg:grid-cols-3">
        <div class="panel overflow-hidden lg:col-span-2"><div class="border-b border-slate-100 px-6 py-5"><p class="eyebrow">Trajeto</p><h2 class="mt-1 text-lg font-bold">Segmentos do voo</h2></div><div v-if="!result.itinerary.segments?.length" class="px-6 py-10 text-sm text-slate-500">O provedor não informou os segmentos deste itinerário.</div><div v-else class="divide-y divide-slate-100"><article v-for="(segment, index) in result.itinerary.segments" :key="index" class="px-6 py-4"><p class="font-semibold">{{ segment.departure_airport || segment.origin || 'Origem' }} → {{ segment.arrival_airport || segment.destination || 'Destino' }}</p><p class="mt-1 text-sm text-slate-500">{{ segment.airline || segment.carrier || 'Companhia não informada' }} · {{ dateTime(segment.departure_time_utc || segment.departure_at) }} → {{ dateTime(segment.arrival_time_utc || segment.arrival_at) }}</p></article></div></div>
        <aside class="panel h-fit p-6"><p class="eyebrow">Reserva</p><p v-if="!bookingOptions.length" class="mt-3 text-sm leading-6 text-slate-600">Consulte opções reais de companhia ou agência para este itinerário.</p><p v-if="bookingStatus === 'unavailable'" class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">A Ignav não encontrou links de reserva disponíveis para este voo.</p><Link v-if="!bookingOptions.length && !publicView" as="button" method="post" :href="`/flights/${result.id}/booking-links`" class="primary-button mt-5 w-full">Consultar opções de reserva</Link><div v-else-if="bookingOptions.length" class="mt-4 space-y-3"><p class="text-sm text-slate-500">Opções verificadas pela Ignav:</p><a v-for="(option, index) in bookingOptions" :key="`${option.url}-${index}`" :href="option.url" class="block rounded-xl border border-slate-200 p-3 no-underline transition hover:border-sky-400 hover:bg-sky-50" target="_blank" rel="noopener noreferrer"><b class="block text-sm text-slate-900">{{ option.provider_name }}</b><span v-if="optionLegs(option)" class="mt-1 block text-xs text-slate-500">{{ optionLegs(option) }}</span><span v-if="option.fare_name" class="mt-1 block text-xs text-slate-500">{{ option.fare_name }}</span><span v-if="optionPrice(option)" class="mt-1 block text-sm font-semibold text-sky-700">{{ optionPrice(option) }}</span></a></div></aside>
      </section>

      <section class="panel mt-8 overflow-hidden"><div class="border-b border-slate-100 px-6 py-5"><p class="eyebrow">Evolução</p><h2 class="mt-1 text-lg font-bold">Histórico do preço</h2></div><div class="p-6"><canvas v-if="result.observations.filter(item => item.total_price_brl).length > 1" ref="chart" height="110"></canvas><p v-else class="text-sm text-slate-500">São necessárias ao menos duas coletas convertidas para exibir o gráfico.</p></div><div class="divide-y divide-slate-100"><article v-for="observation in result.observations" :key="observation.id" class="flex items-center justify-between px-6 py-4"><span class="text-sm text-slate-500">{{ dateTime(observation.fetched_at) }}</span><strong>{{ money(observation) }}</strong></article></div></section>
    </section>
  </component>
</template>
