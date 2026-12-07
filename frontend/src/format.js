// Форматування ціни: 54999 -> "54 999 ₴"
export function formatPrice(value) {
  return Math.round(value).toLocaleString('uk-UA') + ' ₴'
}
