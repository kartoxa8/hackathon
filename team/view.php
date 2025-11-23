<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();

if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$db = getDBConnection();

if (!$db) {
    die('Ошибка подключения к базе данных');
}

$teamId = intval($_GET['id'] ?? 0);
if (!$teamId) {
    redirect('../dashboard.php');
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
    redirect('../dashboard.php');
}

// Получаем участников команды
$members = $db->fetchAll(
    "SELECT tm.*, u.full_name, u.email, u.phone
     FROM team_members tm
     JOIN users u ON tm.user_id = u.id
     WHERE tm.team_id = ?
     ORDER BY tm.joined_at ASC",
    [$teamId]
);

// Проверяем, является ли текущий пользователь капитаном
$isCaptain = $team['captain_id'] == $user['id'];

// Проверяем, является ли пользователь членом команды
$isMember = false;
foreach ($members as $member) {
    if ($member['user_id'] == $user['id']) {
        $isMember = true;
        break;
    }
}

// Проверяем наличие диплома
$teamDiploma = $db->fetchOne(
    "SELECT * FROM diplomas WHERE team_id = ?",
    [$teamId]
);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($team['team_name']) ?> - HackPlatform</title>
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
                <span>HackPlatform</span>
            </div>
            <nav class="sidebar-nav">
                <a href="../dashboard.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                    Главная
                </a>
                <a href="../challenge.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                    </svg>
                    Задача
                </a>
                <a href="../solution.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    Решение
                </a>
                <a href="view.php?id=<?= $teamId ?>" class="sidebar-link active">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    Моя команда
                </a>
                <?php if ($teamDiploma): ?>
                <a href="../diploma.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Мой диплом
                </a>
                <?php endif; ?>
                <a href="../teams.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                    Все команды
                </a>
                <?php if (getSetting('ratings_enabled', '0') === '1'): ?>
                <a href="../ratings.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    Рейтинг
                </a>
                <?php endif; ?>
                <a href="../index.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                    </svg>
                    На сайт
                </a>
            </nav>
            <div class="sidebar-footer">
                <a href="../profile.php" class="user-info" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
                    <div class="user-avatar user-select-none">
                        <?php if (!empty($user['avatar'])): ?>
                            <img src="../<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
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
                <a href="../auth/logout.php" class="btn btn-outline btn-sm" style="width: 100%;">Выход</a>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title"><?= htmlspecialchars($team['team_name']) ?></h1>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Информация о команде</h2>
                </div>
                <div class="card-body">
                    <div style="margin-bottom: 20px;">
                        <p style="color: var(--color-text-muted); margin-bottom: 10px;">
                            <strong>Капитан:</strong> <?= htmlspecialchars($team['captain_name']) ?>
                            <?php if ($isCaptain): ?>
                            <span class="badge badge-success" style="margin-left: 10px;">Вы капитан</span>
                            <?php endif; ?>
                        </p>
                        <?php if ($team['university']): ?>
                        <p style="color: var(--color-text-muted); margin-bottom: 10px;">
                            <strong>Университет:</strong> <?= htmlspecialchars($team['university']) ?>
                        </p>
                        <?php endif; ?>
                        <p style="color: var(--color-text-muted);">
                            <strong>Создана:</strong> <?= formatDate($team['created_at']) ?>
                        </p>
                    </div>
                    
                    <?php if ($team['description']): ?>
                    <div style="padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1);">
                        <h3 style="margin-bottom: 10px;">Описание</h3>
                        <p style="color: var(--color-text-muted); line-height: 1.6;">
                            <?= nl2br(htmlspecialchars($team['description'])) ?>
                        </p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Участники команды (<?= count($members) ?>)</h2>
                    <div style="display: flex; gap: 10px;">
                        <button onclick="toggleMembersView('list')" id="viewListBtn" class="btn btn-sm btn-outline active-view">
                            <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            </svg>
                        </button>
                        <button onclick="toggleMembersView('grid')" id="viewGridBtn" class="btn btn-sm btn-outline">
                            <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="activity-list" id="membersList">
                        <?php foreach ($members as $member): 
                            // Получаем данные пользователя для аватарки
                            $memberData = $db->fetchOne(
                                "SELECT avatar, github_avatar FROM users WHERE id = ?",
                                [$member['user_id']]
                            );
                        ?>
                        <div class="activity-item member-item">
                            <div class="user-avatar" style="width: 50px; height: 50px; font-size: 1.2rem; overflow: hidden;">
                                <?php if (!empty($memberData['avatar'])): ?>
                                    <img src="../<?= htmlspecialchars($memberData['avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                                <?php elseif (!empty($memberData['github_avatar'])): ?>
                                    <img src="<?= htmlspecialchars($memberData['github_avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                                <?php else: ?>
                                    <?= strtoupper(substr($member['full_name'], 0, 1)) ?>
                                <?php endif; ?>
                            </div>
                            <div class="activity-content" style="flex: 1;">
                                <div class="activity-title">
                                    <?= htmlspecialchars($member['full_name']) ?>
                                    <?php if ($member['user_id'] == $team['captain_id']): ?>
                                    <span class="badge badge-success" style="margin-left: 10px; font-size: 0.75rem;">Капитан</span>
                                    <?php endif; ?>
                                </div>
                                <div class="activity-time">
                                    <?= htmlspecialchars($member['role'] ?? 'Участник') ?>
                                    <?php if ($member['email']): ?>
                                    • <?= htmlspecialchars($member['email']) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="activity-time" style="font-size: 0.85rem;">
                                    Присоединился: <?= formatDate($member['joined_at']) ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <script src="../assets/js/main.js"></script>
    <script>
        function toggleMembersView(view) {
            const membersList = document.getElementById('membersList');
            const listBtn = document.getElementById('viewListBtn');
            const gridBtn = document.getElementById('viewGridBtn');
            
            if (view === 'grid') {
                membersList.classList.add('members-grid');
                membersList.classList.remove('activity-list');
                listBtn.classList.remove('active-view');
                gridBtn.classList.add('active-view');
            } else {
                membersList.classList.remove('members-grid');
                membersList.classList.add('activity-list');
                gridBtn.classList.remove('active-view');
                listBtn.classList.add('active-view');
            }
            
            localStorage.setItem('membersView', view);
        }
        
        // Восстанавливаем сохраненный вид
        document.addEventListener('DOMContentLoaded', function() {
            const savedView = localStorage.getItem('membersView');
            if (savedView === 'grid') {
                toggleMembersView('grid');
            }
        });
    </script>
    <style>
        .active-view {
            background: var(--gradient-primary);
            border-color: var(--color-primary);
        }
        
        .members-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .members-grid .member-item {
            flex-direction: column;
            text-align: center;
            padding: 25px;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: var(--transition);
        }
        
        .members-grid .member-item:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: var(--color-primary);
            transform: translateY(-2px);
        }
        
        .members-grid .user-avatar {
            width: 80px !important;
            height: 80px !important;
            font-size: 2rem !important;
            margin: 0 auto 15px;
        }
        
        .members-grid .activity-content {
            flex: none !important;
        }
        
        .members-grid .activity-title {
            font-size: 1.1rem;
            margin-bottom: 8px;
        }
    </style>
</body>
</html>
