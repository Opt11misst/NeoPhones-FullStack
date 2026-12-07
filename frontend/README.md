# NeoPhones - магазин смартфонів (ЛР №2, Vue 3 + Vite)

## Запуск

```bash
npm install
npm run dev      # розробка: http://localhost:5173
npm run build    # збірка у папку dist
```

## ВАЖЛИВО: фото з ЛР №1

Фото лежать у `public/img` (за потреби скопіюйте туди свої з ЛР №1) (поруч з `placeholder.svg`):

```
public/img/Oppo_find_x9_ultra/1.png
public/img/Oneplus_15/1.png
public/img/Vivo_x300_ultra/1.png
public/img/Xiaomi18_fold/4157665.jpeg.webp
public/img/Vivo_x500Promax/1.jpg
public/img/Honor_Magic9pro/magic-9-pro-max.jpg
```

Якщо фото немає, картка покаже заглушку `placeholder.svg`.

## Структура

- `src/api.js` - адреса бекенду та `fetch` каталогу (дані з PHP API, див. `../backend`)
- `src/App.vue` - стан, `computed` (фільтр, пошук, сортування, суми), `watch` (localStorage)
- `src/components/ProductCard.vue` - props `product`, `qty`; emit `add`
- `src/components/CartItem.vue` - props `item`; emit `increase`, `decrease`, `remove`
- `src/components/CheckoutForm.vue` - форма замовлення з перевіркою полів
- `src/style.css` - спільні стилі з ЛР №1

## Можливості

- Фільтр за категорією, пошук за назвою, сортування за ціною
- Кошик: додати, +/−, видалити, лічильник у шапці, загальна сума
- Кошик зберігається в localStorage
- Окремі повідомлення для порожнього кошика і "нічого не знайдено"
- Промокод `NEO10` (-10%)
- Оформлення замовлення з перевіркою полів
- На телефоні знизу з'являється кнопка "Оформити замовлення"

## GitHub Pages

У `vite.config.js` вже стоїть `base: './'`, тому вміст папки `dist` можна публікувати в будь-яку підпапку.
