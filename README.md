# Project Tracker

Система управления проектами и задачами с ролями пользователей (admin, manager, user), аутентификацией, авторизацией.

Дополнительно добавлено: базовая аналитика, rate limiting на API, отправка email-уведомлений.

---

## Технологии

- PHP 8.2
- Laravel 12
- Composer
- PostgreSQL
- MailHog
- Docker
- Laravel Queue
- Nginx

---

## Инструкции по установке

#### 1. Клонирование репозитория
```bash 
git clone https://github.com/Mikhalych-KRSK/Project-Tracker.git
cd project_tracker
```

#### 2. Копирование и настройка .env
```bash 
cp .env.example .env
```

#### Настройте .env под окружение:
``` 
DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=project_tracker
DB_USERNAME=postgres
DB_PASSWORD=password

MAIL_MAILER=smtp
MAIL_HOST=localhost
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"
``` 

#### 3. Сборка и запуск контейнеров
```bash 
docker-compose up -d
```
#### Будут запущены сервисы:
- app — PHP + Laravel
- web — Nginx (порт 8000)
- db — PostgreSQL
- queue — Laravel queue worker

#### 4. Установка зависимостей
```bash 
docker-compose exec app composer install
```

#### 5. Генерация ключа приложения Laravel
```bash 
docker-compose exec app php artisan key:generate
```

#### 6. Запуск миграций и сидов с тестовыми данными

#### Таблицы для queue, cache, session
```bash 
docker-compose exec app php artisan queue:table
docker-compose exec app php artisan cache:table
docker-compose exec app php artisan session:table
```

#### Основные миграции + тестовые данные
```bash 
docker-compose exec app php artisan migrate --seed
```

#### 7. Проверка логов очереди
```bash 
docker-compose logs -f queue
```

Если есть проблемы с запуском очереди:
```bash 
docker-compose up -d queue
```

#### 8. Доступ к проекту
[http://localhost:8000](http://localhost:8000)

---

## Тестовые данные для входа

| Роль          | Email                 | Пароль      |
| ------------- |-----------------------| ----------- |
| Администратор | admin@example.com     | admin123!   |
| Менеджер      | manager@example.com   | manager123! |
| Пользователь  | user@example.com      | user123!    |

---

## Тестирование
```bash 
docker-compose exec app php artisan test
```

---

## API Методы
- ### `POST /api/v1/register`
### Регистрация пользователя
#### Запрос
```json
{
    "first_name": "John",
    "last_name": "Doe",
    "email": "johndoe@example.com",
    "password": "secret123!",
    "password_confirmation": "secret123!",
    "avatar": *FILE*, // Multipart
    "phone": "79999999999"
}
```
#### Ответ
```json
{
    "status": 201,
    "message": "Пользователь зарегистрирован",
    "data": {
        "id": 1,
        "first_name": "John",
        "last_name": "Doe",
        "email": "johndoe@example.com",
        "role": {
            "id": 3,
            "slug": "user",
            "name": "Пользователь"
        },
        "status": "Активный",
        "avatar": null,
        "phone": "79999999999",
        "created_at": "2025-09-06 23:37:53",
        "updated_at": "2025-09-06 23:37:53"
    }
}
```

- ### `POST /api/v1/login`
### Получение API токена пользователя  для работы с защищенными маршрутами
#### Запрос
```json
{
    "email": "johndoe@example.com",
    "password": "secret123!"
}
```
#### Ответ
```json
{
    "status": 200,
    "message": "Пользователь авторизован",
    "data": {
        "token": "string"
    }
}
```

- ### `GET /api/v1/user`
### Получение текущего пользователя
#### Хэдеры
```
Authorization: Bearer *TOKEN*
```
#### Ответ
```json
{
    "status": 200,
    "message": "Получен текущий пользователь",
    "data": {
        "id": 1,
        "first_name": "John",
        "last_name": "Doe",
        "email": "johndoe@example.com",
        "role": {
            "id": 1,
            "slug": "user",
            "name": "Пользователь"
        },
        "status": "Активный",
        "avatar": null,
        "phone": "79999999999",
        "created_at": "2025-09-06 23:37:53",
        "updated_at": "2025-09-06 23:37:53"
    }
}
```

- ### `POST /api/v1/logout`
### Выход текущего пользователя (уничтожение токенов)
#### Хэдеры
```
Authorization: Bearer *TOKEN*
```
#### Ответ
```
HTTP 204 No Content
```

- ### `GET /api/v1/users`
### Получение списка пользователей (только для ролей `admin` и `manager`)
#### Хэдеры
```
Authorization: Bearer *TOKEN*
```
#### Параметры
```
?page (int)
?perPage (int)
```
#### Ответ
```json
{
    "status": 200,
    "message": "Пользователи получены",
    "data": [
        {
            "id": 1,
            "first_name": "Russell",
            "last_name": "Volkman",
            "email": "sid05@example.net",
            "role": {
                "id": 1,
                "slug": "admin",
                "name": "Администратор"
            },
            "status": "Активный",
            "avatar": null,
            "phone": "+1-737-217-6264",
            "created_at": "2025-09-06 20:20:37",
            "updated_at": "2025-09-06 20:20:37"
        },
        {
            "id": 2,
            "first_name": "Delia",
            "last_name": "Wilderman",
            "email": "rodger55@example.net",
            "role": {
                  "id": 2,
                  "slug": "manager",
                  "name": "Менеджер"
            },
            "status": "Активный",
            "avatar": null,
            "phone": "+1.878.947.7383",
            "created_at": "2025-09-06 20:20:37",
            "updated_at": "2025-09-06 20:20:37"
        }
    ],
    "meta": {
        "current_page": 1,
        "last_page": 5,
        "per_page": 2,
        "total": 9
    },
    "links": {
        "first": "http://127.0.0.1:8000/api/users?page=1",
        "last": "http://127.0.0.1:8000/api/users?page=5",
        "prev": null,
        "next": "http://127.0.0.1:8000/api/users?page=2"
    }
}
```

- ### `GET /api/v1/users/{id}`
### Получение пользователя (только для ролей `admin` или пользователь запрашивает информацию о себе)
#### Хэдеры
```
Authorization: Bearer *TOKEN*
```
#### Параметры
```
{id} (int)
```
#### Ответ
```json
{
    "status": 200,
    "message": "Пользователь получен",
    "data": {
        "id": 1,
        "first_name": "Russell",
        "last_name": "Volkman",
        "email": "sid05@example.net",
        "role": {
            "id": 1,
            "slug": "admin",
            "name": "Администратор"
        },
        "status": "Активный",
        "avatar": null,
        "phone": "+1-737-217-6264",
        "created_at": "2025-09-06 20:20:37",
        "updated_at": "2025-09-06 20:20:37"
    }
}
```

- ### `PUT /api/v1/users/{id}`
### Обновление пользователя (только для ролей `admin` или пользователь запрашивает информацию о себе)
#### Хэдеры
```
Authorization: Bearer *TOKEN*
```
#### Параметры
```
{id} (int)
```
#### Запрос
```json
{
    "first_name": "Delia",
    "last_name": "Wilderman",
    "email": "rodger55@example.com",
    "password": "secret123!",
    "password_confirmation": "secret123!",
    "avatar": *FILE*,
    "phone": "+1.878.947.7383",
    "status": "blocked", // active / inactive / blocked (Изменить может только администратор)
    "role_id": 2 // 1 / 2 / 3 (Изменить может только администратор)
}
```
#### Ответ
```
HTTP 204 No Content
```

- ### `GET /api/v1/projects`
### Получение списка проектов
#### Хэдеры
```
Authorization: Bearer *TOKEN*
```
#### Параметры
```
?page (int)
?perPage (int)
?status (string) active/completed/archived
```
#### Ответ
```json
{
    "status": 200,
    "message": "Проекты получены",
    "data": [
        {
            "id": 1,
            "name": "Проект #1725602156",
            "description": "Здесь могло быть описание...",
            "status": "Активный",
            "created_by": {
                "id": 1,
                "first_name": "Helen",
                "last_name": "Kuhic",
                "email": "admin@example.com",
                "role": {
                    "id": 1,
                    "slug": "admin",
                    "name": "Администратор"
                },
                "status": "Активный",
                "avatar": null,
                "phone": "+14325576412",
                "created_at": "2025-09-09 11:17:40",
                "updated_at": "2025-09-09 11:17:40"
            },
            "created_at": "2025-09-09 11:17:40",
            "updated_at": "2025-09-09 11:17:40"
        },
        {
            "id": 2,
            "name": "Проект #1106018255",
            "description": "Здесь могло быть описание...",
            "status": "Завершенный",
            "created_by": {
                "id": 1,
                "first_name": "Helen",
                "last_name": "Kuhic",
                "email": "admin@example.com",
                "role": {
                    "id": 1,
                    "slug": "admin",
                    "name": "Администратор"
                },
                "status": "Активный",
                "avatar": null,
                "phone": "+14325576412",
                "created_at": "2025-09-09 11:17:40",
                "updated_at": "2025-09-09 11:17:40"
            },
            "created_at": "2025-09-09 11:17:40",
            "updated_at": "2025-09-09 11:17:40"
        },
        {
            "id": 3,
            "name": "Проект #552378354",
            "description": "Здесь могло быть описание...",
            "status": "Архивированный",
            "created_by": {
                "id": 2,
                "first_name": "Shayna",
                "last_name": "Rempel",
                "email": "manager@example.com",
                "role": {
                    "id": 2,
                    "slug": "manager",
                    "name": "Менеджер"
                },
                "status": "Активный",
                "avatar": null,
                "phone": "(551) 705-9822",
                "created_at": "2025-09-09 11:17:40",
                "updated_at": "2025-09-09 11:17:40"
            },
            "created_at": "2025-09-09 11:17:40",
            "updated_at": "2025-09-09 11:17:40"
        }
    ],
        "meta": {
            "current_page": 1,
            "last_page": 1,
            "per_page": 15,
            "total": 3
        },
        "links": {
            "first": "http://127.0.0.1:8000/api/v1/projects?page=1",
            "last": "http://127.0.0.1:8000/api/v1/projects?page=1",
            "prev": null,
            "next": null
        }
    }
```

- ### `GET /api/v1/projects/{id}`
### Получение проекта
#### Хэдеры
```
Authorization: Bearer *TOKEN*
```
#### Ответ
```json
{
    "status": 200,
    "message": "Проект получен",
    "data": {
        "id": 1,
        "name": "Проект #1725602156",
        "description": "Здесь могло быть описание...",
        "status": "Активный",
        "created_by": {
            "id": 1,
            "first_name": "Helen",
            "last_name": "Kuhic",
            "email": "admin@example.com",
            "role": {
                "id": 1,
                "slug": "admin",
                "name": "Администратор"
            },
            "status": "Активный",
            "avatar": null,
            "phone": "+14325576412",
            "created_at": "2025-09-09 11:17:40",
            "updated_at": "2025-09-09 11:17:40"
        },
        "created_at": "2025-09-09 11:17:40",
        "updated_at": "2025-09-09 11:17:40"
    }
}
```

- ### `POST /api/v1/projects`
### Создание проекта
#### Хэдеры
```
Authorization: Bearer *TOKEN*
```
#### Запрос
```json
{
    "name": "Test project",
    "description": "Test project description",
    "status": "active" // active / completed / archived
}
```
#### Ответ
```json
{
    "status": 201,
    "message": "Проект создан",
    "data": {
        "id": 4,
        "name": "Test project",
        "description": "Test project description",
        "status": "Активный",
        "created_by": {
            "id": 1,
            "first_name": "Helen",
            "last_name": "Kuhic",
            "email": "admin@example.com",
            "role": {
                "id": 1,
                "slug": "admin",
                "name": "Администратор"
                },
            "status": "Активный",
            "avatar": null,
            "phone": "+14325576412",
            "created_at": "2025-09-09 11:17:40",
            "updated_at": "2025-09-09 11:17:40"
        },
        "created_at": "2025-09-09 11:38:19",
        "updated_at": "2025-09-09 11:38:19"
    }
}
```

- ### `PUT /api/v1/projects/{id}`
### Обновление проекта
#### Хэдеры
```
Authorization: Bearer *TOKEN*
```
#### Параметры
```
{id} (int)
```
#### Запрос
```json
{
    "name": "Test project",
    "description": "Test project description",
    "status": "archived"
}
```
#### Ответ
```
HTTP 204 No Content
```

- ### `DELETE /api/v1/projects/{id}`
### Удаление проекта
#### Хэдеры
```
Authorization: Bearer *TOKEN*
```
#### Параметры
```
{id} (int)
```
#### Ответ
```
HTTP 204 No Content
```

- ### `GET /api/v1/tasks`
### Получение списка задач
#### Хэдеры
```
Authorization: Bearer *TOKEN*
```
#### Параметры
```
?page (int)
?perPage (int)
?status (string) active/completed/archived
```
#### Ответ
```json
{
  "status": 200,
  "message": "Задачи получены",
  "data": [
        {
            "id": 1,
            "title": "Задача #990928326",
            "description": "Здесь могло быть описание...",
            "status": "Ожидает",
            "priority": "Средний",
            "project": {
                "id": 1,
                "name": "Проект #1215039021",
                "description": "Здесь могло быть описание...",
                "status": "Активный",
                "created_by": {
                "id": 1,
                "first_name": "Declan",
                "last_name": "Ritchie",
                "email": "admin@example.com",
                "role": {
                    "id": 1,
                    "slug": "admin",
                    "name": "Администратор"
                },
                "status": "Активный",
                "avatar": null,
                "phone": "(512) 569-5443",
                "created_at": "2025-09-07 15:29:52",
                "updated_at": "2025-09-07 15:29:52"
                },
                "created_at": "2025-09-07 15:29:52",
                "updated_at": "2025-09-07 15:29:52"
            }
        }
        // ...
    ],
    "meta": {
        "current_page": 1,
        "last_page": 2,
        "per_page": 15,
        "total": 20
    },
    "links": {
        "first": "http://127.0.0.1:8000/api/v1/tasks?page=1",
        "last": "http://127.0.0.1:8000/api/v1/tasks?page=2",
        "prev": null,
        "next": "http://127.0.0.1:8000/api/v1/tasks?page=2"
    }
}
```

- ### `GET /api/v1/tasks/{id}`
### Получение задачи
#### Хэдеры
```
Authorization: Bearer *TOKEN*
```
#### Ответ
```json
{
    "status": 200,
    "message": "Задача получена",
    "data": {
        "id": 1,
        "title": "Задача #990928326",
        "description": "Здесь могло быть описание...",
        "status": "Ожидает",
        "priority": "Средний",
        "project": {
            "id": 1,
            "name": "Проект #1215039021",
            "description": "Здесь могло быть описание...",
            "status": "Активный",
            "created_by": {
                "id": 1,
                "first_name": "Declan",
                "last_name": "Ritchie",
                "email": "admin@example.com",
                "role": {
                    "id": 1,
                    "slug": "admin",
                    "name": "Администратор"
                },
                "status": "Активный",
                "avatar": null,
                "phone": "(512) 569-5443",
                "created_at": "2025-09-07 15:29:52",
                "updated_at": "2025-09-07 15:29:52"
            },
            "created_at": "2025-09-07 15:29:52",
            "updated_at": "2025-09-07 15:29:52"
        },
        "assigned_to": {
            "id": 5,
            "first_name": "Vladimir",
            "last_name": "Larson",
            "email": "cordelia.lowe@example.com",
            "role": {
                "id": 3,
                "slug": "user",
                "name": "Пользователь"
                },
            "status": "Активный",
            "avatar": null,
            "phone": "+1-754-233-6927",
            "created_at": "2025-09-07 15:29:52",
            "updated_at": "2025-09-07 15:29:52"
        },
        "created_by": {
            "id": 1,
            "first_name": "Declan",
            "last_name": "Ritchie",
            "email": "admin@example.com",
            "role": {
                "id": 1,
                "slug": "admin",
                "name": "Администратор"
                },
            "status": "Активный",
            "avatar": null,
            "phone": "(512) 569-5443",
            "created_at": "2025-09-07 15:29:52",
            "updated_at": "2025-09-07 15:29:52"
        },
        "due_date": "2025-09-14 15:29:52",
        "created_at": "2025-09-07 15:29:52",
        "updated_at": "2025-09-07 15:29:52"
    }
}
```

- ### `POST /api/v1/tasks`
### Создание задачи
#### Хэдеры
```
Authorization: Bearer *TOKEN*
```
#### Запрос
```json
{
    "title": "Test task",
    "description": "Test task description",
    "status": "pending", // pending / in_progress / completed
    "priority": "medium", // low / medium / high
    "project_id": 1,
    "assigned_to": 5,
    "due_date": "09.09.2025"
}
```
#### Ответ
```json
{
    "status": 201,
    "message": "Задача создана",
    "data": {
        "id": 33,
        "title": "Test task",
        "description": "Test task description",
        "status": "Ожидает",
        "priority": "Средний",
        "project": {
            "id": 1,
            "name": "Проект #1725602156",
            "description": "Здесь могло быть описание...",
            "status": "Активный",
            "created_by": {
                "id": 1,
                "first_name": "Helen",
                "last_name": "Kuhic",
                "email": "admin@example.com",
                "role": {
                    "id": 1,
                    "slug": "admin",
                    "name": "Администратор"
                },
                "status": "Активный",
                "avatar": null,
                "phone": "+14325576412",
                "created_at": "2025-09-09 11:17:40",
                "updated_at": "2025-09-09 11:17:40"
            },
            "created_at": "2025-09-09 11:17:40",
            "updated_at": "2025-09-09 11:17:40"
        },
        "assigned_to": {
            "id": 5,
            "first_name": "Mina",
            "last_name": "Keeling",
            "email": "yankunding@example.org",
            "role": {
                "id": 3,
                "slug": "user",
                "name": "Пользователь"
                },
            "status": "Активный",
            "avatar": null,
            "phone": "463-602-1537",
            "created_at": "2025-09-09 11:17:40",
            "updated_at": "2025-09-09 11:17:40"
        },
        "created_by": {
            "id": 1,
            "first_name": "Helen",
            "last_name": "Kuhic",
            "email": "admin@example.com",
            "role": {
                "id": 1,
                "slug": "admin",
                "name": "Администратор"
            },
            "status": "Активный",
            "avatar": null,
            "phone": "+14325576412",
            "created_at": "2025-09-09 11:17:40",
            "updated_at": "2025-09-09 11:17:40"
        },
        "due_date": "2025-09-09 00:00:00",
        "created_at": "2025-09-09 11:26:14",
        "updated_at": "2025-09-09 11:26:14"
    }
}
```

- ### `PUT /api/v1/tasks/{id}`
### Обновление задачи
#### Хэдеры
```
Authorization: Bearer *TOKEN*
```
#### Параметры
```
{id} (int)
```
#### Запрос
```json
{
    "title": "Test task update",
    "description": "Test task description update",
    "status": "completed",
    "priority": "high",
    "project_id": 1,
    "assigned_to": 5,
    "due_date": "09.09.2025"
}
```
#### Ответ
```
HTTP 204 No Content
```

- ## `DELETE /api/v1/tasks/{id}`
### Удаление задачи
#### Хэдеры
```
Authorization: Bearer *TOKEN*
```
#### Параметры
```
{id} (int)
```
#### Ответ
```
HTTP 204 No Content
```

- ### `GET /api/v1/statistics`
### Получение статистики
#### Хэдеры
```
Authorization: Bearer *TOKEN*
```
#### Ответ
```json
{
    "status": 200,
    "message": "Статистика получена",
    "data": {
        "total_projects_count": 0,
        "total_tasks_count": 0,
        "overdue_tasks": [
            {
                "id": 1,
                "title": "Задача #990928326",
                "description": "Здесь могло быть описание...",
                "status": "Ожидает",
                "priority": "Средний",
                "project": {
                    "id": 1,
                    "name": "Проект #1215039021",
                    "description": "Здесь могло быть описание...",
                    "status": "Активный",
                    "created_by": {
                    "id": 1,
                    "first_name": "Declan",
                    "last_name": "Ritchie",
                    "email": "admin@example.com",
                    "role": {
                        "id": 1,
                        "slug": "admin",
                        "name": "Администратор"
                    },
                    "status": "Активный",
                    "avatar": null,
                    "phone": "(512) 569-5443",
                    "created_at": "2025-09-07 15:29:52",
                    "updated_at": "2025-09-07 15:29:52"
                    },
                    "created_at": "2025-09-07 15:29:52",
                    "updated_at": "2025-09-07 15:29:52"
                }
            }
        ],
        "top_5_users_by_created_tasks": [
            {
                "id": 1,
                "first_name": "Russell",
                "last_name": "Volkman",
                "email": "sid05@example.net",
                "role": {
                    "id": 1,
                    "slug": "admin",
                    "name": "Администратор"
                },
                "status": "Активный",
                "avatar": null,
                "phone": "+1-737-217-6264",
                "created_at": "2025-09-06 20:20:37",
                "updated_at": "2025-09-06 20:20:37"
            },
            {
                "id": 2,
                "first_name": "Delia",
                "last_name": "Wilderman",
                "email": "rodger55@example.net",
                "role": {
                    "id": 2,
                    "slug": "manager",
                    "name": "Менеджер"
                },
                "status": "Активный",
                "avatar": null,
                "phone": "+1.878.947.7383",
                "created_at": "2025-09-06 20:20:37",
                "updated_at": "2025-09-06 20:20:37"
            }
        ]
    }
}
```
