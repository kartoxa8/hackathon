<?php
require_once __DIR__ . '/includes/functions.php';
startSession();

if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$user = getCurrentUser();
$db = getDBConnection();

if (!$db) {
    die('Ошибка подключения к базе данных');
}

// Обработка действий администратора
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && hasRole('admin')) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete_team') {
        $teamId = intval($_POST['team_id']);
        
        // Удаляем все связанные данные
        $db->query("DELETE FROM team_members WHERE team_id = ?", [$teamId]);
        $db->query("DELETE FROM solutions WHERE team_id = ?", [$teamId]);
        $db->query("DELETE FROM diplomas WHERE team_id = ?", [$teamId]);
        $success = $db->query("DELETE FROM teams WHERE id = ?", [$teamId]);
        
        if ($success) {
            $message = 'Команда успешно удалена';
            $messageType = 'success';
            logActivity('team_deleted', 'team', $teamId);
        } else {
            $message = 'Ошибка при удалении команды';
            $messageType = 'error';
        }
    }
}

// Проверка доступа к рейтингу
$ratingsEnabled = getSetting('ratings_enabled', '0');

// Только админы и судьи видят рейтинг всегда
if ($ratingsEnabled !== '1' && !hasRole('admin') && !hasRole('judge')) {
    redirect('dashboard.php');
}

// Получаем рейтинг команд
$teams = $db->fetchAll(
    "SELECT 
        t.id,
        t.team_name,
        t.university,
        t.avatar,
        u.full_name as captain_name,
        COUNT(DISTINCT tm.user_id) as members_count,
        COALESCE(SUM(s.score), 0) as total_score,
        COUNT(DISTINCT CASE WHEN s.status = 'approved' THEN s.id END) as approved_solutions,
        d.id as has_diploma
     FROM teams t
     JOIN users u ON t.captain_id = u.id
     LEFT JOIN team_members tm ON t.id = tm.team_id
     LEFT JOIN solutions s ON t.id = s.team_id AND s.status = 'approved'
     LEFT JOIN diplomas d ON t.id = d.team_id
     GROUP BY t.id
     HAVING total_score > 0
     ORDER BY total_score DESC, approved_solutions DESC, t.team_name ASC"
);

// Получаем команду текущего пользователя
$userTeam = $db->fetchOne(
    "SELECT t.* FROM team_members tm
     JOIN teams t ON tm.team_id = t.id
     WHERE tm.user_id = ?
     LIMIT 1",
    [$user['id']]
);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Рейтинг команд - HackPlatform</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .rating-card {
            background: var(--color-surface);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .rating-card:hover {
            border-color: var(--color-primary);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.15);
        }
        
        .rating-card.my-team {
            border-color: var(--color-primary);
            background: linear-gradient(135deg, var(--color-surface) 0%, rgba(16, 185, 129, 0.05) 100%);
        }
        
        .rating-position {
            font-size: 2rem;
            font-weight: 800;
            color: var(--color-text-muted);
            min-width: 60px;
            text-align: center;
        }
        
        .rating-position.top-1 { color: #FFD700; }
        .rating-position.top-2 { color: #C0C0C0; }
        .rating-position.top-3 { color: #CD7F32; }
        
        .team-avatar {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            overflow: hidden;
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.2) 0%, rgba(16, 185, 129, 0.05) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid rgba(16, 185, 129, 0.3);
            flex-shrink: 0;
        }
        
        .team-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .team-avatar-letter {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--color-primary);
        }
        
        .rating-team-info {
            flex: 1;
        }
        
        .rating-team-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--color-text);
            margin-bottom: 5px;
        }
        
        .rating-score {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--color-primary);
            text-align: center;
            min-width: 100px;
        }
        
        .rating-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 500;
            background: rgba(16, 185, 129, 0.1);
            color: var(--color-success);
        }
        
        .empty-ratings {
            text-align: center;
            padding: 60px 20px;
            color: var(--color-text-muted);
        }
        
        .empty-ratings svg {
            width: 64px;
            height: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .team-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .team-actions .btn {
            padding: 6px 12px;
            font-size: 0.85rem;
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
                <span>HackPlatform</span>
            </div>
            
            <nav class="sidebar-nav">
                <?php if (hasRole('admin')): ?>
                <a href="admin/index.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                    Админ панель
                </a>
                <a href="admin/solutions.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                    </svg>
                    Оценка решений
                </a>
                <a href="ratings.php" class="sidebar-link active">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    Рейтинг
                </a>
                <a href="index.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                    </svg>
                    На сайт
                </a>
                <?php elseif (hasRole('judge')): 
                    redirect('judge/ratings.php');
                else: ?>
                <a href="dashboard.php" class="sidebar-link">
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
                <?php if (!hasRole('judge')): ?>
                <?php if ($userTeam): 
                    $db2 = getDBConnection();
                    $teamDiploma = $db2->fetchOne(
                        "SELECT * FROM diplomas WHERE team_id = ?",
                        [$userTeam['id']]
                    );
                ?>
                <?php if ($userTeam && $teamDiploma): ?>
                <a href="diploma.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Мой диплом
                </a>
                <?php endif; ?>
                <?php endif; ?>
                <a href="teams.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                    Команды
                </a>
                <a href="ratings.php" class="sidebar-link active">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    Рейтинг
                </a>
                <a href="index.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                    </svg>
                    На сайт
                </a>
                <?php endif; ?>
                <?php endif; ?>
            </nav>
            
            <div class="sidebar-footer">
                <a href="<?= hasRole('admin') ? 'admin/profile.php' : (hasRole('judge') ? 'judge/profile.php' : 'profile.php') ?>" class="user-info" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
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
                        <div class="user-role user-select-none"><?= hasRole('admin') ? 'Администратор' : (hasRole('judge') ? 'Судья' : 'Участник') ?></div>
                    </div>
                </a>
                <a href="auth/logout.php" class="btn btn-outline btn-sm" style="width: 100%;">Выход</a>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">🏆 Рейтинг команд</h1>
                <p style="color: var(--color-text-muted); margin-top: 10px;">
                    Итоговые результаты хакатона
                </p>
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
                    <button class="alert-close">&times;</button>
                    <div class="alert-progress"></div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (empty($teams)): ?>
            <div class="card">
                <div class="card-body">
                    <div class="empty-ratings">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                        <h3 style="margin-bottom: 10px;">Рейтинг пока пуст</h3>
                        <p>Команды появятся после оценки их решений</p>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="card">
                <div class="card-body" style="padding: 30px;">
                    <?php 
                    $position = 1;
                    foreach ($teams as $team): 
                        $isMyTeam = $userTeam && $userTeam['id'] == $team['id'];
                        $positionClass = '';
                        if ($position === 1) $positionClass = 'top-1';
                        elseif ($position === 2) $positionClass = 'top-2';
                        elseif ($position === 3) $positionClass = 'top-3';
                    ?>
                    <div class="rating-card <?= $isMyTeam ? 'my-team' : '' ?>">
                        <div class="rating-position <?= $positionClass ?>">
                            <?= $position ?>
                        </div>
                        <div class="team-avatar">
                            <?php if (!empty($team['avatar'])): ?>
                                <img src="<?= htmlspecialchars($team['avatar']) ?>" alt="<?= htmlspecialchars($team['team_name']) ?>">
                            <?php else: ?>
                                <div class="team-avatar-letter">
                                    <?= mb_strtoupper(mb_substr($team['team_name'], 0, 1, 'UTF-8'), 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="rating-team-info">
                            <div class="rating-team-name">
                                <?= htmlspecialchars($team['team_name']) ?>
                                <?php if ($isMyTeam): ?>
                                <span class="rating-badge" style="background: rgba(16, 185, 129, 0.2); margin-left: 10px;">
                                    ⭐ Ваша команда
                                </span>
                                <?php endif; ?>
                            </div>
                            <div style="color: var(--color-text-muted); font-size: 0.9rem; margin-top: 5px;">
                                Капитан: <?= htmlspecialchars($team['captain_name']) ?>
                                <?php if ($team['university']): ?>
                                • <?= htmlspecialchars($team['university']) ?>
                                <?php endif; ?>
                            </div>
                            <div style="margin-top: 8px; display: flex; gap: 10px; flex-wrap: wrap;">
                                <span style="color: var(--color-text-muted); font-size: 0.85rem;">
                                    👥 <?= $team['members_count'] ?> участников
                                </span>
                                <span style="color: var(--color-text-muted); font-size: 0.85rem;">
                                    ✅ <?= $team['approved_solutions'] ?> решений
                                </span>
                                <?php if ($team['has_diploma']): ?>
                                <span class="rating-badge">
                                    🏆 Диплом получен
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div style="display: flex; flex-direction: column; align-items: center; gap: 10px;">
                            <div class="rating-score">
                                <?= number_format($team['total_score'], 1) ?>
                            </div>
                            <?php if (hasRole('admin')): ?>
                            <div class="team-actions">
                                <a href="admin/teams.php?view=<?= $team['id'] ?>" class="btn btn-sm btn-outline">
                                    Просмотр
                                </a>
                                <button onclick="deleteTeam(<?= $team['id'] ?>, '<?= htmlspecialchars($team['team_name']) ?>')" class="btn btn-sm btn-danger">
                                    Удалить
                                </button>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php 
                    $position++;
                    endforeach; 
                    ?>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        function deleteTeam(teamId, teamName) {
            if (confirm(`Вы уверены, что хотите удалить команду "${teamName}"?\n\nВместе с командой будут удалены:\n- Все участники команды\n- Все решения команды\n- Дипломы команды\n\nЭто действие необратимо!`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_team">
                    <input type="hidden" name="team_id" value="${teamId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
    <script src="assets/js/main.js"></script>
</body>
</html>