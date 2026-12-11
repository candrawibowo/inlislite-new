import { ref } from 'vue'

export type ToastVariant = 'success' | 'warning' | 'error' | 'info'

export interface ToastItem {
  id: number
  variant: ToastVariant
  title: string
  message?: string
}

const toasts = ref<ToastItem[]>([])
let nextId = 1

function push(variant: ToastVariant, title: string, message?: string, durationMs = 4500): number {
  const id = nextId++
  toasts.value.push({ id, variant, title, message })
  if (durationMs > 0) {
    window.setTimeout(() => remove(id), durationMs)
  }
  return id
}

function remove(id: number): void {
  toasts.value = toasts.value.filter((item) => item.id !== id)
}

export function useToast() {
  return {
    toasts,
    remove,
    success: (title: string, message?: string, durationMs = 4500) => push('success', title, message, durationMs),
    warning: (title: string, message?: string, durationMs = 5000) => push('warning', title, message, durationMs),
    error: (title: string, message?: string, durationMs = 5500) => push('error', title, message, durationMs),
    info: (title: string, message?: string, durationMs = 4500) => push('info', title, message, durationMs),
  }
}
