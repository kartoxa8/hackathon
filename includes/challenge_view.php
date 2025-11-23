<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Задача - HackPlatform</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .challenge-content-wrapper {
            background: var(--color-surface);
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 20px;
        }
        
        .challenge-title-main {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--color-text);
            margin-bottom: 20px;
            line-height: 1.4;
        }
        
        .challenge-description {
            color: var(--color-text);
            line-height: 1.8;
            font-size: 1rem;
        }
        
        .challenge-description p {
            margin-bottom: 15px;
        }
        
        .challenge-section {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--color-border);
        }
        
        .challenge-section-title {
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--color-text);
            margin-bottom: 15px;
        }
        
        .challenge-link {
            color: var(--color-primary);
            text-decoration: none;
            word-break: break-all;
        }
        
        .challenge-link:hover {
            text-decoration: underline;
        }
        
        .no-challenge {
            text-align: center;
            padding: 60px 20px;
            color: var(--color-text-muted);
        }
        
        .no-challenge svg {
            width: 64px;
            height: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        [contenteditable="true"] {
            outline: 2px dashed var(--color-primary);
            outline-offset: 5px;
            padding: 10px;
            border-radius: 4px;
            background: rgba(59, 130, 246, 0.05);
        }
        
        [contenteditable="true"]:focus {
            outline: 2px solid var(--color-primary);
            background: rgba(59, 130, 246, 0.1);
        }
        
        .edit-controls {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        /* Кнопка списка задач */
        .challenges-list-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 100;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            background: var(--color-primary);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }
        
        .challenges-list-btn:hover {
            background: var(--color-primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
        }
        
        .challenges-list-btn svg {
            width: 20px;
            height: 20px;
        }
        
        /* Модальное окно со списком задач */
        .challenges-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0, 0, 0, 0.85) 0%, rgba(16, 185, 129, 0.15) 100%);
            backdrop-filter: blur(5px);
            animation: fadeIn 0.3s ease;
        }
        
        .challenges-modal-content {
            background: linear-gradient(135deg, var(--color-surface) 0%, rgba(16, 185, 129, 0.05) 100%);
            margin: 5% auto;
            padding: 30px;
            border-radius: 16px;
            width: 90%;
            max-width: 700px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5), 
                        0 0 0 1px rgba(16, 185, 129, 0.2);
            border: 1px solid rgba(16, 185, 129, 0.2);
            animation: slideInFromTop 0.4s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideInFromTop {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .challenges-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid rgba(16, 185, 129, 0.2);
        }
        
        .challenges-modal-header h2 {
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .challenges-modal-close {
            background: none;
            border: none;
            font-size: 32px;
            color: var(--color-text);
            cursor: pointer;
            padding: 0;
            width: 32px;
            height: 32px;
            line-height: 1;
        }
        
        .challenges-modal-close:hover {
            color: var(--color-primary);
        }
        
        .challenge-item {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .challenge-item:hover {
            border-color: var(--color-primary);
            background: rgba(16, 185, 129, 0.1);
            transform: translateX(5px);
        }
        
        .challenge-item.active {
            border-color: var(--color-primary);
            background: rgba(16, 185, 129, 0.15);
        }
        
        .challenge-item-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--color-text);
            margin-bottom: 8px;
        }
        
        .challenge-item-points {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: var(--color-primary);
            font-weight: 500;
            font-size: 0.9rem;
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
                <a href="challenge.php" class="sidebar-link active">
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
                <?php if ($userTeam): 
                    $teamDiploma = $db->fetchOne(
                        "SELECT * FROM diplomas WHERE team_id = ?",
                        [$userTeam['id']]
                    );
                ?>
                <?php if ($teamDiploma): ?>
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
                    <h1 class="page-title">Задача хакатона</h1>
                    <p style="color: var(--color-text-muted); margin-top: 8px;">
                        Описание задания и необходимые материалы
                    </p>
                </div>
                <?php if (hasRole('admin')): ?>
                <button id="editBtn" onclick="toggleEdit()" class="btn btn-outline">
                    <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    Редактировать
                </button>
                <?php endif; ?>
            </div>

            <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
            <?php endif; ?>

            <?php if ($noChallenge): ?>
            <div class="challenge-content-wrapper">
                <div class="no-challenge">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                    <h3 style="margin-bottom: 10px;">Задача еще не опубликована</h3>
                    <p>Администратор скоро опубликует задачу хакатона</p>
                </div>
            </div>
            <?php else: ?>
            <div class="challenge-content-wrapper">
                <h2 id="challengeTitle" class="challenge-title-main">
                    <?= htmlspecialchars($challenge['title']) ?>
                </h2>
                
                <div id="challengeDescription" class="challenge-description">
                    <?= nl2br(htmlspecialchars($challenge['description'])) ?>
                </div>

                <?php if (!empty($resources) && count($resources) > 0): ?>
                <div class="challenge-section">
                    <h3 class="challenge-section-title">Дополнительные материалы</h3>
                    <ul style="list-style: none; padding: 0;">
                        <?php foreach ($resources as $resource): ?>
                        <li style="margin-bottom: 10px;">
                            <a href="<?= htmlspecialchars($resource['url']) ?>" 
                               class="challenge-link" 
                               target="_blank" 
                               rel="noopener noreferrer">
                                <?= htmlspecialchars($resource['title'] ?? $resource['url']) ?>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <?php if (hasRole('admin')): ?>
                <div id="editControls" style="display: none;" class="edit-controls">
                    <button onclick="saveChanges()" class="btn btn-primary">
                        <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        Сохранить изменения
                    </button>
                    <button onclick="cancelEdit()" class="btn btn-outline">Отмена</button>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Кнопка списка задач -->
    <?php if (count($challenges) > 1): ?>
    <button class="challenges-list-btn" onclick="openChallengesModal()">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
        </svg>
        Список задач
    </button>
    <?php endif; ?>

    <!-- Модальное окно со списком задач -->
    <div id="challengesModal" class="challenges-modal">
        <div class="challenges-modal-content">
            <div class="challenges-modal-header">
                <h2>Доступные задачи (<?= count($challenges) ?>)</h2>
                <button class="challenges-modal-close" onclick="closeChallengesModal()">&times;</button>
            </div>
            <div id="challengesList">
                <?php foreach ($challenges as $ch): ?>
                <div class="challenge-item <?= $challenge && $ch['id'] == $challenge['id'] ? 'active' : '' ?>" 
                     onclick="selectChallenge(<?= $ch['id'] ?>)">
                    <div class="challenge-item-title">
                        <?= htmlspecialchars($ch['title']) ?>
                    </div>
                    <div class="challenge-item-points">
                        <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path>
                        </svg>
                        <?= $ch['points'] ?> баллов
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        let isEditing = false;
        const challengeId = <?= $challenge ? $challenge['id'] : 'null' ?>;

        function toggleEdit() {
            isEditing = true;
            document.getElementById('challengeTitle').contentEditable = true;
            document.getElementById('challengeDescription').contentEditable = true;
            document.getElementById('editBtn').style.display = 'none';
            document.getElementById('editControls').style.display = 'flex';
        }

        function cancelEdit() {
            location.reload();
        }

        async function saveChanges() {
            const title = document.getElementById('challengeTitle').innerText.trim();
            const description = document.getElementById('challengeDescription').innerText.trim();

            if (!title || !description) {
                alert('Заголовок и описание не могут быть пустыми');
                return;
            }

            try {
                const response = await fetch('admin/update_challenge.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id: challengeId,
                        title: title,
                        description: description
                    })
                });

                const result = await response.json();

                if (result.success) {
                    alert('Изменения сохранены!');
                    location.reload();
                } else {
                    alert('Ошибка: ' + (result.error || 'Неизвестная ошибка'));
                }
            } catch (error) {
                alert('Ошибка при сохранении: ' + error.message);
            }
        }
        
        // Функции для модального окна со списком задач
        function openChallengesModal() {
            document.getElementById('challengesModal').style.display = 'block';
        }
        
        function closeChallengesModal() {
            document.getElementById('challengesModal').style.display = 'none';
        }
        
        function selectChallenge(id) {
            window.location.href = 'challenge.php?id=' + id;
        }
        
        // Закрытие модального окна по клику вне его
        window.onclick = function(event) {
            const modal = document.getElementById('challengesModal');
            if (event.target == modal) {
                closeChallengesModal();
            }
        }
    </script>

    <script src="assets/js/main.js"></script>
</body>
</html>
