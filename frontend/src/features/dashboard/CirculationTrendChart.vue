<script setup lang="ts">
import { computed } from 'vue'
import { Bar } from 'vue-chartjs'
import {
  Chart as ChartJS,
  CategoryScale,
  LinearScale,
  BarElement,
  Tooltip,
  type ChartOptions,
} from 'chart.js'

ChartJS.register(CategoryScale, LinearScale, BarElement, Tooltip)

const props = defineProps<{
  trend: Array<{
    date: string
    label: string
    loans: number
    returns: number
    guests: number
  }>
}>()

const totals = computed(() => ({
  guests: props.trend.reduce((sum, item) => sum + item.guests, 0),
  loans: props.trend.reduce((sum, item) => sum + item.loans, 0),
  returns: props.trend.reduce((sum, item) => sum + item.returns, 0),
}))

const chartData = computed(() => ({
  labels: props.trend.map((t) => t.label),
  datasets: [
    {
      label: 'Pengunjung',
      data: props.trend.map((t) => t.guests),
      backgroundColor: '#2563EB',
      hoverBackgroundColor: '#1D4ED8',
      borderRadius: { topLeft: 5, topRight: 5, bottomLeft: 0, bottomRight: 0 },
      borderSkipped: 'bottom' as const,
      barPercentage: 0.72,
      categoryPercentage: 0.62,
    },
    {
      label: 'Peminjaman',
      data: props.trend.map((t) => t.loans),
      backgroundColor: '#38BDF8',
      hoverBackgroundColor: '#0EA5E9',
      borderRadius: { topLeft: 5, topRight: 5, bottomLeft: 0, bottomRight: 0 },
      borderSkipped: 'bottom' as const,
      barPercentage: 0.72,
      categoryPercentage: 0.62,
    },
    {
      label: 'Pengembalian',
      data: props.trend.map((t) => t.returns),
      backgroundColor: '#CBD5E1',
      hoverBackgroundColor: '#94A3B8',
      borderRadius: { topLeft: 5, topRight: 5, bottomLeft: 0, bottomRight: 0 },
      borderSkipped: 'bottom' as const,
      barPercentage: 0.72,
      categoryPercentage: 0.62,
    },
  ],
}))

const chartOptions: ChartOptions<'bar'> = {
  responsive: true,
  maintainAspectRatio: false,
  interaction: { mode: 'index', intersect: false },
  plugins: {
    legend: { display: false },
    tooltip: {
      backgroundColor: '#0F172A',
      titleColor: '#F8FAFC',
      bodyColor: '#E2E8F0',
      borderColor: 'rgba(148, 163, 184, 0.2)',
      borderWidth: 1,
      cornerRadius: 8,
      padding: 10,
      boxPadding: 5,
      usePointStyle: true,
      titleFont: { size: 12, weight: 'bold' },
      bodyFont: { size: 12 },
    },
  },
  scales: {
    y: {
      beginAtZero: true,
      min: 0,
      border: { display: false },
      ticks: {
        stepSize: 1,
        precision: 0,
        padding: 8,
        color: '#94A3B8',
        font: { size: 11 },
      },
      grid: {
        color: 'rgba(148, 163, 184, 0.14)',
      },
    },
    x: {
      border: { display: false },
      ticks: {
        padding: 6,
        color: '#64748B',
        font: { size: 11 },
      },
      grid: { display: false },
    },
  },
}
</script>

<template>
  <div class="space-y-3">
    <!-- Custom HTML Legend with Inline Totals -->
    <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-[13px]">
      <div class="inline-flex items-center gap-2">
        <span class="h-2.5 w-2.5 rounded-full bg-[#2563EB]" aria-hidden="true" />
        <span class="text-slate-600 dark:text-slate-400">Pengunjung</span>
        <strong class="font-semibold tabular-nums text-slate-900 dark:text-slate-100">{{ totals.guests }}</strong>
      </div>
      <div class="inline-flex items-center gap-2">
        <span class="h-2.5 w-2.5 rounded-full bg-sky-400" aria-hidden="true" />
        <span class="text-slate-600 dark:text-slate-400">Peminjaman</span>
        <strong class="font-semibold tabular-nums text-slate-900 dark:text-slate-100">{{ totals.loans }}</strong>
      </div>
      <div class="inline-flex items-center gap-2">
        <span class="h-2.5 w-2.5 rounded-full bg-slate-300 dark:bg-slate-500" aria-hidden="true" />
        <span class="text-slate-600 dark:text-slate-400">Pengembalian</span>
        <strong class="font-semibold tabular-nums text-slate-900 dark:text-slate-100">{{ totals.returns }}</strong>
      </div>
    </div>

    <div class="h-52 w-full">
      <Bar :data="chartData" :options="chartOptions" />
    </div>
  </div>
</template>
