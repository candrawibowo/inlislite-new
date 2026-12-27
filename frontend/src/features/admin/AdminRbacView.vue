<script setup lang="ts">
import { ref, computed } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { UserPlus, Shield, ScrollText, Loader2 } from 'lucide-vue-next'
import { adminMediaService } from '@/services/adminMediaService'
import { ApiClientError } from '@/services/apiClient'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import PasswordInput from '@/components/PasswordInput.vue'

const queryClient = useQueryClient()
const activeTab = ref<'users' | 'roles' | 'audit'>('users')
const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)

const allPermissions = [
  'dashboard.view',
  'circulation.*',
  'members.*',
  'acquisitions.*',
  'catalogs.*',
  'services.*',
  'reports.*',
  'settings.*',
  'admin.*',
]

// --- USERS ---
const usersQuery = useQuery({ queryKey: ['admin-users'], queryFn: () => adminMediaService.listUsers() })
const rolesQuery = useQuery({ queryKey: ['admin-roles'], queryFn: () => adminMediaService.listRoles() })

const newUser = ref({ name: '', email: '', password: '', role_id: 1 })
const createUserMutation = useMutation({
  mutationFn: () => adminMediaService.createUser(newUser.value),
  onSuccess: () => {
    newUser.value = { name: '', email: '', password: '', role_id: rolesQuery.data.value?.data[0]?.id ?? 1 }
    feedback.value = { type: 'success', message: 'Petugas baru berhasil ditambahkan.' }
    queryClient.invalidateQueries({ queryKey: ['admin-users'] })
    queryClient.invalidateQueries({ queryKey: ['admin-audit-logs'] })
  },
  onError: (err) => {
    feedback.value = { type: 'error', message: err instanceof ApiClientError ? err.message : 'Gagal menambah petugas.' }
  },
})

const toggleUserMutation = useMutation({
  mutationFn: (payload: { id: number; is_active: boolean }) =>
    adminMediaService.updateUser(payload.id, { is_active: payload.is_active }),
  onSuccess: () => {
    queryClient.invalidateQueries({ queryKey: ['admin-users'] })
    queryClient.invalidateQueries({ queryKey: ['admin-audit-logs'] })
  },
})

// --- ROLES ---
const newRole = ref({ name: '', permissions: ['dashboard.view'] as string[] })
function toggleRolePerm(perm: string) {
  if (newRole.value.permissions.includes(perm)) {
    newRole.value.permissions = newRole.value.permissions.filter((p) => p !== perm)
  } else {
    newRole.value.permissions.push(perm)
  }
}

const createRoleMutation = useMutation({
  mutationFn: () => adminMediaService.createRole(newRole.value),
  onSuccess: () => {
    newRole.value = { name: '', permissions: ['dashboard.view'] }
    feedback.value = { type: 'success', message: 'Peran RBAC baru berhasil dibuat.' }
    queryClient.invalidateQueries({ queryKey: ['admin-roles'] })
    queryClient.invalidateQueries({ queryKey: ['admin-audit-logs'] })
  },
  onError: (err) => {
    feedback.value = { type: 'error', message: err instanceof ApiClientError ? err.message : 'Gagal membuat peran.' }
  },
})

// --- AUDIT LOGS ---
const auditPage = ref(1)
const auditSearch = ref('')
const auditQuery = useQuery({
  queryKey: computed(() => ['admin-audit-logs', { page: auditPage.value, search: auditSearch.value }]),
  queryFn: () => adminMediaService.listAuditLogs({ page: auditPage.value, search: auditSearch.value.trim() || undefined }),
})
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-semibold tracking-tight">Keamanan, RBAC &amp; Audit Log</h1>
      <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
        Kelola akun petugas, matriks izin peran (RBAC), dan pantau riwayat aktivitas sistem.
      </p>
    </div>

    <div role="tablist" class="inline-flex rounded-xl bg-slate-200/70 p-1 dark:bg-slate-800">
      <button
        type="button"
        role="tab"
        :aria-selected="activeTab === 'users'"
        class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-medium"
        :class="activeTab === 'users' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
        @click="activeTab = 'users'"
      >
        <UserPlus class="h-4 w-4" />
        Petugas
      </button>
      <button
        type="button"
        role="tab"
        :aria-selected="activeTab === 'roles'"
        class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-medium"
        :class="activeTab === 'roles' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
        @click="activeTab = 'roles'"
      >
        <Shield class="h-4 w-4" />
        Peran &amp; Izin
      </button>
      <button
        type="button"
        role="tab"
        :aria-selected="activeTab === 'audit'"
        class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-medium"
        :class="activeTab === 'audit' ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
        @click="activeTab = 'audit'"
      >
        <ScrollText class="h-4 w-4" />
        Audit Log
      </button>
    </div>

    <div
      v-if="feedback"
      role="status"
      class="rounded-xl border px-4 py-3 text-sm"
      :class="
        feedback.type === 'success'
          ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
          : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300'
      "
    >
      {{ feedback.message }}
    </div>

    <!-- TAB 1: USERS -->
    <div v-if="activeTab === 'users'" class="grid gap-6 lg:grid-cols-12">
      <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-4">
        <h2 class="mb-3 text-base font-semibold">Tambah Petugas Baru</h2>
        <form class="space-y-3" @submit.prevent="createUserMutation.mutate()">
          <input v-model="newUser.name" required placeholder="Nama Lengkap" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          <input v-model="newUser.email" type="email" required placeholder="Email Petugas" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          <PasswordInput v-model="newUser.password" required minlength="6" placeholder="Password (min. 6 karakter)" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          <select v-model.number="newUser.role_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
            <option v-for="r in rolesQuery.data.value?.data ?? []" :key="r.id" :value="r.id">{{ r.name }}</option>
          </select>
          <button type="submit" :disabled="createUserMutation.isPending.value" class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#008037] px-4 py-2 text-sm font-medium text-white hover:bg-[#006B2E]">
            <Loader2 v-if="createUserMutation.isPending.value" class="h-4 w-4 animate-spin" />
            Simpan Petugas
          </button>
        </form>
      </section>

      <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-8">
        <h2 class="mb-3 text-base font-semibold">Daftar Akun Petugas</h2>
        <div tabindex="0" role="region" aria-label="Daftar Petugas" class="table-region">
          <table class="text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800/80">
              <tr>
                <th scope="col" class="px-4 py-2.5">Nama &amp; Email</th>
                <th scope="col" class="px-4 py-2.5">Peran</th>
                <th scope="col" class="px-4 py-2.5">Status</th>
                <th scope="col" class="px-4 py-2.5 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-for="u in usersQuery.data.value?.data ?? []" :key="u.id">
                <td class="px-4 py-2.5">
                  <p class="font-medium">{{ u.name }}</p>
                  <p class="text-xs text-slate-500">{{ u.email }}</p>
                </td>
                <td class="px-4 py-2.5 text-xs">{{ u.role_name }}</td>
                <td class="px-4 py-2.5">
                  <StatusBadge :variant="u.is_active ? 'success' : 'danger'" :label="u.is_active ? 'Aktif' : 'Nonaktif'" />
                </td>
                <td class="px-4 py-2.5 text-right">
                  <button
                    type="button"
                    class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                    @click="toggleUserMutation.mutate({ id: u.id, is_active: !u.is_active })"
                  >
                    {{ u.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <!-- TAB 2: ROLES -->
    <div v-else-if="activeTab === 'roles'" class="grid gap-6 lg:grid-cols-12">
      <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 lg:col-span-5">
        <h2 class="mb-3 text-base font-semibold">Buat Peran RBAC Baru</h2>
        <form class="space-y-3" @submit.prevent="createRoleMutation.mutate()">
          <input v-model="newRole.name" required placeholder="Nama Peran (cth: Kepala Layanan)" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950" />
          <div class="grid grid-cols-2 gap-2">
            <label v-for="p in allPermissions" :key="p" class="flex items-center gap-2 text-xs">
              <input type="checkbox" :checked="newRole.permissions.includes(p)" class="h-4 w-4 rounded border-slate-300 text-[#008037]" @change="toggleRolePerm(p)" />
              <code>{{ p }}</code>
            </label>
          </div>
          <button type="submit" class="w-full rounded-lg bg-[#008037] px-4 py-2 text-sm font-medium text-white hover:bg-[#006B2E]">
            Buat Peran
          </button>
        </form>
      </section>

      <section class="space-y-3 lg:col-span-7">
        <div
          v-for="r in rolesQuery.data.value?.data ?? []"
          :key="r.id"
          class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900"
        >
          <div class="flex items-center justify-between">
            <h3 class="font-semibold">{{ r.name }}</h3>
            <span class="text-xs text-slate-500">{{ r.users_count }} petugas</span>
          </div>
          <div class="mt-2 flex flex-wrap gap-1.5">
            <span
              v-for="p in r.permissions"
              :key="p"
              class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] dark:bg-slate-800"
            >
              {{ p }}
            </span>
          </div>
        </div>
      </section>
    </div>

    <!-- TAB 3: AUDIT LOG -->
    <section v-else class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
      <input
        v-model="auditSearch"
        type="search"
        placeholder="Cari aksi atau nama petugas..."
        class="w-full max-w-md rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
        @input="auditPage = 1"
      />
      <div tabindex="0" role="region" aria-label="Audit Log" class="table-region">
        <table class="text-left text-xs">
          <thead class="bg-slate-50 uppercase text-slate-500 dark:bg-slate-800/80">
            <tr>
              <th scope="col" class="px-3 py-2.5">Waktu</th>
              <th scope="col" class="px-3 py-2.5">Petugas</th>
              <th scope="col" class="px-3 py-2.5">Aksi</th>
              <th scope="col" class="px-3 py-2.5">Resource</th>
              <th scope="col" class="px-3 py-2.5">IP</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
            <tr v-for="log in auditQuery.data.value?.data ?? []" :key="log.id">
              <td class="whitespace-nowrap px-3 py-2 font-mono">{{ log.created_at }}</td>
              <td class="px-3 py-2 font-medium">{{ log.user_name }}</td>
              <td class="px-3 py-2 font-mono text-[#008037] dark:text-emerald-400">{{ log.action }}</td>
              <td class="px-3 py-2">{{ log.resource }} #{{ log.resource_id ?? '-' }}</td>
              <td class="px-3 py-2 font-mono text-slate-500">{{ log.ip_address }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar
        v-if="auditQuery.data.value"
        :page="auditPage"
        :per-page="auditQuery.data.value.meta.per_page"
        :total="auditQuery.data.value.meta.total"
        :total-pages="auditQuery.data.value.meta.total_pages"
        @update:page="auditPage = $event"
      />
    </section>
  </div>
</template>
