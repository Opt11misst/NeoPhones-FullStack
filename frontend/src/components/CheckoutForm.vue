<script setup>
import { reactive, ref, onMounted, onBeforeUnmount } from 'vue'
import { formatPrice } from '../format.js'

defineProps({
  total: { type: Number, required: true },
  count: { type: Number, required: true },
  busy: { type: Boolean, default: false },       // триває відправка на сервер
  serverError: { type: String, default: '' },    // помилка від API (наприклад, промокод уже використано)
})

const emit = defineEmits(['close', 'submit'])

const form = reactive({
  name: '',
  phone: '',
  email: '',
  delivery: 'np',
  city: '',
  comment: '',
  agree: false,
})

const errors = reactive({})
const touched = reactive({})

// правила перевірки: повертають текст помилки або ''
const rules = {
  name: (v) => (v.trim().length >= 2 ? '' : "Введіть ім'я (мінімум 2 символи)"),
  phone: (v) => (/^\+?[0-9\s()-]+$/.test(v.trim()) && v.replace(/\D/g, '').length >= 10 && v.replace(/\D/g, '').length <= 13 ? '' : 'Введіть телефон, наприклад +380 50 123 45 67'),
  email: (v) => (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()) ? '' : 'Введіть коректну пошту'),
  city: (v) => (form.delivery === 'np' && v.trim().length < 2 ? 'Вкажіть місто доставки' : ''),
  agree: (v) => (v ? '' : 'Потрібна ваша згода'),
}

function validateField(key) {
  errors[key] = rules[key](form[key])
}

function blur(key) {
  touched[key] = true
  validateField(key)
}

function onSubmit() {
  let ok = true
  for (const key of Object.keys(rules)) {
    touched[key] = true
    validateField(key)
    if (errors[key]) ok = false
  }
  if (!ok) return
  emit('submit', { ...form })
}

// Esc закриває вікно
function onKey(e) {
  if (e.key === 'Escape') emit('close')
}
onMounted(() => document.addEventListener('keydown', onKey))
onBeforeUnmount(() => document.removeEventListener('keydown', onKey))

const firstInput = ref(null)
onMounted(() => firstInput.value?.focus())
</script>

<template>
  <div class="overlay" @click.self="emit('close')">
    <form class="checkout" role="dialog" aria-modal="true" aria-labelledby="checkout-title" novalidate @submit.prevent="onSubmit">
      <header class="checkout__head">
        <h2 id="checkout-title">Оформлення замовлення</h2>
        <button type="button" class="checkout__close" aria-label="Закрити" @click="emit('close')">×</button>
      </header>

      <p class="checkout__sum">
        Товарів: <strong>{{ count }}</strong> · До сплати: <strong>{{ formatPrice(total) }}</strong>
      </p>

      <div class="grid">
        <div class="field">
          <label for="c-name">Ім'я *</label>
          <input id="c-name" ref="firstInput" v-model="form.name" type="text" autocomplete="name"
                 :class="{ invalid: touched.name && errors.name }" @blur="blur('name')" @input="touched.name && validateField('name')" />
          <small v-if="touched.name && errors.name" class="err">{{ errors.name }}</small>
        </div>

        <div class="field">
          <label for="c-phone">Телефон *</label>
          <input id="c-phone" v-model="form.phone" type="tel" autocomplete="tel" placeholder="+380 50 123 45 67"
                 :class="{ invalid: touched.phone && errors.phone }" @blur="blur('phone')" @input="touched.phone && validateField('phone')" />
          <small v-if="touched.phone && errors.phone" class="err">{{ errors.phone }}</small>
        </div>

        <div class="field field--wide">
          <label for="c-email">Електронна пошта *</label>
          <input id="c-email" v-model="form.email" type="email" autocomplete="email" placeholder="name@example.com"
                 :class="{ invalid: touched.email && errors.email }" @blur="blur('email')" @input="touched.email && validateField('email')" />
          <small v-if="touched.email && errors.email" class="err">{{ errors.email }}</small>
        </div>

        <div class="field">
          <label for="c-delivery">Доставка</label>
          <select id="c-delivery" v-model="form.delivery" @change="validateField('city')">
            <option value="np">Нова пошта</option>
            <option value="pickup">Самовивіз</option>
          </select>
        </div>

        <div class="field">
          <label for="c-city">Місто {{ form.delivery === 'np' ? '*' : '' }}</label>
          <input id="c-city" v-model="form.city" type="text" autocomplete="address-level2" :disabled="form.delivery === 'pickup'"
                 :class="{ invalid: touched.city && errors.city }" @blur="blur('city')" @input="touched.city && validateField('city')" />
          <small v-if="touched.city && errors.city" class="err">{{ errors.city }}</small>
        </div>

        <div class="field field--wide">
          <label for="c-comment">Коментар</label>
          <textarea id="c-comment" v-model="form.comment" rows="3" placeholder="Необов'язково"></textarea>
        </div>
      </div>

      <label class="agree">
        <input v-model="form.agree" type="checkbox" @change="blur('agree')" />
        <span>Погоджуюся на обробку даних для оформлення замовлення</span>
      </label>
      <small v-if="touched.agree && errors.agree" class="err">{{ errors.agree }}</small>

      <p v-if="serverError" class="server-err" role="alert">{{ serverError }}</p>

      <div class="actions">
        <button type="button" class="btn btn--glass" @click="emit('close')">Назад</button>
        <button type="submit" class="btn btn--primary" :disabled="busy">{{ busy ? 'Відправляємо…' : 'Підтвердити' }}</button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.overlay {
    position: fixed;
    inset: 0;
    z-index: 200;
    display: grid;
    place-items: center;
    padding: 1rem;
    overflow-y: auto;
    background: rgba(27, 34, 48, 0.45);
    backdrop-filter: blur(4px);
}

.checkout {
    display: grid;
    gap: 1rem;
    width: min(620px, 100%);
    max-height: calc(100dvh - 2rem);
    padding: 1.75rem;
    overflow-y: auto;
    background: #fff;
    border-radius: 1.75rem;
    box-shadow: 0 24px 64px rgba(27, 34, 48, 0.30);
}

.checkout__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}

.checkout__head h2 {
    margin: 0;
    font-size: 1.5rem;
}

.checkout__close {
    width: 2.4rem;
    height: 2.4rem;
    font-size: 1.5rem;
    line-height: 1;
    background: rgba(27, 34, 48, 0.07);
    border: none;
    border-radius: 50%;
    cursor: pointer;
}

.checkout__sum {
    margin: 0;
    padding: 0.7rem 1rem;
    font-size: 1rem;
    background: rgba(23, 163, 152, 0.10);
    border-radius: 1rem;
}

.grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
}

.field {
    display: grid;
    gap: 0.35rem;
    align-content: start;
    min-width: 0;
}

.field--wide {
    grid-column: 1 / -1;
}

label {
    font-size: 0.95rem;
    font-weight: 700;
}

input[type="text"],
input[type="tel"],
input[type="email"],
select,
textarea {
    width: 100%;
    padding: 0.7rem 1rem;
    font: inherit;
    font-size: 1rem;
    color: #1B2230;
    background: #fff;
    border: 1px solid rgba(27, 34, 48, 0.18);
    border-radius: 0.9rem;
    transition: border-color 0.2s, box-shadow 0.2s;
}

textarea {
    resize: vertical;
}

input:disabled {
    background: #F1F4F7;
    cursor: not-allowed;
}

input:focus,
select:focus,
textarea:focus {
    outline: none;
    border-color: #17A398;
    box-shadow: 0 0 0 4px rgba(23, 163, 152, 0.20);
}

.invalid {
    border-color: #8E1B1B;
    box-shadow: 0 0 0 4px rgba(142, 27, 27, 0.12);
}

.err {
    font-size: 0.85rem;
    color: #8E1B1B;
}

.agree {
    display: flex;
    align-items: flex-start;
    gap: 0.7rem;
    font-size: 0.95rem;
    font-weight: 400;
    cursor: pointer;
}

.agree input {
    flex: none;
    width: 1.3rem;
    height: 1.3rem;
    margin-top: 0.1rem;
    accent-color: #17A398;
}

.actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.8rem;
}

@media (max-width: 700px) {
    .checkout {
        padding: 1.25rem;
        border-radius: 1.5rem;
    }

    .grid {
        grid-template-columns: 1fr;
    }

    .actions {
        flex-direction: column-reverse;
    }

    .actions .btn {
        width: 100%;
    }
}
.server-err {
    margin: 0.75rem 0 0;
    padding: 0.6rem 0.9rem;
    border-radius: 0.9rem;
    background: rgba(142, 27, 27, 0.1);
    border: 1px solid rgba(142, 27, 27, 0.4);
    color: #8e1b1b;
    font-size: 0.9rem;
}

html[data-theme="dark"] .server-err {
    background: rgba(255, 120, 120, 0.12);
    border-color: rgba(255, 140, 140, 0.45);
    color: #ffb4b4;
}
</style>
