# Инструкции за инсталация

## Правилна инсталация от WordPress.org SVN хранилището

### Вариант 1: Автоматична инсталация (препоръчително)

Когато инсталирате плъгина от WordPress.org хранилището чрез админ панела на WordPress, той автоматично ще копира файловете от `trunk/` в правилната директория `flexible-minimum-order/`.

### Вариант 2: Ръчна инсталация от SVN

Ако инсталирате плъгина ръчно чрез SVN, следвайте тези стъпки:

1. **Направете checkout на root директорията на плъгина:**
```bash
cd /path/to/wp-content/plugins/
svn checkout https://plugins.svn.wordpress.org/flexible-minimum-order
```

2. **Създайте символни връзки или копирайте файловете:**
```bash
cd flexible-minimum-order
# Символни връзки (препоръчително за development)
ln -s trunk/* .
ln -s trunk/.* . 2>/dev/null || true

# ИЛИ копиране (за production)
cp -r trunk/* .
```

3. **Уверете се, че главният файл е на правилното място:**
   - Пътят трябва да е: `wp-content/plugins/flexible-minimum-order/flexible-minimum-order.php`
   - НЕ трябва да е: `wp-content/plugins/trunk/flexible-minimum-order.php`

### Вариант 3: Инсталация от ZIP файл

Ако изтеглите плъгина като ZIP файл от WordPress.org:
1. Разархивирайте файла
2. Копирайте съдържанието от `flexible-minimum-order/trunk/` в `wp-content/plugins/flexible-minimum-order/`
3. Уверете се, че главният файл е на: `wp-content/plugins/flexible-minimum-order/flexible-minimum-order.php`

## Проблеми и решения

### 1. Грешка: "Plugin file does not exist" или "trunk/flexible-minimum-order.php"

**Причина:** Плъгинът е инсталиран в грешна директория (например `wp-content/plugins/trunk/` вместо `wp-content/plugins/flexible-minimum-order/`).

**Решение:**
1. Деактивирайте плъгина от админ панела
2. Преименувайте директорията:
```bash
cd /path/to/wp-content/plugins/
mv trunk flexible-minimum-order
```
3. Активирайте плъгина отново

### 2. Плъгинът не се вижда в менюто

**Причина:** WordPress кешира информацията за плъгините.

**Решение:**
1. Деактивирайте плъгина
2. Активирайте го отново
3. Отидете в админ панела - менюто "WC Custom Min Order" трябва да се появи

### 3. Версията не се обновява

**Причина:** WordPress кешира plugin header информацията.

**Решение:**
1. Деактивирайте плъгина
2. Активирайте го отново
3. Версията ще се обнови

## Стъпки за правилна инсталация

1. **Уверете се, че плъгинът е в правилната директория:**
   - `wp-content/plugins/flexible-minimum-order/flexible-minimum-order.php`
2. **Деактивирайте плъгина** (ако е активен)
3. **Активирайте плъгина отново**
4. **Проверете админ менюто** - трябва да видите "WC Custom Min Order"
5. **Кликнете върху "Настройки"** до плъгина в списъка с плъгини
6. **Настройте минималната сума**

## Debug информация

Ако имате активиран WP_DEBUG, ще видите debug съобщения в error log файла:
- "WCMOA: Plugin initializing"
- "WCMOA: Loading settings page class"
- "WCMOA_Settings_Page initialized"
- "WCMOA: Adding admin menu"
- "WCMOA: Admin menu added"
- "WCMOA: Plugin initialization completed"

## Проверка на функционалността

1. Отидете в "WC Custom Min Order" в админ менюто
2. Активирайте checkbox-а "Активирай минимална сума"
3. Задайте минимална сума (например 25)
4. Запазете настройките
5. Тествайте в кошницата - трябва да видите съобщение ако сумата е под минимума
