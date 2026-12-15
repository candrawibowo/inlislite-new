import { computed, ref, watch, type Ref } from 'vue'

export function useClientPagination<T>(items: Ref<T[]>, initialPerPage = 10) {
  const page = ref(1)
  const perPage = ref(initialPerPage)

  const total = computed(() => items.value.length)
  const totalPages = computed(() => Math.max(1, Math.ceil(total.value / perPage.value)))

  watch(totalPages, (tp) => {
    if (page.value > tp) {
      page.value = tp
    }
  })

  watch(perPage, () => {
    page.value = 1
  })

  const paginatedItems = computed(() => {
    const start = (page.value - 1) * perPage.value
    return items.value.slice(start, start + perPage.value)
  })

  return {
    page,
    perPage,
    total,
    totalPages,
    paginatedItems,
  }
}
