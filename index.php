<?php
require_once __DIR__ . '/includes/functions.php';
startSession();

// Проверка подключения к базе данных
$db = getDBConnection();
$dbError = null;
if (!$db || !$db->isConnected()) {
    $dbError = $db ? $db->getError() : 'Не удалось подключиться к базе данных';
}

// Получение информации о хакатоне
$hackathonInfo = getHackathonInfo();
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($hackathonInfo['name']) ?> - Платформа для хакатонов</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Экран загрузки -->
    <div id="loading-screen" class="loading-screen">
        <div class="loader-container">
            <div class="loader"></div>
            <div class="loading-text">Загрузка платформы...</div>
        </div>
    </div>

    <?php if ($dbError): ?>
    <!-- Предупреждение об ошибке БД -->
    <div id="db-error-alert" class="alert alert-error">
        <div class="alert-content">
            <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
            <div class="alert-text">
                <strong>Ошибка подключения к базе данных</strong>
                <p><?= htmlspecialchars($dbError) ?></p>
                <p class="text-sm">Пожалуйста, убедитесь, что база данных создана и настроена правильно. Импортируйте файл database.sql в phpMyAdmin.</p>
            </div>
            <button onclick="this.parentElement.parentElement.style.display='none'" class="alert-close">&times;</button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Навигация -->
    <nav class="navbar">
        <div class="container nav-container">
            <div class="nav-brand">
                <svg class="logo-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                </svg>
                <span class="logo-text">HackPlatform</span>
            </div>
            <div class="nav-menu">
                <a href="index.php" class="nav-link" style="color: var(--color-primary);">Главная</a>
                <?php if ($user): ?>
                    <div class="user-dropdown">
                        <button class="user-dropdown-toggle">
                            <div class="nav-user-avatar">
                                <?php if (!empty($user['avatar'])): ?>
                                    <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar">
                                <?php elseif (!empty($user['github_avatar'])): ?>
                                    <img src="<?= htmlspecialchars($user['github_avatar']) ?>" alt="Avatar">
                                <?php else: ?>
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                    </svg>
                                <?php endif; ?>
                            </div>
                            <span><?= htmlspecialchars($user['full_name']) ?></span>
                            <svg class="dropdown-arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        <div class="user-dropdown-menu">
                            <a href="<?= hasRole('admin') ? 'admin/index.php' : (hasRole('judge') ? 'judge/index.php' : 'dashboard.php') ?>" class="dropdown-item">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                                </svg>
                                Личный кабинет
                            </a>
                            <a href="auth/logout.php" class="dropdown-item">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                </svg>
                                Выход
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="auth/login.php" class="nav-link">Вход</a>
                    <a href="auth/register.php" class="btn btn-primary">Регистрация</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Hero секция -->
    <section class="hero">
        <canvas id="parallax-canvas" class="parallax-canvas"></canvas>
        <div class="container hero-content">
            <div class="hero-text">
                <div class="hero-badge"><?= htmlspecialchars($hackathonInfo['date']) ?></div>
                <h1 class="hero-title"><?= htmlspecialchars($hackathonInfo['name']) ?></h1>
                <p class="hero-description"><?= htmlspecialchars($hackathonInfo['description']) ?></p>
                
                <?php if (!$user): ?>
                <div class="hero-buttons">
                    <?php if ($hackathonInfo['registration_enabled']): ?>
                        <a href="auth/register.php" class="btn btn-large btn-primary">
                            <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                            </svg>
                            Стать участником
                        </a>
                    <?php else: ?>
                        <button class="btn btn-large btn-disabled" disabled>
                            Регистрация закрыта
                        </button>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <div class="hero-buttons">
                    <a href="<?= hasRole('admin') ? 'admin/index.php' : (hasRole('judge') ? 'judge/index.php' : 'dashboard.php') ?>" class="btn btn-large btn-primary">
                        <?= hasRole('admin') ? 'Админ панель' : (hasRole('judge') ? 'Судейская панель' : 'Перейти в личный кабинет') ?>
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-gradient"></div>
    </section>

    <!-- Секция шагов/этапов -->
    <section class="steps-section">
        <div class="container">
            <h2 class="section-title">Этапы участия</h2>
            <p class="section-description">Пройдите все шаги для успешного участия в хакатоне</p>
            
            <div class="steps-timeline">
                <div class="step-item">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <h3 class="step-title">Регистрация</h3>
                        <p class="step-description">Зарегистрируйтесь на платформе и создайте свой профиль</p>
                        <?php if (!$user && $hackathonInfo['registration_enabled']): ?>
                        <a href="auth/register.php" class="step-action">Зарегистрироваться</a>
                        <?php elseif ($user): ?>
                        <div class="step-status completed">✓ Завершено</div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="step-connector"></div>
                
                <div class="step-item">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <h3 class="step-title">Создание команды</h3>
                        <p class="step-description">Сформируйте команду или присоединитесь к существующей</p>
                        <?php if ($user): ?>
                        <a href="team/create.php" class="step-action">Создать команду</a>
                        <?php else: ?>
                        <div class="step-status locked">Требуется регистрация</div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="step-connector"></div>
                
                <div class="step-item">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <h3 class="step-title">Разработка проекта</h3>
                        <p class="step-description">Работайте над проектом и загружайте материалы</p>
                        <?php if ($user): ?>
                        <a href="<?= hasRole('admin') ? 'admin/index.php' : 'dashboard.php' ?>" class="step-action"><?= hasRole('admin') ? 'Админ панель' : 'Перейти в кабинет' ?></a>
                        <?php else: ?>
                        <div class="step-status locked">Требуется регистрация</div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="step-connector"></div>
                
                <div class="step-item">
                    <div class="step-number">4</div>
                    <div class="step-content">
                        <h3 class="step-title">Презентация</h3>
                        <p class="step-description">Представьте свой проект судьям и участникам</p>
                        <div class="step-status">Скоро</div>
                    </div>
                </div>
                
                <div class="step-connector"></div>
                
                <div class="step-item">
                    <div class="step-number">5</div>
                    <div class="step-content">
                        <h3 class="step-title">Результаты</h3>
                        <p class="step-description">Узнайте результаты оценки и победителей</p>
                        <a href="ratings.php" class="step-action">Смотреть результаты</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Секция возможностей -->
    <section class="features">
        <div class="container">
            <h2 class="section-title">Возможности платформы</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                    </div>
                    <h3 class="feature-title">Регистрация команд</h3>
                    <p class="feature-description">Быстрая регистрация и создание команд для участия в хакатоне</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                        </svg>
                    </div>
                    <h3 class="feature-title">Загрузка проектов</h3>
                    <p class="feature-description">Удобная система загрузки презентаций, кода и демонстрационных материалов</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path>
                        </svg>
                    </div>
                    <h3 class="feature-title">Система судейства</h3>
                    <p class="feature-description">Прозрачная система оценки проектов по различным критериям</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                    <h3 class="feature-title">Рейтинговая таблица</h3>
                    <p class="feature-description">Отслеживайте результаты и позиции команд в режиме реального времени</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Футер -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <div class="footer-logo">
                        <svg class="logo-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                        </svg>
                        <span>HackPlatform</span>
                    </div>
                    <p class="footer-description">Современная платформа для проведения хакатонов</p>
                </div>
                <div class="footer-section">
                    <h4 class="footer-title">Навигация</h4>
                    <ul class="footer-links">
                        <li><a href="index.php">Главная</a></li>
                        <li><a href="projects.php">Проекты</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4 class="footer-title">Аккаунт</h4>
                    <ul class="footer-links">
                        <?php if ($user): ?>
                            <li><a href="<?= hasRole('admin') ? 'admin/index.php' : (hasRole('judge') ? 'judge/index.php' : 'dashboard.php') ?>"><?= hasRole('admin') ? 'Админ панель' : (hasRole('judge') ? 'Судейская панель' : 'Личный кабинет') ?></a></li>
                            <li><a href="auth/logout.php">Выход</a></li>
                        <?php else: ?>
                            <li><a href="auth/login.php">Вход</a></li>
                            <li><a href="auth/register.php">Регистрация</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 HackPlatform. Все права защищены.</p>
            </div>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
    <script src="assets/js/parallax.js"></script>
</body>
</html>
