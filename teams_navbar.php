<?php
require_once __DIR__ . '/includes/functions.php';
startSession();

$db = getDBConnection();
if (!$db) {
    die('Ошибка подключения к базе данных');
}

$user = getCurrentUser();

// Получаем все команды
$teams = $db->fetchAll(
    "SELECT t.*, u.full_name as captain_name,
            (SELECT COUNT(*) FROM team_members WHERE team_id = t.id) as members_count
     FROM teams t
     JOIN users u ON t.captain_id = u.id
     ORDER BY t.created_at DESC"
);

$hackathonInfo = getHackathonInfo();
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
        /* Стили для кнопок переключения вида */
        .active-view-teams {
            background: var(--color-primary) !important;
            color: white !important;
            border-color: var(--color-primary) !important;
        }
        
        .active-view-teams svg {
            stroke: white !important;
        }
        
        .btn.btn-outline:not(.active-view-teams):hover {
            background: rgba(59, 130, 246, 0.1);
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

    <nav class="navbar">
        <div class="container nav-container">
            <div class="nav-brand">
                <svg class="logo-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                </svg>
                <a href="index.php" class="logo-text" style="text-decoration: none;">HackPlatform</a>
            </div>
            <div class="nav-menu">
                <a href="index.php" class="nav-link">Главная</a>
                <a href="teams.php" class="nav-link" style="color: var(--color-primary);">Команды</a>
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
                            <a href="dashboard.php" class="dropdown-item">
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

    <section style="padding: 120px 0 80px; min-height: 100vh; background: var(--color-dark);">
        <div class="container">
            <div class="page-header" style="margin-bottom: 40px; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1 class="page-title">Команды участников</h1>
                    <p style="color: var(--color-text-muted); margin-top: 10px;">
                        Всего зарегистрировано команд: <?= count($teams) ?>
                    </p>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button onclick="toggleTeamsView('grid')" id="viewGridBtnTeams" class="btn btn-sm btn-outline active-view-teams">
                        <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                        </svg>
                    </button>
                    <button onclick="toggleTeamsView('list')" id="viewListBtnTeams" class="btn btn-sm btn-outline">
                        <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <?php if (empty($teams)): ?>
            <div class="card">
                <div class="card-body">
                    <div style="text-align: center; padding: 40px 20px;">
                        <svg style="width: 80px; height: 80px; color: var(--color-text-muted); margin-bottom: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        <h3 style="margin-bottom: 10px;">Пока нет зарегистрированных команд</h3>
                        <p style="color: var(--color-text-muted); margin-bottom: 20px;">
                            Станьте первыми! Зарегистрируйтесь и создайте свою команду
                        </p>
                        <?php if (!$user): ?>
                        <a href="auth/register.php" class="btn btn-primary">Зарегистрироваться</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div id="teamsContainer" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 25px;">
                <?php foreach ($teams as $team): 
                    // Получаем участников команды
                    $teamMembers = $db->fetchAll(
                        "SELECT u.full_name, u.email, tm.role, tm.joined_at 
                         FROM team_members tm
                         JOIN users u ON tm.user_id = u.id
                         WHERE tm.team_id = ?
                         ORDER BY tm.role DESC, tm.joined_at ASC",
                        [$team['id']]
                    );
                ?>
                <div class="card team-card" style="transition: var(--transition); user-select: none;">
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
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; 2025 HackPlatform. Все права защищены.</p>
            </div>
        </div>
    </footer>

    <!-- Modal для просмотра команды -->
    <div id="teamModal" class="team-modal">
        <div class="team-modal-content">
            <span class="team-modal-close" onclick="closeTeamModal()">&times;</span>
            <div id="teamModalBody"></div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script src="assets/js/teams.js"></script>
    <script>
        function toggleTeamsView(view) {
            const container = document.getElementById('teamsContainer');
            const gridBtn = document.getElementById('viewGridBtnTeams');
            const listBtn = document.getElementById('viewListBtnTeams');
            
            if (view === 'list') {
                container.style.display = 'flex';
                container.style.flexDirection = 'column';
                container.style.gap = '20px';
                gridBtn.classList.remove('active-view-teams');
                listBtn.classList.add('active-view-teams');
            } else {
                container.style.display = 'grid';
                container.style.flexDirection = '';
                container.style.gridTemplateColumns = 'repeat(auto-fill, minmax(350px, 1fr))';
                container.style.gap = '25px';
                listBtn.classList.remove('active-view-teams');
                gridBtn.classList.add('active-view-teams');
            }
            
            localStorage.setItem('teamsView', view);
        }
        
        // Восстанавливаем сохраненный вид
        document.addEventListener('DOMContentLoaded', function() {
            const savedView = localStorage.getItem('teamsView');
            if (savedView === 'list') {
                toggleTeamsView('list');
            }
        });
    </script>
    <style>
        .active-view-teams {
            background: var(--gradient-primary);
            border-color: var(--color-primary);
        }
    </style>
</body>
</html>
