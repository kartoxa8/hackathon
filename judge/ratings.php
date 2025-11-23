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

// Получаем рейтинг команд
$teams = $db->fetchAll(
    "SELECT 
        t.id,
        t.team_name,
        t.university,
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
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Рейтинг команд - HackPlatform</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .rating-table {
            width: 100%;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 12px;
            overflow: hidden;
        }
        
        .rating-header {
            display: grid;
            grid-template-columns: 80px 1fr 150px 150px 120px;
            gap: 20px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.05);
            font-weight: 600;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        }
        
        .rating-row {
            display: grid;
            grid-template-columns: 80px 1fr 150px 150px 120px;
            gap: 20px;
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            transition: var(--transition);
        }
        
        .rating-row:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .rating-position {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--color-primary);
        }
        
        .rating-position.top-1 { color: #FFD700; }
        .rating-position.top-2 { color: #C0C0C0; }
        .rating-position.top-3 { color: #CD7F32; }
        
        .team-info {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .team-name {
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        .team-meta {
            font-size: 0.85rem;
            color: var(--color-text-muted);
        }
        
        .score-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 8px 16px;
            background: var(--gradient-primary);
            border-radius: 20px;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        @media (max-width: 768px) {
            .rating-header, .rating-row {
                grid-template-columns: 60px 1fr 100px;
                gap: 10px;
            }
            
            .rating-header .hide-mobile,
            .rating-row .hide-mobile {
                display: none;
            }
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
                <span>Судейская панель</span>
            </div>
            
            <nav class="sidebar-nav">
                <a href="index.php" class="sidebar-link">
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
                <a href="ratings.php" class="sidebar-link active">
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
                        <div class="user-role">Судья</div>
                    </div>
                </a>
                <a href="../auth/logout.php" class="btn btn-outline btn-sm" style="width: 100%;">Выход</a>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">🏆 Рейтинг команд</h1>
                <p style="color: var(--color-text-muted); margin-top: 10px;">
                    Топ команд по итогам хакатона
                </p>
            </div>

            <?php if (empty($teams)): ?>
            <div class="card">
                <div class="card-body" style="text-align: center; padding: 60px 20px;">
                    <svg style="width: 80px; height: 80px; color: var(--color-text-muted); margin-bottom: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    <h3 style="margin-bottom: 10px;">Рейтинг пока пуст</h3>
                    <p style="color: var(--color-text-muted);">Команды появятся в рейтинге после получения баллов за решения</p>
                </div>
            </div>
            <?php else: ?>
            <div class="rating-table">
                <div class="rating-header">
                    <div>Место</div>
                    <div>Команда</div>
                    <div class="hide-mobile">Решений</div>
                    <div class="hide-mobile">Диплом</div>
                    <div>Баллы</div>
                </div>
                <?php 
                $position = 1;
                foreach ($teams as $team): 
                    $positionClass = '';
                    if ($position == 1) $positionClass = 'top-1';
                    elseif ($position == 2) $positionClass = 'top-2';
                    elseif ($position == 3) $positionClass = 'top-3';
                ?>
                <div class="rating-row">
                    <div class="rating-position <?= $positionClass ?>">
                        <?php if ($position <= 3): ?>
                            <?php if ($position == 1): ?>🥇<?php endif; ?>
                            <?php if ($position == 2): ?>🥈<?php endif; ?>
                            <?php if ($position == 3): ?>🥉<?php endif; ?>
                        <?php else: ?>
                            #<?= $position ?>
                        <?php endif; ?>
                    </div>
                    <div class="team-info">
                        <div class="team-name">
                            <?= htmlspecialchars($team['team_name']) ?>
                        </div>
                        <div class="team-meta">
                            <?= htmlspecialchars($team['captain_name']) ?> • 
                            <?= $team['members_count'] ?> участников
                            <?php if ($team['university']): ?>
                            • <?= htmlspecialchars($team['university']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="hide-mobile">
                        <span class="badge badge-<?= $team['approved_solutions'] > 0 ? 'success' : 'muted' ?>">
                            <?= $team['approved_solutions'] ?>
                        </span>
                    </div>
                    <div class="hide-mobile">
                        <?php if ($team['has_diploma']): ?>
                        <span class="badge badge-success">✓ Есть</span>
                        <?php else: ?>
                        <span class="badge badge-muted">—</span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <span class="score-badge">
                            <?= number_format($team['total_score'], 1) ?>
                        </span>
                    </div>
                </div>
                <?php 
                    $position++;
                endforeach; 
                ?>
            </div>
            
            <?php endif; ?>
        </main>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
