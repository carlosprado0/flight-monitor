<script setup>
import { Link, router, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

const open = ref(false)
const page = usePage()
const currentUrl = computed(() => page.url)
const navigation = [
  { label: 'Visão geral', href: '/dashboard', icon: '⌂' },
  { label: 'Pesquisas', href: '/searches', icon: '⌕' },
  { label: 'Voos', href: '/flights', icon: '✈' },
  { label: 'Histórico', href: '/history', icon: '◷' },
  { label: 'Monitoramento', href: '/monitoring', icon: '◉' },
]

function active(href) {
  return href === '/dashboard' ? currentUrl.value === href : currentUrl.value.startsWith(href)
}

function logout() {
  router.post('/logout')
}
</script>

<template>
  <div class="min-h-screen bg-slate-950 text-slate-900">
    <header class="sticky top-0 z-30 border-b border-white/10 bg-slate-950/90 backdrop-blur">
      <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6">
        <Link href="/dashboard" class="flex items-center gap-3 no-underline">
          <span class="grid h-9 w-9 place-items-center rounded-xl bg-sky-400 text-lg font-black text-slate-950">✈</span>
          <span><b class="block text-sm tracking-wide text-white">FLIGHT MONITOR</b><small class="text-xs text-slate-400">Seu radar de passagens</small></span>
        </Link>
        <button class="border border-white/15 bg-white/10 px-3 py-2 text-sm text-white md:hidden" type="button" @click="open = !open">Menu</button>
        <div class="hidden items-center gap-3 md:flex"><Link href="/settings" class="nav-link">Configurações</Link><button class="bg-transparent px-2 py-1 text-sm text-slate-300 hover:text-white" type="button" @click="logout">Sair</button></div>
      </div>
    </header>
    <div class="mx-auto flex max-w-7xl">
      <aside :class="open ? 'block' : 'hidden'" class="fixed inset-x-0 top-16 z-20 border-b border-white/10 bg-slate-950 p-4 md:sticky md:top-16 md:block md:h-[calc(100vh-4rem)] md:w-60 md:shrink-0 md:border-b-0 md:border-r">
        <nav class="space-y-1">
          <Link v-for="item in navigation" :key="item.href" :href="item.href" :class="active(item.href) ? 'bg-sky-400 text-slate-950' : 'text-slate-400 hover:bg-white/5 hover:text-white'" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium no-underline" @click="open = false"><span class="w-4 text-center">{{ item.icon }}</span>{{ item.label }}</Link>
        </nav>
        <div class="mt-8 rounded-xl border border-white/10 bg-white/5 p-4 text-xs text-slate-400"><p class="font-semibold text-slate-200">Dados sob demanda</p><p class="mt-1 leading-5">Os preços exibidos são da última coleta concluída.</p></div>
        <div class="mt-4 md:hidden"><Link href="/settings" class="nav-link">Configurações</Link><button class="mt-3 w-full bg-white/10 text-sm" type="button" @click="logout">Sair</button></div>
      </aside>
      <main class="min-w-0 flex-1 bg-slate-50 px-4 py-8 sm:px-8 lg:px-10"><slot /></main>
    </div>
  </div>
</template>
