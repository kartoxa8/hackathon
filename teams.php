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

// Получаем команду текущего пользователя
$userTeam = $db->fetchOne(
    "SELECT t.*, u.full_name as captain_name
     FROM team_members tm
     JOIN teams t ON tm.team_id = t.id
     JOIN users u ON t.captain_id = u.id
     WHERE tm.user_id = ?
     LIMIT 1",
    [$user['id']]
);

// Получаем участников команды пользователя
$myTeamMembers = [];
if ($userTeam) {
    $myTeamMembers = $db->fetchAll(
        "SELECT u.*, tm.role, tm.joined_at
         FROM team_members tm
         JOIN users u ON tm.user_id = u.id
         WHERE tm.team_id = ?
         ORDER BY tm.role DESC, tm.joined_at ASC",
        [$userTeam['id']]
    );
}

// Получаем все остальные команды (кроме команды пользователя)
if ($userTeam) {
    $teams = $db->fetchAll(
        "SELECT t.*, u.full_name as captain_name,
                (SELECT COUNT(*) FROM team_members WHERE team_id = t.id) as members_count
         FROM teams t
         JOIN users u ON t.captain_id = u.id
         WHERE t.id != ?
         ORDER BY t.created_at DESC",
        [$userTeam['id']]
    );
} else {
    $teams = $db->fetchAll(
        "SELECT t.*, u.full_name as captain_name,
                (SELECT COUNT(*) FROM team_members WHERE team_id = t.id) as members_count
         FROM teams t
         JOIN users u ON t.captain_id = u.id
         ORDER BY t.created_at DESC"
    );
}

// Получаем диплом команды пользователя
$teamDiploma = null;
if ($userTeam) {
    $teamDiploma = $db->fetchOne(
        "SELECT * FROM diplomas WHERE team_id = ?",
        [$userTeam['id']]
    );
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Команды - HackPlatform</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .my-team-section {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(16, 185, 129, 0.1) 100%);
            border: 2px solid var(--color-primary);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .section-divider {
            display: flex;
            align-items: center;
            gap: 15px;
            margin: 30px 0 20px;
        }
        
        .section-divider-line {
            flex: 1;
            height: 1px;
            background: var(--color-border);
        }
        
        .section-divider-text {
            color: var(--color-text-muted);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.05em;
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
                <?php else: ?>
                <a href="dashboard.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                    Главная
                </a>
                <?php endif; ?>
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
                <a href="teams.php" class="sidebar-link active">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                    Команды
                </a>
                <?php if (getSetting('ratings_enabled', '0') === '1' || hasRole('admin')): ?>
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
                <a href="profile.php" class="user-info" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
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
                        <div class="user-name"><?= htmlspecialchars($user['full_name']) ?></div>
                        <div class="user-role"><?= hasRole('admin') ? 'Администратор' : (hasRole('judge') ? 'Судья' : 'Участник') ?></div>
                    </div>
                </a>
                <a href="auth/logout.php" class="btn btn-outline btn-sm" style="width: 100%;">Выход</a>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1 class="page-title">Команды хакатона</h1>
                    <p style="color: var(--color-text-muted); margin-top: 8px;">
                        <?php if ($userTeam): ?>
                            Ваша команда и другие участники
                        <?php else: ?>
                            Просмотр всех команд участников
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <?php if ($userTeam): ?>
            <!-- Моя команда -->
            <div class="my-team-section">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
                    <h2 style="font-size: 1.3rem; font-weight: 700; margin: 0;">Моя команда</h2>
                    <span style="background: var(--color-primary); color: white; padding: 3px 10px; border-radius: 12px; font-size: 0.8rem; font-weight: 600;">
                        ВЫ ЗДЕСЬ
                    </span>
                </div>
                
                <div class="card" style="background: var(--color-surface); border: none;">
                    <div class="card-body">
                        <div style="display: flex; align-items: start; gap: 15px; margin-bottom: 15px;">
                            <div class="user-avatar" style="width: 50px; height: 50px; font-size: 1.3rem; flex-shrink: 0;">
                                <?= strtoupper(substr($userTeam['team_name'], 0, 1)) ?>
                            </div>
                            <div style="flex: 1;">
                                <h3 style="font-size: 1.3rem; margin-bottom: 5px;">
                                    <?= htmlspecialchars($userTeam['team_name']) ?>
                                </h3>
                                <p style="color: var(--color-text-muted); font-size: 0.9rem;">
                                    Капитан: <?= htmlspecialchars($userTeam['captain_name']) ?>
                                </p>
                            </div>
                        </div>
                        
                        <?php if ($userTeam['university']): ?>
                        <p style="color: var(--color-text-muted); font-size: 0.9rem; margin-bottom: 10px;">
                            <strong>🎓</strong> <?= htmlspecialchars($userTeam['university']) ?>
                        </p>
                        <?php endif; ?>
                        
                        <p style="color: var(--color-text-muted); font-size: 0.9rem; margin-bottom: 15px;">
                            <strong>👥</strong> Участников: <?= count($myTeamMembers) ?>
                        </p>
                        
                        <?php if ($userTeam['description']): ?>
                        <p style="color: var(--color-text-muted); line-height: 1.6; margin-bottom: 15px; font-size: 0.95rem;">
                            <?= nl2br(htmlspecialchars($userTeam['description'])) ?>
                        </p>
                        <?php endif; ?>
                        
                        <div style="padding-top: 15px; border-top: 1px solid rgba(255,255,255,0.1);">
                            <a href="team/view.php?id=<?= $userTeam['id'] ?>" class="btn btn-primary">
                                Подробнее о команде
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Разделитель -->
            <div class="section-divider">
                <div class="section-divider-line"></div>
                <div class="section-divider-text">Другие команды</div>
                <div class="section-divider-line"></div>
            </div>
            <?php else: ?>
            <!-- Сообщение если нет команды -->
            <div class="card" style="margin-bottom: 30px;">
                <div class="card-body">
                    <div style="text-align: center; padding: 30px 20px;">
                        <svg style="width: 60px; height: 60px; color: var(--color-text-muted); margin-bottom: 15px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        <h3 style="margin-bottom: 10px;">У вас пока нет команды</h3>
                        <p style="color: var(--color-text-muted); margin-bottom: 20px;">
                            Создайте свою команду или присоединитесь к существующей ниже
                        </p>
                        <a href="team/create.php" class="btn btn-primary">
                            Создать команду
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Остальные команды -->
            <?php if (empty($teams)): ?>
            <div class="card">
                <div class="card-body">
                    <div style="text-align: center; padding: 40px 20px;">
                        <svg style="width: 80px; height: 80px; color: var(--color-text-muted); margin-bottom: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        <h3 style="margin-bottom: 10px;">
                            <?php if ($userTeam): ?>
                                Других команд пока нет
                            <?php else: ?>
                                Пока нет зарегистрированных команд
                            <?php endif; ?>
                        </h3>
                        <p style="color: var(--color-text-muted);">
                            <?php if (!$userTeam): ?>
                                Станьте первыми! Создайте свою команду
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 25px;">
                <?php foreach ($teams as $team): 
                    $teamMembers = $db->fetchAll(
                        "SELECT u.full_name, u.email, tm.role, tm.joined_at 
                         FROM team_members tm
                         JOIN users u ON tm.user_id = u.id
                         WHERE tm.team_id = ?
                         ORDER BY tm.role DESC, tm.joined_at ASC",
                        [$team['id']]
                    );
                ?>
                <div class="card" style="transition: var(--transition);">
                    <div class="card-body">
                        <div style="display: flex; align-items: start; gap: 15px; margin-bottom: 15px;">
                            <div class="user-avatar" style="width: 50px; height: 50px; font-size: 1.3rem; flex-shrink: 0;">
                                <?= strtoupper(substr($team['team_name'], 0, 1)) ?>
                            </div>
                            <div style="flex: 1;">
                                <h3 style="font-size: 1.3rem; margin-bottom: 5px;">
                                    <?= htmlspecialchars($team['team_name']) ?>
                                </h3>
                                <p style="color: var(--color-text-muted); font-size: 0.9rem;">
                                    Капитан: <?= htmlspecialchars($team['captain_name']) ?>
                                </p>
                            </div>
                        </div>
                        
                        <?php if ($team['university']): ?>
                        <p style="color: var(--color-text-muted); font-size: 0.9rem; margin-bottom: 10px;">
                            <strong>🎓</strong> <?= htmlspecialchars($team['university']) ?>
                        </p>
                        <?php endif; ?>
                        
                        <p style="color: var(--color-text-muted); font-size: 0.9rem; margin-bottom: 15px;">
                            <strong>👥</strong> Участников: <?= $team['members_count'] ?>
                        </p>
                        
                        <?php if ($team['description']): ?>
                        <p style="color: var(--color-text-muted); line-height: 1.6; margin-bottom: 15px; font-size: 0.95rem;">
                            <?= htmlspecialchars(mb_substr($team['description'], 0, 120)) ?>
                            <?= mb_strlen($team['description']) > 120 ? '...' : '' ?>
                        </p>
                        <?php endif; ?>
                        
                        <div style="padding-top: 15px; border-top: 1px solid rgba(255,255,255,0.1); display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: var(--color-text-muted); font-size: 0.85rem;">
                                <?= formatDate($team['created_at'], 'd.m.Y') ?>
                            </span>
                            <button onclick='showTeamModal(<?= json_encode([
                                "id" => $team["id"],
                                "name" => $team["team_name"],
                                "captain" => $team["captain_name"],
                                "university" => $team["university"],
                                "description" => $team["description"],
                                "members" => $teamMembers,
                                "created_at" => $team["created_at"]
                            ]) ?>)' class="btn btn-outline btn-sm">
                                Подробнее
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Modal для просмотра команды -->
    <div id="teamModal" class="team-modal">
        <div class="team-modal-content">
            <span class="team-modal-close" onclick="closeTeamModal()">&times;</span>
            <div id="teamModalBody"></div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script src="assets/js/teams.js"></script>
</body>
</html>
