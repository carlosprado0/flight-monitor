<script setup>
import { Link, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import AppLayout from '../../Components/AppLayout.vue'

const props = defineProps({ searches: Object, archived: Boolean })
const selected = ref([])
const archivedSearch = ref(null)
const selectedCount = computed(() => selected.value.length)
const money = value => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value)
const dateTime = value => value ? new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(value)) : 'Ainda não coletada'

function archive(search) {
  if (!window.confirm(`Arquivar a pesquisa “${search.name}”? Ela deixará de entrar nas coletas até ser reativada.`)) return
  router.post(`/searches/${search.id}/archive`, {}, { preserveScroll: true, onSuccess: () => { archivedSearch.value = search } })
}
function undoArchive() {
  router.patch(`/searches/${archivedSearch.value.id}/restore`, { is_active: archivedSearch.value.is_active }, { preserveScroll: true, onSuccess: () => { archivedSearch.value = null } })
}
function bulk(action) {
  if (!selected.value.length || !window.confirm(`Aplicar esta ação em ${selected.value.length} pesquisa(s)?`)) return
  router.patch('/searches/bulk', { ids: selected.value, action }, { preserveScroll: true, onSuccess: () => { selected.value = [] } })
}
</script>

<template>
  <AppLayout>
    <section class="flex flex-col justify-between gap-4 border-b border-white/10 pb-8 sm:flex-row sm:items-end">
      <div><p class="eyebrow">Rotas monitoradas</p><h1 class="page-title mt-2">Suas pesquisas</h1><p class="page-subtitle">Gerencie rotas, prioridade de coleta e alertas.</p></div>
      <Link href="/searches/create" class="primary-button">Criar pesquisa</Link>
    </section>

    <div v-if="archivedSearch" role="status" class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[var(--fm-line)] bg-[var(--fm-surface-raised)] p-4"><span>Pesquisa {{ archivedSearch.name }} arquivada.</span><button type="button" class="quiet-link" @click="undoArchive">Desfazer</button></div>
    <div class="mt-7 flex gap-5 border-b border-white/10"><Link href="/searches" :class="!archived ? 'border-b-2 border-sky-400 text-sky-400' : 'text-slate-400'" class="pb-3 text-sm font-semibold no-underline">Ativas</Link><Link href="/searches?archived=1" :class="archived ? 'border-b-2 border-sky-400 text-sky-400' : 'text-slate-400'" class="pb-3 text-sm font-semibold no-underline">Arquivadas</Link></div>
    <div v-if="!archived && selectedCount" class="mt-5 flex flex-wrap items-center gap-2 rounded-xl border border-[var(--fm-line)] bg-[var(--fm-surface-raised)] p-3 text-sm"><b>{{ selectedCount }} selecionada(s)</b><button type="button" class="secondary-button" @click="bulk('pause')">Pausar</button><button type="button" class="secondary-button" @click="bulk('resume')">Retomar</button><button type="button" class="secondary-button border-rose-400 text-rose-300" @click="bulk('archive')">Arquivar</button></div>

    <section class="mt-1 overflow-hidden">
      <div v-if="!searches.data.length" class="panel mt-5 px-6 py-14 text-center"><p class="font-serif text-xl font-semibold">Nenhuma pesquisa {{ archived ? 'arquivada' : 'ativa' }}</p><p class="mt-2 text-sm text-slate-400">{{ archived ? 'Pesquisas arquivadas podem ser reativadas aqui.' : 'Crie sua primeira rota para começar a monitorar tarifas.' }}</p></div>
      <div v-else class="divide-y divide-white/10">
        <article v-for="search in searches.data" :key="search.id" class="flex flex-col justify-between gap-5 py-6 lg:flex-row lg:items-center">
          <div class="flex gap-3">
            <input v-if="!archived" v-model="selected" :value="search.id" type="checkbox" class="mt-2 size-4 accent-sky-400" :aria-label="`Selecionar ${search.name}`">
            <div>
              <div class="flex flex-wrap items-center gap-3"><Link :href="`/searches/${search.id}`" class="font-serif text-2xl font-semibold text-white no-underline hover:text-sky-300">{{ search.name }}</Link><span :class="search.is_active ? 'status status-success' : search.consecutive_failures && !archived ? 'status status-danger' : 'status status-neutral'">{{ search.is_active ? 'ativa' : archived ? 'arquivada' : search.consecutive_failures ? 'pausada por falha' : 'pausada' }}</span></div>
              <p class="mt-3 text-base text-slate-300">{{ search.origins.map(origin => origin.origin_iata).join(', ') }} <span class="mx-1 text-sky-400">→</span> {{ search.destination_iata }}</p>
              <dl class="mt-4 grid gap-x-5 gap-y-2 text-sm text-slate-400 sm:grid-cols-2"><div><dt class="inline">Alvo: </dt><dd class="inline font-semibold text-white">{{ search.target_price_brl ? money(search.target_price_brl) : 'sem alvo' }}</dd></div><div><dt class="inline">Atual: </dt><dd class="inline font-semibold text-white">{{ search.best_current_price_brl != null ? money(search.best_current_price_brl) : '—' }}</dd></div><div><dt class="inline">Última coleta: </dt><dd class="inline">{{ dateTime(search.last_collected_at) }}</dd></div><div v-if="search.plan"><dt class="inline">Prioridade: </dt><dd class="inline">#{{ search.plan.priority }} · {{ search.plan.estimated_requests }} chamada(s)</dd></div></dl>
            </div>
          </div>
          <div class="flex flex-wrap gap-2"><Link :href="`/searches/${search.id}`" class="secondary-button">Detalhes</Link><Link v-if="archived" as="button" method="patch" :href="`/searches/${search.id}/restore`" class="primary-button">Reativar</Link><details v-else class="relative"><summary class="secondary-button cursor-pointer">Ações</summary><div class="absolute right-0 z-10 mt-2 w-48 rounded-xl border border-[var(--fm-line)] bg-[var(--fm-surface-raised)] p-2 shadow-lg"><Link :href="`/searches/${search.id}/edit`" class="block rounded-lg px-3 py-2 text-sm text-white no-underline hover:bg-white/10">Editar</Link><Link as="button" method="patch" :href="`/searches/${search.id}/toggle`" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-white/10">{{ search.is_active ? 'Pausar' : 'Retomar' }}</Link><button type="button" class="block w-full rounded-lg px-3 py-2 text-left text-sm text-rose-300 hover:bg-rose-500/10" @click="archive(search)">Arquivar</button></div></details></div>
        </article>
      </div>
    </section>
  </AppLayout>
</template>
