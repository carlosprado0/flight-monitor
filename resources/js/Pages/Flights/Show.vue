<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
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
const quality = computed(() => props.result.quality || {})
const shareForm = useForm({ expires_in_days: 7 })
const chart = ref(null)
let graph

onMounted(() => {
  const points = [...props.result.observations].reverse().filter(item => item.total_price_brl)
  if (!chart.value || points.length < 2) return
  graph = new Chart(chart.value, {
    type: 'line',
    data: {
      labels: points.map(item => new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(item.fetched_at))),
      datasets: [{ data: points.map(item => item.total_price_brl), borderColor: '#0ea5e9', backgroundColor: '#0ea5e9', tension: 0.25 }, ...(!props.publicView && props.result.decision?.target_brl ? [{ data: points.map(() => props.result.decision.target_brl), borderColor: '#b45309', borderDash: [6, 4], pointRadius: 0, label: 'Preço-alvo' }] : [])],
    },
    options: { animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : undefined, plugins: { legend: { display: false } }, scales: { y: { ticks: { callback: value => `R$ ${value}` } } } },
  })
})
onBeforeUnmount(() => graph?.destroy())
</script>

<template>
  <Head v-if="publicView"><meta name="robots" content="noindex, nofollow"></Head>
  <component :is="publicView ? 'div' : AppLayout" :class="publicView ? 'fm-shell min-h-screen px-4 py-8 sm:px-8' : ''">
    <section class="mx-auto max-w-6xl">
      <div class="flex flex-col justify-between gap-4 border-b border-white/10 pb-8 sm:flex-row sm:items-end">
        <div><p class="eyebrow">Detalhe da oferta</p><h1 class="page-title mt-2">{{ result.itinerary.origin_iata }} <span class="text-sky-500">→</span> {{ result.itinerary.destination_iata }}</h1><p class="page-subtitle">{{ publicView ? 'Oferta de voo compartilhada com você' : `Pesquisa: ${result.search.name}` }}</p></div>
        <Link v-if="!publicView" href="/flights" class="secondary-button">← Voltar aos voos</Link>
      </div>

      <section class="mt-8 border border-[var(--fm-line)] bg-[var(--fm-surface-raised)] p-6 sm:p-8">
        <div class="flex flex-col justify-between gap-6 sm:flex-row sm:items-end"><div><p class="text-sm text-slate-300">Último preço em reais</p><p class="mt-2 font-serif text-5xl font-semibold tabular-nums sm:text-6xl">{{ currency(result.decision?.current_brl) }}</p><p class="mt-3 text-sm text-slate-200">{{ quality.is_confirmed ? 'Tarifa confirmada pelo provedor' : 'Tarifa estimada pelo provedor' }} · {{ quality.observed_at ? `Observada em ${dateTime(quality.observed_at)}` : 'Data de observação não informada' }}</p><p v-if="!publicView && result.decision?.distance_to_target_brl !== null && result.decision?.distance_to_target_brl !== undefined" class="mt-2 text-sm font-semibold" :class="result.decision.distance_to_target_brl <= 0 ? 'text-emerald-300' : 'text-amber-300'">{{ currency(Math.abs(result.decision.distance_to_target_brl)) }} {{ result.decision.distance_to_target_brl <= 0 ? 'abaixo do alvo' : 'acima do alvo' }}</p></div><a href="#reserva" class="primary-button">Ver opções de reserva</a></div><p class="mt-5 text-xs text-slate-300">Preço e disponibilidade podem mudar. Confirme na página de reserva.</p>
      </section>
      <section v-if="!publicView" class="panel mt-6 p-6"><p class="eyebrow">Decisão de compra</p><h2 class="mt-1 text-lg font-bold">Compare com o histórico</h2><div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-5"><div><small>Menor histórico</small><b class="block">{{ currency(result.decision?.lowest_brl) }}</b></div><div><small>Maior histórico</small><b class="block">{{ currency(result.price_stats?.highest_brl) }}</b></div><div><small>Média 30 dias</small><b class="block">{{ currency(result.decision?.average_recent_brl) }}</b></div><div><small>Preço-alvo</small><b class="block">{{ currency(result.decision?.target_brl) }}</b></div><div><small>Variação desde a primeira coleta</small><b class="block">{{ variation === null ? '—' : `${variation > 0 ? '+' : ''}${variation}%` }}</b></div></div></section>
      <section class="mt-6 grid gap-4 md:grid-cols-3 xl:grid-cols-5">
        <article class="metric-card"><p class="eyebrow">Partida</p><p class="mt-3 font-bold">{{ dateTime(result.itinerary.departure_at) }}</p></article>
        <article class="metric-card"><p class="eyebrow">Chegada</p><p class="mt-3 font-bold">{{ dateTime(result.itinerary.arrival_at) }}</p></article>
        <article class="metric-card"><p class="eyebrow">Conexões</p><p class="mt-3 font-bold">{{ result.itinerary.stops === 0 ? 'Voo direto' : `${result.itinerary.stops} escala(s)` }}</p></article>
        <article class="metric-card"><p class="eyebrow">Menor preço</p><p class="mt-3 font-bold">{{ currency(result.price_stats?.lowest_brl) }}</p></article>
        <article class="metric-card"><p class="eyebrow">Variação</p><p class="mt-3 font-bold" :class="variation !== null && variation <= 0 ? 'text-emerald-600' : 'text-rose-600'">{{ variation === null ? '—' : `${variation > 0 ? '+' : ''}${variation}%` }}</p><p class="mt-1 text-xs text-slate-500">Desde a primeira coleta</p></article>
      </section>

      <details v-if="!publicView" class="panel mt-6 p-5"><summary class="cursor-pointer font-bold">Compartilhar oferta</summary><div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"><p class="text-sm text-slate-600">{{ sharePath ? 'Link ativo somente até a validade escolhida.' : 'Crie um link temporário para compartilhar esta oferta.' }}</p><div class="flex flex-wrap items-center gap-2"><select v-if="!sharePath" v-model="shareForm.expires_in_days"><option :value="1">1 dia</option><option :value="7">7 dias</option><option :value="30">30 dias</option></select><a v-if="sharePath" :href="sharePath" target="_blank" rel="noopener" class="secondary-button">Abrir</a><button v-if="!sharePath" type="button" class="primary-button" @click="shareForm.post(`/flights/${result.id}/share`)">Criar link</button><Link v-else as="button" method="delete" :href="`/flights/${result.id}/share`" class="secondary-button border-rose-200 text-rose-700">Revogar</Link></div></div></details>

      <section class="mt-8 grid gap-6 lg:grid-cols-3">
        <div class="panel overflow-hidden lg:col-span-2"><div class="border-b border-slate-100 px-6 py-5"><p class="eyebrow">Trajeto</p><h2 class="mt-1 text-lg font-bold">Segmentos do voo</h2></div><div v-if="!result.itinerary.segments?.length" class="px-6 py-10 text-sm text-slate-500">O provedor não informou os segmentos deste itinerário.</div><div v-else class="divide-y divide-slate-100"><article v-for="(segment, index) in result.itinerary.segments" :key="index" class="px-6 py-4"><p class="font-semibold">{{ segment.departure_airport || segment.origin || 'Origem' }} → {{ segment.arrival_airport || segment.destination || 'Destino' }}</p><p class="mt-1 text-sm text-slate-500">{{ segment.airline || segment.carrier || 'Companhia não informada' }} · {{ dateTime(segment.departure_time_utc || segment.departure_at) }} → {{ dateTime(segment.arrival_time_utc || segment.arrival_at) }}</p></article></div></div>
        <aside id="reserva" class="panel h-fit scroll-mt-20 p-6"><p class="eyebrow">Reserva</p><p v-if="!bookingOptions.length" class="mt-3 text-sm leading-6 text-slate-600">Consulte opções reais de companhia ou agência para este itinerário.</p><p v-if="bookingStatus === 'unavailable'" class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">A Ignav não encontrou links de reserva disponíveis para este voo.</p><Link v-if="!bookingOptions.length && !publicView" as="button" method="post" :href="`/flights/${result.id}/booking-links`" class="primary-button mt-5 w-full">Consultar opções de reserva</Link><div v-else-if="bookingOptions.length" class="mt-4 space-y-3"><p class="text-sm text-slate-500">Opções verificadas pela Ignav:</p><a v-for="(option, index) in bookingOptions" :key="`${option.url}-${index}`" :href="option.url" class="block rounded-xl border border-slate-200 p-3 no-underline transition hover:border-sky-400 hover:bg-sky-50" target="_blank" rel="noopener noreferrer"><b class="block text-sm text-slate-900">{{ option.provider_name }}</b><span v-if="optionLegs(option)" class="mt-1 block text-xs text-slate-500">{{ optionLegs(option) }}</span><span v-if="option.fare_name" class="mt-1 block text-xs text-slate-500">{{ option.fare_name }}</span><span v-if="optionPrice(option)" class="mt-1 block text-sm font-semibold text-sky-700">{{ optionPrice(option) }}</span></a></div></aside>
        <details class="panel h-fit p-6"><summary class="cursor-pointer font-bold">Como esse preço foi obtido</summary><p class="mt-3 text-sm font-semibold">{{ quality.is_confirmed ? 'Confirmada pelo provedor' : 'Estimativa de tarifa' }}</p><dl class="mt-4 space-y-2 text-sm text-slate-600"><div v-if="quality.original_currency"><dt class="inline font-semibold">Moeda original: </dt><dd class="inline">{{ quality.original_currency }}</dd></div><div v-if="quality.fx_rate"><dt class="inline font-semibold">Conversão: </dt><dd class="inline">{{ quality.fx_rate }} · {{ quality.fx_source || 'fonte não informada' }}</dd></div><div><dt class="inline font-semibold">Fonte: </dt><dd class="inline">{{ quality.source || 'não informada' }}</dd></div><div v-if="quality.observed_at"><dt class="inline font-semibold">Tarifa observada: </dt><dd class="inline">{{ dateTime(quality.observed_at) }}</dd></div><div v-if="quality.fx_observed_at"><dt class="inline font-semibold">Cotação: </dt><dd class="inline">{{ dateTime(quality.fx_observed_at) }}</dd></div><div v-if="result.itinerary.baggage"><dt class="inline font-semibold">Bagagem: </dt><dd class="inline">{{ result.itinerary.baggage.status || 'informada pelo provedor' }}</dd></div></dl><p class="mt-4 text-xs text-slate-500">Confirme preço e disponibilidade no link de reserva antes de comprar.</p></details>
      </section>



      <section class="panel mt-8 overflow-hidden"><div class="border-b border-slate-100 px-6 py-5"><p class="eyebrow">Evolução</p><h2 class="mt-1 text-lg font-bold">Histórico do preço</h2></div><div class="p-6"><p v-if="!publicView && result.decision?.target_brl" class="mb-3 text-sm text-slate-600">Linha tracejada: preço-alvo de {{ currency(result.decision.target_brl) }}.</p><canvas v-if="result.observations.filter(item => item.total_price_brl).length > 1" ref="chart" height="110" role="img" aria-label="Gráfico do histórico de preços. As observações estão disponíveis na lista abaixo."></canvas><p v-else class="text-sm text-slate-500">São necessárias ao menos duas coletas convertidas para exibir o gráfico.</p></div><details class="border-t border-slate-100"><summary class="cursor-pointer px-6 py-4 font-semibold">Ver observações e resumos</summary><div class="divide-y divide-slate-100"><article v-for="observation in result.observations" :key="observation.id" class="flex items-center justify-between px-6 py-4"><span class="text-sm text-slate-500">{{ dateTime(observation.fetched_at) }} · {{ observation.is_confirmed ? 'confirmada' : 'estimada' }}</span><strong>{{ money(observation) }}</strong></article><article v-for="summary in result.daily_summaries" :key="`daily-${summary.id}`" class="flex items-center justify-between px-6 py-4"><span class="text-sm text-slate-500">{{ new Intl.DateTimeFormat('pt-BR', { dateStyle: 'medium' }).format(new Date(`${summary.observed_on}T12:00:00`)) }} · consolidado ({{ summary.observations_count }} coletas)</span><strong>{{ currency(summary.lowest_price_brl) }} – {{ currency(summary.highest_price_brl) }}</strong></article></div></details></section>
      <p v-if="publicView" class="mt-8 text-center text-sm text-slate-500">Criado com Flight Monitor</p>
    </section>
  </component>
</template>
