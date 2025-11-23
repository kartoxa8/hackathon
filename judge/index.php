<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();

// Проверка прав судьи
if (!isLoggedIn() || !hasRole('judge')) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$db = getDBConnection();

if (!$db) {
    die('Ошибка подключения к базе данных');
}

// Получаем все решения для оценки
$solutions = $db->fetchAll(
    "SELECT s.*, t.team_name, u.full_name as captain_name
     FROM solutions s
     JOIN teams t ON s.team_id = t.id
     JOIN users u ON t.captain_id = u.id
     WHERE s.status IN ('submitted', 'approved', 'rejected')
     ORDER BY s.created_at DESC"
);

// Статистика
$stats = [
    'total_solutions' => count($solutions),
    'evaluated' => 0,
    'pending' => 0
];

foreach ($solutions as $solution) {
    if ($solution['status'] === 'approved' || $solution['status'] === 'rejected') {
        $stats['evaluated']++;
    } else {
        $stats['pending']++;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Судейская панель - HackPlatform</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
                <span>Судейская панель</span>
            </div>
            
            <nav class="sidebar-nav">
                <a href="index.php" class="sidebar-link active">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                    Главная
                </a>
                <a href="challenge.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                    </svg>
                    Задача
                </a>
                <a href="solutions.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                    </svg>
                    Оценка решений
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
                        <div class="user-role">Судья</div>
                    </div>
                </a>
                <a href="../auth/logout.php" class="btn btn-outline btn-sm" style="width: 100%;">Выход</a>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Панель судьи</h1>
            </div>

            <!-- Статистика -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon stat-icon-blue">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $stats['total_solutions'] ?></div>
                        <div class="stat-label">Всего решений</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-green">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $stats['evaluated'] ?></div>
                        <div class="stat-label">Оценено вами</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-orange">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= $stats['pending'] ?></div>
                        <div class="stat-label">Ожидают оценки</div>
                    </div>
                </div>
            </div>

            <!-- Список решений -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Решения для оценки</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($solutions)): ?>
                    <div style="text-align: center; padding: 40px 20px;">
                        <svg style="width: 80px; height: 80px; color: var(--color-text-muted); margin-bottom: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <h3 style="margin-bottom: 10px;">Нет решений для оценки</h3>
                        <p style="color: var(--color-text-muted);">Решения появятся здесь после их отправки командами</p>
                    </div>
                    <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Команда</th>
                                    <th>Капитан</th>
                                    <th>Статус</th>
                                    <th>Оценка</th>
                                    <th>Дата</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($solutions as $solution): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($solution['team_name']) ?></strong>
                                    </td>
                                    <td><?= htmlspecialchars($solution['captain_name']) ?></td>
                                    <td>
                                        <?php if ($solution['status'] === 'approved'): ?>
                                        <span class="badge badge-success">Одобрено</span>
                                        <?php elseif ($solution['status'] === 'rejected'): ?>
                                        <span class="badge badge-danger">Отклонено</span>
                                        <?php else: ?>
                                        <span class="badge badge-warning">На проверке</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($solution['score']): ?>
                                        <strong style="color: var(--color-primary);"><?= number_format($solution['score'], 1) ?></strong>
                                        <?php else: ?>
                                        <span style="color: var(--color-text-muted);">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="color: var(--color-text-muted); font-size: 0.9rem;">
                                        <?= formatDate($solution['created_at'], 'd.m.Y H:i') ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="../admin/solutions.php" class="btn btn-primary btn-sm">
                                                Оценить
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
