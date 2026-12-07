<script setup>
import { ref, computed } from 'vue'
import { formatPrice } from '../format.js'

// props: дані приходять ЗВЕРХУ (з App.vue)
const props = defineProps({
  product: { type: Object, required: true },
  cartQty: { type: Object, default: () => ({}) },   // { id варіанта: кількість у кошику }
})

// emit: дія іде ВГОРУ. Передаємо id саме обраного варіанта (пам'ять + версія)
const emit = defineEmits(['add'])

// списки доступних варіантів вибору
const memories = computed(() => [...new Set(props.product.variants.map((v) => v.memory))])
const versions = computed(() => [...new Set(props.product.variants.map((v) => v.version).filter(Boolean))])

// початково обираємо перший варіант, який є в наявності
const first = props.product.variants.find((v) => v.inStock) || props.product.variants[0]
const memory = ref(first.memory)
const version = ref(first.version)

// обраний варіант і його ціна
const variant = computed(
  () =>
    props.product.variants.find((v) => v.memory === memory.value && v.version === version.value) ||
    props.product.variants[0],
)

const qty = computed(() => props.cartQty[variant.value.id] || 0)

// якщо картинка не завантажилась - показуємо заглушку
const failed = ref(false)
const altFailed = ref(false)

// чи є друге фото (розкрите) для цієї моделі
const hasAlt = computed(() => !!props.product.imageHover && !altFailed.value)

// на сенсорних екранах немає наведення, тому "Розкрити" перемикається кнопкою
const open = ref(false)

// як вписувати фото в квадратну рамку (необов'язкові поля в products.json):
//   "fit": "contain" - фото видно ціле, з полями (за замовчуванням)
//   "fit": "cover"   - фото заповнює рамку, краї обрізаються
//   "position": "center top" - яку частину лишити при "cover"
const imgStyle = computed(() => ({
  objectFit: props.product.fit || 'contain',
  objectPosition: props.product.position || 'center',
}))
</script>

<template>
  <article class="card" :class="{ 'card--swap': hasAlt, 'card--open': open }">
    <div class="card__stage">
    <div class="card__media">
      <img
        class="card__img card__img--main"
        :style="imgStyle"
        :src="failed ? 'img/placeholder.svg' : product.image"
        :alt="product.name"
        loading="lazy"
        @error="failed = true"
      />
      <!-- друге фото: для складаних - розкритий вигляд; з'являється при наведенні -->
      <img
        v-if="hasAlt"
        class="card__img card__img--alt"
        :style="imgStyle"
        :src="product.imageHover"
        alt=""
        aria-hidden="true"
        loading="lazy"
        @error="altFailed = true"
      />

      <!-- для телефона/планшета (немає hover) -->
      <button
        v-if="hasAlt"
        class="card__fold-btn"
        type="button"
        :aria-pressed="open"
        @click="open = !open"
      >
        {{ open ? 'Скласти' : 'Розкрити' }}
      </button>
    </div>

    <!-- переваги виїжджають З-ПІД рамки з фото вниз (фото не перекривається) -->
    <ul v-if="product.highlights && product.highlights.length" class="card__peek">
      <li v-for="h in product.highlights" :key="h">{{ h }}</li>
    </ul>
    </div>

    <div class="card__body">
      <span class="tag">{{ product.category }}</span>
      <h3 class="card__title">{{ product.name }}</h3>
      <p class="card__specs">{{ product.specs }}</p>

      <!-- Пам'ять -->
      <div class="opt">
        <span class="opt__label">Пам'ять (ОЗП/накопичувач)</span>
        <div class="opt__chips" role="group" aria-label="Конфігурація пам'яті">
          <button
            v-for="m in memories"
            :key="m"
            type="button"
            class="opt__chip"
            :class="{ 'opt__chip--active': memory === m }"
            :aria-pressed="memory === m"
            @click="memory = m"
          >
            {{ m }}
          </button>
        </div>
      </div>

      <!-- Версія (тільки якщо в моделі їх кілька) -->
      <div v-if="versions.length" class="opt">
        <span class="opt__label">Версія</span>
        <div class="opt__chips" role="group" aria-label="Версія пристрою">
          <button
            v-for="v in versions"
            :key="v"
            type="button"
            class="opt__chip"
            :class="{ 'opt__chip--active': version === v }"
            :aria-pressed="version === v"
            @click="version = v"
          >
            {{ v }}
          </button>
        </div>
      </div>

      <p class="stock" :class="variant.inStock ? 'stock--yes' : 'stock--no'">
        {{ variant.inStock ? 'В наявності' : 'Немає в наявності' }}
      </p>

      <div class="card__footer">
        <strong class="card__price">{{ formatPrice(variant.price) }}</strong>
        <button
          class="btn btn--primary card__btn"
          type="button"
          :disabled="!variant.inStock"
          @click="emit('add', variant.id)"
        >
          {{ qty > 0 ? `У кошику: ${qty}` : 'До кошика' }}
        </button>
      </div>
    </div>
  </article>
</template>

<style scoped>
.card {
    position: relative;
    display: flex;
    flex-direction: column;
    min-width: 0;
    background: rgba(255, 255, 255, 0.78);
    border: 1px solid rgba(255, 255, 255, 0.9);
    border-radius: 1.5rem;
    box-shadow:
        0 18px 48px rgba(27, 34, 48, 0.10),
        0 2px 6px rgba(27, 34, 48, 0.04);
    overflow: hidden;
    transition:
        transform 0.35s cubic-bezier(0.2, 0.8, 0.2, 1),
        box-shadow 0.35s ease;
}

/* обгортка: фото + плашка переваг, що ховається під фото */
.card__stage {
    position: relative;
    z-index: 3;                        /* над текстом картки */
    margin: 1rem 1rem 0;
}

.card__media {
    position: relative;
    z-index: 2;                        /* закриває плашку, поки вона схована */
    display: grid;
    place-items: center;
    aspect-ratio: 1 / 1;
    overflow: hidden;
    isolation: isolate;
    background: #F1F4F7;
    border-radius: 1.1rem;
}

/* обидва фото лежать в одній клітинці одне над одним */
.card__img {
    grid-area: 1 / 1;
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
    mix-blend-mode: multiply;
    transition:
        opacity 0.45s ease,
        transform 0.6s cubic-bezier(0.2, 0.8, 0.2, 1);
}

/* розкрите фото: спочатку трохи менше й прозоре */
.card__img--alt {
    opacity: 0;
    transform: scale(0.86);
}

/* ---------- Блок переваг: виїжджає знизу фото ---------- */
.card__peek {
    position: absolute;
    left: 0.5rem;
    right: 0.5rem;
    top: 100%;                         /* починається просто під фото */
    z-index: 1;                        /* нижче за фото: звідти й "виїжджає" */
    margin: 0;
    padding: 0.6rem 0.9rem;
    list-style: none;
    font-size: 0.8rem;
    line-height: 1.35;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(255, 255, 255, 0.82));
    backdrop-filter: blur(14px) saturate(180%);
    -webkit-backdrop-filter: blur(14px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.85);
    border-radius: 1rem;
    box-shadow: 0 8px 20px rgba(27, 34, 48, 0.12);
    opacity: 0;
    transform: translateY(-100%);      /* схована за фото */
    pointer-events: none;
    transition: opacity 0.3s ease, transform 0.35s cubic-bezier(0.2, 0.8, 0.2, 1);
}

.card__peek li {
    position: relative;
    padding-left: 0.9rem;
}

.card__peek li::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0.5em;
    width: 0.4rem;
    height: 0.4rem;
    background: #17A398;
    border-radius: 50%;
}

/* ---------- Кнопка "Розкрити" (лише там, де немає наведення) ---------- */
.card__fold-btn {
    position: absolute;
    right: 0.6rem;
    bottom: 0.6rem;
    z-index: 3;
    display: none;
    padding: 0.4rem 1rem;
    font-size: 0.85rem;
    font-weight: 700;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.92), rgba(255, 255, 255, 0.6));
    border: 1px solid rgba(27, 34, 48, 0.12);
    border-radius: 999px;
    box-shadow: 0 6px 16px rgba(27, 34, 48, 0.14);
    cursor: pointer;
}

/* "відкрито" через кнопку: фото міняються місцями */
.card--open .card__img--main {
    opacity: 0;
    transform: scale(1.08);
}

.card--open .card__img--alt {
    opacity: 1;
    transform: scale(1);
}

/* ---------- Наведення курсора (тільки миша) ---------- */
@media (hover: hover) {
    .card:hover {
        z-index: 5;
        transform: translateY(-6px) scale(1.03);
        box-shadow:
            0 28px 64px rgba(27, 34, 48, 0.20),
            0 4px 10px rgba(27, 34, 48, 0.06);
    }

    /* текст під плашкою приглушується, щоб не просвічував по краях */
    .card:hover .tag,
    .card:hover .card__title,
    .card:hover .card__specs {
        opacity: 0.18;
    }

    .card:hover .card__peek,
    .card:has(:focus-visible) .card__peek {
        opacity: 1;
        transform: translateY(0.5rem);
    }

    /* звичайні моделі: фото трохи наближається */
    .card:not(.card--swap):hover .card__img--main {
        transform: scale(1.06);
    }

    /* складані: фото розкривається */
    .card--swap:hover .card__img--main {
        opacity: 0;
        transform: scale(1.08);
    }

    .card--swap:hover .card__img--alt {
        opacity: 1;
        transform: scale(1);
    }
}

/* сенсорні екрани: показуємо кнопку, ховер-ефекти не потрібні */
@media (hover: none) {
    .card__fold-btn {
        display: block;
    }
}

@media (prefers-reduced-motion: reduce) {
    .card,
    .card__img,
    .card__peek {
        transition: none;
    }

    .card:hover {
        transform: none;
    }
}

.card__body {
    display: flex;
    flex: 1;
    flex-direction: column;
    align-items: flex-start;
    gap: 0.5rem;
    padding: 1rem 1.25rem 1.25rem;
}

.tag,
.card__title,
.card__specs {
    transition: opacity 0.3s ease;
}

.card__title {
    margin: 0.2rem 0 0;
    font-size: 1.25rem;
    line-height: 1.25;
}

.card__specs {
    margin: 0;
    font-size: 0.9rem;
    color: rgba(27, 34, 48, 0.62);
}

/* ---------- Вибір пам'яті / версії ---------- */
.opt {
    display: grid;
    gap: 0.3rem;
    width: 100%;
}

.opt__label {
    font-size: 0.8rem;
    font-weight: 700;
    color: rgba(27, 34, 48, 0.62);
}

.opt__chips {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem;
}

.opt__chip {
    padding: 0.3rem 0.85rem;
    font-size: 0.85rem;
    background: #fff;
    border: 1px solid rgba(27, 34, 48, 0.16);
    border-radius: 999px;
    cursor: pointer;
    transition: background 0.2s, border-color 0.2s, color 0.2s;
}

.opt__chip:hover,
.opt__chip:focus-visible {
    border-color: #17A398;
    outline: none;
}

.opt__chip--active {
    font-weight: 700;
    color: #fff;
    background: #17A398;
    border-color: #17A398;
}

.opt__chip--active:hover {
    border-color: #128f85;
    background: #128f85;
}

/* ---------- Наявність ---------- */
.stock {
    margin: 0.1rem 0 0;
    font-size: 0.9rem;
    font-weight: 700;
}

.stock::before {
    content: '';
    display: inline-block;
    width: 0.55rem;
    height: 0.55rem;
    margin-right: 0.45rem;
    vertical-align: 0.05em;
    background: currentColor;
    border-radius: 50%;
}

.stock--yes {
    color: #0f7a71;
}

.stock--no {
    color: #8E1B1B;
}

.card__footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    width: 100%;
    margin-top: auto;
    padding-top: 0.6rem;
}

.card__price {
    font-size: 1.25rem;
}

.card__btn {
    padding: 0.55rem 1.2rem;
    font-size: 0.95rem;
}
</style>
