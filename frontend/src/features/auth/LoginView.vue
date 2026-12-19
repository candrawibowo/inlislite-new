<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { ArrowLeft, BookOpenCheck, Loader2 } from 'lucide-vue-next'
import { useAuthStore } from './authStore'
import { ApiClientError } from '@/services/apiClient'
import PasswordInput from '@/components/PasswordInput.vue'

const router = useRouter()
const auth = useAuthStore()

const email = ref('')
const password = ref('')
const isSubmitting = ref(false)
const errorMessage = ref('')

async function handleSubmit() {
  errorMessage.value = ''
  if (!email.value.trim() || !password.value) {
    errorMessage.value = 'Email dan password wajib diisi.'
    return
  }

  isSubmitting.value = true
  try {
    await auth.login({ email: email.value.trim(), password: password.value })
    router.push({ name: 'dashboard' })
  } catch (err) {
    errorMessage.value =
      err instanceof ApiClientError ? err.message : 'Gagal terhubung ke server API.'
  } finally {
    isSubmitting.value = false
  }
}
</script>

<template>
  <main class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-12 dark:bg-slate-950">
    <div
      class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900"
    >
      <div class="mb-6 flex items-center gap-3">
        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#2563EB] text-white">
          <BookOpenCheck class="h-6 w-6" aria-hidden="true" />
        </div>
        <div>
          <h1 class="text-xl font-semibold tracking-tight">Iopri Library Back Office</h1>
          <p class="text-sm text-slate-500 dark:text-slate-400">Masuk ke panel operasional perpustakaan</p>
        </div>
      </div>

      <div
        v-if="errorMessage"
        role="alert"
        class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-300"
      >
        {{ errorMessage }}
      </div>

      <form class="space-y-4" @submit.prevent="handleSubmit">
        <div>
          <label for="email" class="mb-1.5 block text-sm font-medium">Email Petugas</label>
          <input
            id="email"
            v-model="email"
            type="email"
            autocomplete="email"
            placeholder="nama@perpustakaan.go.id"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-950"
          />
        </div>

        <div>
          <label for="password" class="mb-1.5 block text-sm font-medium">Password</label>
          <PasswordInput
            id="password"
            v-model="password"
            autocomplete="current-password"
            placeholder="Masukkan password"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-950"
          />
        </div>

        <button
          type="submit"
          :disabled="isSubmitting"
          class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#2563EB] px-4 py-2.5 text-sm font-medium text-white transition hover:bg-[#1D4ED8] disabled:cursor-not-allowed disabled:opacity-60"
        >
          <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin" aria-hidden="true" />
          <span>{{ isSubmitting ? 'Memverifikasi...' : 'Masuk' }}</span>
        </button>

        <RouterLink
          to="/"
          class="flex w-full items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
        >
          <ArrowLeft class="h-4 w-4" aria-hidden="true" />
          <span>Kembali ke Portal</span>
        </RouterLink>
      </form>
    </div>
  </main>
</template>
