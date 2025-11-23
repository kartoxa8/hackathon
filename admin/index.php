<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();

// Проверка прав администратора
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$db = getDBConnection();

if (!$db) {
    die('Ошибка подключения к базе данных');
}

// Получение статистики
$stats = [
    'users' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'participant'")['count'],
    'teams' => $db->fetchOne("SELECT COUNT(*) as count FROM teams")['count'],
    'solutions_pending' => $db->fetchOne("SELECT COUNT(*) as count FROM solutions WHERE status = 'submitted'")['count'],
    'judges' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'judge'")['count']
];

// Получение настроек
$settings = [
    'registration_enabled' => getSetting('registration_enabled', '1'),
    'ratings_enabled' => getSetting('ratings_enabled', '0'),
    'hackathon_name' => getSetting('hackathon_name', ''),
    'hackathon_date' => getSetting('hackathon_date', ''),
    'hackathon_description' => getSetting('hackathon_description', '')
];

// Обработка изменения настроек
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'toggle_registration') {
        $currentStatus = $settings['registration_enabled'];
        $newStatus = $currentStatus === '1' ? '0' : '1';
        
        if (setSetting('registration_enabled', $newStatus)) {
            $settings['registration_enabled'] = $newStatus;
            $statusText = $newStatus === '1' ? 'открыта' : 'закрыта';
            $message = "Регистрация успешно {$statusText}";
            $messageType = 'success';
            logActivity('registration_toggled', 'settings', null);
        } else {
            $message = 'Ошибка при изменении настроек';
            $messageType = 'error';
        }
    } elseif ($action === 'toggle_ratings') {
        $currentStatus = $settings['ratings_enabled'];
        $newStatus = $currentStatus === '1' ? '0' : '1';
        
        if (setSetting('ratings_enabled', $newStatus)) {
            $settings['ratings_enabled'] = $newStatus;
            $statusText = $newStatus === '1' ? 'открыт' : 'закрыт';
            $message = "Рейтинг успешно {$statusText}";
            $messageType = 'success';
            logActivity('ratings_toggled', 'settings', null);
        } else {
            $message = 'Ошибка при изменении настроек';
            $messageType = 'error';
        }
    } elseif ($action === 'update_settings') {
        $hackathonName = sanitize($_POST['hackathon_name'] ?? '');
        $hackathonDate = sanitize($_POST['hackathon_date'] ?? '');
        $hackathonDescription = sanitize($_POST['hackathon_description'] ?? '');
        
        $success = true;
        $success = $success && setSetting('hackathon_name', $hackathonName);
        $success = $success && setSetting('hackathon_date', $hackathonDate);
        $success = $success && setSetting('hackathon_description', $hackathonDescription);
        
        if ($success) {
            $settings['hackathon_name'] = $hackathonName;
            $settings['hackathon_date'] = $hackathonDate;
            $settings['hackathon_description'] = $hackathonDescription;
            $message = 'Настройки успешно обновлены';
            $messageType = 'success';
            logActivity('settings_updated');
        } else {
            $message = 'Ошибка при обновлении настроек';
            $messageType = 'error';
        }
    }
}

// Получение последних действий
$recentActivity = $db->fetchAll(
    "SELECT al.*, u.full_name, u.email 
     FROM activity_logs al 
     LEFT JOIN users u ON al.user_id = u.id 
     ORDER BY al.created_at DESC 
     LIMIT 10"
);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель администратора - HackPlatform</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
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
                <span>Админ-панель</span>
            </div>
            
            <nav class="sidebar-nav">
                <a href="index.php" class="sidebar-link active">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                    Главная
                </a>
                <a href="users.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                    Пользователи
                </a>
                <a href="teams.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    Команды
                </a>
                <a href="challenges.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                    </svg>
                    Задачи
                </a>
                <a href="solutions.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                    </svg>
                    Оценка решений
                </a>
                <a href="diplomas.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Дипломы
                </a>
                <a href="ratings.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    Рейтинг
                </a>
                <a href="../index.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                    </svg>
                    На сайт
                </a>
            </nav>
            
            <div class="sidebar-footer">
                <a href="../profile.php" class="user-info" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
                    <div class="user-avatar">
                        <?php 
                        $avatarSrc = '';
                        if (!empty($user['avatar'])) {
                            $avatarSrc = '../' . htmlspecialchars($user['avatar']);
                        } elseif (!empty($user['github_avatar'])) {
                            $avatarSrc = htmlspecialchars($user['github_avatar']);
                        } else {
                            // Получаем дефолтную аватарку для роли
                            $defaultAvatar = getRandomDefaultAvatar($user['role']);
                            if ($defaultAvatar) {
                                $avatarSrc = '../' . $defaultAvatar;
                            }
                        }
                        
                        if ($avatarSrc): ?>
                            <img src="<?= $avatarSrc ?>" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                        <?php else: ?>
                            <?= mb_strtoupper(mb_substr($user['full_name'], 0, 1, 'UTF-8'), 'UTF-8') ?>
                        <?php endif; ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?= htmlspecialchars($user['full_name']) ?></div>
                        <div class="user-role">Администратор</div>
                    </div>
                </a>
                <a href="../auth/logout.php" class="btn btn-outline btn-sm">Выход</a>
            </div>
        </aside>

        <!-- Основной контент -->
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Панель администратора</h1>
                <button onclick="testNotifications()" class="btn btn-outline" style="gap: 8px;">
                    <svg style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                    </svg>
                    Тест уведомлений
                </button>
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

            <!-- Статистика -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon stat-icon-blue">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $stats['users'] ?></div>
                        <div class="stat-label">Участников</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-green">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $stats['teams'] ?></div>
                        <div class="stat-label">Команд</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-purple">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $stats['solutions_pending'] ?></div>
                        <div class="stat-label">Решений на оценке</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-orange">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $stats['judges'] ?></div>
                        <div class="stat-label">Судей</div>
                    </div>
                </div>
            </div>

            <!-- Управление регистрацией -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Управление регистрацией</h2>
                </div>
                <div class="card-body">
                    <div class="registration-control">
                        <div class="registration-status">
                            <div class="status-indicator <?= $settings['registration_enabled'] === '1' ? 'status-active' : 'status-inactive' ?>"></div>
                            <div>
                                <h3>Статус регистрации</h3>
                                <p>Регистрация на хакатон сейчас <strong><?= $settings['registration_enabled'] === '1' ? 'открыта' : 'закрыта' ?></strong></p>
                            </div>
                        </div>
                        <form method="POST" action="" style="display: inline;">
                            <input type="hidden" name="action" value="toggle_registration">
                            <button type="submit" class="btn <?= $settings['registration_enabled'] === '1' ? 'btn-danger' : 'btn-success' ?>">
                                <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <?php if ($settings['registration_enabled'] === '1'): ?>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    <?php else: ?>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    <?php endif; ?>
                                </svg>
                                <?= $settings['registration_enabled'] === '1' ? 'Закрыть регистрацию' : 'Открыть регистрацию' ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Управление рейтингом -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Управление рейтингом</h2>
                </div>
                <div class="card-body">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 15px;">
                                <svg style="width: 48px; height: 48px; color: var(--color-primary);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                </svg>
                                <div>
                                    <h3>Статус рейтинга</h3>
                                    <p>Рейтинг команд сейчас <strong><?= $settings['ratings_enabled'] === '1' ? 'открыт' : 'закрыт' ?></strong> для участников</p>
                                </div>
                            </div>
                        </div>
                        <form method="POST" action="" style="display: inline;">
                            <input type="hidden" name="action" value="toggle_ratings">
                            <button type="submit" class="btn <?= $settings['ratings_enabled'] === '1' ? 'btn-danger' : 'btn-success' ?>">
                                <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <?php if ($settings['ratings_enabled'] === '1'): ?>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    <?php else: ?>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    <?php endif; ?>
                                </svg>
                                <?= $settings['ratings_enabled'] === '1' ? 'Закрыть рейтинг' : 'Открыть рейтинг' ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Настройки хакатона -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Настройки хакатона</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="" class="settings-form">
                        <input type="hidden" name="action" value="update_settings">
                        
                        <div class="form-group">
                            <label for="hackathon_name" class="form-label">Название хакатона</label>
                            <input 
                                type="text" 
                                id="hackathon_name" 
                                name="hackathon_name" 
                                class="form-input"
                                value="<?= htmlspecialchars($settings['hackathon_name']) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="hackathon_date" class="form-label">Даты проведения</label>
                            <input 
                                type="text" 
                                id="hackathon_date" 
                                name="hackathon_date" 
                                class="form-input"
                                placeholder="24 - 26 октября"
                                value="<?= htmlspecialchars($settings['hackathon_date']) ?>"
                            >
                        </div>

                        <div class="form-group">
                            <label for="hackathon_description" class="form-label">Описание</label>
                            <input 
                                type="text" 
                                id="hackathon_description" 
                                name="hackathon_description" 
                                class="form-input"
                                value="<?= htmlspecialchars($settings['hackathon_description']) ?>"
                            >
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            Сохранить изменения
                        </button>
                    </form>
                </div>
            </div>

            <!-- Последняя активность -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Последняя активность</h2>
                </div>
                <div class="card-body">
                    <div class="activity-list">
                        <?php if (empty($recentActivity)): ?>
                        <p class="text-muted">Нет активности</p>
                        <?php else: ?>
                        <?php foreach ($recentActivity as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                </svg>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title">
                                    <?= htmlspecialchars($activity['full_name'] ?? 'Система') ?> 
                                    <span class="text-muted">- <?= htmlspecialchars($activity['action']) ?></span>
                                </div>
                                <div class="activity-time"><?= formatDate($activity['created_at']) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/js/main.js"></script>
    <script>
        function testNotifications() {
            const notifications = [
                {
                    type: 'success',
                    title: 'Успешно!',
                    message: 'Это уведомление об успешном выполнении операции',
                    icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'
                },
                {
                    type: 'error',
                    title: 'Ошибка!',
                    message: 'Произошла ошибка при выполнении операции',
                    icon: 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z'
                },
                {
                    type: 'warning',
                    title: 'Внимание!',
                    message: 'Это предупреждение о потенциальной проблеме',
                    icon: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'
                },
                {
                    type: 'info',
                    title: 'Информация',
                    message: 'Это информационное уведомление для пользователя',
                    icon: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'
                }
            ];
            
            let delay = 0;
            notifications.forEach((notif, index) => {
                setTimeout(() => {
                    showNotification(notif.type, notif.title, notif.message, notif.icon);
                }, delay);
                delay += 1500; // Задержка между уведомлениями
            });
        }
        
        function showNotification(type, title, message, iconPath) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.style.top = '20px';
            alertDiv.style.right = '20px';
            
            alertDiv.innerHTML = `
                <div class="alert-content">
                    <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="${iconPath}"></path>
                    </svg>
                    <div class="alert-text">
                        <strong>${title}</strong>
                        <p>${message}</p>
                    </div>
                    <button class="alert-close" onclick="closeAlert(this)">&times;</button>
                    <div class="alert-progress"></div>
                </div>
            `;
            
            document.body.appendChild(alertDiv);
            
            // Автоматическое закрытие через 5 секунд
            setTimeout(() => {
                if (alertDiv.parentElement) {
                    alertDiv.classList.add('hiding');
                    setTimeout(() => {
                        if (alertDiv.parentElement) {
                            alertDiv.remove();
                        }
                    }, 400);
                }
            }, 5000);
        }
        
        function closeAlert(button) {
            const alert = button.closest('.alert');
            alert.classList.add('hiding');
            setTimeout(() => {
                alert.remove();
            }, 400);
        }
    </script>
</body>
</html>
