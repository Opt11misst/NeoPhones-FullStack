import { ref, computed } from 'vue'

// Ключ спільний зі сторінками ЛР №1 (theme.js): вибір теми діє на весь сайт
const KEY = 'neophones-theme'

function read() {
  try {
    return localStorage.getItem(KEY) === 'dark' ? 'dark' : 'light'
  } catch {
    return 'light'
  }
}

// стан один на весь застосунок
const theme = ref(read())

function apply(value, animate) {
  const root = document.documentElement
  if (animate) {
    root.classList.add('theme-anim')
    setTimeout(() => root.classList.remove('theme-anim'), 500)
  }
  root.setAttribute('data-theme', value)
}

apply(theme.value, false)

// вибір змінили в іншій вкладці чи на іншій сторінці сайту
window.addEventListener('storage', (e) => {
  if (e.key === KEY) {
    theme.value = e.newValue === 'dark' ? 'dark' : 'light'
    apply(theme.value, true)
  }
})

export function useTheme() {
  const isDark = computed(() => theme.value === 'dark')

  function toggle() {
    theme.value = isDark.value ? 'light' : 'dark'
    apply(theme.value, true)
    try {
      localStorage.setItem(KEY, theme.value)
    } catch {
      /* без збереження теж працює */
    }
  }

  return { isDark, toggle }
}
