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
  { label: 'Início', href: '/dashboard', icon: '⌂' },
  { label: 'Voos', href: '/flights', icon: '✈' },
  { label: 'Pesquisas', href: '/searches', icon: '⌕' },
  { label: 'Monitoramento', href: '/monitoring', icon: '◉' },
]
const active = href => href === '/dashboard' ? currentUrl.value === href : currentUrl.value.startsWith(href)
const logout = () => router.post('/logout')
</script>

<template>
  <div class="min-h-screen bg-slate-950 text-slate-900">
    <a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:p-3">Pular para o conteúdo</a>
    <header class="sticky top-0 z-30 border-b border-white/10 bg-slate-950/95 backdrop-blur">
      <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6">
        <Link href="/dashboard" class="flex items-center gap-3 no-underline">
          <span class="grid h-9 w-9 place-items-center rounded-xl bg-sky-400 text-lg font-black text-slate-950">✈</span>
          <span><b class="block text-sm tracking-wide text-white">FLIGHT MONITOR</b><small class="text-xs text-slate-400">Seu radar de passagens</small></span>
        </Link>
        <div class="hidden items-center gap-3 md:flex"><Link href="/settings" class="nav-link">Configurações</Link><button class="bg-transparent px-2 py-2 text-sm text-slate-300 hover:text-white" type="button" @click="logout">Sair</button></div>
      </div>
    </header>
    <div class="mx-auto flex max-w-7xl">
      <aside class="sticky top-16 hidden h-[calc(100vh-4rem)] w-60 shrink-0 border-r border-white/10 bg-slate-950 p-4 md:block">
        <nav aria-label="Navegação principal" class="space-y-1">
          <Link v-for="item in navigation" :key="item.href" :href="item.href" :aria-current="active(item.href) ? 'page' : undefined" :class="active(item.href) ? 'bg-sky-400 text-slate-950' : 'text-slate-400 hover:bg-white/5 hover:text-white'" class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium no-underline"><span aria-hidden="true" class="w-4 text-center">{{ item.icon }}</span>{{ item.label }}</Link>
        </nav>
        <div class="mt-8 rounded-xl border border-white/10 bg-white/5 p-4 text-xs text-slate-400"><p class="font-semibold text-slate-200">Preços monitorados</p><p class="mt-1 leading-5">Os preços podem mudar após a coleta.</p></div>
      </aside>
      <main id="conteudo" class="min-w-0 flex-1 bg-slate-50 px-4 pb-28 pt-8 sm:px-8 md:pb-8 lg:px-10" :aria-busy="loading"><div v-if="loading" role="status" aria-live="polite"><span class="sr-only">Carregando conteúdo</span><div class="h-4 w-32 rounded bg-slate-200"></div><div class="mt-4 h-9 w-3/4 max-w-md rounded bg-slate-200"></div><div class="mt-8 grid gap-4 md:grid-cols-2"><div v-for="i in 4" :key="i" class="h-40 rounded-2xl bg-slate-200 motion-safe:animate-pulse"></div></div></div><div v-show="!loading"><slot /></div></main>
    </div>
    <div v-if="moreOpen" class="fixed inset-x-4 bottom-20 z-40 rounded-2xl border border-slate-200 bg-white p-3 shadow-xl md:hidden">
      <Link href="/monitoring" class="block rounded-lg px-4 py-3 font-semibold text-slate-800 no-underline" @click="moreOpen = false">Monitoramento</Link>
      <Link href="/settings" class="block rounded-lg px-4 py-3 font-semibold text-slate-800 no-underline" @click="moreOpen = false">Configurações</Link>
      <button type="button" class="w-full rounded-lg px-4 py-3 text-left font-semibold text-slate-800" @click="logout">Sair</button>
    </div>
    <nav aria-label="Navegação móvel" class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-4 border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)] shadow-lg md:hidden">
      <Link v-for="item in navigation.slice(0, 3)" :key="item.href" :href="item.href" :aria-current="active(item.href) ? 'page' : undefined" :class="active(item.href) ? 'text-sky-700' : 'text-slate-600'" class="flex min-h-16 flex-col items-center justify-center gap-0.5 text-xs font-semibold no-underline" @click="moreOpen = false"><span aria-hidden="true" class="text-xl">{{ item.icon }}</span>{{ item.label }}</Link>
      <button type="button" class="flex min-h-16 flex-col items-center justify-center gap-0.5 text-xs font-semibold text-slate-600" :aria-expanded="moreOpen" @click="moreOpen = !moreOpen"><span aria-hidden="true" class="text-xl">⋯</span>Mais</button>
    </nav>
  </div>
</template>
