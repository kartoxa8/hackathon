# 🚀 HackPlatform - Платформа для проведения хакатонов

Привет! Я создал эту платформу для организации и проведения хакатонов. Она включает полный функционал: от регистрации участников и создания команд до оценки решений и выдачи дипломов.

## 📋 Содержание

- [Особенности](#особенности)
- [Технологии](#технологии)
- [Установка](#установка)
- [Конфигурация](#конфигурация)
- [Структура проекта](#структура-проекта)
- [Использование](#использование)
- [API и функции](#api-и-функции)
- [Администрирование](#администрирование)
- [FAQ](#faq)

## ✨ Что я реализовал

### Для участников
- 🔐 **Регистрация и авторизация** - сделал поддержку Email и GitHub OAuth
- 👥 **Командная работа** - участники могут создавать команды и приглашать друзей
- 📝 **Просмотр задач** - реализовал удобный интерфейс с дополнительными ресурсами
- 💻 **Отправка решений** - добавил формы для текстового описания, ссылок на GitHub и демо
- 📊 **Статусы решений** - сделал отслеживание статуса проверки
- 🏆 **Дипломы** - автоматическая выдача после одобрения администратором
- 📱 **Адаптивность** - всё работает на любых устройствах
- 🎨 **Современный дизайн** - тёмная тема с красивыми анимациями

### Для администраторов
- 👤 **Управление пользователями** - полный контроль над участниками
- 🏢 **Управление командами** - просмотр и редактирование команд
- ⚙️ **Управление задачами** - создание, редактирование и удаление задач хакатона
- ✅ **Система оценки** - удобный интерфейс для оценки решений с обратной связью
- 📜 **Загрузка дипломов** - массовая выдача дипломов командам
- ⚙️ **Настройки системы** - гибкая настройка регистрации и информации о хакатоне
- 📈 **Аналитика** - статистика по участникам и решениям
- 📋 **Логи активности** - отслеживание всех действий в системе

### Для судей
- 📋 **Просмотр задач** - доступ к текущим задачам хакатона
- ✅ **Оценка решений** - отдельная панель для судей с функциями оценки
- 📊 **Рейтинг команд** - просмотр общего рейтинга и статистики
- 📈 **Статистика** - личная статистика оценённых работ

### Технические особенности
- ⚡ **Производительность** - оптимизировал все запросы к БД
- 🔒 **Безопасность** - использую prepared statements, защита от CSRF
- 📱 **Responsive дизайн** - проработал адаптивность для всех устройств
- 🎭 **Модульная архитектура** - код легко расширять и поддерживать
- 🗄️ **Эффективная БД** - добавил индексы, триггеры и представления
- 🔄 **GitHub интеграция** - реализовал OAuth авторизацию
- 📝 **Логирование** - подробные логи всех важных действий
- 🎨 **Параллакс эффекты** - красивая анимация на главной странице

## 🛠 Технологии

### Backend
- PHP 7.4+
- MySQL 5.7+ / MariaDB 10.3+
- PDO для работы с БД

### Frontend
- HTML5
- CSS3 (Grid, Flexbox, CSS Variables)
- Vanilla JavaScript (ES6+)
- Google Fonts (Inter)

### Инструменты
- Composer (опционально)
- Git
- GitHub OAuth App

## 📦 Как установить

### Что нужно
- **Веб-сервер**: Apache 2.4+ / Nginx 1.18+
- **PHP**: 7.4 или выше
- **MySQL**: 5.7+ или MariaDB 10.3+
- **Расширения PHP**: 
  - pdo_mysql
  - curl
  - json
  - mbstring
  - fileinfo

### Пошаговая инструкция

#### 1. Скачай проект
```bash
git clone https://github.com/kartoxa8/hackplatform.git
cd hackplatform
```

#### 2. Настрой базу данных
```bash
# Войти в MySQL
mysql -u root -p

# Импортировать схему
mysql -u root -p < database.sql
```

Или через phpMyAdmin:
1. Создать БД `hackathon_platform`
2. Импортировать файл `database.sql`

#### 3. Настрой подключение к БД

Открой и отредактируй `includes/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'hackathon_platform');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```

#### 4. Создай структуру папок для загрузок

```bash
# Linux/Mac/Windows (Git Bash)
mkdir -p uploads/avatars/defaults
mkdir -p uploads/diplomas

# Windows (Command Prompt)
mkdir uploads\avatars\defaults
mkdir uploads\diplomas
```

#### 5. Настройка прав доступа

```bash
# Linux/Mac
chmod 755 uploads/
chmod 755 uploads/avatars/
chmod 755 uploads/avatars/defaults/
chmod 755 uploads/diplomas/

# Windows - настроить через свойства папок (Правый клик → Свойства → Безопасность)
# Убедитесь, что пользователь веб-сервера (обычно IUSR или IIS_IUSRS) имеет права на запись
```

#### 6. Добавь дефолтные аватарки (опционально)

Помести изображения в папку `uploads/avatars/defaults/`:

**Именование файлов:**
- `user_1.png`, `user_2.png`, ... - для участников
- `admin_1.png`, `admin_2.png`, ... - для администраторов
- `judge_1.png`, `judge_2.png`, ... - для судей

При регистрации/создании пользователя система автоматически назначит случайную аватарку из соответствующей категории. Если аватарки с префиксом не найдены, используются любые файлы из папки.

#### 7. Настройка веб-сервера

**Apache (.htaccess уже настроен)**

Убедитесь что `mod_rewrite` включен:
```bash
sudo a2enmod rewrite
sudo service apache2 restart
```

**Nginx** - добавить в конфигурацию:
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

#### 7. GitHub OAuth (опционально)

1. Создать OAuth App: https://github.com/settings/developers
2. Callback URL: `http://yoursite.com/auth/github-callback.php`
3. Добавить в `includes/config.php`:

```php
define('GITHUB_CLIENT_ID', 'your_client_id');
define('GITHUB_CLIENT_SECRET', 'your_client_secret');
define('GITHUB_REDIRECT_URI', 'http://yoursite.com/auth/github-callback.php');
```

## ⚙️ Конфигурация

### Файл конфигурации: `includes/config.php`

```php
<?php
// База данных
define('DB_HOST', 'localhost');
define('DB_NAME', 'hackathon_platform');
define('DB_USER', 'root');
define('DB_PASS', '');

// URL сайта
define('SITE_URL', 'http://localhost/hackathon');

// GitHub OAuth
define('GITHUB_CLIENT_ID', 'your_client_id');
define('GITHUB_CLIENT_SECRET', 'your_client_secret');
define('GITHUB_REDIRECT_URI', SITE_URL . '/auth/github-callback.php');

// Настройки сессии
define('SESSION_LIFETIME', 3600 * 24 * 7); // 7 дней

// Настройки файлов
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_AVATAR_TYPES', ['jpg', 'jpeg', 'png', 'gif']);
define('ALLOWED_DIPLOMA_TYPES', ['pdf', 'jpg', 'jpeg', 'png']);
?>
```

### Начальные данные

**Администратор по умолчанию:**
- Email: `admin@hackplatform.ru`
- Пароль: `admin123`

⚠️ **ВАЖНО**: Смените пароль после первого входа!

## 📁 Структура проекта

```
hackathon/
├── admin/                      # Админ панель
│   ├── index.php              # Главная админки
│   ├── users.php              # Управление пользователями
│   ├── teams.php              # Управление командами
│   ├── solutions.php          # Оценка решений
│   └── diplomas.php           # Загрузка дипломов
├── assets/                     # Статические файлы
│   ├── css/
│   │   ├── style.css          # Глобальные стили
│   │   ├── dashboard.css      # Стили личного кабинета
│   │   └── profile.css        # Стили профиля
│   ├── js/
│   │   ├── main.js            # Основной JS
│   │   └── teams.js           # JS для команд
│   └── images/                # Изображения
├── auth/                       # Аутентификация
│   ├── login.php              # Вход
│   ├── register.php           # Регистрация
│   ├── logout.php             # Выход
│   └── github-callback.php    # GitHub OAuth
├── includes/                   # Общие файлы
│   ├── config.php             # Конфигурация
│   ├── db.php                 # Класс БД
│   ├── functions.php          # Функции
│   ├── challenge_view.php     # View страницы задачи
│   ├── solution_view.php      # View страницы решения
│   ├── profile_view.php       # View профиля
│   └── diploma_view.php       # View дипломов
├── migrations/                 # SQL миграции
│   ├── add_diplomas_table.sql
│   └── add_resources_to_challenges.sql
├── team/                       # Команды
│   ├── create.php             # Создание команды
│   └── view.php               # Просмотр команды
├── uploads/                    # Загруженные файлы
│   ├── avatars/               # Аватарки
│   └── diplomas/              # Дипломы
├── index.php                   # Главная страница
├── dashboard.php               # Личный кабинет
├── challenge.php               # Просмотр задачи
├── solution.php                # Отправка решения
├── diploma.php                 # Просмотр диплома
├── teams.php                   # Все команды
├── profile.php                 # Профиль
├── database.sql                # Полная схема БД
└── README.md                   # Этот файл
```

## 🎯 Использование

### Для участников

#### 1. Регистрация
1. Перейти на `/auth/register.php`
2. Заполнить форму или войти через GitHub
3. Подтвердить email (если настроено)

#### 2. Создание команды
1. Войти в личный кабинет
2. Нажать "Создать команду"
3. Заполнить информацию о команде
4. Получить уникальный код для приглашения

#### 3. Просмотр задачи
1. Перейти в раздел "Задача"
2. Ознакомиться с описанием
3. Просмотреть дополнительные ресурсы

#### 4. Отправка решения
1. Перейти в раздел "Решение"
2. Описать подход к решению
3. Добавить ссылку на GitHub репозиторий
4. Добавить ссылку на демо (опционально)
5. Отправить на проверку

#### 5. Получение диплома
1. После загрузки администратором кнопка "Мой диплом" появится автоматически
2. Скачать диплом

### Для администраторов

#### 1. Вход в админ панель
URL: `/admin/index.php`

#### 2. Оценка решений
1. Перейти в "Оценка решений"
2. Просмотреть решение участника
3. Выбрать статус (На проверке / Одобрено / Отклонено)
4. Поставить оценку (баллы)
5. Написать обратную связь
6. Сохранить

#### 3. Загрузка дипломов
1. Перейти в "Дипломы"
2. Выбрать команду
3. Загрузить файл (PDF/JPG/PNG)
4. Все участники команды автоматически получат доступ

## 🔧 API и функции

### Основные функции (includes/functions.php)

```php
// Аутентификация
isLoggedIn()                    // Проверка авторизации
getCurrentUser()                // Получить текущего пользователя
hasRole($role)                  // Проверка роли

// База данных
getDBConnection()               // Подключение к БД

// Утилиты
sanitize($data)                 // Очистка данных
redirect($url)                  // Редирект
formatDate($date)               // Форматирование даты
logActivity($action, $type, $id) // Логирование

// Настройки
getSetting($key, $default)      // Получить настройку
setSetting($key, $value)        // Установить настройку
getHackathonInfo()              // Информация о хакатоне
```

### Класс Database (includes/db.php)

```php
$db = getDBConnection();

// Выполнение запроса
$db->query($sql, $params);

// Получение одной записи
$user = $db->fetchOne($sql, $params);

// Получение всех записей
$users = $db->fetchAll($sql, $params);

// Получение ID последней вставки
$id = $db->getLastInsertId();
```

### Примеры использования

```php
// Получить команду пользователя
$team = $db->fetchOne(
    "SELECT t.* FROM team_members tm
     JOIN teams t ON tm.team_id = t.id
     WHERE tm.user_id = ?",
    [$userId]
);

// Обновить решение
$db->query(
    "UPDATE solutions SET 
        status = ?, 
        score = ?, 
        feedback = ? 
     WHERE id = ?",
    ['approved', 95, 'Отличная работа!', $solutionId]
);

// Получить все решения
$solutions = $db->fetchAll(
    "SELECT * FROM solutions WHERE status = ? ORDER BY submitted_at DESC",
    ['submitted']
);
```

## 👨‍💼 Администрирование

### Управление пользователями

**Роли:**
- `participant` - Участник
- `admin` - Администратор
- `judge` - Жюри (для будущего функционала)

**Изменение роли:**
```sql
UPDATE users SET role = 'admin' WHERE email = 'user@example.com';
```

### Управление задачами

**Добавление задачи:**
```sql
INSERT INTO challenges (title, description, resources, points, difficulty, is_active) 
VALUES (
    'Название задачи',
    'Описание задачи...',
    '[{"title": "API Docs", "url": "https://..."}]',
    100,
    'medium',
    1
);
```

**Формат ресурсов (JSON):**
```json
[
  {
    "title": "Документация API",
    "description": "Официальная документация",
    "url": "https://example.com/docs"
  },
  {
    "title": "Примеры кода",
    "description": "GitHub репозиторий",
    "url": "https://github.com/example"
  }
]
```

### Настройки системы

**Через админ панель:**
1. Войти в `/admin/index.php`
2. Изменить настройки
3. Сохранить

**Через БД:**
```sql
UPDATE settings SET setting_value = 'Новое значение' WHERE setting_key = 'hackathon_name';
```

### Резервное копирование

```bash
# Бэкап БД
mysqldump -u root -p hackathon_platform > backup_$(date +%Y%m%d).sql

# Восстановление
mysql -u root -p hackathon_platform < backup_20251024.sql
```

## 📊 База данных

### Основные таблицы

| Таблица | Описание |
|---------|----------|
| `users` | Пользователи системы |
| `teams` | Команды участников |
| `team_members` | Связь пользователей с командами |
| `challenges` | Задачи хакатона |
| `solutions` | Решения участников |
| `diplomas` | Дипломы команд |
| `activity_logs` | Логи активности |
| `settings` | Настройки системы |

### Представления (Views)

- `teams_with_stats` - Команды со статистикой
- `solutions_with_details` - Решения с подробной информацией

### Триггеры

- `after_team_insert` - Автоматическое добавление капитана в команду

## ❓ FAQ

### Q: Как сменить пароль администратора?

**A:** Через админ панель или SQL:
```sql
UPDATE users SET password = '$2y$10$...' WHERE email = 'admin@hackplatform.ru';
```
Используйте `password_hash('новый_пароль', PASSWORD_DEFAULT)` для генерации хеша.

### Q: Как настроить отправку email?

**A:** Раскомментировать и настроить функции email в `includes/functions.php`:
```php
function sendEmail($to, $subject, $message) {
    // Настроить SMTP или использовать mail()
}
```

### Q: Как добавить новую задачу?

**A:** Через SQL или создать админскую страницу:
```sql
INSERT INTO challenges (title, description, points) 
VALUES ('Новая задача', 'Описание', 100);
```

### Q: Участники не видят кнопку "Мой диплом"

**A:** Кнопка появляется только после загрузки диплома администратором в разделе "Дипломы".

### Q: Как изменить максимальный размер загружаемого файла?

**A:** 
1. В `php.ini`: `upload_max_filesize = 10M`, `post_max_size = 10M`
2. В `includes/config.php`: `MAX_UPLOAD_SIZE`

### Q: Ошибка "Database connection failed"

**A:** Проверьте:
1. Данные подключения в `includes/config.php`
2. MySQL сервер запущен
3. БД `hackathon_platform` создана
4. Пользователь имеет права доступа

### Q: Как сбросить базу данных?

**A:**
```bash
mysql -u root -p -e "DROP DATABASE hackathon_platform;"
mysql -u root -p < database.sql
```

## 🔐 Безопасность

### Рекомендации

1. ✅ Смените пароль администратора
2. ✅ Используйте HTTPS в продакшене
3. ✅ Регулярно обновляйте PHP и MySQL
4. ✅ Делайте бэкапы БД
5. ✅ Настройте файрволл
6. ✅ Ограничьте доступ к `/admin/` по IP
7. ✅ Включите логирование ошибок

### .htaccess защита админки

```apache
<FilesMatch "admin">
    Order Deny,Allow
    Deny from all
    Allow from 127.0.0.1
    Allow from YOUR_IP
</FilesMatch>
```

## 📝 Лицензия

Проект распространяется под лицензией MIT. Используй как хочешь! 🎉

## 👨‍💻 Автор

**kartoxa** - создатель и главный разработчик

## 🤝 Хочешь помочь?

Приветствую любые улучшения! Создавай pull requests или пиши в issues с предложениями.

## 📞 Связь

- GitHub: [@kartoxa8](https://github.com/kartoxa8)
- Issues: [github.com/kartoxa8/hackplatform/issues](https://github.com/kartoxa8/hackplatform/issues)

---

**Сделано с ❤️ для хакатонов | 2025**
