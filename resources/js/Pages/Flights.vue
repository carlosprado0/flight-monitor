<script setup>
import { Link, router } from '@inertiajs/vue3'
import { computed, nextTick, reactive, ref, watch } from 'vue'
import AppLayout from '../Components/AppLayout.vue'

const props = defineProps({ results: Object, filters: Object })
const filtersOpen = ref(false)
const compareOpen = ref(false)
const filterPanel = ref(null)
const comparePanel = ref(null)
let previousFocus
watch([filtersOpen, compareOpen], async ([filters, compare], [wasFilters, wasCompare]) => {
  if ((filters || compare) && !(wasFilters || wasCompare)) previousFocus = document.activeElement
  if (!filters && !compare) { previousFocus?.focus(); return }
  await nextTick()
  ;(compare ? comparePanel.value : filterPanel.value)?.querySelector('button, input, select, a')?.focus()
})
function trapFocus(event) {
  if (event.key === 'Escape') { filtersOpen.value = false; compareOpen.value = false; return }
  if (event.key !== 'Tab') return
  const panel = compareOpen.value ? comparePanel.value : filterPanel.value
  const controls = [...panel.querySelectorAll('button:not(:disabled), input:not(:disabled), select:not(:disabled), a[href]')]
  if (!controls.length) return
  if (event.shiftKey && document.activeElement === controls[0]) { event.preventDefault(); controls.at(-1).focus() }
  else if (!event.shiftKey && document.activeElement === controls.at(-1)) { event.preventDefault(); controls[0].focus() }
}
const selected = ref([])
const form = reactive({ ...props.filters })
const fields = [
  { name: 'origin', label: 'Origem', type: 'text', maxlength: 3 },
  { name: 'destination', label: 'Destino', type: 'text', maxlength: 3 },
  { name: 'min_price', label: 'Preço mínimo (R$)', type: 'number' },
  { name: 'max_price', label: 'Preço máximo (R$)', type: 'number' },
  { name: 'max_stops', label: 'Máximo de escalas', type: 'number' },
  { name: 'airline', label: 'Companhia', type: 'text', maxlength: 10 },
  { name: 'departure_from', label: 'Partida após', type: 'time' },
  { name: 'departure_to', label: 'Partida até', type: 'time' },
  { name: 'target', label: 'Faixa do alvo', type: 'select' },
  { name: 'booking', label: 'Reserva', type: 'select' },
]
const activeFilters = computed(() => fields.filter(field => props.filters[field.name] !== '' && props.filters[field.name] != null))
const compared = computed(() => props.results.data.filter(result => selected.value.includes(result.id)))
const money = value => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value)
const price = observation => !observation ? 'Não informado' : observation.total_price_brl != null ? money(observation.total_price_brl) : `${observation.original_currency} ${observation.total_price_original}`
const departure = value => value ? new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short', timeZone: 'UTC' }).format(new Date(value)) + ' UTC' : 'Não informada'
function apply() {
  filtersOpen.value = false
  router.get('/flights', Object.fromEntries(Object.entries(form).filter(([, value]) => value !== '' && value != null && value !== false)), { preserveState: false })
}
function removeFilter(name) {
  form[name] = ''
  apply()
}
function quickFilter(target = '', booking = '') {
  form.target = target
  form.booking = booking
  form.show_above_target = target === 'above'
  apply()
}
</script>

<template>
  <AppLayout>
    <section class="border-b border-white/10 pb-8"><p class="eyebrow">Ofertas coletadas</p><h1 class="page-title mt-2">Voos encontrados</h1><p class="page-subtitle">Compare as últimas tarifas observadas, filtre o que importa e abra a oferta para decidir.</p></section>
    <div class="mt-7 flex flex-wrap items-center justify-between gap-3">
      <button type="button" class="secondary-button" aria-controls="flight-filters" :aria-expanded="filtersOpen" @click="filtersOpen = !filtersOpen">Filtro avançado{{ activeFilters.length ? ` (${activeFilters.length})` : '' }}</button>
      <p class="text-sm text-slate-600">{{ results.total }} voo(s) encontrado(s){{ filters.show_above_target ? ' · incluindo acima do alvo' : ' · dentro do alvo ou sem alvo definido' }}</p>
      <button v-if="selected.length >= 2" type="button" class="primary-button" @click="compareOpen = true">Comparar {{ selected.length }} voos</button>
    </div>
    <div v-if="filtersOpen" class="fixed inset-0 z-40 bg-slate-950/50 md:hidden" @click="filtersOpen = false"></div>
    <section v-if="filtersOpen" id="flight-filters" ref="filterPanel" role="dialog" aria-modal="true" aria-label="Filtros avançados de voos" @keydown="trapFocus($event)" class="fixed inset-x-0 bottom-0 z-50 max-h-[90vh] overflow-y-auto rounded-t-2xl border border-[var(--fm-line)] bg-[var(--fm-surface)] p-5 shadow-xl md:relative md:z-auto md:mt-5 md:max-h-none md:rounded-[18px] md:p-6">
      <div class="mb-5 flex items-center justify-between"><div><p class="eyebrow">Refinar resultados</p><h2 class="mt-1 font-serif text-xl font-semibold text-slate-900">Filtro avançado</h2></div><button type="button" class="secondary-button" @click="filtersOpen = false">Fechar</button></div>
      <form class="grid gap-4 md:grid-cols-2 xl:grid-cols-4" @submit.prevent="apply">
        <label v-for="field in fields" :key="field.name">{{ field.label }}<select v-if="field.type === 'select'" v-model="form[field.name]"><option value="">Qualquer</option><option v-if="field.name === 'target'" value="eligible">Dentro do alvo</option><option v-if="field.name === 'target'" value="above">Acima do alvo</option><option v-if="field.name === 'booking'" value="available">Com reserva disponível</option></select><input v-else v-model="form[field.name]" :type="field.type" :maxlength="field.maxlength" :min="field.type === 'number' ? 0 : undefined"></label>
        <label>Ordenar por<select v-model="form.sort"><option value="current_price">Preço atual</option><option value="lowest_price">Menor histórico</option><option value="duration">Duração</option><option value="departure">Horário</option><option value="stops">Escalas</option></select></label>
        <label class="flex items-center gap-2 self-end py-2"><input v-model="form.show_above_target" class="m-0 h-5 w-5" type="checkbox"> Incluir tarifas acima do alvo</label>
        <div class="flex gap-2 md:col-span-2 xl:col-span-4"><button type="submit" class="primary-button">Aplicar filtros</button><Link href="/flights" class="secondary-button">Limpar tudo</Link></div>
      </form>
    </section>
    <div class="mt-4 flex flex-wrap gap-2" aria-label="Filtros rápidos"><button type="button" class="secondary-button" @click="quickFilter('eligible')">Dentro do alvo</button><button type="button" class="secondary-button" @click="quickFilter('above')">Acima do alvo</button><button type="button" class="secondary-button" @click="quickFilter('', 'available')">Com reserva</button></div>
    <div v-if="activeFilters.length" class="mt-4 flex flex-wrap gap-2" aria-label="Filtros ativos"><button v-for="field in activeFilters" :key="field.name" type="button" class="rounded-full bg-slate-200 px-3 py-2 text-sm text-slate-800" :aria-label="`Remover filtro ${field.label}`" @click="removeFilter(field.name)">{{ field.label }}: {{ filters[field.name] }} ×</button></div>
    <section class="mt-6 overflow-hidden" aria-label="Resultados">
      <div v-if="!results.data.length" class="px-6 py-14 text-center"><p class="text-lg font-semibold">Nenhum voo encontrado com estes filtros</p><p class="mt-2 text-sm text-slate-600">Tente incluir tarifas acima do alvo ou limpar os filtros.</p><div class="mt-4 flex justify-center gap-2"><Link href="/flights?show_above_target=1" class="primary-button">Incluir acima do alvo</Link><Link href="/flights" class="secondary-button">Limpar filtros</Link></div></div>
      <div v-else class="divide-y divide-slate-100"><article v-for="result in results.data" :key="result.id" class="py-6 hover:bg-sky-50"><Link :href="`/flights/${result.id}`" class="flex flex-wrap justify-between gap-6 px-1 text-slate-900 no-underline"><div><p class="text-sm text-slate-600">{{ result.itinerary.airline_codes?.length ? result.itinerary.airline_codes.join(', ') : 'Companhia não informada' }}</p><h2 class="mt-1 font-serif text-3xl font-semibold">{{ result.itinerary.origin_iata }} <span class="text-sky-500">→</span> {{ result.itinerary.destination_iata }}</h2><p class="mt-3 text-sm text-slate-600">{{ departure(result.itinerary.departure_at) }} · {{ result.itinerary.stops === 0 ? 'Voo direto' : `${result.itinerary.stops} escala(s)` }} · {{ result.itinerary.duration_minutes ? `${result.itinerary.duration_minutes} min` : 'duração não informada' }}</p></div><div class="sm:text-right"><p class="font-serif text-3xl font-semibold tabular-nums">{{ price(result.observations[0]) }}</p><span v-if="result.observations[0]" :class="result.observations[0].is_confirmed ? 'status status-success mt-2' : 'status status-warning mt-2'">{{ result.observations[0].is_confirmed ? 'confirmada' : 'estimativa' }}</span></div></Link><label class="mt-4 flex w-fit items-center gap-2 text-sm"><input v-model="selected" :value="result.id" type="checkbox" class="m-0 h-4 w-4" :disabled="selected.length >= 3 && !selected.includes(result.id)"> Comparar este voo</label></article></div>
      <nav v-if="results.last_page > 1" aria-label="Páginas de voos" class="flex flex-wrap gap-2 border-t border-slate-100 p-4"><template v-for="link in results.links" :key="link.label"><Link v-if="link.url" :href="link.url" :class="link.active ? 'primary-button' : 'secondary-button'" v-html="link.label" /></template></nav>
    </section>
    <div v-if="compareOpen" class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/60 p-3 sm:items-center" @click.self="compareOpen = false"><section ref="comparePanel" role="dialog" aria-modal="true" aria-labelledby="compare-title" @keydown="trapFocus" class="max-h-[90vh] w-full max-w-3xl overflow-auto rounded-2xl bg-white p-5"><div class="flex items-center justify-between gap-4"><h2 id="compare-title" class="text-xl font-bold">Comparar voos</h2><button class="secondary-button" type="button" @click="compareOpen = false">Fechar</button></div><p class="mt-2 text-sm text-slate-600">Preços da última coleta; confirme disponibilidade antes da compra.</p><div class="mt-5 grid gap-4 sm:grid-cols-3"><article v-for="result in compared" :key="result.id" class="rounded-xl border border-slate-200 p-4"><h3 class="font-bold">{{ result.itinerary.origin_iata }} → {{ result.itinerary.destination_iata }}</h3><p class="mt-3 text-2xl font-bold">{{ price(result.observations[0]) }}</p><p class="mt-2 text-sm text-slate-600">{{ departure(result.itinerary.departure_at) }}</p><p class="mt-1 text-sm text-slate-600">{{ result.itinerary.stops }} escala(s) · {{ result.itinerary.duration_minutes || '—' }} min</p><Link :href="`/flights/${result.id}`" class="mt-4 inline-block font-semibold text-sky-700">Ver detalhes →</Link></article></div></section></div>
  </AppLayout>
</template>
