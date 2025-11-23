<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$db = getDBConnection();

if (!$db) {
    die('Ошибка подключения к базе данных');
}

// Обработка изменения роли и пароля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'change_role') {
        $userId = intval($_POST['user_id']);
        $newRole = $_POST['role'];
        
        if (in_array($newRole, ['participant', 'judge', 'admin']) && $userId != $user['id']) {
            try {
                $db->query("UPDATE users SET role = ? WHERE id = ?", [$newRole, $userId]);
                $message = 'Роль пользователя успешно изменена';
                $messageType = 'success';
                logActivity('user_role_changed', 'user', $userId);
            } catch (Exception $e) {
                $message = 'Ошибка при изменении роли';
                $messageType = 'error';
            }
        }
    } elseif ($_POST['action'] === 'change_password') {
        $userId = intval($_POST['user_id']);
        $newPassword = $_POST['new_password'];
        
        if (!empty($newPassword) && strlen($newPassword) >= 6) {
            try {
                // Получаем данные пользователя
                $targetUser = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
                
                if ($targetUser) {
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $db->query("UPDATE users SET password = ? WHERE id = ?", [$hashedPassword, $userId]);
                    
                    // Отправляем пароль на email
                    $emailSent = sendPasswordEmail($targetUser['email'], $targetUser['full_name'], $newPassword);
                    
                    if ($emailSent) {
                        $message = "Пароль изменен и отправлен на почту {$targetUser['email']}";
                        $messageType = 'success';
                    } else {
                        $message = "Пароль изменен, но не удалось отправить на почту. Новый пароль: {$newPassword}";
                        $messageType = 'warning';
                    }
                    
                    logActivity('user_password_changed', 'user', $userId);
                } else {
                    $message = 'Пользователь не найден';
                    $messageType = 'error';
                }
            } catch (Exception $e) {
                $message = 'Ошибка при изменении пароля: ' . $e->getMessage();
                $messageType = 'error';
            }
        } else {
            $message = 'Пароль должен содержать минимум 6 символов';
            $messageType = 'error';
        }
    }
}

// Получение всех пользователей
$users = $db->fetchAll(
    "SELECT u.*, 
            (SELECT COUNT(*) FROM teams WHERE captain_id = u.id) as teams_count,
            (SELECT COUNT(*) FROM solutions WHERE user_id = u.id AND status = 'approved') as solutions_count
     FROM users u
     ORDER BY u.created_at DESC"
);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Пользователи - Админ-панель</title>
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
                <span>Админ-панель</span>
            </div>
            
            <nav class="sidebar-nav">
                <a href="index.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                    Главная
                </a>
                <a href="users.php" class="sidebar-link active">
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
            <div class="page-header">
                <h1 class="page-title">Управление пользователями</h1>
            </div>

            <?php if (isset($message)): ?>
            <div class="alert alert-<?= $messageType ?>">
                <div class="alert-content">
                    <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <?php if ($messageType === 'success'): ?>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        <?php else: ?>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        <?php endif; ?>
                    </svg>
                    <div class="alert-text"><p><?= htmlspecialchars($message) ?></p></div>
                    <button onclick="this.parentElement.parentElement.style.display='none'" class="alert-close">&times;</button>
                </div>
            </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Все пользователи (<?= count($users) ?>)</h2>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Пользователь</th>
                                    <th>Email</th>
                                    <th>Роль</th>
                                    <th>Команды</th>
                                    <th>Оценки</th>
                                    <th>Регистрация</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <div class="user-avatar" style="width: 35px; height: 35px; font-size: 1rem;">
                                                <?php if (!empty($u['avatar'])): ?>
                                                    <img src="../<?= htmlspecialchars($u['avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                                                <?php elseif (!empty($u['github_avatar'])): ?>
                                                    <img src="<?= htmlspecialchars($u['github_avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                                                <?php else: ?>
                                                    <?= mb_strtoupper(mb_substr($u['full_name'], 0, 1, 'UTF-8'), 'UTF-8') ?>
                                                <?php endif; ?>
                                            </div>
                                            <strong><?= htmlspecialchars($u['full_name']) ?></strong>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($u['email']) ?></td>
                                    <td>
                                        <?php
                                        $roleLabels = [
                                            'admin' => ['Администратор', 'badge-error'],
                                            'judge' => ['Судья', 'badge-warning'],
                                            'participant' => ['Участник', 'badge-info']
                                        ];
                                        $role = $roleLabels[$u['role']] ?? ['Неизвестно', 'badge-info'];
                                        ?>
                                        <span class="badge <?= $role[1] ?>"><?= $role[0] ?></span>
                                    </td>
                                    <td><?= $u['teams_count'] ?></td>
                                    <td><?= $u['solutions_count'] ?></td>
                                    <td style="color: var(--color-text-muted); font-size: 0.9rem;">
                                        <?= formatDate($u['created_at'], 'd.m.Y') ?>
                                    </td>
                                    <td>
                                        <?php if ($u['id'] != $user['id']): ?>
                                        <div style="display: flex; gap: 10px; align-items: center;">
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="change_role">
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                <select name="role" onchange="this.form.submit()" class="form-input" style="width: auto; padding: 5px 10px; font-size: 0.85rem;">
                                                    <option value="participant" <?= $u['role'] === 'participant' ? 'selected' : '' ?>>Участник</option>
                                                    <option value="judge" <?= $u['role'] === 'judge' ? 'selected' : '' ?>>Судья</option>
                                                    <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Админ</option>
                                                </select>
                                            </form>
                                            <button onclick="changePassword(<?= $u['id'] ?>, '<?= htmlspecialchars($u['full_name']) ?>', '<?= htmlspecialchars($u['email']) ?>')" 
                                                    class="btn btn-sm btn-outline" 
                                                    style="padding: 5px 10px; font-size: 0.85rem;"
                                                    title="Изменить пароль">
                                                🔑
                                            </button>
                                        </div>
                                        <?php else: ?>
                                        <span style="color: var(--color-text-muted); font-size: 0.9rem;">Вы</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        function changePassword(userId, userName, userEmail) {
            const confirmed = confirm(`Сменить пароль для пользователя ${userName}?\n\nНовый пароль будет отправлен на почту:\n${userEmail}`);
            
            if (confirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                
                // Генерируем случайный пароль
                const newPassword = generatePassword(12);
                
                form.innerHTML = `
                    <input type="hidden" name="action" value="change_password">
                    <input type="hidden" name="user_id" value="${userId}">
                    <input type="hidden" name="new_password" value="${newPassword}">
                `;
                
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function generatePassword(length) {
            const charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%";
            let password = "";
            for (let i = 0; i < length; i++) {
                password += charset.charAt(Math.floor(Math.random() * charset.length));
            }
            return password;
        }
    </script>
    <script src="../assets/js/main.js"></script>
</body>
</html>
