import { computed, ref, watch, type Ref } from 'vue'

export function useClientPagination<T>(items: Ref<T[]>, perPage = 10) {
  const page = ref(1)

  const total = computed(() => items.value.length)
  const totalPages = computed(() => Math.max(1, Math.ceil(total.value / perPage)))

  watch(totalPages, (tp) => {
    if (page.value > tp) {
      page.value = tp
    }
  })

  const paginatedItems = computed(() => {
    const start = (page.value - 1) * perPage
    return items.value.slice(start, start + perPage)
  })

  return {
    page,
    perPage,
    total,
    totalPages,
    paginatedItems,
  }
}
