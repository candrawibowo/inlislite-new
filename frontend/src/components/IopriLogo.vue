<script setup lang="ts">
import ppksLogo from '@/assets/ppks-logo.png'

withDefaults(
  defineProps<{
    size?: 'sm' | 'md' | 'lg'
  }>(),
  { size: 'md' },
)

const sizeClasses: Record<'sm' | 'md' | 'lg', string> = {
  sm: 'h-8 w-8',
  md: 'h-9 w-9',
  lg: 'h-10 w-10',
}
</script>

<template>
  <img
    :src="ppksLogo"
    alt="Logo PPKS"
    :class="[
      'shrink-0 rounded-full bg-white object-contain shadow-xs ring-1 ring-[#B3DFC5]/70',
      sizeClasses[size],
    ]"
  />
</template>
