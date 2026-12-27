<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
  subjects: Array<{ subject: string; total: number }>
}>()

const maxCount = computed(() => Math.max(1, ...props.subjects.map((s) => s.total)))
const totalAll = computed(() => props.subjects.reduce((sum, s) => sum + s.total, 0))
</script>

<template>
  <div v-if="subjects.length === 0" class="py-6 text-center text-[13px] text-slate-500">
    Belum ada data subjek katalog.
  </div>

  <ul v-else class="space-y-3">
    <li v-for="(item, idx) in subjects" :key="item.subject" class="space-y-1.5">
      <div class="flex items-baseline justify-between gap-3 text-[13px]">
        <span class="truncate font-medium text-slate-700 dark:text-slate-200">
          <span class="mr-1.5 tabular-nums text-slate-400">{{ idx + 1 }}.</span>
          {{ item.subject }}
        </span>
        <span class="shrink-0 tabular-nums text-slate-500 dark:text-slate-400">
          <strong class="font-semibold text-slate-900 dark:text-slate-100">{{ item.total }}</strong>
          <span class="ml-1 text-xs">({{ totalAll > 0 ? Math.round((item.total / totalAll) * 100) : 0 }}%)</span>
        </span>
      </div>
      <progress
        class="bar-track block h-1.5 w-full text-[#008037] dark:text-emerald-400"
        :value="item.total"
        :max="maxCount"
        :aria-label="`${item.subject}: ${item.total} judul`"
      />
    </li>
  </ul>
</template>
