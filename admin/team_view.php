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

// Получаем ID команды
$teamId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$teamId) {
    redirect('teams.php');
}

// Получаем информацию о команде
$team = $db->fetchOne(
    "SELECT t.*, u.full_name as captain_name, u.email as captain_email
     FROM teams t
     JOIN users u ON t.captain_id = u.id
     WHERE t.id = ?",
    [$teamId]
);

if (!$team) {
    redirect('teams.php');
}

// Получаем участников команды
$members = $db->fetchAll(
    "SELECT u.*, tm.role, tm.joined_at
     FROM team_members tm
     JOIN users u ON tm.user_id = u.id
     WHERE tm.team_id = ?
     ORDER BY tm.role DESC, tm.joined_at ASC",
    [$teamId]
);

// Получаем решение команды
$solution = $db->fetchOne(
    "SELECT * FROM solutions WHERE team_id = ? ORDER BY created_at DESC LIMIT 1",
    [$teamId]
);

// Получаем диплом команды
$diploma = $db->fetchOne(
    "SELECT * FROM diplomas WHERE team_id = ?",
    [$teamId]
);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($team['team_name']) ?> - Админ-панель</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .team-header {
            background: var(--color-surface);
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 20px;
            display: flex;
            align-items: start;
            gap: 20px;
        }
        
        .team-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: 700;
            color: white;
            flex-shrink: 0;
        }
        
        .team-info-section {
            background: var(--color-surface);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
        }
        
        .section-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--color-text);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--color-border);
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 8px;
            margin-bottom: 10px;
        }
        
        .member-card {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .member-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            font-weight: 700;
            color: white;
            flex-shrink: 0;
        }
        
        .member-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .status-submitted {
            background: rgba(59, 130, 246, 0.1);
            color: var(--color-primary);
        }
        
        .status-approved {
            background: rgba(16, 185, 129, 0.1);
            color: var(--color-success);
        }
        
        .status-rejected {
            background: rgba(239, 68, 68, 0.1);
            color: var(--color-error);
        }
        
        .status-none {
            background: rgba(156, 163, 175, 0.1);
            color: var(--color-text-muted);
        }
    </style>
</head>
<body>
    <div id="loading-screen" class="loading-screen">
        <div class="loader-container">
            <div class="loader"></div>
            <div class="loading-text">Загрузка...</div>
        </div>
    </div>

    <div class="dashboard-layout">
        <aside class="sidebar">
            <div class="sidebar-header">
                <svg class="logo-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                </svg>
                <span>Админ-панель</span>
            </div>
            
            <nav class="sidebar-nav">
                <a href="index.php" class="sidebar-link">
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
                <a href="teams.php" class="sidebar-link active">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    Команды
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
                <a href="profile.php" class="user-info" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
                    <div class="user-avatar">
                        <?php if (!empty($user['avatar'])): ?>
                            <img src="../<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                        <?php elseif (!empty($user['github_avatar'])): ?>
                            <img src="<?= htmlspecialchars($user['github_avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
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

        <main class="main-content">
            <div class="page-header" style="margin-bottom: 20px;">
                <div>
                    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 8px;">
                        <a href="teams.php" class="btn btn-outline btn-sm">
                            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                            </svg>
                            Назад к командам
                        </a>
                    </div>
                    <h1 class="page-title"><?= htmlspecialchars($team['team_name']) ?></h1>
                    <p style="color: var(--color-text-muted); margin-top: 8px;">
                        Просмотр информации о команде
                    </p>
                </div>
            </div>

            <!-- Основная информация -->
            <div class="team-header">
                <div class="team-avatar">
                    <?= mb_strtoupper(mb_substr($team['team_name'], 0, 1, 'UTF-8'), 'UTF-8') ?>
                </div>
                <div style="flex: 1;">
                    <h2 style="font-size: 1.5rem; margin-bottom: 10px;"><?= htmlspecialchars($team['team_name']) ?></h2>
                    <?php if ($team['university']): ?>
                    <p style="color: var(--color-text-muted); margin-bottom: 5px;">
                        <strong>🎓</strong> <?= htmlspecialchars($team['university']) ?>
                    </p>
                    <?php endif; ?>
                    <p style="color: var(--color-text-muted);">
                        <strong>👤 Капитан:</strong> <?= htmlspecialchars($team['captain_name']) ?> 
                        (<?= htmlspecialchars($team['captain_email']) ?>)
                    </p>
                </div>
                <div style="text-align: right;">
                    <div style="color: var(--color-text-muted); font-size: 0.9rem; margin-bottom: 5px;">
                        Создана: <?= formatDate($team['created_at'], 'd.m.Y') ?>
                    </div>
                    <div style="color: var(--color-text-muted); font-size: 0.9rem;">
                        Участников: <?= count($members) ?>
                    </div>
                </div>
            </div>

            <!-- Описание -->
            <?php if ($team['description']): ?>
            <div class="team-info-section">
                <h3 class="section-title">Описание</h3>
                <p style="line-height: 1.6; color: var(--color-text);">
                    <?= nl2br(htmlspecialchars($team['description'])) ?>
                </p>
            </div>
            <?php endif; ?>

            <!-- Участники -->
            <div class="team-info-section">
                <h3 class="section-title">Участники команды (<?= count($members) ?>)</h3>
                <?php foreach ($members as $member): ?>
                <div class="member-card">
                    <div class="member-avatar">
                        <?php if (!empty($member['avatar'])): ?>
                            <img src="../<?= htmlspecialchars($member['avatar']) ?>" alt="Avatar">
                        <?php elseif (!empty($member['github_avatar'])): ?>
                            <img src="<?= htmlspecialchars($member['github_avatar']) ?>" alt="Avatar">
                        <?php else: ?>
                            <?= mb_strtoupper(mb_substr($member['full_name'], 0, 1, 'UTF-8'), 'UTF-8') ?>
                        <?php endif; ?>
                    </div>
                    <div style="flex: 1;">
                        <div style="font-weight: 600; margin-bottom: 3px;">
                            <?= htmlspecialchars($member['full_name']) ?>
                            <?php if ($member['role'] === 'captain'): ?>
                            <span style="color: var(--color-primary); font-size: 0.85rem;"> (Капитан)</span>
                            <?php endif; ?>
                        </div>
                        <div style="color: var(--color-text-muted); font-size: 0.9rem;">
                            <?= htmlspecialchars($member['email']) ?>
                        </div>
                    </div>
                    <div style="text-align: right; color: var(--color-text-muted); font-size: 0.85rem;">
                        Присоединился:<br>
                        <?= formatDate($member['joined_at'], 'd.m.Y') ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Решение -->
            <div class="team-info-section">
                <h3 class="section-title">Решение</h3>
                <?php if ($solution): ?>
                <div class="info-row">
                    <span style="color: var(--color-text-muted);">Статус:</span>
                    <span>
                        <?php if ($solution['status'] === 'submitted'): ?>
                            <span class="status-badge status-submitted">📝 На проверке</span>
                        <?php elseif ($solution['status'] === 'approved'): ?>
                            <span class="status-badge status-approved">✅ Одобрено</span>
                        <?php elseif ($solution['status'] === 'rejected'): ?>
                            <span class="status-badge status-rejected">❌ Отклонено</span>
                        <?php else: ?>
                            <span class="status-badge status-none">⏳ Черновик</span>
                        <?php endif; ?>
                    </span>
                </div>
                <?php if ($solution['score']): ?>
                <div class="info-row">
                    <span style="color: var(--color-text-muted);">Оценка:</span>
                    <span style="font-weight: 700; color: var(--color-primary); font-size: 1.1rem;">
                        <?= number_format($solution['score'], 1) ?>
                    </span>
                </div>
                <?php endif; ?>
                <div class="info-row">
                    <span style="color: var(--color-text-muted);">Дата отправки:</span>
                    <span style="font-weight: 600;">
                        <?= formatDate($solution['created_at'], 'd.m.Y H:i') ?>
                    </span>
                </div>
                <div style="margin-top: 15px;">
                    <a href="solutions.php" class="btn btn-primary">
                        Перейти к оценке решений
                    </a>
                </div>
                <?php else: ?>
                <p style="color: var(--color-text-muted); text-align: center; padding: 20px;">
                    Команда еще не отправила решение
                </p>
                <?php endif; ?>
            </div>

            <!-- Диплом -->
            <div class="team-info-section">
                <h3 class="section-title">Диплом</h3>
                <?php if ($diploma): ?>
                <div class="info-row">
                    <span style="color: var(--color-text-muted);">Статус:</span>
                    <span class="status-badge status-approved">🏆 Диплом выдан</span>
                </div>
                <div class="info-row">
                    <span style="color: var(--color-text-muted);">Дата загрузки:</span>
                    <span style="font-weight: 600;">
                        <?= formatDate($diploma['uploaded_at'], 'd.m.Y H:i') ?>
                    </span>
                </div>
                <div style="margin-top: 15px;">
                    <a href="../<?= htmlspecialchars($diploma['file_path']) ?>" target="_blank" class="btn btn-outline">
                        <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        Просмотреть диплом
                    </a>
                </div>
                <?php else: ?>
                <p style="color: var(--color-text-muted); text-align: center; padding: 20px;">
                    Диплом еще не загружен
                </p>
                <div style="text-align: center;">
                    <a href="diplomas.php" class="btn btn-primary">
                        Загрузить диплом
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
