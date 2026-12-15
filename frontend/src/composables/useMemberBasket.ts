import { ref } from 'vue'

export interface MemberBasketItem {
  id: number
  member_no: string
  fullname: string
  identity_no: string | null
  status_label: string
  end_date: string | null
}

const STORAGE_KEY = 'inislite_member_basket_v1'

function loadInitial(): MemberBasketItem[] {
  try {
    const raw = localStorage.getItem(STORAGE_KEY)
    const parsed = raw ? JSON.parse(raw) : []
    return Array.isArray(parsed) ? parsed : []
  } catch {
    return []
  }
}

const basketList = ref<MemberBasketItem[]>(loadInitial())

function persist(): void {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(basketList.value))
  } catch {
    // Ignore storage quota errors
  }
}

export function useMemberBasket() {
  function isInBasket(id: number): boolean {
    return basketList.value.some((m) => m.id === id)
  }

  function addToBasket(item: MemberBasketItem): void {
    if (!isInBasket(item.id)) {
      basketList.value.push(item)
      persist()
    }
  }

  function removeFromBasket(id: number): void {
    basketList.value = basketList.value.filter((m) => m.id !== id)
    persist()
  }

  function toggleBasket(item: MemberBasketItem): void {
    if (isInBasket(item.id)) {
      removeFromBasket(item.id)
    } else {
      addToBasket(item)
    }
  }

  function clearBasket(): void {
    basketList.value = []
    persist()
  }

  return {
    basketList,
    isInBasket,
    addToBasket,
    removeFromBasket,
    toggleBasket,
    clearBasket,
  }
}
