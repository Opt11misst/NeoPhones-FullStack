<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { useTheme } from '../useTheme.js'

const { isDark, toggle } = useTheme()

// на телефоні повзунок "вилазить" після натискання на іконку
const open = ref(false)
const root = ref(null)

function onDocClick(e) {
  if (open.value && root.value && !root.value.contains(e.target)) open.value = false
}

function onKey(e) {
  if (e.key === 'Escape') open.value = false
}

onMounted(() => {
  document.addEventListener('click', onDocClick)
  document.addEventListener('keydown', onKey)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', onDocClick)
  document.removeEventListener('keydown', onKey)
})
</script>

<template>
  <div ref="root" class="theme-toggle" :class="{ 'is-open': open }">
    <!-- іконка: видно лише на телефоні -->
    <button
      class="theme-toggle__icon"
      type="button"
      aria-label="Тема оформлення"
      aria-controls="theme-pop"
      :aria-expanded="open"
      @click="open = !open"
    >
      <svg class="theme-ico theme-ico--sun" viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="12" cy="12" r="4.2" fill="currentColor" />
        <g stroke="currentColor" stroke-width="2" stroke-linecap="round">
          <path d="M12 2.5v2.4M12 19.1v2.4M2.5 12h2.4M19.1 12h2.4M5.3 5.3l1.7 1.7M17 17l1.7 1.7M18.7 5.3L17 7M7 17l-1.7 1.7" />
        </g>
      </svg>
      <svg class="theme-ico theme-ico--moon" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M20.6 14.2A8.6 8.6 0 1 1 9.8 3.4a7 7 0 0 0 10.8 10.8z" fill="currentColor" />
      </svg>
    </button>

    <div id="theme-pop" class="theme-toggle__pop">
      <span class="theme-toggle__label">Темна тема</span>
      <button
        class="theme-switch"
        type="button"
        role="switch"
        aria-label="Темна тема"
        :aria-checked="isDark"
        @click="toggle"
      >
        <span class="theme-switch__knob">
          <svg class="theme-ico theme-ico--sun" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="12" r="4.2" fill="currentColor" />
            <g stroke="currentColor" stroke-width="2" stroke-linecap="round">
              <path d="M12 2.5v2.4M12 19.1v2.4M2.5 12h2.4M19.1 12h2.4M5.3 5.3l1.7 1.7M17 17l1.7 1.7M18.7 5.3L17 7M7 17l-1.7 1.7" />
            </g>
          </svg>
          <svg class="theme-ico theme-ico--moon" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M20.6 14.2A8.6 8.6 0 1 1 9.8 3.4a7 7 0 0 0 10.8 10.8z" fill="currentColor" />
          </svg>
        </span>
      </button>
    </div>
  </div>
</template>
