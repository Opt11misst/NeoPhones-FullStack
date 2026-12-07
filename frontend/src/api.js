// Адреса бекенду (PHP). Можна змінити у файлі .env: VITE_API_URL=http://localhost:8000/api
export const API_URL = (import.meta.env.VITE_API_URL || 'http://localhost:8000/api').replace(/\/$/, '')

export async function fetchProducts() {
  const res = await fetch(`${API_URL}/products.php`)
  if (!res.ok) throw new Error(`HTTP ${res.status}`)
  return res.json()
}

// Перевірка промокоду на сервері. Повертає { valid, code, discountPercent } або { valid: false, error }
export async function checkPromo(code) {
  const res = await fetch(`${API_URL}/promo.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ code }),
  })
  const data = await res.json().catch(() => ({}))
  if (res.ok) return data
  if (res.status === 404 || res.status === 400 || res.status === 410) return { valid: false, error: data.error || 'Невірний промокод' }
  throw new Error(`HTTP ${res.status}`)
}

// Оформлення замовлення. Успіх: { number, subtotal, discount, total }.
// Помилка перевірки/ліміту: кидаємо Error з полями status, reason, fields.
export async function createOrder(payload) {
  const res = await fetch(`${API_URL}/orders.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  })
  const data = await res.json().catch(() => ({}))
  if (res.ok) return data
  const err = new Error(data.error || `HTTP ${res.status}`)
  err.status = res.status
  err.reason = data.reason
  err.fields = data.fields
  throw err
}
