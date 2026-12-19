<script setup lang="ts">
import { Moon, Sun } from 'lucide-vue-next'
import { useTheme } from '@/composables/useTheme'

const { isDark, toggleDarkMode } = useTheme()
</script>

<template>
  <button
    type="button"
    :aria-label="isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
    :title="isDark ? 'Mode Terang' : 'Mode Gelap'"
    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
    @click="toggleDarkMode"
  >
    <Sun v-if="isDark" class="h-3.5 w-3.5 text-amber-400" aria-hidden="true" />
    <Moon v-else class="h-3.5 w-3.5 text-slate-500" aria-hidden="true" />
    <span class="hidden sm:inline">{{ isDark ? 'Terang' : 'Gelap' }}</span>
  </button>
</template>
