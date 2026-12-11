<script setup lang="ts">
import { computed, ref } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { task2Service } from '@/services/task2Service'
import PaginationBar from '@/components/PaginationBar.vue'
import { useClientPagination } from '@/utils/paginate'

const queryClient = useQueryClient()
const articlesQuery = useQuery({ queryKey: ['catalog-articles'], queryFn: () => task2Service.listArticles() })
const articleItems = computed(() => articlesQuery.data.value?.data ?? [])
const articlePager = useClientPagination(articleItems, 10)

const form = ref({ title: '', author: '', subject: '', pages: '', publish_year: '2026', abstract: '' })
const feedback = ref('')

const createMutation = useMutation({
  mutationFn: () => task2Service.createArticle(form.value),
  onSuccess: (res) => {
    form.value = { title: '', author: '', subject: '', pages: '', publish_year: '2026', abstract: '' }
    feedback.value = res.message
    queryClient.invalidateQueries({ queryKey: ['catalog-articles'] })
  },
})
</script>

<template>
  <div class="space-y-4">
    <div v-if="feedback" role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
      {{ feedback }}
    </div>

    <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
      <h2 class="mb-3 text-base font-semibold">Tambah Artikel Katalog / Jurnal</h2>
      <form class="grid gap-2 sm:grid-cols-12" @submit.prevent="createMutation.mutate()">
        <input v-model="form.title" required placeholder="Judul Artikel *" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-4" />
        <input v-model="form.author" placeholder="Penulis" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-3" />
        <input v-model="form.subject" placeholder="Subjek" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-2" />
        <input v-model="form.pages" placeholder="Hal (cth: 10-22)" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950 sm:col-span-1" />
        <button type="submit" class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-blue-700 sm:col-span-2">Simpan</button>
      </form>
    </section>

    <section class="space-y-2">
      <div
        v-for="a in articlePager.paginatedItems.value"
        :key="a.id"
        class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900"
      >
        <p class="font-semibold">{{ a.title }}</p>
        <p class="text-xs text-slate-500">
          {{ a.author ?? '-' }} • {{ a.subject ?? '-' }} • Hal. {{ a.pages ?? '-' }} ({{ a.publish_year ?? '-' }})
        </p>
        <p v-if="a.abstract" class="mt-1.5 text-xs text-slate-600 dark:text-slate-300">{{ a.abstract }}</p>
      </div>
      <div class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <PaginationBar
          :page="articlePager.page.value"
          :per-page="articlePager.perPage"
          :total="articlePager.total.value"
          :total-pages="articlePager.totalPages.value"
          @update:page="articlePager.page.value = $event"
        />
      </div>
    </section>
  </div>
</template>
