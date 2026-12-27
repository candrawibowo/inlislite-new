<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { ArrowLeft, CheckCircle2, KeyRound, Loader2 } from 'lucide-vue-next'
import { useAuthStore } from './authStore'
import { apiRequest, ApiClientError } from '@/services/apiClient'
import PasswordInput from '@/components/PasswordInput.vue'
import IopriLogo from '@/components/IopriLogo.vue'

type AuthMode = 'login' | 'forgot' | 'reset'

const router = useRouter()
const auth = useAuthStore()

const mode = ref<AuthMode>('login')
const email = ref('')
const password = ref('')
const resetToken = ref('')
const newPassword = ref('')
const newPasswordConfirm = ref('')
const isSubmitting = ref(false)
const errorMessage = ref('')
const successMessage = ref('')
const emailError = ref('')

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/

function validateEmailInput(value: string): string {
  const clean = value.trim()
  if (!clean) return 'Email petugas wajib diisi.'
  if (!EMAIL_PATTERN.test(clean)) return 'Format email tidak valid. Contoh: nama@perpustakaan.go.id'
  return ''
}

function switchMode(next: AuthMode) {
  mode.value = next
  errorMessage.value = ''
  emailError.value = ''
  if (next === 'login') {
    resetToken.value = ''
    newPassword.value = ''
    newPasswordConfirm.value = ''
  }
}

async function handleSubmit() {
  errorMessage.value = ''
  successMessage.value = ''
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

async function handleRequestReset() {
  errorMessage.value = ''
  successMessage.value = ''
  emailError.value = validateEmailInput(email.value)
  if (emailError.value) {
    errorMessage.value = emailError.value
    return
  }

  isSubmitting.value = true
  try {
    const res = await apiRequest<{ success: boolean; message: string }>('/auth/forgot-password', {
      method: 'POST',
      body: JSON.stringify({ email: email.value.trim().toLowerCase() }),
    })
    successMessage.value = res.message || 'Kode verifikasi reset password telah dikirim ke email Anda.'
    mode.value = 'reset'
  } catch (err) {
    const msg = err instanceof ApiClientError ? err.message : 'Gagal meminta kode reset password.'
    errorMessage.value = msg
    if (err instanceof ApiClientError && (err.code === 'EMAIL_NOT_FOUND' || err.code === 'USER_INACTIVE' || err.code === 'VALIDATION_ERROR')) {
      emailError.value = msg
    }
  } finally {
    isSubmitting.value = false
  }
}

async function handleResetPassword() {
  errorMessage.value = ''
  successMessage.value = ''
  emailError.value = validateEmailInput(email.value)
  if (emailError.value) {
    errorMessage.value = emailError.value
    return
  }
  if (resetToken.value.trim().length !== 6) {
    errorMessage.value = 'Masukkan 6 digit kode verifikasi yang dikirim ke email.'
    return
  }
  if (newPassword.value.length < 8) {
    errorMessage.value = 'Password baru minimal 8 karakter.'
    return
  }
  if (newPassword.value !== newPasswordConfirm.value) {
    errorMessage.value = 'Konfirmasi password baru tidak cocok.'
    return
  }

  isSubmitting.value = true
  try {
    const res = await apiRequest<{ success: boolean; message: string }>('/auth/reset-password', {
      method: 'POST',
      body: JSON.stringify({
        email: email.value.trim(),
        token: resetToken.value.trim(),
        password: newPassword.value,
        password_confirmation: newPasswordConfirm.value,
      }),
    })
    successMessage.value = res.message || 'Password berhasil direset. Silakan masuk kembali.'
    password.value = ''
    switchMode('login')
  } catch (err) {
    errorMessage.value =
      err instanceof ApiClientError ? err.message : 'Gagal mereset password.'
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
        <IopriLogo size="md" />
        <div>
          <h1 class="text-xl font-semibold tracking-tight">Iopri Library Back Office</h1>
          <p class="text-sm text-slate-500 dark:text-slate-400">
            {{
              mode === 'login'
                ? 'Masuk ke panel operasional perpustakaan'
                : mode === 'forgot'
                  ? 'Reset password akun petugas'
                  : 'Masukkan kode & password baru'
            }}
          </p>
        </div>
      </div>

      <div
        v-if="successMessage"
        role="status"
        class="mb-4 flex items-start gap-2 rounded-lg border border-[#B3DFC5] bg-[#E6F4EC] px-4 py-3 text-sm text-[#005223] dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200"
      >
        <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
        <span>{{ successMessage }}</span>
      </div>

      <div
        v-if="errorMessage"
        role="alert"
        class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-300"
      >
        {{ errorMessage }}
      </div>

      <!-- MODE 1: LOGIN -->
      <form v-if="mode === 'login'" class="space-y-4" @submit.prevent="handleSubmit">
        <div>
          <label for="email" class="mb-1.5 block text-sm font-medium">Email Petugas</label>
          <input
            id="email"
            v-model="email"
            type="email"
            autocomplete="email"
            placeholder="nama@perpustakaan.go.id"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-950"
          />
        </div>

        <div>
          <div class="mb-1.5 flex items-center justify-between">
            <label for="password" class="block text-sm font-medium">Password</label>
            <button
              type="button"
              class="text-xs font-semibold text-[#008037] hover:underline"
              @click="switchMode('forgot'); successMessage = ''"
            >
              Lupa password?
            </button>
          </div>
          <PasswordInput
            id="password"
            v-model="password"
            autocomplete="current-password"
            placeholder="Masukkan password"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-950"
          />
        </div>

        <button
          type="submit"
          :disabled="isSubmitting"
          class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#008037] px-4 py-2.5 text-sm font-medium text-white transition hover:bg-[#006B2E] disabled:cursor-not-allowed disabled:opacity-60"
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

      <!-- MODE 2: FORGOT PASSWORD (MINTA KODE) -->
      <form v-else-if="mode === 'forgot'" novalidate class="space-y-4" @submit.prevent="handleRequestReset">
        <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
          Masukkan email petugas yang terdaftar. Sistem akan memvalidasi akun dan mengirimkan <strong>6 digit kode verifikasi</strong> yang berlaku selama 30 menit.
        </p>

        <div>
          <label for="forgot_email" class="mb-1.5 block text-sm font-medium">Email Petugas</label>
          <input
            id="forgot_email"
            v-model="email"
            type="email"
            autocomplete="email"
            placeholder="nama@perpustakaan.go.id"
            required
            :aria-invalid="Boolean(emailError)"
            class="w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm outline-none transition focus:ring-2 dark:bg-slate-950"
            :class="
              emailError
                ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20 dark:border-rose-600'
                : 'border-slate-300 focus:border-[#008037] focus:ring-[#008037]/20 dark:border-slate-700'
            "
            @input="emailError = ''"
            @blur="emailError = email.trim() ? validateEmailInput(email) : ''"
          />
          <p v-if="emailError" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">
            {{ emailError }}
          </p>
        </div>

        <button
          type="submit"
          :disabled="isSubmitting"
          class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#008037] px-4 py-2.5 text-sm font-medium text-white transition hover:bg-[#006B2E] disabled:opacity-60"
        >
          <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin" aria-hidden="true" />
          <KeyRound v-else class="h-4 w-4" aria-hidden="true" />
          <span>{{ isSubmitting ? 'Mengirim kode...' : 'Kirim Kode Reset' }}</span>
        </button>

        <button
          type="button"
          class="flex w-full items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          @click="switchMode('login')"
        >
          <ArrowLeft class="h-4 w-4" aria-hidden="true" />
          <span>Kembali ke Login</span>
        </button>
      </form>

      <!-- MODE 3: RESET PASSWORD (MASUKKAN KODE & PASSWORD BARU) -->
      <form v-else class="space-y-4" @submit.prevent="handleResetPassword">
        <div>
          <label for="reset_email" class="mb-1.5 block text-sm font-medium">Email Petugas</label>
          <input
            id="reset_email"
            v-model="email"
            type="email"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-950"
          />
        </div>

        <div>
          <label for="reset_token" class="mb-1.5 block text-sm font-medium">Kode Verifikasi (6 digit)</label>
          <input
            id="reset_token"
            v-model="resetToken"
            type="text"
            inputmode="numeric"
            maxlength="6"
            placeholder="000000"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 font-mono text-sm tracking-widest outline-none focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-950"
          />
        </div>

        <div>
          <label for="new_password" class="mb-1.5 block text-sm font-medium">Password Baru</label>
          <PasswordInput
            id="new_password"
            v-model="newPassword"
            placeholder="Minimal 8 karakter"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-950"
          />
        </div>

        <div>
          <label for="new_password_confirm" class="mb-1.5 block text-sm font-medium">Konfirmasi Password Baru</label>
          <PasswordInput
            id="new_password_confirm"
            v-model="newPasswordConfirm"
            placeholder="Ulangi password baru"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#008037] focus:ring-2 focus:ring-[#008037]/20 dark:border-slate-700 dark:bg-slate-950"
          />
        </div>

        <button
          type="submit"
          :disabled="isSubmitting"
          class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#008037] px-4 py-2.5 text-sm font-medium text-white transition hover:bg-[#006B2E] disabled:opacity-60"
        >
          <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin" aria-hidden="true" />
          <span>{{ isSubmitting ? 'Menyimpan...' : 'Reset Password' }}</span>
        </button>

        <button
          type="button"
          class="flex w-full items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          @click="switchMode('login')"
        >
          <ArrowLeft class="h-4 w-4" aria-hidden="true" />
          <span>Kembali ke Login</span>
        </button>
      </form>
    </div>
  </main>
</template>
