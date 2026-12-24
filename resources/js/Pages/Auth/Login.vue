<script setup>
import { useForm } from '@inertiajs/vue3'
import { ref } from 'vue'

const showPassword = ref(false)
const form = useForm({ email: '', password: '', remember: false })
</script>

<template>
  <main class="fm-shell grid min-h-screen place-items-center px-4 py-10">
    <section class="w-full max-w-md border border-[var(--fm-line)] bg-[var(--fm-surface)] p-8 shadow-2xl shadow-black/30 sm:p-10">
      <div class="flex items-center gap-3"><span class="grid h-11 w-11 place-items-center rounded-xl bg-sky-400 text-slate-950" aria-hidden="true"><svg viewBox="0 0 24 24" class="h-5 w-5 fill-none stroke-current" stroke-width="2"><path d="M3 13.5 21 6l-7.5 12-2.3-4.2L7 11.5l4.2 2.3" /></svg></span><div><p class="font-semibold text-slate-950">Flight Monitor</p><p class="text-sm text-slate-500">Seu radar de passagens</p></div></div>
      <div class="mt-12"><p class="eyebrow">Área do proprietário</p><h1 class="mt-2 font-serif text-3xl font-semibold text-slate-950">Bem-vindo de volta</h1><p class="mt-3 text-sm leading-6 text-slate-500">Entre para acompanhar as tarifas que importam para você.</p></div>
      <form class="mt-8 space-y-5" @submit.prevent="form.post('/login')"><label>E-mail<input v-model="form.email" type="email" autocomplete="email" required autofocus></label><label>Senha<input v-model="form.password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" :aria-invalid="!!form.errors.email" :aria-describedby="form.errors.email ? 'login-error' : undefined" required></label><button type="button" class="quiet-link" @click="showPassword = !showPassword">{{ showPassword ? 'Ocultar senha' : 'Mostrar senha' }}</button><label class="flex items-center gap-2 text-sm font-normal"><input v-model="form.remember" class="m-0 h-4 w-4" type="checkbox"> Manter sessão ativa</label><p v-if="form.errors.email" id="login-error" role="alert" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ form.errors.email }}</p><button class="primary-button w-full" :disabled="form.processing">{{ form.processing ? 'Entrando…' : 'Entrar' }}</button></form>
    </section>
  </main>
</template>
