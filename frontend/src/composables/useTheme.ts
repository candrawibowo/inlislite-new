import { onMounted, ref } from 'vue'

const THEME_STORAGE_KEY = 'inislite_theme'
const isDark = ref(false)
let initialized = false

function applyTheme(dark: boolean) {
  isDark.value = dark
  document.documentElement.classList.toggle('dark', dark)
}

export function useTheme() {
  onMounted(() => {
    if (!initialized) {
      initialized = true
      const saved = localStorage.getItem(THEME_STORAGE_KEY)
      applyTheme(saved === 'dark')
    }
  })

  function toggleDarkMode() {
    const next = !isDark.value
    applyTheme(next)
    localStorage.setItem(THEME_STORAGE_KEY, next ? 'dark' : 'light')
  }

  return {
    isDark,
    toggleDarkMode,
  }
}
