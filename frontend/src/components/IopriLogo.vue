<script setup lang="ts">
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
  <svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 64 64"
    fill="none"
    :class="['shrink-0 rounded-lg shadow-xs', sizeClasses[size]]"
    aria-hidden="true"
  >
    <rect width="64" height="64" rx="16" fill="#1D4ED8" />
    <rect x="2" y="2" width="60" height="60" rx="14" stroke="#60A5FA" stroke-opacity="0.3" stroke-width="2" />
    <!-- Stylized Oil Palm Frond rising from center spine -->
    <path d="M32 34V12" stroke="#34D399" stroke-width="3" stroke-linecap="round" />
    <path d="M32 16C26 16 21 19 18 24C23 23 28 21.5 32 18.5C36 21.5 41 23 46 24C43 19 38 16 32 16Z" fill="#34D399" />
    <path d="M32 22.5C24.5 22.5 18.5 26 15 31.5C21 30 27 28 32 25C37 28 43 30 49 31.5C45.5 26 39.5 22.5 32 22.5Z" fill="#10B981" />
    <path d="M32 10.5C30.2 13 29.8 15.2 32 17C34.2 15.2 33.8 13 32 10.5Z" fill="#6EE7B7" />
    <!-- Open Book -->
    <path
      d="M13 35.5C13 34.4 13.9 33.5 15 33.6C21.5 34.1 27.2 35.6 31.2 38.6V51.2C27.2 48.2 21.4 46.7 15 46.2C13.9 46.1 13 45.2 13 44.1V35.5Z"
      fill="#FFFFFF"
    />
    <path
      d="M51 35.5C51 34.4 50.1 33.5 49 33.6C42.5 34.1 36.8 35.6 32.8 38.6V51.2C36.8 48.2 42.6 46.7 49 46.2C50.1 46.1 51 45.2 51 44.1V35.5Z"
      fill="#DBEAFE"
    />
    <path d="M32 37.8V51.5" stroke="#1D4ED8" stroke-width="2" stroke-linecap="round" />
    <!-- Subtle page line accents -->
    <path d="M17.5 38.5C21.2 38.8 24.8 39.7 27.5 41.2" stroke="#93C5FD" stroke-width="1.6" stroke-linecap="round" />
    <path d="M17.5 42.5C21.2 42.8 24.8 43.7 27.5 45.2" stroke="#93C5FD" stroke-width="1.6" stroke-linecap="round" />
    <path d="M46.5 38.5C42.8 38.8 39.2 39.7 36.5 41.2" stroke="#60A5FA" stroke-width="1.6" stroke-linecap="round" />
    <path d="M46.5 42.5C42.8 42.8 39.2 43.7 36.5 45.2" stroke="#60A5FA" stroke-width="1.6" stroke-linecap="round" />
  </svg>
</template>
