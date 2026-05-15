# CLAUDE.md — Woo Category Descriptions Importer

**Плагин:** Woo Category Descriptions Importer | **Версия:** 1.0.0  
**Namespace:** `WCDI\`  
**Локация:** `wp-content/plugins/woo-category-descriptions-importer/`

---

## Назначение

Массовая загрузка SEO-описаний в категории WooCommerce через CSV-файл. Загрузка и обработка идут через AJAX — страница не перезагружается, результат выводится построчно.

---

## Структура

```
woo-category-descriptions-importer.php   ← точка входа, WCDI\Plugin::instance()
includes/
    class-plugin.php        ← Singleton, подключает все части
    class-admin-page.php    ← страница в админке (меню + форма загрузки)
    class-ajax-handler.php  ← wp_ajax: принимает файл, запускает Importer
    class-assets.php        ← enqueue JS/CSS только на странице плагина
    class-importer.php      ← основная логика парсинга CSV и обновления категорий
assets/
    js/    ← AJAX-логика загрузки и отображения лога
    css/   ← стили страницы
```

---

## Формат CSV

Разделитель — точка с запятой `;`. Первая строка — заголовок (пропускается).

```
slug;description
krovlya;"<p>Описание категории...</p>"
```

- Поддерживается UTF-8 BOM
- Описание может содержать HTML и переносы строк (`\n` → реальный перенос)
- Если в описании есть `;`, вся строка должна быть в кавычках

---

## Ключевые моменты

- Обновление идёт напрямую через `$wpdb->update(wp_term_taxonomy)` — минуя `wp_update_term()`, чтобы WooCommerce-хуки не затирали HTML в описании
- После обновления вызывается `clean_term_cache($term_id)` для сброса кеша
- Между строками пауза `usleep(30000)` (30 мс) чтобы не перегружать базу
- После обработки загруженный файл удаляется с сервера (`@unlink`)
- Если категория не найдена по slug — фиксируется в лог как ошибка, обработка продолжается
