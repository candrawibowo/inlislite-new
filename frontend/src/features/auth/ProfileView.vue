<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useMutation, useQuery } from '@tanstack/vue-query'
import { Activity, KeyRound, LogOut, ShieldCheck, UserCircle2 } from 'lucide-vue-next'
import { useAuthStore } from './authStore'
import { authService } from '@/services/authService'
import PaginationBar from '@/components/PaginationBar.vue'
import PasswordInput from '@/components/PasswordInput.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const activeTab = computed<'password' | 'logs'>(() =>
  route.query.tab === 'logs' ? 'logs' : 'password',
)

const passwordForm = reactive({
  current_password: '',
  new_password: '',
  new_password_confirmation: '',
})
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

const logSearch = ref('')
const logPage = ref(1)

const logsQuery = useQuery({
  queryKey: computed(() => ['my-audit-logs', logPage.value, logSearch.value]),
  queryFn: () => authService.myLogs({ page: logPage.value, search: logSearch.value || undefined }),
  enabled: computed(() => activeTab.value === 'logs'),
})

const changePasswordMutation = useMutation({
  mutationFn: () =>
    authService.changePassword({
      current_password: passwordForm.current_password,
      new_password: passwordForm.new_password,
      new_password_confirmation: passwordForm.new_password_confirmation,
    }),
  onSuccess: () => {
    feedback.value = { type: 'success', message: 'Password berhasil diperbarui.' }
    passwordForm.current_password = ''
    passwordForm.new_password = ''
    passwordForm.new_password_confirmation = ''
  },
  onError: (err: Error) => {
    feedback.value = { type: 'error', message: err.message }
  },
})

function switchTab(tab: 'password' | 'logs') {
  router.replace({ name: 'profile', query: { tab } })
}

async function handleLogout() {
  await auth.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <div class="mx-auto max-w-4xl space-y-5">
    <!-- Header Profil Petugas -->
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
      <div class="flex items-center gap-4">
        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-[#008037] text-base font-bold text-white">
          {{ (auth.user?.name ?? 'P').slice(0, 2).toUpperCase() }}
        </div>
        <div>
          <h1 class="text-lg font-bold text-slate-900 dark:text-white">{{ auth.user?.name ?? 'Petugas' }}</h1>
          <p class="text-xs text-slate-500">
            {{ auth.user?.email ?? '-' }} •
            <span class="font-semibold text-[#008037] dark:text-emerald-400">{{ auth.user?.role ?? 'Admin' }}</span>
          </p>
        </div>
      </div>

      <button
        type="button"
        class="inline-flex items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-300"
        @click="handleLogout"
      >
        <LogOut class="h-4 w-4" />
        Keluar dari Sesi
      </button>
    </div>

    <!-- Tab Navigation -->
    <div class="flex gap-2 border-b border-slate-200 dark:border-slate-800">
      <button
        type="button"
        class="inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-xs font-semibold transition-colors"
        :class="
          activeTab === 'password'
            ? 'border-[#008037] text-[#008037]'
            : 'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'
        "
        @click="switchTab('password')"
      >
        <KeyRound class="h-4 w-4" />
        Profil &amp; Ganti Password
      </button>
      <button
        type="button"
        class="inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-xs font-semibold transition-colors"
        :class="
          activeTab === 'logs'
            ? 'border-[#008037] text-[#008037]'
            : 'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'
        "
        @click="switchTab('logs')"
      >
        <Activity class="h-4 w-4" />
        Log Aktivitas Saya
      </button>
    </div>

    <!-- TAB 1: PROFIL & GANTI PASSWORD -->
    <div v-if="activeTab === 'password'" class="grid grid-cols-1 gap-5 md:grid-cols-12">
      <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 md:col-span-5">
        <div class="mb-3 flex items-center gap-2">
          <UserCircle2 class="h-4 w-4 text-[#008037]" />
          <h2 class="text-sm font-bold text-slate-900 dark:text-white">Informasi Akun</h2>
        </div>
        <dl class="space-y-3 text-xs">
          <div>
            <dt class="text-slate-400">Nama Lengkap</dt>
            <dd class="font-semibold text-slate-800 dark:text-slate-100">{{ auth.user?.name ?? '-' }}</dd>
          </div>
          <div>
            <dt class="text-slate-400">Email Login</dt>
            <dd class="font-mono text-slate-800 dark:text-slate-100">{{ auth.user?.email ?? '-' }}</dd>
          </div>
          <div>
            <dt class="text-slate-400">Peran / Hak Akses</dt>
            <dd class="inline-flex items-center gap-1 rounded bg-[#E6F4EC] px-2 py-0.5 font-semibold text-[#008037] dark:bg-blue-950/40 dark:text-emerald-300">
              <ShieldCheck class="h-3.5 w-3.5" />
              {{ auth.user?.role ?? 'Petugas' }}
            </dd>
          </div>
        </dl>
      </section>

      <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 md:col-span-7">
        <h2 class="mb-1 text-sm font-bold text-slate-900 dark:text-white">Ganti Password</h2>
        <p class="mb-4 text-xs text-slate-500">Gunakan minimal 8 karakter untuk keamanan akun petugas.</p>

        <div
          v-if="feedback"
          class="mb-4 rounded-lg border px-3 py-2 text-xs font-medium"
          :class="
            feedback.type === 'success'
              ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-200'
              : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-200'
          "
        >
          {{ feedback.message }}
        </div>

        <form class="space-y-3.5" @submit.prevent="changePasswordMutation.mutate()">
          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Password Saat Ini *</label>
            <PasswordInput
              v-model="passwordForm.current_password"
              required
              placeholder="Masukkan password saat ini..."
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Password Baru *</label>
            <PasswordInput
              v-model="passwordForm.new_password"
              required
              minlength="8"
              placeholder="Minimal 8 karakter..."
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Konfirmasi Password Baru *</label>
            <PasswordInput
              v-model="passwordForm.new_password_confirmation"
              required
              minlength="8"
              placeholder="Ulangi password baru..."
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            />
          </div>
          <div class="pt-1">
            <button
              type="submit"
              :disabled="changePasswordMutation.isPending.value"
              class="rounded-lg bg-[#008037] px-4 py-2 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
            >
              {{ changePasswordMutation.isPending.value ? 'Menyimpan...' : 'Simpan Password Baru' }}
            </button>
          </div>
        </form>
      </section>
    </div>

    <!-- TAB 2: LOG AKTIVITAS SAYA -->
    <section
      v-else
      class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
    >
      <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-sm font-bold text-slate-900 dark:text-white">Riwayat Aktivitas Petugas</h2>
          <p class="text-xs text-slate-500">Jejak login, perubahan data, dan transaksi yang Anda lakukan.</p>
        </div>
        <input
          v-model="logSearch"
          type="search"
          placeholder="Cari aksi atau modul..."
          class="w-60 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
        />
      </div>

      <div v-if="logsQuery.isLoading.value" class="p-8 text-center text-xs text-slate-500">
        Memuat log aktivitas...
      </div>

      <div v-else-if="(logsQuery.data.value?.data.length ?? 0) === 0" class="p-8 text-center text-xs text-slate-500">
        Belum ada catatan aktivitas.
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="border-b border-slate-200 text-[11px] uppercase text-slate-500 dark:border-slate-800">
            <tr>
              <th class="px-3 py-2.5">Waktu</th>
              <th class="px-3 py-2.5">Aksi</th>
              <th class="px-3 py-2.5">Modul / Resource</th>
              <th class="px-3 py-2.5">IP Address</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            <tr v-for="log in logsQuery.data.value?.data ?? []" :key="log.id">
              <td class="whitespace-nowrap px-3 py-2.5 tabular-nums text-slate-500">
                {{ log.created_at ? new Date(log.created_at).toLocaleString('id-ID') : '-' }}
              </td>
              <td class="whitespace-nowrap px-3 py-2.5 font-mono font-semibold text-[#008037] dark:text-emerald-400">
                {{ log.action }}
              </td>
              <td class="px-3 py-2.5 text-slate-700 dark:text-slate-200">
                {{ log.resource ?? '-' }}
                <span v-if="log.resource_id" class="font-mono text-slate-400">#{{ log.resource_id }}</span>
              </td>
              <td class="whitespace-nowrap px-3 py-2.5 font-mono text-slate-500">
                {{ log.ip_address ?? '-' }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        v-if="logsQuery.data.value"
        :page="logPage"
        :per-page="logsQuery.data.value.meta.per_page"
        :total="logsQuery.data.value.meta.total"
        :total-pages="logsQuery.data.value.meta.total_pages"
        @update:page="logPage = $event"
      />
    </section>
  </div>
</template>
