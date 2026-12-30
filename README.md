# 🚀 Symfony Contact API

Backend-проект на Symfony 7.4 / PHP 8.4, реализующий REST API для обработки сообщений формы обратной связи.

В проекте реализованы:
- валидация входных данных через DTO и Symfony Validator;
- модерация сообщений через Hugging Face API;
- сохранение данных через Doctrine ORM;
- асинхронная отправка email через Symfony Messenger;
- rate limiting;
- API-key-авторизация админских эндпоинтов;
- HTTP-логирование;
- OpenAPI-документация (JSON, `/api/doc.json`);
- Docker-окружения для разработки и production.

---

## 📋 Содержание

- [Возможности](#-возможности)
- [Технологический стек](#-технологический-стек)
- [Архитектура проекта](#-архитектура-проекта)
- [Тестирование](#-тестирование)
- [Структура проекта](#-структура-проекта)
- [Требования](#-требования)
- [Быстрый старт (разработка)](#-быстрый-старт-разработка)
- [Развёртывание в production](#-развёртывание-в-production)
- [API-документация](#-api-документация)
- [Админская авторизация (API-key)](#-админская-авторизация-api-key)
- [Переменные окружения](#-переменные-окружения)
- [Логирование](#-логирование)
- [Engineering decisions](#-engineering-decisions)
- [Лицензия](#-лицензия)

---

## ✨ Возможности

- **📨 API формы обратной связи** — endpoint `POST /api/contact` для приёма сообщений от пользователей (имя, телефон, email, комментарий).
- **🔎 API чтения сообщений** — `MessageController` и `MessageQueryService` предоставляют поиск сообщений по email, IP и комментарию, получение последних сообщений и подсчёт количества за период.
- **🗑️ Удаление сообщений** — `DELETE /api/messages/{id}` удаляет сообщение по ID. Доступно только администратору.
- **🔐 API-key-авторизация** — админские эндпоинты защищены Bearer-ключом. Публичными остаются только `POST /api/contact` и `GET /api/doc.json`.
- **🛡️ Модерация через Huggingface AI** — каждое сообщение проверяется через Huggingface API на наличие нежелательного контента (насилие, оскорбления, спам и т.д.).
- **📧 Асинхронные уведомления** — после сохранения сообщения асинхронно отправляются два email: владельцу сайта и копия отправителю. Используется Symfony Messenger с транспортом на базе Doctrine (MySQL).
- **⏱️ Rate Limiting** — защита API от злоупотреблений: не более 1 запроса в минуту с одного IP.
- **📝 Валидация данных** — строгая валидация всех полей сообщения через DTO и Symfony Validator.
- **📊 Логирование запросов** — все входящие запросы и исходящие ответы логируются в отдельный файл `requests.log` через кастомный event listener.
- **📖 API-документация** — автоматически генерируемая OpenAPI-спецификация через NelmioApiDocBundle (JSON доступен по `/api/doc.json`).
- **🐳 Полная Docker-инфраструктура** — разработка и production через Docker Compose, FrankenPHP + Caddy в качестве веб-сервера, MySQL 8, Mailpit для тестирования почты.

---

## 🧰 Технологический стек

| Компонент | Технология |
|---|---|
| **Язык** | PHP 8.4 |
| **Фреймворк** | Symfony 7.4 |
| **Веб-сервер** | FrankenPHP (Caddy) |
| **База данных** | MySQL 8 |
| **ORM** | Doctrine 3 |
| **Модерация** | Huggingface API |
| **Очереди** | Symfony Messenger (Doctrine transport) |
| **Отправка почты** | Symfony Mailer (SMTP Яндекс) |
| **Rate Limiting** | Symfony Rate Limiter (Token Bucket) |
| **Логирование** | Monolog |
| **API-документация** | NelmioApiDocBundle (OpenAPI JSON) |
| **Контейнеризация** | Docker + Docker Compose |

---

## 🏗️ Архитектура проекта

### Схема обработки запроса

```
POST /api/contact
        │
        ▼
┌──────────────────┐
│ ContactController│  ← принимает JSON-запрос
│  ├─ Заполнение DTO│  ← поля из JSON, IP и User-Agent из запроса
│  ├─ Валидация DTO│  ← Symfony Validator (not blank, email, regex)
└────────┬─────────┘
         │
         ▼
┌──────────────────┐
│RateLimiterService│  ← проверка лимита по IP (не более 1/мин)
└────────┬─────────┘
         │ OK
         ▼
┌──────────────────┐
│  MessageService  │
│  ├─ Модерация    │  ← запрос к Huggingface AI
│  ├─ Сохранение   │  ← запись в таблицу message (Doctrine)
│  └─ Отправка в   │  ← dispatch async message
│     очередь      │
└────────┬─────────┘
         │ (асинхронно)
         ▼
┌──────────────────┐
│NotificationHandler│  ← обрабатывает сообщение из очереди
│  ├─ Email владельцу│
│  └─ Копия отправителю│
└──────────────────┘
```

### Схема чтения сообщений

```
GET /api/messages/*
        │
        ▼
┌──────────────────┐
│ MessageController│  ← принимает query-параметры
└────────┬─────────┘
         │
         ▼
┌──────────────────┐
│MessageQueryService│  ← валидация параметров и выборка
└────────┬─────────┘
         │
         ▼
┌──────────────────┐
│ MessageRepository│  ← Doctrine: findBy / QueryBuilder
└──────────────────┘
```

### ER-диаграмма таблицы `message`

| Поле | Тип | Описание |
|---|---|---|
| `id` | INT AUTO_INCREMENT | Первичный ключ |
| `name` | VARCHAR(40) | Имя отправителя |
| `email` | VARCHAR(100) | Email отправителя |
| `phone` | VARCHAR(20) | Телефон |
| `ip` | VARCHAR(45) | IP-адрес отправителя |
| `user_agent` | VARCHAR(500) | User-Agent браузера |
| `comment` | VARCHAR(255) | Текст сообщения |
| `status` | VARCHAR(20) | Статус обработки сообщения (`new`, `moderated`, `notified`, `rejected`) |
| `created_at` | DATETIME | Дата создания |
| `updated_at` | DATETIME | Дата обновления |

### Жизненный цикл сообщения

Статус сообщения — единый источник истины. Вместо флага `notification_sent` сущность `Message` хранит enum `App\Enum\MessageStatus`:

| Статус | Значение | Описание |
|---|---|---|
| `New` | `new` | Сообщение создано и ещё не проверено модерацией |
| `Moderated` | `moderated` | Модерация пройдена, сообщение сохранено и ожидает уведомления |
| `Notified` | `notified` | Уведомления отправлены |
| `Rejected` | `rejected` | Модерация отклонила сообщение |

Переходы состояний выполняются только через методы агрегата `Message`, а не через публичные сеттеры:

```text
New ──approve()──► Moderated ──markAsNotified()──► Notified
 │
 └──reject()──► Rejected
```

Правила:

* `approve()` и `reject()` допустимы только из состояния `New`, иначе выбрасывается `MessageAlreadyProcessedException`;
* `markAsNotified()` допустим только из состояния `Moderated`, иначе выбрасывается `MessageNotModeratedException` (для `Rejected`/`New`) или `MessageAlreadyProcessedException` (для `Notified`);
* повторная обработка уже обработанного сообщения запрещена;
* **отклонённые сообщения не сохраняются в БД**: `MessageService` переводит сообщение в `Rejected` в памяти, выбрасывает `MessageRejectedException`, и `persist()`/`flush()` не вызываются. Поэтому статус `rejected` не встречается в таблице `message`.

Доменные исключения не зависят от HTTP. Они маппятся в HTTP-ответы в `ExceptionListener`:

| Исключение | HTTP-статус |
|---|---|
| `MessageRejectedException` | `422 Unprocessable Entity` |
| `MessageNotModeratedException` | `409 Conflict` |
| `MessageAlreadyProcessedException` | `409 Conflict` |

---
## 🧪 Тестирование

Проект покрыт PHPUnit-тестами для ключевой бизнес-логики, HTTP-слоя и инфраструктурных компонентов.

Тесты проверяют:

* `ContactController` — обработку HTTP-запросов и ответы API;
* `MessageController` — маршруты чтения и удаления, query-параметры, JSON-ответы и проброс исключений сервиса;
* `MessageApiSecurityTest` — реальный firewall: `401` без ключа и с неверным ключом, `200` с валидным ключом, `204`/`404` для удаления, публичный `POST /api/contact`, CORS и OpenAPI;
* `ApiKeyHandler` — проверку ключа, SHA-256 хеша и ошибок аутентификации;
* `GenerateApiKeyCommand` — генерацию ключа и соответствующего хеша;
* `MessageQueryService` — валидацию параметров чтения, работу с репозиторием и `QueryBuilder`;
* `Message` — доменную логику: статусы и правила переходов `approve()`, `reject()`, `markAsNotified()`;
* `ExceptionListener` — обработку HTTP-, доменных и серверных ошибок, debug/prod поведение;
* `HuggingFaceModerationService` — реализацию контракта `ModerationServiceInterface` и взаимодействие с HuggingFace API; платформа инжектится как `PlatformInterface`, поэтому в тестах она мокается без Reflection;
* `MessageDto` — валидацию входных данных;
* `MessageService` — модерацию через `ModerationServiceInterface`, сохранение только разрешённых сообщений, отправку уведомлений и удаление сообщений;
* `NotificationHandler` — обработку асинхронных уведомлений и перевод сообщения в `Notified`;
* `RateLimiterService` — ограничение частоты запросов;
* `RequestLoggerListener` — логирование входящих запросов и исходящих ответов.

### Тесты чтения сообщений

Тесты чтения разделены по уровням:

| Файл | Что мокается | Что проверяется |
|---|---|---|
| `tests/MessageControllerTest.php` | `MessageQueryService`, `MessageService` | маршруты `GET /api/messages/*` и `DELETE /api/messages/{id}`, извлечение query-параметров, приведение `limit` к `int`, формат JSON, `204 No Content` и проброс исключений сервиса |
| `tests/MessageQueryServiceTest.php` | `MessageRepository` | валидация email, IPv4/IPv6, `limit`, периода дат и комментария; вызовы `findBy()` и `QueryBuilder`; приведение `COUNT` к `int` |

`MessageControllerTest` проверяет успешные ответы и проброс `UnprocessableEntityHttpException` из сервиса. Отдельно покрыт случай отсутствующего query-параметра: контроллер передаёт `null`, а сервис с сигнатурой `?string` выбрасывает `422`, а не `TypeError`. Для `DELETE` проверяются `204` и проброс `NotFoundHttpException` из `MessageService`.

`MessageQueryServiceTest` проверяет:

* `findByEmail()` — валидный email, `null`, пустую строку, невалидный формат и длину больше 100 символов;
* `findByIp()` — IPv4, IPv6, `null`, пустую строку и невалидный IP;
* `findLatest()` — значение по умолчанию 50, явно заданный `limit`, границы 1 и 100, некорректные значения;
* `countByCreatedAtBetween()` — корректный период, одинаковые даты, пустые/невалидные даты и `from > to`;
* `findByComment()` — частичный поиск через `LIKE`, сортировку по `createdAt DESC`, граничную длину 255 и пустые значения.

### Тесты доменной логики и обработки ошибок

`tests/MessageTest.php` проверяет жизненный цикл `Message` без БД и моков:

* новое сообщение создаётся в статусе `New`;
* `approve()` переводит `New → Moderated`;
* `reject()` переводит `New → Rejected`;
* `markAsNotified()` переводит `Moderated → Notified`;
* `markAsNotified()` для `New` и `Rejected` бросает `MessageNotModeratedException`;
* повторные `approve()`, `reject()` и `markAsNotified()` бросают `MessageAlreadyProcessedException`;
* после `Notified` нельзя снова вызвать `approve()` или `reject()`.

`tests/MessageServiceTest.php` дополнительно проверяет, что при отклонённой модерации выбрасывается `MessageRejectedException`, а `persist()`, `flush()` и `dispatch()` не вызываются. Для удаления проверяется вызов `remove()` + `flush()` и `404`, если сообщение не найдено.

`tests/NotificationHandlerTest.php` проверяет, что после отправки писем сообщение переходит в `MessageStatus::Notified`.

`tests/ExceptionListenerTest.php` проверяет маппинг доменных исключений:

| Исключение | Ожидаемый HTTP-статус |
|---|---|
| `MessageRejectedException` | `422` |
| `MessageNotModeratedException` | `409` |
| `MessageAlreadyProcessedException` | `409` |

Для всех трёх случаев дополнительно проверяется тело ответа `{"error": "..."}`.

### Тесты безопасности

`tests/MessageApiSecurityTest.php` проходит через реальный firewall и проверяет:

* `401` и JSON `{"error":"Unauthorized"}` без ключа;
* `401` с неверным ключом;
* `200` с валидным ключом;
* `401` для `DELETE /api/messages/{id}` без ключа;
* `204` при удалении с валидным ключом;
* `404` при удалении несуществующего сообщения;
* отказ при передаче ключа в query-параметре;
* публичный доступ к `POST /api/contact`;
* публичный доступ к `GET /api/doc.json`;
* прохождение CORS preflight.

`tests/Security/ApiKeyHandlerTest.php` проверяет сам handler: корректный ключ, неверный ключ, пустой хеш, некорректный формат хеша и отсутствие ключа в тексте исключения.

`tests/Command/GenerateApiKeyCommandTest.php` проверяет формат ключа и совпадение SHA-256 хеша.

Тестовый ключ `test-admin-key` и его хеш задаются только в `config/services_test.yaml`. Реальный ключ из `.env.local` в тестах не используется.

Запуск всех тестов:

```bash
php bin/phpunit
```

---

## 📁 Структура проекта

```
internet_labs/
├── .env                        # Переменные окружения (не для production-секретов)
├── .env.dev                    # Dev-специфичные переменные (APP_SECRET)
├── compose.yaml                # Базовый Docker Compose
├── compose.override.yaml       # Dev-оверрайд (монтирование томов, Mailpit, Xdebug)
├── compose.prod.yaml           # Production-оверрайд
├── Dockerfile                  # Многоэтапная сборка FrankenPHP (base/dev/prod)
├── frankenphp/
│   ├── Caddyfile               # Конфигурация Caddy веб-сервера
│   ├── worker.Caddyfile        # Конфигурация FrankenPHP worker-режима (production)
│   ├── docker-entrypoint.sh    # Точка входа контейнера
│   └── conf.d/
│       ├── 10-app.ini          # Общие PHP-настройки
│       ├── 20-app.dev.ini      # Dev PHP-настройки (Xdebug)
│       └── 20-app.prod.ini     # Production PHP-настройки (opcache)
├── config/
│   ├── services.yaml           # DI-контейнер: общие сервисы
│   ├── services_test.yaml      # Тестовые переопределения (ключ, public-сервис)
│   ├── routes.yaml             # Роутинг контроллеров
│   ├── bundles.php             # Регистрация бандлов
│   └── packages/
│       ├── ai_hugging_face_platform.yaml # AI Bundle: платформа Hugging Face (API-ключ)
│       ├── doctrine.yaml       # Конфигурация Doctrine ORM
│       ├── doctrine_migrations.yaml
│       ├── framework.yaml      # Symfony Framework
│       ├── messenger.yaml      # Symfony Messenger (async транспорт)
│       ├── monolog.yaml        # Логирование (каналы, хендлеры)
│       ├── nelmio_api_doc.yaml # OpenAPI-документация
│       ├── rate_limiter.yaml   # Rate Limiter (token_bucket: 1/мин)
│       ├── security.yaml       # Firewall API-key и access_control
│       ├── validator.yaml      # Symfony Validator
│       └── mailer.yaml         # Mailer (SMTP)
├── migrations/
│   ├── Version20260728144630.php  # Создание таблицы message
│   └── Version20261209120000.php  # Замена notification_sent на status
├── public/
│   └── index.php               # Фронт-контроллер
├── src/
│   ├── Kernel.php              # Ядро приложения
│   ├── Command/
│   │   └── GenerateApiKeyCommand.php # Генерация API-ключа и SHA-256 хеша
│   ├── Controller/
│   │   ├── ContactController.php   # Контроллер формы обратной связи
│   │   └── MessageController.php   # Чтение и удаление сообщений
│   ├── DTO/
│   │   ├── MessageDto.php          # DTO с валидацией полей сообщения
│   │   └──  ModerateMessageDto.php  # DTO результата модерации Hugging Face
│   ├── Entity/
│   │   └── Message.php             # Сущность Doctrine (таблица message) с бизнес-методами
│   ├── Enum/
│   │   └── MessageStatus.php       # Статусы сообщения: New, Moderated, Notified, Rejected
│   ├── Exception/
│   │   ├── MessageAlreadyProcessedException.php
│   │   ├── MessageNotModeratedException.php
│   │   └── MessageRejectedException.php
│   ├── EventListener/
│   │   └── RequestLoggerListener.php  # Логирование входящих/исходящих запросов
│   ├── Message/
│   │   └── Notification.php        # Класс асинхронного сообщения Messenger
│   ├── MessageHandler/
│   │   └── NotificationHandler.php # Обработчик: отправка email-уведомлений
│   ├── Repository/
│   │   └── MessageRepository.php   # Репозиторий Doctrine
│   ├── Security/
│   │   ├── ApiKeyHandler.php
│   │   ├── ApiKeyAuthenticationEntryPoint.php
│   │   ├── ApiKeyAuthenticationFailureHandler.php
│   │   └── ApiKeyAccessDeniedHandler.php
│   └── Service/
│       ├── MessageService.php               # Бизнес-логика: модерация, сохранение, удаление
│       ├── MessageQueryService.php          # Чтение сообщений: поиск, последние, count
│       ├── ModerationServiceInterface.php   # Контракт модерации
│       ├── HuggingFaceModerationService.php # Адаптер к HuggingFace API (зависит от PlatformInterface)
│       └── RateLimiterService.php           # Сервис rate limiting
└── tests/
    ├── Command/
    │   └── GenerateApiKeyCommandTest.php
    ├── Security/
    │   └── ApiKeyHandlerTest.php
    ├── MessageApiSecurityTest.php     # Тесты firewall и API-key
    ├── MessageControllerTest.php      # Тесты HTTP-слоя чтения сообщений
    ├── MessageQueryServiceTest.php    # Тесты MessageQueryService
    ├── MessageTest.php                # Тесты доменной логики статусов Message
    └── ...                            # Остальные тесты проекта

```

---

## 📌 Требования

- **Docker** и **Docker Compose** (рекомендуется Docker Desktop или Docker Engine 24+)
- **Git**
- Свободные порты:
  - `8080` (HTTP)
  - `8443` (HTTPS/HTTP3)
  - `9306` (MySQL, только если нужен внешний доступ)
- **API-ключ HuggingFace AI** (для работы модерации сообщений)
- **Админский API-ключ** и его SHA-256 хеш в `ADMIN_API_KEY_HASH` (для защищённых эндпоинтов)

---

## 🚀 Быстрый старт (разработка)

### 1. Клонирование репозитория

```bash
git clone https://github.com/DenisSv76/internet_labs.git
cd internet_labs
```

### 2. Настройка переменных окружения

⚠️ Важно: реальные API-ключи, пароли и другие секреты(например HUGGINGFACE_API_KEY и MAILER_DSN) не хранятся в `.env`.

Скопируйте и отредактируйте `.env` файл:

```bash
cp .env .env.local
```

Укажите в `.env.local` актуальные значения:

```ini
# HuggingFace API ключ (обязательно!)
HUGGINGFACE_API_KEY="hf_ваш-ключ"

# Email владельца для получения уведомлений
MY_EMAIL=ваша@почта(замените на свою почту!)

# Настройки почтового сервера (SMTP Mail.ru или другой)
MAILER_DSN=smtp://user@mail.ru:password@smtp.mail.ru:465?encryption=ssl

# Секретный ключ приложения
APP_SECRET=ваш_сгенерированный_секрет

# SHA-256 хеш админского API-ключа для защищённых эндпоинтов
# Сгенерировать: docker compose exec php bin/console app:api-key:generate
ADMIN_API_KEY_HASH=ваш_sha256_хеш

# Настройки MySQL (опционально, есть значения по умолчанию)
MYSQL_ROOT_PASSWORD=root
MYSQL_USER=user
MYSQL_PASSWORD=user
MYSQL_DATABASE=landing
```

> ⚠️ **Важно**: файл `.env.local` не коммитится в Git (он в `.gitignore`). Используйте его для хранения чувствительных данных.

После запуска контейнеров (шаг 3) сгенерируйте админский ключ и добавьте его хеш в `.env.local`:

```bash
docker compose exec php bin/console app:api-key:generate
```

Подробнее — в разделе [Админская авторизация (API-key)](#-админская-авторизация-api-key).

### 3. Запуск Docker-контейнеров

```bash
# Сборка и запуск в режиме разработки
docker compose up -d --build
```

Процесс запуска:
1. Сборка образа `frankenphp_dev` (PHP 8.4 + Xdebug + Composer)
2. Запуск контейнера MySQL 8
3. Запуск контейнера Mailpit (SMTP-перехватчик для тестирования писем)
4. Запуск контейнера FrankenPHP с Caddy

### 4. Применение миграций базы данных

```bash
# Применить миграции Doctrine
docker compose exec php bin/console doctrine:migrations:migrate --no-interaction
```

### 5. Очистка кэша (при необходимости)

```bash
docker compose exec php bin/console cache:clear
```

### 6. Проверка работоспособности

```bash
# Проверка API — отправка тестового сообщения
curl -X POST http://localhost:8080/api/contact \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Иван",
    "phone": "+79991234567",
    "email": "ivan@example.com",
    "comment": "Тестовое сообщение"
  }'
```

Ожидаемый ответ (успех):
```json
{"message_id": 1}
```

Проверка защищённого эндпоинта:

```bash
export ADMIN_API_KEY='ak_...'

curl -H "Authorization: Bearer $ADMIN_API_KEY" \
  http://localhost:8080/api/messages/latest
```

Также доступна [Postman-коллекция](postman/collection.json) с готовыми примерами всех сценариев (успех, ошибки валидации, модерация, rate limit).

### 7. Полезные команды для разработки

```bash
# Просмотр логов приложения
docker compose logs -f php

# Зайти в контейнер PHP
docker compose exec php bash

# Проверка почты в Mailpit (интерфейс доступен на порту 8025)
# Откройте в браузере: http://localhost:8025

# Просмотр логов воркера очередей
docker compose logs -f worker

# Просмотр статуса очередей
docker compose exec php bin/console messenger:stats
```

---

## 🏭 Развёртывание в production

### 1. Подготовка

Создайте файл `.env.local` на сервере с production-настройками:

```ini
APP_ENV=prod
APP_SECRET=<сгенерированный-секрет>
ADMIN_API_KEY_HASH=<sha256-хеш-админского-ключа>
HUGGINGFACE_API_KEY="sk-ваш-продакшн-ключ"
MY_EMAIL=ваша@почта(замените на свою почту!)
MAILER_DSN=smtp://ваша@почта:пароль@smtp.ваша@почта:465?encryption=ssl(замените на подключение к своей почте)
```

### 2. Запуск

```bash
# Сборка production-образа и запуск
docker compose -f compose.yaml -f compose.prod.yaml up -d --build
```

### 3. Применение миграций

```bash
docker compose exec php bin/console doctrine:migrations:migrate --no-interaction
```

### 4. Воркер очередей

Сервис `worker` уже определён в [`compose.yaml`](compose.yaml) и запускается автоматически вместе с остальными контейнерами:

```bash
docker compose up -d   # worker стартует автоматически
```

Проверить, что воркер работает:

```bash
docker compose logs worker
```

Никаких дополнительных действий для обработки очереди не требуется ни в dev, ни в production.

### Отличия production-окружения

| Параметр | Dev | Production |
|---|---|---|
| **PHP-образ** | `frankenphp_dev` | `frankenphp_prod` |
| **OPcache** | Выключен | Включен (opcache.validate_timestamps=0) |
| **FrankenPHP режим** | Обычный + `--watch` | Worker-режим |
| **Xdebug** | Доступен | Отсутствует |
| **Логи** | `var/log/dev.log` | `stderr` (JSON-формат) |
| **Mailpit** | Да (порт 8025) | Нет (реальный SMTP) |
| **Монтирование кода** | Да (bind mount) | Нет (скопирован в образ) |
| **Composer** | dev-зависимости | Только production |

---

## 📖 API-документация

После запуска проекта OpenAPI-спецификация доступна в JSON:

```text
http://localhost:8080/api/doc.json
```

> Swagger UI в текущей конфигурации не включён: маршрут `app.swagger_ui` закомментирован, а `twig`/`asset` не установлены. JSON можно открыть в браузере или импортировать в Postman, Insomnia или Redoc.

### Endpoints

#### `POST /api/contact`

Отправка сообщения через форму обратной связи.

**Тело запроса** (JSON):

```json
{
  "name": "Иван",
  "phone": "+79991234567",
  "email": "ivan@example.com",
  "comment": "Текст сообщения..."
}
```

| Поле | Тип | Обязательное | Ограничения |
|---|---|---|---|
| `name` | string | ✅ | 2-40 символов |
| `phone` | string | ✅ | До 20 символов, формат: `+`, цифры, пробелы, `-`, `()`, от 7 до 20 знаков |
| `email` | string | ✅ | Валидный email, до 100 символов |
| `comment` | string | ✅ | 1-255 символов |

**Успешный ответ** (200 OK):
```json
{
  "message_id": 42
}
```

**Ошибка валидации** (422 Unprocessable Entity):
```json
{
  "error": "There are errors ..."
}
```

**Сообщение не прошло модерацию** (422 Unprocessable Entity):
```json
{
  "error": "Ваше сообщение неприемлемо по следующей причине: Обнаружены нарушения в категориях: hate, harassment"
}
```

Отклонённое сообщение не сохраняется в БД и не ставится в очередь на уведомление.

**Превышен лимит запросов** (429 Too Many Requests):
```json
{
  "error": "Слишком много запросов"
}
```

### Чтение сообщений

Эндпоинты `MessageController` работают с сохранёнными сообщениями. Все методы, кроме `DELETE`, отвечают JSON. Списки сортируются по `createdAt DESC`.

> 🔐 Админские эндпоинты (`GET` и `DELETE`) защищены API-key и требуют `ROLE_ADMIN`. Публичными остаются `POST /api/contact` и `GET /api/doc.json`. Подробнее — в разделе [Админская авторизация (API-key)](#-админская-авторизация-api-key).

| Метод контроллера | HTTP-запрос | Параметры | Доступ |
|---|---|---|---|
| `findByEmail()` | `GET /api/messages/by-email` | `email` — обязательный, валидный email | `ROLE_ADMIN` |
| `findByIp()` | `GET /api/messages/by-ip` | `ip` — обязательный, валидный IPv4/IPv6 | `ROLE_ADMIN` |
| `findLatest()` | `GET /api/messages/latest` | `limit` — необязательный, целое число от 1 до 100, по умолчанию 50 | `ROLE_ADMIN` |
| `countByCreatedAtBetween()` | `GET /api/messages/count` | `from`, `to` — обязательные даты | `ROLE_ADMIN` |
| `findByComment()` | `GET /api/messages/by-comment` | `comment` — обязательный, до 255 символов | `ROLE_ADMIN` |
| `delete()` | `DELETE /api/messages/{id}` | `id` — целое число в пути | `ROLE_ADMIN` |

Все примеры ниже требуют заголовок `Authorization: Bearer <key>`.

#### Поиск по email

```http
GET /api/messages/by-email?email=ivan@example.com
Authorization: Bearer ak_...
```

Возвращает массив сообщений с указанным email.

#### Поиск по IP

```http
GET /api/messages/by-ip?ip=192.168.1.100
```

Возвращает массив сообщений с указанным IP.

#### Последние сообщения

```http
GET /api/messages/latest?limit=10
```

Возвращает последние `limit` сообщений. Если `limit` не передан, используется 50. Допустимый диапазон — от 1 до 100.

#### Количество сообщений за период

```http
GET /api/messages/count?from=2026-01-01T00:00:00%2B00:00&to=2026-12-31T23:59:59%2B00:00
```

Период включительный: учитываются сообщения с `createdAt >= from` и `createdAt <= to`.

Ответ:

```json
{
  "count": 42
}
```

#### Поиск по комментарию

```http
GET /api/messages/by-comment?comment=доставка
```

Поиск частичный: используется `LIKE %comment%`, поэтому находятся сообщения, в комментарии которых встречается указанная строка.

#### Удаление сообщения

```http
DELETE /api/messages/42
Authorization: Bearer ak_...
```

Удаляет сообщение по ID. Успешный ответ — `204 No Content` без тела.

Если сообщения нет:

```http
HTTP/1.1 404 Not Found

{"error":"Сообщение не найдено."}
```

Если `id` не является целым числом, маршрут не совпадает и возвращается `404`.

### Формат ответа для списков

Эндпоинты `by-email`, `by-ip`, `latest` и `by-comment` возвращают массив сообщений:

```json
[
  {
    "id": 1,
    "name": "Иван",
    "email": "ivan@example.com",
    "phone": "+79991234567",
    "ip": "192.168.1.100",
    "userAgent": "Mozilla/5.0",
    "comment": "Текст сообщения",
    "status": "notified",
    "notificationSent": true,
    "createdAt": "2026-01-01T10:00:00+00:00",
    "updatedAt": "2026-01-01T10:00:00+00:00"
  }
]
```

Поле `status` содержит одно из значений `new`, `moderated`, `notified` или `rejected`. Поле `notificationSent` оставлено для обратной совместимости и является вычисляемым: оно возвращает `true` только при `status = notified`. В БД такие сообщения не попадают со статусом `rejected`, так как отклонённые сообщения не сохраняются.

### Ошибки чтения

Некорректные параметры возвращают `422 Unprocessable Entity`:

```json
{
  "error": "Некорректный формат email."
}
```

Возможные ошибки:

- пустой или некорректный `email`;
- пустой или некорректный `ip`;
- `limit` вне диапазона 1–100;
- отсутствующая или некорректная дата `from`/`to`;
- `from` больше `to`;
- пустой комментарий или комментарий длиннее 255 символов.

Без заголовка `Authorization` или с неверным ключом возвращается `401 Unauthorized`:

```json
{
  "error": "Unauthorized"
}
```

При недостатке прав возвращается `403 Forbidden`:

```json
{
  "error": "Forbidden"
}
```

Rate limiting применяется только к `POST /api/contact`.

---

## 🔐 Админская авторизация (API-key)

### Какие маршруты защищены

| Маршрут | Доступ |
|---|---|
| `POST /api/contact` | публичный |
| `GET /api/doc.json` | публичный |
| `GET /api/messages/*` | `ROLE_ADMIN` |
| `DELETE /api/messages/{id}` | `ROLE_ADMIN` |

Ключ передаётся только в заголовке:

```http
Authorization: Bearer ak_...
```

Передача ключа в query-параметре (`?access_token=...`) не поддерживается.

### Как устроено

* один админ и один активный ключ;
* в конфиге хранится только SHA-256 хеш ключа;
* сравнение выполняется через `hash_equals`;
* после проверки создаётся security-пользователь `admin` с ролью `ROLE_ADMIN`;
* API остаётся stateless: без сессий и cookie.

### Генерация ключа

```bash
php bin/console app:api-key:generate
```

В Docker:

```bash
docker compose exec php bin/console app:api-key:generate
```

Команда выводит сырой ключ и готовую строку:

```text
API-ключ (показывается один раз):
ak_...

Добавь в .env.local:
ADMIN_API_KEY_HASH=...
```

Сырой ключ передайте админу через менеджер паролей или другой защищённый канал. В `.env.local` или секрет-менеджер положите только хеш. После изменения env перезапустите приложение.

### Использование

```bash
export ADMIN_API_KEY='ak_...'

curl -H "Authorization: Bearer $ADMIN_API_KEY" \
  http://localhost:8080/api/messages/latest
```

В Postman или Insomnia выберите тип авторизации `Bearer Token`.

### Ответы

Без ключа:

```http
HTTP/1.1 401 Unauthorized
WWW-Authenticate: Bearer

{"error":"Unauthorized"}
```

С неверным ключом возвращается такой же `401`, чтобы нельзя было определить, существует ли ключ.

Если ключ валиден, но роли не хватает, возвращается `403`:

```json
{
  "error": "Forbidden"
}
```

Сейчас у единственного ключа всегда `ROLE_ADMIN`, поэтому `403` — задел на будущие роли.

### Ротация

Так как админ один, ротация выполняется вручную:

1. Сгенерируйте новый ключ.
2. Замените `ADMIN_API_KEY_HASH` в `.env.local` или секрет-менеджере.
3. Перезапустите приложение.
4. Передайте новый ключ админу.
5. Старый ключ сразу перестаёт работать.

Короткое окно переключения допустимо. При утечке ключ нужно заменить немедленно.

### Ограничения

* нет автоматического срока действия;
* нет отзыва отдельного ключа без изменения env и перезапуска;
* нет истории использования;
* один админ и один ключ.

Следующий шаг — вынести ключи в БД с `expires_at`, `revoked_at` и `last_used_at` (Путь A).

### Требования безопасности

* только HTTPS;
* не передавать ключ в query-параметре;
* не логировать заголовок `Authorization`;
* не коммитить `.env.local`;
* не встраивать статический ключ в браузерную SPA;
* ротировать ключ раз в 90 дней и немедленно при утечке.

### Тесты

```bash
php bin/phpunit
```

Функциональные тесты проверяют `401` без ключа, `401` с неверным ключом, `200` с валидным ключом, `204`/`404` для `DELETE`, публичный `POST /api/contact`, CORS preflight и доступность `/api/doc.json`.

---

## 🔧 Переменные окружения

### Основные

| Переменная | Описание                              | По умолчанию |
|---|---------------------------------------|---|
| `APP_ENV` | Окружение (`dev` / `prod` / `test`)   | `dev` |
| `APP_SECRET` | Секретный ключ приложения             | — (обязательно) |
| `HUGGINGFACE_API_KEY` | API-ключ HuggingFace для модерации (AI Bundle) | — (обязательно) |
| `MY_EMAIL` | Email для получения уведомлений       | — (обязательно) |
| `ADMIN_API_KEY_HASH` | SHA-256 хеш админского API-ключа      | — (нужен для защищённых ручек) |

### База данных

| Переменная | Описание | По умолчанию |
|---|---|---|
| `MYSQL_ROOT_PASSWORD` | Пароль root MySQL | `root` |
| `MYSQL_USER` | Пользователь MySQL | `user` |
| `MYSQL_PASSWORD` | Пароль пользователя MySQL | `user` |
| `MYSQL_DATABASE` | Название БД | `landing` |
| `MYSQL_VERSION` | Версия MySQL | `8` |
| `MYSQL_CHARSET` | Кодировка БД | `utf8mb4` |
| `DATABASE_URL` | Полный DSN Doctrine | формируется из переменных выше |

### Messenger (очереди)

| Переменная | Описание | По умолчанию |
|---|---|---|
| `MESSENGER_TRANSPORT_DSN` | DSN транспорта очередей | `doctrine://default` |

### Mailer

| Переменная | Описание | По умолчанию |
|---|---|---|
| `MAILER_DSN` | DSN для отправки почты | SMTP Яндекс |

### Rate Limiter

| Переменная | Описание | По умолчанию |
|---|---|---|
| `RATE_LIMIT_TOKENS` | Количество потребляемых токенов за запрос | `1` |

---

## 📊 Логирование

Проект использует Monolog с разделением по каналам:

| Канал | Файл (dev) | Файл (prod) | Назначение |
|---|---|---|---|
| `app` (основной) | `var/log/dev.log` | `stderr` (JSON) | Системные ошибки и отладка |
| `request` | `var/log/requests.log` | `var/log/requests.log` (JSON) | Логирование всех входящих/исходящих HTTP-запросов |
| `deprecation` | — | `stderr` (JSON) | Предупреждения о deprecations |

### Event Listener `RequestLoggerListener`

Автоматически логирует:
- **Входящие запросы**: метод, URI, IP, User-Agent, тело запроса
- **Исходящие ответы**: HTTP-статус, тело ответа

Просмотр логов запросов:
```bash
docker compose exec php tail -f var/log/requests.log
```

---

## 🛠️ Дополнительные команды

```bash
# Создание новой миграции после изменения сущностей
docker compose exec php bin/console make:migration

# Статус миграций
docker compose exec php bin/console doctrine:migrations:status

# Сброс и пересоздание БД (dev only!)
docker compose exec php bin/console doctrine:database:drop --force
docker compose exec php bin/console doctrine:database:create
docker compose exec php bin/console doctrine:migrations:migrate --no-interaction

# Остановка всех контейнеров
docker compose down

# Остановка с удалением томов (сброс БД!)
docker compose down -v

# Проверка и фикс code-style (.editorconfig)
# Используется .editorconfig — настройте свою IDE
```

---

## 🛠️ Engineering-decisions

### Асинхронная обработка

Email-уведомления не отправляются непосредственно во время HTTP-запроса. После сохранения сообщения создаётся Symfony Messenger message, который обрабатывается отдельным worker.
Это позволяет отделить обработку HTTP-запроса от внешней операции отправки email.

### Rate limiting

Для API используется Symfony Rate Limiter с ограничением запросов по IP.

### API-key-авторизация

Админские эндпоинты закрыты через `access_token` firewall. В конфиге хранится SHA-256 хеш ключа, а не сам ключ. Правило `^/api → ROLE_ADMIN` работает по принципу deny-by-default: новые API-маршруты закрыты, пока явно не добавлены в `PUBLIC_ACCESS`. Публичными остаются только `POST /api/contact` и `GET /api/doc.json`.

### Внешний API

Модерация описана контрактом `ModerationServiceInterface`. `MessageService` зависит от интерфейса, а `HuggingFaceModerationService` — это адаптер к внешнему API. Связывание выполняется алиасом в `config/services.yaml`:

```yaml
App\Service\ModerationServiceInterface: '@App\Service\HuggingFaceModerationService'
```

Это позволяет заменить провайдера модерации или подставить заглушку в тестах, не меняя бизнес-логику и контроллеры.

Внутри адаптер зависит не от фабрики и HTTP-клиента, а от `Symfony\AI\Platform\PlatformInterface`:

```php
public function __construct(
    private readonly PlatformInterface $platform,
    private readonly LoggerInterface $logger,
) {
}
```

Платформу создаёт `symfony/ai-bundle` по конфигу `config/packages/ai_hugging_face_platform.yaml`, где задаётся API-ключ:

```yaml
ai:
    platform:
        huggingface:
            api_key: '%env(HUGGINGFACE_API_KEY)%'
```

`Factory::createPlatform()` в коде приложения не вызывается: bundle регистрирует сервис `ai.platform.huggingface` (фабрика уже прописана в его определении) вместе с model catalog, contract и event dispatcher, делает его lazy и в debug оборачивает traceable-декоратором. При единственной платформе bundle создаёт алиас `PlatformInterface → ai.platform.huggingface`, который используется при автовайринге.

Следствия:

* `HUGGINGFACE_API_KEY` читается в одном месте — в конфиге AI Bundle;
* `HuggingFaceModerationService` не знает, как собрать платформу, и не дублирует её настройки;
* в тестах платформа подставляется как обычный mock `PlatformInterface`, без `ReflectionProperty`;
* если позже добавить вторую платформу, алиас исчезнет и понадобится явное указание сервиса: `#[Autowire(service: 'ai.platform.huggingface')]`.

### DTO и валидация

Входные данные API передаются через DTO: `ContactController` вручную заполняет `MessageDto` полями из JSON-тела, IP-адресом и `User-Agent` из запроса, после чего проверяет DTO Symfony Validator до выполнения основной бизнес-логики.

### Доменная модель сообщения

Состояние сообщения защищено агрегатом `Message`: снаружи недоступен сеттер статуса, а переходы выполняются только методами `approve()`, `reject()` и `markAsNotified()`. Это не позволяет, например, отправить уведомление по сообщению, не прошедшему модерацию, или обработать одно сообщение дважды. Доменные исключения не зависят от HTTP и маппятся в коды ответов в `ExceptionListener`.

---

## 📄 Лицензия

MIT License — см. файл [LICENSE](LICENSE).

---

## 🔗 Полезные ссылки

- [Symfony документация](https://symfony.com/doc/current/index.html)
- [FrankenPHP документация](https://frankenphp.dev/docs/)
- [Symfony Messenger](https://symfony.com/doc/current/messenger.html)
- [Symfony Rate Limiter](https://symfony.com/doc/current/rate_limiter.html)
- [Doctrine ORM](https://www.doctrine-project.org/projects/doctrine-orm/en/current/)
- [NelmioApiDocBundle](https://github.com/nelmio/NelmioApiDocBundle)
- [Mailpit (тестирование почты)](https://mailpit.axllent.org/)
