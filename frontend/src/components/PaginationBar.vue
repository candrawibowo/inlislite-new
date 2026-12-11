<script setup lang="ts">
import { computed } from 'vue'
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'

const props = withDefaults(
  defineProps<{
    page: number
    perPage?: number
    total: number
    totalPages: number
  }>(),
  {
    perPage: 10,
  },
)

const emit = defineEmits<{
  (e: 'update:page', value: number): void
}>()

const startItem = computed(() => (props.total === 0 ? 0 : (props.page - 1) * props.perPage + 1))
const endItem = computed(() => Math.min(props.page * props.perPage, props.total))

const visiblePages = computed(() => {
  const total = Math.max(1, props.totalPages)
  const current = props.page
  const pages: number[] = []
  const start = Math.max(1, current - 2)
  const end = Math.min(total, current + 2)
  for (let i = start; i <= end; i++) {
    pages.push(i)
  }
  return pages
})
</script>

<template>
  <div
    v-if="total > 0"
    class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-xs text-slate-600 dark:border-slate-800 dark:text-slate-400"
  >
    <p class="tabular-nums">
      Menampilkan <span class="font-semibold text-slate-900 dark:text-slate-100">{{ startItem }}–{{ endItem }}</span>
      dari <span class="font-semibold text-slate-900 dark:text-slate-100">{{ total }}</span> data
    </p>

    <div class="flex items-center gap-1">
      <button
        type="button"
        :disabled="page <= 1"
        aria-label="Halaman sebelumnya"
        class="inline-flex h-8 items-center gap-1 rounded-lg border border-slate-200 px-2.5 font-medium hover:bg-slate-50 disabled:opacity-40 dark:border-slate-700 dark:hover:bg-slate-800"
        @click="emit('update:page', page - 1)"
      >
        <ChevronLeft class="h-3.5 w-3.5" />
        Sebelumnya
      </button>

      <button
        v-for="p in visiblePages"
        :key="p"
        type="button"
        class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border px-2 font-semibold tabular-nums transition-colors"
        :class="
          p === page
            ? 'border-[#2563EB] bg-[#2563EB] text-white'
            : 'border-slate-200 text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800'
        "
        @click="emit('update:page', p)"
      >
        {{ p }}
      </button>

      <button
        type="button"
        :disabled="page >= totalPages"
        aria-label="Halaman berikutnya"
        class="inline-flex h-8 items-center gap-1 rounded-lg border border-slate-200 px-2.5 font-medium hover:bg-slate-50 disabled:opacity-40 dark:border-slate-700 dark:hover:bg-slate-800"
        @click="emit('update:page', page + 1)"
      >
        Berikutnya
        <ChevronRight class="h-3.5 w-3.5" />
      </button>
    </div>
  </div>
</template>
