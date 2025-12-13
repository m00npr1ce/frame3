# Space Dashboard - Космический дашборд данных

Распределённый монолит для сбора, хранения и визуализации данных о космических миссиях и событиях.

## Описание проекта

Проект представляет собой веб-приложение для мониторинга и визуализации космических данных из различных источников:
- Данные о Международной космической станции (МКС)
- Изображения и данные телескопа Джеймса Уэбба (JWST)
- Астрономические события (Astronomy API)
- Телеметрические данные из legacy-системы
- NASA OSDR (Open Science Data Repository)

## Архитектура системы

```
┌─────────────┐
│   Browser   │
└──────┬──────┘
       │ HTTP
       ▼
┌─────────────┐     ┌──────────────┐     ┌─────────────┐
│    Nginx    │────▶│   Laravel    │────▶│ PostgreSQL  │
│  (RateLimit)│     │    (PHP)     │     │  Database   │
└─────────────┘     └──────┬───────┘     └─────────────┘
                           │                  ▲
                           │ HTTP             │
                           ▼                  │
                    ┌─────────────┐          │
                    │  Rust API   │          │
                    │  (rust_iss) │──────────┘
                    └──────┬──────┘
                           │
                           ▼
                    ┌─────────────┐
                    │ External    │
                    │ APIs        │
                    └─────────────┘
                           ▲
                           │
                    ┌─────────────┐
                    │Pascal Legacy│
                    │  (CSV/XLSX) │
                    └─────────────┘
```

## Компоненты системы

### 1. Frontend (Laravel + Bootstrap)

**Маршруты и контексты:**
- `/dashboard` - главная страница с обзором всех модулей
- `/dashboard/iss` - данные МКС (положение, скорость, высота, графики)
- `/dashboard/jwst` - галерея изображений JWST с фильтрацией
- `/dashboard/astro` - астрономические события с фильтрацией
- `/telemetry` - таблица телеметрических данных (CSV/XLSX)
- `/osdr` - данные из NASA OSDR

**Возможности:**
- ✅ CSS-анимации (fade-in, shimmer эффекты)
- ✅ Темная космическая тема
- ✅ Гибкая фильтрация данных по столбцам
- ✅ Сортировка по возрастанию/убыванию
- ✅ Поиск с фильтрами по ключевым словам
- ✅ Раздельная логика для каждого бизнес-контекста

### 2. Backend (Laravel)

**Контроллеры:**
- `DashboardController` - главный контроллер дашборда
- `AstroController` - астрономические события
- `OsdrController` - NASA OSDR данные
- `ProxyController` - прокси к Rust API

**Валидация (FormRequest классы):**
- `AstroEventsRequest` - валидация координат и периода для астрономических событий
- `OsdrListRequest` - валидация параметров списка OSDR
- `UploadRequest` - валидация загружаемых файлов

**Безопасность:**
- Rate-Limit middleware (60 запросов/минуту для API)
- CSRF защита
- Санитизация входных данных

### 3. Rust API Service (rust_iss)

Сервис на Rust (Axum + SQLx) для сбора данных из внешних API:
- WhereTheISS.at API - данные МКС
- NASA OSDR API
- JWST API
- Периодический сбор данных с записью в PostgreSQL

**Порты:**
- `8081:3000` - REST API

### 4. Pascal Legacy Module

Legacy-модуль на Pascal, генерирующий телеметрические данные:
- Генерация CSV файлов с правильными типами данных:
  - Timestamp (ISO 8601 и Unix timestamp)
  - Логические блоки (ИСТИНА/ЛОЖЬ)
  - Числа в числовом формате
  - Строки в текстовом формате
- Генерация XLSX файлов с подстановкой значений
- Автоматическое копирование данных в PostgreSQL

**Конфигурация:**
- `GEN_PERIOD_SEC` - период генерации (по умолчанию 300 секунд)
- `CSV_OUT_DIR` - директория для CSV/XLSX файлов

### 5. PostgreSQL Database

База данных для хранения:
- `iss_fetch_log` - логи данных МКС
- `telemetry_legacy` - телеметрические данные
- `osdr_items` - данные NASA OSDR
- `cms_blocks` - CMS блоки контента

### 6. Redis Cache

Распределенное кеширование:
- Кеширование API-ответов (TTL 60 секунд)
- Снижение нагрузки на внешние API
- Улучшение производительности

### 7. Nginx Reverse Proxy

- Reverse proxy для PHP-FPM
- Rate-Limit для API эндпоинтов (10 req/s, burst 30)
- Статическая раздача файлов

**Порты:**
- `8080:80` - веб-интерфейс

## Технологический стек

- **Frontend**: Laravel 11, Blade, Bootstrap, Leaflet.js, Chart.js
- **Backend**: PHP 8.3, Laravel 11
- **API Service**: Rust, Axum, SQLx
- **Database**: PostgreSQL 16
- **Cache**: Redis 7
- **Web Server**: Nginx 1.27
- **Legacy**: Free Pascal
- **Containerization**: Docker, Docker Compose

## Установка и запуск

### Требования

- Docker и Docker Compose
- Git

### Быстрый старт

```bash
# Клонировать репозиторий
git clone <repository-url>
cd frame3

# Запустить все сервисы
docker compose up -d

# Проверить статус
docker compose ps

# Просмотр логов
docker compose logs -f
```

### Доступ к сервисам

- **Веб-интерфейс**: http://localhost:8080
- **Rust API**: http://localhost:8081
- **PostgreSQL**: localhost:5432
- **Redis**: localhost:6379

### Переменные окружения

Основные переменные настраиваются в `docker-compose.yml`:

- `ASTRO_APP_ID` / `ASTRO_APP_SECRET` - ключи Astronomy API
- `JWST_API_KEY` / `JWST_EMAIL` - ключи JWST API
- `NASA_API_KEY` / `NASA_API_URL` - ключи NASA API
- `FETCH_EVERY_SECONDS` - период обновления данных (по умолчанию 600)
- `PAS_LEGACY_PERIOD` - период генерации телеметрии (по умолчанию 300)

## Структура проекта

```
frame3/
├── db/
│   └── init.sql              # SQL схемы и начальные данные
├── services/
│   ├── php-web/              # Laravel приложение
│   │   ├── Dockerfile
│   │   ├── entrypoint.sh
│   │   ├── nginx.conf        # Конфигурация Nginx с Rate-Limit
│   │   └── laravel-patches/
│   │       ├── app/
│   │       │   ├── Http/
│   │       │   │   ├── Controllers/    # Контроллеры
│   │       │   │   ├── Requests/       # Классы валидации
│   │       │   │   └── Middleware/
│   │       │   └── Support/
│   │       ├── resources/views/         # Blade шаблоны
│   │       └── routes/web.php          # Маршруты
│   ├── rust-iss/             # Rust API сервис
│   │   ├── Dockerfile
│   │   ├── Cargo.toml
│   │   └── src/main.rs
│   └── pascal-legacy/        # Legacy генератор телеметрии
│       ├── Dockerfile
│       ├── legacy.pas        # Pascal код
│       └── run.sh
├── docker-compose.yml        # Оркестрация всех сервисов
└── Readme.md                 # Документация
```

## Основные возможности

### Фильтрация и поиск

Все дашборды поддерживают:
- ✅ Сортировку по любому столбцу (по возрастанию/убыванию)
- ✅ Фильтрацию по дате и времени
- ✅ Поиск по ключевым словам
- ✅ Комбинирование фильтров

### Визуализация данных

- Интерактивная карта МКС (Leaflet.js)
- Графики скорости и высоты (Chart.js)
- Галерея изображений JWST с прокруткой
- Таблица телеметрии с полной фильтрацией

### Производительность

- Redis кеширование API-запросов
- Rate-Limit защита от перегрузок
- Оптимизированные SQL-запросы
- Асинхронная загрузка данных

## Разработка

### Добавление новой функциональности

1. **Новый бизнес-контекст**: добавить маршрут в `routes/web.php`
2. **Новый контроллер**: создать в `app/Http/Controllers/`
3. **Валидация**: создать класс в `app/Http/Requests/`
4. **Представление**: добавить Blade шаблон в `resources/views/`

### Миграции базы данных

```bash
docker compose exec php php artisan migrate
```

### Очистка кеша

```bash
docker compose exec php php artisan cache:clear
docker compose exec php php artisan config:clear
docker compose exec php php artisan route:clear
```

## Безопасность

- ✅ Rate-Limit на уровне Nginx и Laravel
- ✅ CSRF защита для всех форм
- ✅ Валидация всех входных данных через FormRequest
- ✅ Защита от SQL-инъекций (использование параметризованных запросов)
- ✅ Защита от XSS (Blade автоматически экранирует)
- ✅ Секреты в переменных окружения (не в коде)

## Лицензия

Проект разработан для компании "Кассиопея".

## Контакты

Для вопросов и предложений обращайтесь к команде разработки.
