<script setup lang="ts">
import { AlertTriangle, CheckCircle2, Info, X, XCircle } from 'lucide-vue-next'
import { useToast, type ToastVariant } from '@/composables/useToast'

const { toasts, remove } = useToast()

const variantStyles: Record<ToastVariant, string> = {
  success:
    'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-800/70 dark:bg-emerald-950/90 dark:text-emerald-100',
  warning:
    'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-800/70 dark:bg-amber-950/90 dark:text-amber-100',
  error:
    'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-800/70 dark:bg-rose-950/90 dark:text-rose-100',
  info:
    'border-blue-200 bg-blue-50 text-blue-900 dark:border-blue-800/70 dark:bg-blue-950/90 dark:text-blue-100',
}

const iconStyles: Record<ToastVariant, string> = {
  success: 'text-emerald-600 dark:text-emerald-400',
  warning: 'text-amber-600 dark:text-amber-400',
  error: 'text-rose-600 dark:text-rose-400',
  info: 'text-blue-600 dark:text-blue-400',
}
</script>

<template>
  <Teleport to="body">
    <div
      aria-live="polite"
      class="pointer-events-none fixed bottom-4 right-4 z-[100] flex w-full max-w-sm flex-col gap-2.5"
    >
      <TransitionGroup
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="translate-y-2 opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="translate-y-2 opacity-0"
      >
        <div
          v-for="item in toasts"
          :key="item.id"
          role="status"
          class="pointer-events-auto flex items-start gap-3 rounded-xl border px-4 py-3 shadow-lg backdrop-blur-xs"
          :class="variantStyles[item.variant]"
        >
          <CheckCircle2 v-if="item.variant === 'success'" class="mt-0.5 h-5 w-5 shrink-0" :class="iconStyles.success" />
          <AlertTriangle v-else-if="item.variant === 'warning'" class="mt-0.5 h-5 w-5 shrink-0" :class="iconStyles.warning" />
          <XCircle v-else-if="item.variant === 'error'" class="mt-0.5 h-5 w-5 shrink-0" :class="iconStyles.error" />
          <Info v-else class="mt-0.5 h-5 w-5 shrink-0" :class="iconStyles.info" />

          <div class="min-w-0 flex-1">
            <p class="text-xs font-bold leading-5">{{ item.title }}</p>
            <p v-if="item.message" class="mt-0.5 text-xs leading-4 opacity-90">{{ item.message }}</p>
          </div>

          <button
            type="button"
            aria-label="Tutup notifikasi"
            class="rounded-md p-1 opacity-60 transition hover:bg-black/5 hover:opacity-100 dark:hover:bg-white/10"
            @click="remove(item.id)"
          >
            <X class="h-3.5 w-3.5" />
          </button>
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>
