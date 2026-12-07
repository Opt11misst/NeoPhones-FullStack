<script setup>
import { ref } from 'vue'
import { formatPrice } from '../format.js'

defineProps({
  // item = товар + qty: { id, name, price, image, qty, ... }
  item: { type: Object, required: true },
})

const emit = defineEmits(['increase', 'decrease', 'remove'])

const failed = ref(false)
</script>

<template>
  <li class="item">
    <img
      class="item__img"
      :src="failed ? 'img/placeholder.svg' : item.image"
      :alt="item.name"
      @error="failed = true"
    />

    <div class="item__info">
      <p class="item__name">{{ item.name }}</p>
      <p class="item__variant">{{ item.label }}</p>
      <p class="item__price">{{ formatPrice(item.price) }}</p>

      <div class="item__qty" role="group" :aria-label="`Кількість: ${item.name}`">
        <button type="button" aria-label="Зменшити кількість" @click="emit('decrease', item.id)">−</button>
        <span aria-live="polite">{{ item.qty }}</span>
        <button type="button" aria-label="Збільшити кількість" @click="emit('increase', item.id)">+</button>
      </div>
    </div>

    <div class="item__side">
      <strong>{{ formatPrice(item.price * item.qty) }}</strong>
      <button class="item__remove" type="button" :aria-label="`Видалити ${item.name}`" @click="emit('remove', item.id)">
        Видалити
      </button>
    </div>
  </li>
</template>

<style scoped>
.item {
    display: grid;
    grid-template-columns: 4rem minmax(0, 1fr) auto;
    gap: 0.75rem;
    align-items: center;
    padding: 0.85rem 0;
    border-bottom: 1px solid rgba(27, 34, 48, 0.08);
}

.item:last-child {
    border-bottom: none;
}

.item__img {
    width: 4rem;
    height: 4rem;
    object-fit: contain;
    background: #F1F4F7;
    border-radius: 0.8rem;
    mix-blend-mode: multiply;
}

.item__name {
    margin: 0;
    font-size: 1rem;
    font-weight: 700;
    line-height: 1.25;
    overflow-wrap: anywhere;
}

.item__variant {
    margin: 0.1rem 0 0;
    font-size: 0.85rem;
    font-weight: 700;
    color: #0f7a71;
}

.item__price {
    margin: 0.1rem 0 0.4rem;
    font-size: 0.85rem;
    color: rgba(27, 34, 48, 0.62);
}

.item__qty {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.2rem;
    background: rgba(27, 34, 48, 0.07);
    border-radius: 999px;
}

.item__qty button {
    width: 2rem;
    height: 2rem;
    font-size: 1.1rem;
    font-weight: 700;
    line-height: 1;
    background: #fff;
    border: none;
    border-radius: 50%;
    cursor: pointer;
    transition: background 0.2s, color 0.2s;
}

.item__qty button:hover,
.item__qty button:focus-visible {
    color: #fff;
    background: #17A398;
    outline: none;
}

.item__qty span {
    min-width: 1.8rem;
    font-weight: 700;
    text-align: center;
}

.item__side {
    display: grid;
    justify-items: end;
    gap: 0.4rem;
    font-size: 0.95rem;
    white-space: nowrap;
}

.item__remove {
    padding: 0;
    font-size: 0.85rem;
    color: #8E1B1B;
    background: none;
    border: none;
    text-decoration: underline;
    text-underline-offset: 0.15em;
    cursor: pointer;
}

.item__remove:hover,
.item__remove:focus-visible {
    outline: none;
    opacity: 0.75;
}
</style>
