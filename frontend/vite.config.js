import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

// base: './' - щоб збірка працювала на GitHub Pages у будь-якій підпапці
export default defineConfig({
  base: './',
  plugins: [vue()],
})
