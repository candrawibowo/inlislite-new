<script setup lang="ts">
import { ref, watch } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { Save, Loader2, Database, RefreshCw } from 'lucide-vue-next'
import { supportService, type SettingItem } from '@/services/supportService'
import StatusBadge from '@/components/StatusBadge.vue'

const queryClient = useQueryClient()
const settingsQuery = useQuery({
  queryKey: ['settings'],
  queryFn: () => supportService.listSettings(),
})
const legacyDbQuery = useQuery({
  queryKey: ['legacy-db-status'],
  queryFn: () => supportService.getLegacyDbStatus(),
})

const localGroups = ref<Record<string, SettingItem[]>>({})
const activeGroup = ref('umum')
const feedback = ref('')

watch(
  () => settingsQuery.data.value?.data,
  (val) => {
    if (val) {
      localGroups.value = JSON.parse(JSON.stringify(val))
      const firstGroup = Object.keys(val)[0]
      if (firstGroup && !val[activeGroup.value]) {
        activeGroup.value = firstGroup
      }
    }
  },
  { immediate: true },
)

const saveMutation = useMutation({
  mutationFn: () => {
    const items = localGroups.value[activeGroup.value] ?? []
    return supportService.updateSettings(
      activeGroup.value,
      items.map((i) => ({ key: i.key, value: i.value })),
    )
  },
  onSuccess: (res) => {
    feedback.value = res.message
    queryClient.invalidateQueries({ queryKey: ['settings'] })
  },
})
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-semibold tracking-tight">Pengaturan Sistem Terkonsolidasi</h1>
      <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
        Menggabungkan konfigurasi umum, sirkulasi, katalog MARC, dan OPAC dalam satu antarmuka terpusat.
      </p>
    </div>

    <div v-if="feedback" role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
      {{ feedback }}
    </div>

    <div class="flex flex-wrap gap-2">
      <button
        v-for="group in Object.keys(localGroups)"
        :key="group"
        type="button"
        class="rounded-lg px-4 py-2 text-xs font-medium uppercase tracking-wide"
        :class="activeGroup === group ? 'bg-[#008037] text-white' : 'border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900'"
        @click="activeGroup = group; feedback = ''"
      >
        {{ group }}
      </button>
    </div>

    <section class="max-w-2xl rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
      <form class="space-y-4" @submit.prevent="saveMutation.mutate()">
        <div v-for="item in localGroups[activeGroup] ?? []" :key="item.key">
          <label :for="`set-${item.key}`" class="mb-1 block text-xs font-medium">{{ item.label }}</label>
          <input
            :id="`set-${item.key}`"
            v-model="item.value"
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
          />
          <p class="mt-0.5 font-mono text-[11px] text-slate-400">key: {{ item.key }}</p>
        </div>

        <button
          type="submit"
          :disabled="saveMutation.isPending.value"
          class="inline-flex items-center gap-2 rounded-lg bg-[#008037] px-4 py-2 text-sm font-medium text-white hover:bg-[#006B2E]"
        >
          <Loader2 v-if="saveMutation.isPending.value" class="h-4 w-4 animate-spin" />
          <Save v-else class="h-4 w-4" />
          Simpan Pengaturan
        </button>
      </form>
    </section>

    <!-- Legacy MySQL Adapter Status -->
    <section class="max-w-2xl space-y-3 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
          <Database class="h-4 w-4 text-[#008037]" />
          <h2 class="text-sm font-semibold">Adapter Database MySQL Legacy (inlislite3)</h2>
        </div>
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-xs hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
          @click="legacyDbQuery.refetch()"
        >
          <RefreshCw class="h-3.5 w-3.5" />
          Cek Ulang
        </button>
      </div>
      <div v-if="legacyDbQuery.data.value" class="space-y-2 text-xs">
        <div class="flex items-center gap-2">
          <StatusBadge
            :variant="legacyDbQuery.data.value.data.connected ? 'success' : 'warning'"
            :label="legacyDbQuery.data.value.data.connected ? 'Terhubung MySQL Live' : 'Mode SQLite Lokal'"
          />
          <span class="font-mono text-slate-500">
            {{ legacyDbQuery.data.value.data.host }} / {{ legacyDbQuery.data.value.data.database }}
          </span>
        </div>
        <p class="text-slate-500">{{ legacyDbQuery.data.value.message }}</p>
      </div>
    </section>
  </div>
</template>
