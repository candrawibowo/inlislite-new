import { ref } from 'vue'
import { useToast } from '@/composables/useToast'

export interface OpacTampungItem {
  id: number
  bibid: string
  title: string
  author: string | null
  call_number: string | null
}

const STORAGE_KEY = 'inislite_opac_tampung'

function loadInitial(): OpacTampungItem[] {
  try {
    return JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '[]') as OpacTampungItem[]
  } catch {
    return []
  }
}

const tampungList = ref<OpacTampungItem[]>(loadInitial())

function persist(): void {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(tampungList.value))
}

export function useOpacTampung() {
  const toast = useToast()

  function isInTampung(id: number): boolean {
    return tampungList.value.some((item) => item.id === id)
  }

  function toggleTampung(item: OpacTampungItem): void {
    const idx = tampungList.value.findIndex((t) => t.id === item.id)
    if (idx >= 0) {
      tampungList.value.splice(idx, 1)
      toast.info('Dihapus dari Tampung', `"${item.title}" dikeluarkan dari daftar tampung.`)
    } else {
      tampungList.value.push(item)
      toast.success('Ditambahkan ke Tampung', `"${item.title}" disimpan ke daftar tampung.`)
    }
    persist()
  }

  function clearTampung(): void {
    tampungList.value = []
    persist()
  }

  return {
    tampungList,
    isInTampung,
    toggleTampung,
    clearTampung,
  }
}
