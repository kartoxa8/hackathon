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

$message = '';
$messageType = '';

// Обработка создания/обновления задачи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'create_challenge') {
        $title = sanitize($_POST['title']);
        $description = sanitize($_POST['description']);
        $points = intval($_POST['points']);
        $additionalLinks = sanitize($_POST['additional_links'] ?? '');
        
        if (empty($title) || empty($description)) {
            $message = 'Заполните все обязательные поля';
            $messageType = 'error';
        } else {
            $success = $db->query(
                "INSERT INTO challenges (title, description, points, additional_links, created_at, updated_at) 
                 VALUES (?, ?, ?, ?, NOW(), NOW())",
                [$title, $description, $points, $additionalLinks]
            );
            
            if ($success) {
                $message = 'Задача успешно создана';
                $messageType = 'success';
                logActivity('challenge_created', 'challenge', $db->lastInsertId());
            } else {
                $message = 'Ошибка при создании задачи';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'update_challenge') {
        $challengeId = intval($_POST['challenge_id']);
        $title = sanitize($_POST['title']);
        $description = sanitize($_POST['description']);
        $points = intval($_POST['points']);
        $additionalLinks = sanitize($_POST['additional_links'] ?? '');
        
        if (empty($title) || empty($description)) {
            $message = 'Заполните все обязательные поля';
            $messageType = 'error';
        } else {
            $success = $db->query(
                "UPDATE challenges SET 
                    title = ?,
                    description = ?,
                    points = ?,
                    additional_links = ?,
                    updated_at = NOW()
                 WHERE id = ?",
                [$title, $description, $points, $additionalLinks, $challengeId]
            );
            
            if ($success) {
                $message = 'Задача успешно обновлена';
                $messageType = 'success';
                logActivity('challenge_updated', 'challenge', $challengeId);
            } else {
                $message = 'Ошибка при обновлении задачи';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'delete_challenge') {
        $challengeId = intval($_POST['challenge_id']);
        
        $success = $db->query("DELETE FROM challenges WHERE id = ?", [$challengeId]);
        
        if ($success) {
            $message = 'Задача успешно удалена';
            $messageType = 'success';
            logActivity('challenge_deleted', 'challenge', $challengeId);
        } else {
            $message = 'Ошибка при удалении задачи';
            $messageType = 'error';
        }
    } elseif ($action === 'toggle_challenge') {
        $challengeId = intval($_POST['challenge_id']);
        
        // Получаем текущий статус
        $challenge = $db->fetchOne("SELECT is_active FROM challenges WHERE id = ?", [$challengeId]);
        
        if ($challenge) {
            $newStatus = $challenge['is_active'] ? 0 : 1;
            $success = $db->query("UPDATE challenges SET is_active = ? WHERE id = ?", [$newStatus, $challengeId]);
            
            if ($success) {
                $statusText = $newStatus ? 'активирована' : 'деактивирована';
                $message = "Задача успешно {$statusText}";
                $messageType = 'success';
                logActivity('challenge_toggled', 'challenge', $challengeId);
            } else {
                $message = 'Ошибка при изменении статуса задачи';
                $messageType = 'error';
            }
        }
    }
}

// Получение всех задач
$challenges = $db->fetchAll(
    "SELECT c.*, COUNT(s.id) as solutions_count
     FROM challenges c
     LEFT JOIN solutions s ON c.id = s.challenge_id
     GROUP BY c.id
     ORDER BY c.created_at DESC"
);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление задачами - Админ панель</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .challenge-card {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            transition: var(--transition);
        }
        
        .challenge-card:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: var(--color-primary);
        }
        
        .challenge-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }
        
        .challenge-actions {
            display: flex;
            gap: 10px;
        }
        
        .additional-links {
            margin-top: 15px;
            padding: 15px;
            background: rgba(0, 0, 0, 0.2);
            border-radius: 8px;
        }
        
        .additional-links a {
            color: var(--color-primary);
            text-decoration: underline;
            font-weight: 500;
        }
        
        .additional-links a:hover {
            color: var(--color-primary-hover);
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.95);
            animation: fadeIn 0.3s;
        }
        
        .modal-content {
            background: var(--color-surface);
            margin: 5% auto;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            animation: slideIn 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .close {
            color: var(--color-text-muted);
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            line-height: 20px;
        }
        
        .close:hover {
            color: var(--color-text);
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
                <a href="teams.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    Команды
                </a>
                <a href="challenges.php" class="sidebar-link active">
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
                <a href="../auth/logout.php" class="btn btn-outline btn-sm" style="width: 100%;">Выход</a>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1 class="page-title">Управление задачами</h1>
                    <p style="color: var(--color-text-muted); margin-top: 8px;">
                        Создавайте и редактируйте задачи для участников
                    </p>
                </div>
                <button onclick="openCreateModal()" class="btn btn-primary">
                    <svg style="width: 20px; height: 20px; margin-right: 8px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Создать задачу
                </button>
            </div>

            <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
            <?php endif; ?>

            <?php if (empty($challenges)): ?>
            <div class="card">
                <div class="card-body" style="text-align: center; padding: 60px 20px;">
                    <svg style="width: 80px; height: 80px; color: var(--color-text-muted); margin-bottom: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                    </svg>
                    <h3>Нет созданных задач</h3>
                    <p style="color: var(--color-text-muted); margin-top: 10px;">
                        Создайте первую задачу для участников
                    </p>
                </div>
            </div>
            <?php else: ?>
            
            <?php foreach ($challenges as $challenge): ?>
            <div class="challenge-card">
                <div class="challenge-header">
                    <div>
                        <h3 style="margin-bottom: 8px; font-size: 1.3rem;">
                            <?= htmlspecialchars($challenge['title']) ?>
                            <?php if ($challenge['is_active']): ?>
                                <span class="badge badge-success" style="font-size: 0.75rem; margin-left: 8px;">Активна</span>
                            <?php else: ?>
                                <span class="badge badge-warning" style="font-size: 0.75rem; margin-left: 8px;">Неактивна</span>
                            <?php endif; ?>
                        </h3>
                        <p style="color: var(--color-text-muted); font-size: 0.9rem;">
                            Баллы: <span class="badge badge-info"><?= $challenge['points'] ?></span> | 
                            Решений: <span class="badge badge-success"><?= $challenge['solutions_count'] ?></span>
                        </p>
                    </div>
                    <div class="challenge-actions">
                        <button onclick="toggleChallenge(<?= $challenge['id'] ?>, <?= $challenge['is_active'] ? 'true' : 'false' ?>)" 
                                class="btn btn-sm <?= $challenge['is_active'] ? 'btn-warning' : 'btn-success' ?>">
                            <?= $challenge['is_active'] ? 'Деактивировать' : 'Активировать' ?>
                        </button>
                        <button onclick='openEditModal(<?= json_encode($challenge) ?>)' class="btn btn-sm btn-outline">
                            Редактировать
                        </button>
                        <button onclick="deleteChallenge(<?= $challenge['id'] ?>)" class="btn btn-sm btn-danger">
                            Удалить
                        </button>
                    </div>
                </div>

                <div style="margin-bottom: 15px; line-height: 1.6;">
                    <?= nl2br(htmlspecialchars($challenge['description'])) ?>
                </div>

                <?php if (!empty($challenge['additional_links'])): ?>
                <div class="additional-links">
                    <div style="font-weight: 600; margin-bottom: 8px; color: var(--color-text-muted); font-size: 0.9rem;">
                        Дополнительные ссылки:
                    </div>
                    <?php 
                    $links = explode("\n", trim($challenge['additional_links']));
                    foreach ($links as $link): 
                        $link = trim($link);
                        if (!empty($link)):
                    ?>
                    <div style="margin-bottom: 5px;">
                        <a href="<?= htmlspecialchars($link) ?>" target="_blank"><?= htmlspecialchars($link) ?></a>
                    </div>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            
            <?php endif; ?>
        </main>
    </div>

    <!-- Модальное окно создания -->
    <div id="createModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeCreateModal()">&times;</span>
            <h2 style="margin-bottom: 20px;">Создать задачу</h2>
            
            <form method="POST">
                <input type="hidden" name="action" value="create_challenge">
                
                <div class="form-group">
                    <label class="form-label">Заголовок задачи *</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Описание *</label>
                    <textarea name="description" class="form-control" rows="6" required></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Баллы *</label>
                    <input type="number" name="points" class="form-control" min="0" value="100" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Дополнительные ссылки</label>
                    <textarea name="additional_links" class="form-control" rows="4" 
                              placeholder="Введите ссылки, каждая с новой строки"></textarea>
                    <small style="color: var(--color-text-muted); display: block; margin-top: 5px;">
                        Ссылки будут отображаться с подчёркиванием и выделением цветом
                    </small>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">Создать</button>
                    <button type="button" onclick="closeCreateModal()" class="btn btn-outline">Отмена</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Модальное окно редактирования -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEditModal()">&times;</span>
            <h2 style="margin-bottom: 20px;">Редактировать задачу</h2>
            
            <form method="POST">
                <input type="hidden" name="action" value="update_challenge">
                <input type="hidden" name="challenge_id" id="edit_challenge_id">
                
                <div class="form-group">
                    <label class="form-label">Заголовок задачи *</label>
                    <input type="text" name="title" id="edit_title" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Описание *</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="6" required></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Баллы *</label>
                    <input type="number" name="points" id="edit_points" class="form-control" min="0" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Дополнительные ссылки</label>
                    <textarea name="additional_links" id="edit_additional_links" class="form-control" rows="4" 
                              placeholder="Введите ссылки, каждая с новой строки"></textarea>
                    <small style="color: var(--color-text-muted); display: block; margin-top: 5px;">
                        Ссылки будут отображаться с подчёркиванием и выделением цветом
                    </small>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                    <button type="button" onclick="closeEditModal()" class="btn btn-outline">Отмена</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
    <script>
        function openCreateModal() {
            document.getElementById('createModal').style.display = 'block';
        }
        
        function closeCreateModal() {
            document.getElementById('createModal').style.display = 'none';
        }
        
        function openEditModal(challenge) {
            document.getElementById('edit_challenge_id').value = challenge.id;
            document.getElementById('edit_title').value = challenge.title;
            document.getElementById('edit_description').value = challenge.description;
            document.getElementById('edit_points').value = challenge.points;
            document.getElementById('edit_additional_links').value = challenge.additional_links || '';
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        function toggleChallenge(id, isActive) {
            const action = isActive ? 'деактивировать' : 'активировать';
            if (confirm(`Вы уверены, что хотите ${action} эту задачу?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="toggle_challenge">
                    <input type="hidden" name="challenge_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function deleteChallenge(id) {
            if (confirm('Вы уверены, что хотите удалить эту задачу?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_challenge">
                    <input type="hidden" name="challenge_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Закрытие модального окна при клике вне его
        window.onclick = function(event) {
            const createModal = document.getElementById('createModal');
            const editModal = document.getElementById('editModal');
            if (event.target == createModal) {
                closeCreateModal();
            }
            if (event.target == editModal) {
                closeEditModal();
            }
        }
    </script>
</body>
</html>
