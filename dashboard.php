<?php
require_once __DIR__ . '/includes/functions.php';
startSession();

// Проверка авторизации
if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$user = getCurrentUser();

// Админы перенаправляются на админ панель
if (hasRole('admin')) {
    redirect('admin/index.php');
}

$db = getDBConnection();

if (!$db) {
    die('Ошибка подключения к базе данных');
}

// Получаем активную задачу
$activeChallenge = $db->fetchOne(
    "SELECT * FROM challenges WHERE is_active = 1 ORDER BY id DESC LIMIT 1"
);

// Получаем команду пользователя
$userTeam = $db->fetchOne(
    "SELECT t.*, 
            (SELECT COUNT(*) FROM team_members WHERE team_id = t.id) as members_count,
            u.full_name as captain_name
     FROM team_members tm
     JOIN teams t ON tm.team_id = t.id
     JOIN users u ON t.captain_id = u.id
     WHERE tm.user_id = ?
     LIMIT 1",
    [$user['id']]
);

// Получаем проект команды, если есть
$teamProject = null;
if ($userTeam) {
    $teamProject = $db->fetchOne(
        "SELECT * FROM projects WHERE team_id = ? ORDER BY submission_date DESC LIMIT 1",
        [$userTeam['id']]
    );
}

// Проверяем, является ли пользователь капитаном
$isCaptain = $userTeam && $userTeam['captain_id'] == $user['id'];

// Получаем диплом команды, если есть
$teamDiploma = null;
if ($userTeam) {
    $teamDiploma = $db->fetchOne(
        "SELECT * FROM diplomas WHERE team_id = ?",
        [$userTeam['id']]
    );
}

// Получаем информацию о хакатоне
$hackathonInfo = getHackathonInfo();

$message = '';
$messageType = '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет - HackPlatform</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Экран загрузки -->
    <div id="loading-screen" class="loading-screen">
        <div class="loader-container">
            <div class="loader"></div>
            <div class="loading-text">Загрузка...</div>
        </div>
    </div>

    <div class="dashboard-layout">
        <!-- Боковая панель -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <svg class="logo-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                </svg>
                <span>HackPlatform</span>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="sidebar-link active">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                    Главная
                </a>
                <a href="challenge.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                    </svg>
                    Задача
                </a>
                <a href="solution.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    Решение
                </a>
                <?php if ($userTeam && $teamDiploma): ?>
                <a href="diploma.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Мой диплом
                </a>
                <?php endif; ?>
                <a href="teams.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                    Команды
                </a>
                <?php if (getSetting('ratings_enabled', '0') === '1'): ?>
                <a href="ratings.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    Рейтинг
                </a>
                <?php endif; ?>
                <a href="index.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                    </svg>
                    На сайт
                </a>
            </nav>
            
            <div class="sidebar-footer">
                <a href="profile.php" class="user-info" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 12px; margin-bottom: 15px; transition: var(--transition); cursor: pointer;">
                    <div class="user-avatar user-select-none">
                        <?php if (!empty($user['avatar'])): ?>
                            <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                        <?php elseif (!empty($user['github_avatar'])): ?>
                            <img src="<?= htmlspecialchars($user['github_avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                        <?php else: ?>
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 24px; height: 24px;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                        <?php endif; ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name user-select-none"><?= htmlspecialchars($user['full_name']) ?></div>
                        <div class="user-role user-select-none">Участник</div>
                    </div>
                </a>
                <a href="auth/logout.php" class="btn btn-outline btn-sm" style="width: 100%;">Выход</a>
            </div>
        </aside>

        <!-- Основной контент -->
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Добро пожаловать, <?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?>!</h1>
            </div>

            <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <div class="alert-content">
                    <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <?php if ($messageType === 'success'): ?>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        <?php else: ?>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        <?php endif; ?>
                    </svg>
                    <div class="alert-text">
                        <p><?= htmlspecialchars($message) ?></p>
                    </div>
                    <button onclick="this.parentElement.parentElement.style.display='none'" class="alert-close">&times;</button>
                </div>
            </div>
            <?php endif; ?>

            <!-- Текущая задача -->
            <?php if ($activeChallenge): ?>
            <div class="card" style="margin-bottom: 30px; border: 2px solid var(--color-primary); background: linear-gradient(135deg, var(--color-surface) 0%, rgba(16, 185, 129, 0.05) 100%);">
                <div class="card-header" style="background: rgba(16, 185, 129, 0.1); border-bottom: 2px solid rgba(16, 185, 129, 0.2);">
                    <h2 class="card-title" style="display: flex; align-items: center; gap: 10px;">
                        <svg style="width: 24px; height: 24px; color: var(--color-primary);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                        </svg>
                        Текущая задача хакатона
                    </h2>
                </div>
                <div class="card-body">
                    <h3 style="font-size: 1.4rem; font-weight: 700; color: var(--color-primary); margin-bottom: 15px;">
                        <?= htmlspecialchars($activeChallenge['title']) ?>
                    </h3>
                    <p style="color: var(--color-text-muted); line-height: 1.6; margin-bottom: 20px;">
                        <?= mb_substr(htmlspecialchars($activeChallenge['description']), 0, 200) ?>...
                    </p>
                    <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <svg style="width: 20px; height: 20px; color: var(--color-primary);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path>
                            </svg>
                            <span style="font-weight: 600; color: var(--color-text);"><?= $activeChallenge['points'] ?> баллов</span>
                        </div>
                        <a href="challenge.php?id=<?= $activeChallenge['id'] ?>" class="btn btn-primary">
                            Посмотреть задачу
                        </a>
                        <a href="solution.php" class="btn btn-success">
                            Отправить решение
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Шаги хакатона -->
            <div class="hackathon-timeline">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">График хакатона</h2>
                    </div>
                    <div class="card-body">
                        <div class="timeline-steps">
                            <?php 
                            $currentDate = time();
                            $steps = [
                                ['title' => 'Церемония открытия', 'date' => '16.10.2025 13:30', 'timestamp' => strtotime('2025-10-16 13:30')],
                                ['title' => 'Экспертная сессия 1 общая', 'date' => '16.10.2025 19:00', 'timestamp' => strtotime('2025-10-16 19:00')],
                                ['title' => 'Стоп коддинг', 'date' => '17.10.2025 11:30', 'timestamp' => strtotime('2025-10-17 11:30')],
                                ['title' => 'Питчинг', 'date' => '17.10.2025 16:00', 'timestamp' => strtotime('2025-10-17 16:00')],
                                ['title' => 'Работа экспертной комиссии', 'date' => '17.10.2025 18:00', 'timestamp' => strtotime('2025-10-17 18:00')],
                                ['title' => 'Объявление результатов и награждение', 'date' => '17.10.2025 19:00', 'timestamp' => strtotime('2025-10-17 19:00')]
                            ];
                            
                            foreach ($steps as $index => $step):
                                $isPassed = $currentDate > $step['timestamp'];
                                $isCurrent = $currentDate >= $step['timestamp'] && $currentDate < ($steps[$index + 1]['timestamp'] ?? PHP_INT_MAX);
                            ?>
                            <div class="timeline-step <?= $isPassed ? 'completed' : ($isCurrent ? 'current' : '') ?>">
                                <div class="timeline-step-marker">
                                    <?php if ($isPassed): ?>
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    <?php else: ?>
                                        <span><?= $index + 1 ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="timeline-step-content">
                                    <h4><?= htmlspecialchars($step['title']) ?></h4>
                                    <p>до <?= htmlspecialchars($step['date']) ?></p>
                                </div>
                            </div>
                            <?php if ($index < count($steps) - 1): ?>
                            <div class="timeline-connector"></div>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Кнопка чата -->
                <a href="https://t.me/+mU2S-7qbc0IxMzVi" target="_blank" class="telegram-chat-btn">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 0C5.373 0 0 5.373 0 12s5.373 12 12 12 12-5.373 12-12S18.627 0 12 0zm5.894 8.221l-1.97 9.28c-.145.658-.537.818-1.084.508l-3-2.21-1.446 1.394c-.14.18-.357.295-.6.295-.002 0-.003 0-.005 0l.213-3.054 5.56-5.022c.24-.213-.054-.334-.373-.121l-6.869 4.326-2.96-.924c-.64-.203-.654-.64.135-.954l11.566-4.458c.538-.196 1.006.128.832.941z"/>
                    </svg>
                    <span>Общий чат участников</span>
                </a>
                
                <!-- Описание хакатона -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">О хакатоне</h2>
                    </div>
                    <div class="card-body">
                        <p style="line-height: 1.8; color: var(--color-text-muted);">
                            <?= htmlspecialchars($hackathonInfo['description']) ?>
                        </p>
                        <div style="margin-top: 20px; display: flex; flex-wrap: wrap; gap: 15px;">
                            <div style="flex: 1; min-width: 200px; padding: 15px; background: rgba(255,255,255,0.02); border-radius: 8px;">
                                <div style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 5px;">Дата проведения</div>
                                <div style="font-weight: 600;"><?= htmlspecialchars($hackathonInfo['date']) ?></div>
                            </div>
                            <div style="flex: 1; min-width: 200px; padding: 15px; background: rgba(255,255,255,0.02); border-radius: 8px;">
                                <div style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 5px;">Статус регистрации</div>
                                <div style="font-weight: 600;"><?= $hackathonInfo['registration_enabled'] ? 'Открыта' : 'Закрыта' ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>
