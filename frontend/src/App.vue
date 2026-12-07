<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import ProductCard from './components/ProductCard.vue'
import CartItem from './components/CartItem.vue'
import CheckoutForm from './components/CheckoutForm.vue'
import ThemeToggle from './components/ThemeToggle.vue'
import { formatPrice } from './format.js'
import { fetchProducts, checkPromo, createOrder } from './api.js'

const STORAGE_KEY = 'neophones-cart-v2'   // v2: у кошику id варіантів (пам'ять + версія)
const MAX_QTY = 99

// ---------- Каталог (fetch з PHP API, дані з бази SQLite) ----------
const products = ref([])
const loading = ref(true)
const loadError = ref('')

onMounted(async () => {
  try {
    products.value = await fetchProducts()
    // прибираємо з кошика варіанти, яких уже немає в каталозі або які закінчились
    cart.value = cart.value.filter((i) => variantsById.value.get(i.id)?.inStock)
  } catch (e) {
    loadError.value = 'Не вдалося завантажити каталог. Перевірте, чи запущено сервер API, і оновіть сторінку.'
  } finally {
    loading.value = false
  }
})

// ---------- Фільтр, пошук, сортування ----------
const search = ref('')
const category = ref('all')
const sort = ref('default')
const onlyInStock = ref(false)

// усі варіанти в одному словнику: id варіанта -> дані (для кошика)
const variantsById = computed(() => {
  const map = new Map()
  for (const p of products.value) {
    for (const v of p.variants) {
      map.set(v.id, {
        ...v,
        productId: p.id,
        name: p.name,
        image: p.image,
        label: [v.memory, v.version].filter(Boolean).join(' · '),
      })
    }
  }
  return map
})

// для сортування беремо найнижчу ціну серед варіантів моделі
const minPrice = (p) => Math.min(...p.variants.map((v) => v.price))

const categories = computed(() => ['all', ...new Set(products.value.map((p) => p.category))])

const filteredProducts = computed(() => {
  const q = search.value.trim().toLowerCase()
  let list = products.value.filter(
    (p) =>
      (category.value === 'all' || p.category === category.value) &&
      p.name.toLowerCase().includes(q) &&
      (!onlyInStock.value || p.variants.some((v) => v.inStock)),
  )
  if (sort.value === 'asc') list = [...list].sort((a, b) => minPrice(a) - minPrice(b))
  if (sort.value === 'desc') list = [...list].sort((a, b) => minPrice(b) - minPrice(a))
  return list
})

function resetFilters() {
  search.value = ''
  category.value = 'all'
  sort.value = 'default'
  onlyInStock.value = false
}

// ---------- Кошик + localStorage ----------
function loadSaved() {
  try {
    const data = JSON.parse(localStorage.getItem(STORAGE_KEY))
    if (data && Array.isArray(data.items)) return data
  } catch {
    /* пошкоджені дані - починаємо з порожнього кошика */
  }
  return { items: [], promo: '' }
}

const saved = loadSaved()
const cart = ref(
  saved.items.filter((i) => i && typeof i.id === 'string' && Number.isInteger(i.qty) && i.qty > 0),
)
const promo = ref(typeof saved.promo === 'string' ? saved.promo : '')   // код, який уже застосовано
const promoPercent = ref(0)   // знижка в % - її повідомляє сервер

// збережений код перевіряємо на сервері ще раз (його могли вимкнути)
onMounted(async () => {
  if (!promo.value) return
  try {
    const r = await checkPromo(promo.value)
    if (r.valid) promoPercent.value = r.discountPercent
    else promo.value = ''
  } catch {
    promo.value = ''
  }
})

// watch: щоразу, коли змінюється кошик чи промокод - зберігаємо
watch(
  [cart, promo],
  () => {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify({ items: cart.value, promo: promo.value }))
    } catch {
      /* localStorage недоступний - кошик працює лише до оновлення */
    }
  },
  { deep: true },
)

const cartItems = computed(() =>
  cart.value
    .map((i) => {
      const v = variantsById.value.get(i.id)
      return v ? { ...v, qty: i.qty } : null
    })
    .filter(Boolean),
)

const totalCount = computed(() => cartItems.value.reduce((s, i) => s + i.qty, 0))
const subtotal = computed(() => cartItems.value.reduce((s, i) => s + i.price * i.qty, 0))
const discount = computed(() => Math.round((subtotal.value * promoPercent.value) / 100))
const total = computed(() => subtotal.value - discount.value)

// { id варіанта: кількість } - передаємо в ProductCard
const cartQty = computed(() => Object.fromEntries(cart.value.map((i) => [i.id, i.qty])))

function addToCart(id) {
  if (!variantsById.value.get(id)?.inStock) return   // немає в наявності - не додаємо
  const line = cart.value.find((i) => i.id === id)
  if (line) line.qty = Math.min(line.qty + 1, MAX_QTY)
  else cart.value.push({ id, qty: 1 })
}

function increase(id) {
  addToCart(id)
}

function decrease(id) {
  const line = cart.value.find((i) => i.id === id)
  if (!line) return
  if (line.qty > 1) line.qty--
  else removeFromCart(id)
}

function removeFromCart(id) {
  cart.value = cart.value.filter((i) => i.id !== id)
}

function clearCart() {
  cart.value = []
  promo.value = ''
  promoPercent.value = 0
}

// ---------- Промокод ----------
const promoInput = ref('')
const promoMessage = ref('')
const promoOk = ref(false)

const promoLoading = ref(false)

async function applyPromo() {
  const code = promoInput.value.trim()
  if (!code || promoLoading.value) return
  promoLoading.value = true
  try {
    const r = await checkPromo(code)   // запит до PHP API
    if (r.valid) {
      promo.value = r.code
      promoPercent.value = r.discountPercent
      promoOk.value = true
      promoMessage.value = `Промокод ${r.code} застосовано: −${r.discountPercent}%`
      promoInput.value = ''
    } else {
      promoOk.value = false
      promoMessage.value = r.error
    }
  } catch {
    promoOk.value = false
    promoMessage.value = 'Не вдалося перевірити промокод. Спробуйте пізніше.'
  } finally {
    promoLoading.value = false
  }
}

function removePromo() {
  promo.value = ''
  promoPercent.value = 0
  promoMessage.value = ''
}

// ---------- Оформлення замовлення ----------
const showCheckout = ref(false)
const order = ref(null)   // { number, name, total } після успішного оформлення

watch([showCheckout, order], () => {
  document.body.classList.toggle('no-scroll', showCheckout.value || !!order.value)
})

function openCheckout() {
  orderError.value = ''
  if (cartItems.value.length) showCheckout.value = true
}

const orderBusy = ref(false)
const orderError = ref('')

async function submitOrder(data) {
  if (orderBusy.value) return
  orderBusy.value = true
  orderError.value = ''
  try {
    // на сервер йдуть лише id варіантів і кількість; ціни та знижку рахує бекенд
    const res = await createOrder({
      name: data.name,
      phone: data.phone,
      email: data.email,
      delivery: data.delivery,
      city: data.city,
      comment: data.comment,
      items: cart.value.map((i) => ({ id: i.id, qty: i.qty })),
      promo: promo.value,
    })
    order.value = { number: res.number, name: data.name, total: res.total }
    showCheckout.value = false
    clearCart()
  } catch (e) {
    if (e.reason === 'promo_used' || e.reason === 'promo_invalid') {
      // код більше не діє - знімаємо його, користувач може підтвердити замовлення без знижки
      removePromo()
      orderError.value = `${e.message}. Знижку знято, нова сума: ${formatPrice(subtotal.value)}. Натисніть «Підтвердити», щоб оформити без неї.`
    } else if (e.status) {
      orderError.value = e.message
    } else {
      orderError.value = 'Не вдалося зʼєднатися із сервером. Спробуйте пізніше.'
    }
  } finally {
    orderBusy.value = false
  }
}

function scrollToCart() {
  document.getElementById('cart')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}
</script>

<template>
  <nav class="topbar" aria-label="Шапка магазину">
    <!-- Меню як на сторінках ЛР №1. Шляхи ../ працюють, коли магазин лежить у папці shop/ поруч з index.html -->
    <ul class="topbar__links">
      <li><a href="../index.html">Головна</a></li>
      <li><a href="./index.html" aria-current="page">Наш магазин</a></li>
      <li><a href="../about.html">Про проєкт</a></li>
      <li><a href="../articles.html">Статті</a></li>
    </ul>
    <div class="topbar__tools">
      <button class="cart-btn" type="button" @click="scrollToCart">
        Кошик
        <span class="cart-btn__count" aria-live="polite">{{ totalCount }}</span>
      </button>
      <ThemeToggle />
    </div>
  </nav>

  <header class="page-head">
    <h1>Магазин смартфонів</h1>
    <p>Обирайте флагмани, камерофони та складані моделі, додавайте в кошик і оформлюйте замовлення.</p>
  </header>

  <main class="content">
    <div class="layout">
      <!-- ===== Каталог ===== -->
      <section class="catalog" aria-label="Каталог">
        <div class="toolbar">
          <input
            v-model="search"
            class="toolbar__search"
            type="search"
            placeholder="Пошук за назвою"
            aria-label="Пошук за назвою"
          />
          <select v-model="sort" class="toolbar__sort" aria-label="Сортування">
            <option value="default">Без сортування</option>
            <option value="asc">Спочатку дешевші</option>
            <option value="desc">Спочатку дорожчі</option>
          </select>
        </div>

        <div class="chips" role="group" aria-label="Категорії">
          <button
            v-for="c in categories"
            :key="c"
            type="button"
            class="chip"
            :class="{ 'chip--active': category === c }"
            :aria-pressed="category === c"
            @click="category = c"
          >
            {{ c === 'all' ? 'Усі' : c }}
          </button>
        </div>

        <label class="stock-filter">
          <input v-model="onlyInStock" type="checkbox" />
          <span>Лише в наявності</span>
        </label>

        <p v-if="loading" class="notice">Завантаження каталогу…</p>
        <p v-else-if="loadError" class="notice notice--error">{{ loadError }}</p>

        <div v-else-if="filteredProducts.length === 0" class="notice notice--empty">
          <strong>Нічого не знайдено</strong>
          <span>Спробуйте змінити запит або категорію.</span>
          <button class="btn btn--glass" type="button" @click="resetFilters">Скинути фільтри</button>
        </div>

        <div v-else class="grid">
          <ProductCard
            v-for="p in filteredProducts"
            :key="p.id"
            :product="p"
            :cart-qty="cartQty"
            @add="addToCart"
          />
        </div>
      </section>

      <!-- ===== Кошик ===== -->
      <aside id="cart" class="cart" aria-label="Кошик">
        <h2>Кошик</h2>

        <div v-if="cartItems.length === 0" class="notice notice--empty">
          <strong>Кошик порожній</strong>
          <span>Додайте смартфон із каталогу, і він з'явиться тут.</span>
        </div>

        <template v-else>
          <ul class="cart__list">
            <CartItem
              v-for="item in cartItems"
              :key="item.id"
              :item="item"
              @increase="increase"
              @decrease="decrease"
              @remove="removeFromCart"
            />
          </ul>

          <form class="promo" @submit.prevent="applyPromo">
            <label for="promo">Промокод</label>
            <div class="promo__row">
              <input id="promo" v-model="promoInput" type="text" placeholder="Наприклад: NEO10" autocomplete="off" />
              <button class="btn btn--glass" type="submit" :disabled="promoLoading">Застосувати</button>
            </div>
            <p v-if="promo" class="promo__msg promo__msg--ok">
              Діє промокод {{ promo }}
              <button type="button" class="promo__remove" @click="removePromo">прибрати</button>
            </p>
            <p v-else-if="promoMessage" class="promo__msg" :class="{ 'promo__msg--ok': promoOk }">
              {{ promoMessage }}
            </p>
          </form>

          <dl class="totals">
            <div>
              <dt>Товарів</dt>
              <dd>{{ totalCount }}</dd>
            </div>
            <div>
              <dt>Сума</dt>
              <dd>{{ formatPrice(subtotal) }}</dd>
            </div>
            <div v-if="discount > 0">
              <dt>Знижка</dt>
              <dd>−{{ formatPrice(discount) }}</dd>
            </div>
            <div class="totals__total">
              <dt>Разом</dt>
              <dd>{{ formatPrice(total) }}</dd>
            </div>
          </dl>

          <button class="btn btn--primary btn--block" type="button" @click="openCheckout">
            Оформити замовлення
          </button>
          <button class="cart__clear" type="button" @click="clearCart">Очистити кошик</button>
        </template>
      </aside>
    </div>
  </main>

  <!-- Плаваюча кнопка оформлення: тільки на телефоні, коли в кошику щось є -->
  <div v-if="cartItems.length && !showCheckout && !order" class="checkout-bar">
    <button type="button" class="checkout-bar__btn" @click="openCheckout">
      <span>Оформити замовлення</span>
      <span class="checkout-bar__sum">{{ totalCount }} шт · {{ formatPrice(total) }}</span>
    </button>
  </div>

  <CheckoutForm
    v-if="showCheckout"
    :total="total"
    :count="totalCount"
    :busy="orderBusy"
    :server-error="orderError"
    @close="showCheckout = false"
    @submit="submitOrder"
  />

  <div v-if="order" class="overlay-done" @click.self="order = null">
    <div class="done" role="dialog" aria-modal="true" aria-labelledby="done-title">
      <h2 id="done-title">Дякуємо, {{ order.name }}!</h2>
      <p>Замовлення <strong>№{{ order.number }}</strong> на суму <strong>{{ formatPrice(order.total) }}</strong> прийнято.</p>
      <button class="btn btn--primary" type="button" @click="order = null">Повернутися до каталогу</button>
    </div>
  </div>
</template>

<style scoped>
.layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 24rem;
    gap: 1.5rem;
    align-items: start;
}

/* ---------- Пошук, сортування, категорії ---------- */
.toolbar {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 0.75rem;
    margin-bottom: 0.9rem;
}

.toolbar input,
.toolbar select,
.promo input {
    width: 100%;
    padding: 0.7rem 1rem;
    font: inherit;
    font-size: 1rem;
    color: #1B2230;
    background: #fff;
    border: 1px solid rgba(27, 34, 48, 0.14);
    border-radius: 999px;
    box-shadow: inset 0 1px 2px rgba(27, 34, 48, 0.05);
    transition: border-color 0.2s, box-shadow 0.2s;
}

.toolbar input:focus,
.toolbar select:focus,
.promo input:focus {
    outline: none;
    border-color: #17A398;
    box-shadow: 0 0 0 4px rgba(23, 163, 152, 0.20);
}

.chips {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-bottom: 0.9rem;
}

.stock-filter {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    margin-bottom: 1.25rem;
    font-size: 0.95rem;
    cursor: pointer;
}

.stock-filter input {
    width: 1.2rem;
    height: 1.2rem;
    accent-color: #17A398;
}

.chip {
    padding: 0.45rem 1.1rem;
    font-size: 0.95rem;
    background: rgba(255, 255, 255, 0.78);
    border: 1px solid rgba(27, 34, 48, 0.10);
    border-radius: 999px;
    box-shadow: 0 4px 12px rgba(27, 34, 48, 0.06);
    cursor: pointer;
    transition: background 0.2s, border-color 0.2s, color 0.2s;
}

.chip:hover,
.chip:focus-visible {
    background: #fff;
    border-color: #17A398;
    outline: none;
}

.chip--active {
    color: #fff;
    font-weight: 700;
    background: #17A398;
    border-color: #17A398;
}

.chip--active:hover {
    background: #128f85;
}

.grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr));
    gap: 1.25rem;
}

/* ---------- Повідомлення ---------- */
.notice {
    display: grid;
    justify-items: center;
    gap: 0.5rem;
    padding: 2rem 1.25rem;
    margin: 0;
    text-align: center;
    color: rgba(27, 34, 48, 0.75);
    background: rgba(255, 255, 255, 0.78);
    border: 2px dashed rgba(23, 163, 152, 0.45);
    border-radius: 1.5rem;
}

.notice strong {
    font-size: 1.2rem;
    color: #1B2230;
}

.notice--error {
    color: #8E1B1B;
    border-color: rgba(142, 27, 27, 0.45);
}

/* ---------- Кошик ---------- */
.cart {
    position: sticky;
    top: 5.5rem;
    max-height: calc(100dvh - 7rem);
    padding: 1.5rem;
    overflow-y: auto;
    background: rgba(255, 255, 255, 0.78);
    border: 1px solid rgba(255, 255, 255, 0.9);
    border-radius: 1.75rem;
    box-shadow:
        0 18px 48px rgba(27, 34, 48, 0.10),
        0 2px 6px rgba(27, 34, 48, 0.04);
    scroll-margin-top: 6rem;
}

.cart h2 {
    margin: 0 0 1rem;
    font-size: 1.5rem;
}

.cart__list {
    margin: 0 0 1rem;
    padding: 0;
    list-style: none;
}

.cart__clear {
    display: block;
    margin: 0.9rem auto 0;
    padding: 0;
    font-size: 0.9rem;
    color: rgba(27, 34, 48, 0.62);
    background: none;
    border: none;
    text-decoration: underline;
    text-underline-offset: 0.15em;
    cursor: pointer;
}

.cart__clear:hover {
    color: #8E1B1B;
}

/* ---------- Промокод ---------- */
.promo {
    display: grid;
    gap: 0.4rem;
    margin-bottom: 1rem;
    padding: 1rem;
    background: rgba(241, 244, 247, 0.65);
    border: 1px solid rgba(27, 34, 48, 0.08);
    border-radius: 1.25rem;
}

.promo label {
    font-size: 0.95rem;
    font-weight: 700;
}

.promo__row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 0.5rem;
}

.promo__row .btn {
    padding: 0.6rem 1rem;
    font-size: 0.9rem;
}

.promo__msg {
    margin: 0;
    font-size: 0.9rem;
    color: #8E1B1B;
}

.promo__msg--ok {
    color: #0f7a71;
}

.promo__remove {
    margin-left: 0.4rem;
    padding: 0;
    font-size: 0.85rem;
    color: inherit;
    background: none;
    border: none;
    text-decoration: underline;
    cursor: pointer;
}

/* ---------- Підсумок ---------- */
.totals {
    margin: 0 0 1rem;
}

.totals > div {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    padding: 0.35rem 0;
    font-size: 1rem;
}

.totals dt {
    color: rgba(27, 34, 48, 0.62);
}

.totals dd {
    margin: 0;
}

.totals__total {
    margin-top: 0.3rem;
    padding-top: 0.7rem !important;
    font-size: 1.3rem !important;
    font-weight: 700;
    border-top: 1px solid rgba(27, 34, 48, 0.12);
}

.totals__total dt {
    color: #1B2230;
}

/* ---------- Плаваюча кнопка оформлення (лише телефон) ---------- */
.checkout-bar {
    display: none;
}

.overlay-done {
    position: fixed;
    inset: 0;
    z-index: 200;
    display: grid;
    place-items: center;
    padding: 1rem;
    background: rgba(27, 34, 48, 0.45);
    backdrop-filter: blur(4px);
}

.done {
    display: grid;
    justify-items: center;
    gap: 0.75rem;
    width: min(460px, 100%);
    padding: 2rem;
    text-align: center;
    background: #fff;
    border-radius: 1.75rem;
    box-shadow: 0 24px 64px rgba(27, 34, 48, 0.30);
}

.done h2 {
    margin: 0;
    font-size: 1.6rem;
}

.done p {
    margin: 0 0 0.5rem;
}

/* ---------- Адаптивність ---------- */
@media (max-width: 900px) {
    .layout {
        grid-template-columns: 1fr;
    }

    .cart {
        position: static;
        max-height: none;
        overflow: visible;
    }

    /* кнопка "Оформити замовлення" прилипає до низу екрана */
    .checkout-bar {
        position: fixed;
        left: 50%;
        bottom: calc(0.75rem + env(safe-area-inset-bottom));
        z-index: 150;
        display: block;
        width: min(560px, calc(100% - 1.5rem));
        transform: translateX(-50%);
    }

    .checkout-bar__btn {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        width: 100%;
        padding: 0.9rem 1.4rem;
        font-size: 1rem;
        font-weight: 700;
        color: #fff;
        background: linear-gradient(135deg, #1DB8AC, #128f85);
        border: 1px solid #128f85;
        border-radius: 999px;
        box-shadow:
            0 12px 32px rgba(23, 163, 152, 0.50),
            inset 0 1px 0 rgba(255, 255, 255, 0.35);
        cursor: pointer;
    }

    .checkout-bar__sum {
        padding: 0.2rem 0.8rem;
        font-size: 0.9rem;
        background: rgba(255, 255, 255, 0.22);
        border-radius: 999px;
        white-space: nowrap;
    }
}

@media (max-width: 700px) {
    .toolbar {
        grid-template-columns: 1fr;
    }

    .grid {
        grid-template-columns: 1fr;
    }

    .cart {
        padding: 1.25rem;
        border-radius: 1.5rem;
    }
}
</style>
