<script setup>
import { Link, router, usePage } from '@inertiajs/vue3'
import { computed, onMounted, onUnmounted, ref } from 'vue'

const moreOpen = ref(false)
const loading = ref(false)
let offStart, offFinish
onMounted(() => {
  offStart = router.on('start', event => { if (event.detail.visit.method === 'get') loading.value = true })
  offFinish = router.on('finish', () => { loading.value = false })
})
onUnmounted(() => { offStart?.(); offFinish?.() })
const page = usePage()
const currentUrl = computed(() => page.url)
const navigation = [
  { label: 'Visão geral', href: '/dashboard', icon: 'M3 12a9 9 0 1 1 18 0 9 9 0 1 1-18 0Zm5 1 2.5 2.5L16 9' },
  { label: 'Voos', href: '/flights', icon: 'M3 13.5 21 6l-7.5 12-2.3-4.2L7 11.5l4.2 2.3' },
  { label: 'Pesquisas', href: '/searches', icon: 'm20 20-4.5-4.5m2-5a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z' },
  { label: 'Monitoramento', href: '/monitoring', icon: 'M4 14h3l2-7 4 11 2-7h5M4 4h16v16H4z' },
]
const active = href => href === '/dashboard' ? currentUrl.value === href : currentUrl.value.startsWith(href)
const logout = () => router.post('/logout')
</script>

<template>
  <div class="fm-shell min-h-screen">
    <a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-slate-950 focus:p-3">Pular para o conteúdo</a>
    <header class="sticky top-0 z-30 border-b border-white/10 bg-slate-950/95 backdrop-blur">
      <div class="mx-auto flex h-[72px] max-w-[1440px] items-center justify-between px-5 lg:px-8">
        <Link href="/dashboard" class="flex items-center gap-3 no-underline">
          <span class="grid h-10 w-10 place-items-center rounded-xl bg-sky-400 text-slate-950" aria-hidden="true">
            <svg viewBox="0 0 24 24" class="h-5 w-5 fill-none stroke-current" stroke-width="2"><path d="M3 13.5 21 6l-7.5 12-2.3-4.2L7 11.5l4.2 2.3" /></svg>
          </span>
          <span><b class="block text-sm text-white">Flight Monitor</b><small class="text-xs text-slate-400">Seu radar de passagens</small></span>
        </Link>
        <div class="hidden items-center gap-5 md:flex"><Link href="/settings" class="nav-link">Configurações</Link><button class="bg-transparent px-1 py-2 text-sm text-slate-300 hover:text-white" type="button" @click="logout">Sair</button></div>
      </div>
    </header>
    <div class="mx-auto flex max-w-[1440px]">
      <aside class="sticky top-[72px] hidden h-[calc(100vh-72px)] w-64 shrink-0 border-r border-white/10 bg-slate-950 px-4 py-7 md:block">
        <p class="px-3 text-xs font-medium text-slate-500">Navegação</p>
        <nav aria-label="Navegação principal" class="mt-3 space-y-1">
          <Link v-for="item in navigation" :key="item.href" :href="item.href" :aria-current="active(item.href) ? 'page' : undefined" :class="active(item.href) ? 'bg-sky-400 text-slate-950' : 'text-slate-400 hover:bg-white/5 hover:text-white'" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium no-underline"><svg aria-hidden="true" viewBox="0 0 24 24" class="h-5 w-5 shrink-0 fill-none stroke-current" stroke-width="1.8"><path :d="item.icon" /></svg>{{ item.label }}</Link>
        </nav>
        <div class="mt-10 border-t border-white/10 px-3 pt-5 text-xs leading-5 text-slate-400"><p class="font-semibold text-slate-200">Preços sob demanda</p><p class="mt-1">A tarifa exibida é a última observação concluída e pode mudar no momento da reserva.</p></div>
      </aside>
      <main id="conteudo" class="min-w-0 flex-1 bg-slate-950 px-5 pb-28 pt-9 sm:px-8 md:pb-10 lg:px-12" :aria-busy="loading"><div v-if="loading" role="status" aria-live="polite"><span class="sr-only">Carregando conteúdo</span><div class="h-4 w-32 rounded bg-slate-200"></div><div class="mt-4 h-9 w-3/4 max-w-md rounded bg-slate-200"></div><div class="mt-8 grid gap-4 md:grid-cols-2"><div v-for="i in 4" :key="i" class="h-40 rounded-2xl bg-slate-200 motion-safe:animate-pulse"></div></div></div><div v-show="!loading"><slot /></div></main>
    </div>
    <div v-if="moreOpen" class="fixed inset-x-4 bottom-20 z-40 rounded-2xl border border-slate-200 bg-white p-3 shadow-xl md:hidden">
      <Link href="/monitoring" class="block rounded-lg px-4 py-3 font-semibold text-slate-800 no-underline" @click="moreOpen = false">Monitoramento</Link>
      <Link href="/settings" class="block rounded-lg px-4 py-3 font-semibold text-slate-800 no-underline" @click="moreOpen = false">Configurações</Link>
      <button type="button" class="w-full rounded-lg px-4 py-3 text-left font-semibold text-slate-800" @click="logout">Sair</button>
    </div>
    <nav aria-label="Navegação móvel" class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-4 border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)] shadow-lg md:hidden">
      <Link v-for="item in navigation.slice(0, 3)" :key="item.href" :href="item.href" :aria-current="active(item.href) ? 'page' : undefined" :class="active(item.href) ? 'text-sky-700' : 'text-slate-600'" class="flex min-h-16 flex-col items-center justify-center gap-1 text-xs font-semibold no-underline" @click="moreOpen = false"><svg aria-hidden="true" viewBox="0 0 24 24" class="h-4 w-4 fill-none stroke-current" stroke-width="1.8"><path :d="item.icon" /></svg>{{ item.label }}</Link>
      <button type="button" class="flex min-h-16 flex-col items-center justify-center gap-1 text-xs font-semibold text-slate-600" :aria-expanded="moreOpen" @click="moreOpen = !moreOpen"><svg aria-hidden="true" viewBox="0 0 24 24" class="h-4 w-4 fill-none stroke-current" stroke-width="1.8"><path d="M5 12h.01M12 12h.01M19 12h.01" stroke-linecap="round" stroke-width="3" /></svg>Mais</button>
    </nav>
  </div>
</template>
