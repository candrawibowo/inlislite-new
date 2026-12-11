<script setup lang="ts">
import { computed } from 'vue'
import { Doughnut } from 'vue-chartjs'
import { Chart as ChartJS, ArcElement, Tooltip, Legend, type ChartOptions } from 'chart.js'

ChartJS.register(ArcElement, Tooltip, Legend)

const props = defineProps<{
  pipeline: {
    siap_layan: number
    katalogisasi: number
    akuisisi_draft: number
    karantina: number
  }
}>()

const chartData = computed(() => ({
  labels: ['Siap Layan (OPAC)', 'Katalogisasi', 'Draft Akuisisi', 'Karantina'],
  datasets: [
    {
      data: [
        props.pipeline.siap_layan,
        props.pipeline.katalogisasi,
        props.pipeline.akuisisi_draft,
        props.pipeline.karantina,
      ],
      backgroundColor: ['#0f5132', '#14b8a6', '#d97706', '#e11d48'],
      borderWidth: 0,
      hoverOffset: 6,
    },
  ],
}))

const chartOptions: ChartOptions<'doughnut'> = {
  responsive: true,
  maintainAspectRatio: false,
  cutout: '68%',
  plugins: {
    legend: {
      position: 'bottom',
      labels: { usePointStyle: true, boxWidth: 8, padding: 14, font: { size: 11 } },
    },
  },
}
</script>

<template>
  <div class="h-60 w-full">
    <Doughnut :data="chartData" :options="chartOptions" />
  </div>
</template>
