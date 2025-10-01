# Интеграции за различни теми

Този плъгин поддържа различни интеграции за различни типове теми и checkout форми.

## Структура

```
integrations/
├── class-integration-manager.php    # Мениджър за интеграции
├── divi/                           # Divi тема интеграция
│   ├── class-divi-integration.php
│   └── divi-styles.css
├── default/                        # Default теми интеграция
│   ├── class-default-integration.php
│   └── default-styles.css
└── blocks/                         # Gutenberg блокове интеграция
    ├── class-blocks-integration.php
    └── blocks-styles.css
```

## Интеграции

### 1. Divi тема (`divi/`)
- **Файл:** `class-divi-integration.php`
- **Стилове:** `divi-styles.css`
- **Hook-ове:** 
  - `woocommerce_before_checkout_form`
  - `et_pb_after_page_builder`
- **Специфични стилове за Divi модули и секции**

### 2. Default теми (`default/`)
- **Файл:** `class-default-integration.php`
- **Стилове:** `default-styles.css`
- **Hook-ове:**
  - `woocommerce_before_checkout_form`
  - `woocommerce_checkout_before_customer_details`
  - `woocommerce_checkout_before_order_review`
  - `wp_footer`
- **Поддържа:** Twenty Twenty серии, Storefront, и други default теми

### 3. Gutenberg блокове (`blocks/`)
- **Файл:** `class-blocks-integration.php`
- **Стилове:** `blocks-styles.css`
- **Hook-ове:**
  - `wp_footer`
  - `wp_enqueue_scripts` (JavaScript)
- **Поддържа:** WooCommerce Blocks, Gutenberg checkout форми

## Как работи

1. **Автоматично откриване:** Плъгинът автоматично открива какъв тип тема/checkout използвате
2. **Зареждане на интеграция:** Зарежда подходящата интеграция
3. **Специфични стилове:** Прилага тема-специфични стилове
4. **Оптимизирани hook-ове:** Използва най-подходящите hook-ове за всяка тема

## Добавяне на нова интеграция

1. Създайте нова папка в `integrations/`
2. Създайте `class-{name}-integration.php`
3. Създайте `{name}-styles.css`
4. Добавете логиката в `class-integration-manager.php`

## Предимства

- ✅ **Оптимизирана производителност** - зарежда само необходимите файлове
- ✅ **Тема-специфични стилове** - перфектно интегриране с всяка тема
- ✅ **Автоматично откриване** - не се нуждае от ръчна конфигурация
- ✅ **Лесно разширяване** - лесно добавяне на нови интеграции
- ✅ **Няма конфликти** - всяка интеграция работи независимо
