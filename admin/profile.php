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

// Обработка обновления профиля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_profile') {
        $firstName = sanitize($_POST['first_name']);
        $lastName = sanitize($_POST['last_name']);
        $phone = sanitize($_POST['phone']);
        $telegramUsername = sanitize($_POST['telegram_username']);
        $email = sanitize($_POST['email']);
        
        if (empty($firstName) || empty($lastName) || empty($email)) {
            $message = 'Пожалуйста, заполните все обязательные поля';
            $messageType = 'error';
        } elseif (!validateEmail($email)) {
            $message = 'Некорректный email адрес';
            $messageType = 'error';
        } else {
            // Проверка уникальности email
            if ($email !== $user['email']) {
                $existingUser = $db->fetchOne(
                    "SELECT id FROM users WHERE email = ? AND id != ?",
                    [$email, $user['id']]
                );
                
                if ($existingUser) {
                    $message = 'Этот email уже используется';
                    $messageType = 'error';
                }
            }
            
            if (empty($message)) {
                // Обработка загрузки аватара
                $avatarPath = $user['avatar'];
                
                if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = __DIR__ . '/../uploads/avatars/';
                    if (!file_exists($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    
                    $fileExtension = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
                    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
                    
                    if (in_array($fileExtension, $allowedExtensions)) {
                        $fileName = 'avatar_' . $user['id'] . '_' . time() . '.' . $fileExtension;
                        $filePath = $uploadDir . $fileName;
                        
                        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $filePath)) {
                            // Удаляем старый аватар
                            if ($user['avatar'] && file_exists(__DIR__ . '/../' . $user['avatar'])) {
                                unlink(__DIR__ . '/../' . $user['avatar']);
                            }
                            $avatarPath = 'uploads/avatars/' . $fileName;
                        }
                    }
                }
                
                // Обновление профиля
                $fullName = $firstName . ' ' . $lastName;
                
                $db->query(
                    "UPDATE users SET 
                        first_name = ?, 
                        last_name = ?, 
                        full_name = ?,
                        phone = ?, 
                        telegram_username = ?, 
                        email = ?,
                        avatar = ?,
                        updated_at = CURRENT_TIMESTAMP
                     WHERE id = ?",
                    [$firstName, $lastName, $fullName, $phone, $telegramUsername, $email, $avatarPath, $user['id']]
                );
                
                logActivity('admin_profile_updated', 'user', $user['id']);
                
                $message = 'Профиль успешно обновлен';
                $messageType = 'success';
                
                // Обновляем данные в сессии
                $_SESSION['user'] = null;
                $user = getCurrentUser();
            }
        }
    } elseif ($_POST['action'] === 'change_password') {
        $currentPassword = $_POST['current_password'];
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];
        
        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $message = 'Заполните все поля для смены пароля';
            $messageType = 'error';
        } elseif ($newPassword !== $confirmPassword) {
            $message = 'Новые пароли не совпадают';
            $messageType = 'error';
        } elseif (strlen($newPassword) < 6) {
            $message = 'Пароль должен содержать минимум 6 символов';
            $messageType = 'error';
        } elseif (!password_verify($currentPassword, $user['password'])) {
            $message = 'Неверный текущий пароль';
            $messageType = 'error';
        } else {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $db->query("UPDATE users SET password = ? WHERE id = ?", [$hashedPassword, $user['id']]);
            
            logActivity('admin_password_changed', 'user', $user['id']);
            
            $message = 'Пароль успешно изменен';
            $messageType = 'success';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль администратора - HackPlatform</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .profile-section {
            background: var(--color-surface);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
        }
        
        .profile-section-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--color-text);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--color-border);
        }
        
        .avatar-upload {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .avatar-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            overflow: hidden;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            font-weight: 700;
            color: white;
            flex-shrink: 0;
        }
        
        .avatar-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        .admin-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            background: rgba(239, 68, 68, 0.1);
            color: var(--color-error);
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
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
            <div class="page-header">
                <div>
                    <h1 class="page-title">Профиль администратора</h1>
                    <p style="color: var(--color-text-muted); margin-top: 8px;">
                        Управление личными данными и настройками
                    </p>
                </div>
                <span class="admin-badge">
                    <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                    </svg>
                    Администратор
                </span>
            </div>

            <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>" style="margin-bottom: 20px;">
                <?= htmlspecialchars($message) ?>
            </div>
            <?php endif; ?>

            <!-- Основная информация -->
            <div class="profile-section">
                <h2 class="profile-section-title">Основная информация</h2>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="avatar-upload">
                        <div class="avatar-preview">
                            <?php if (!empty($user['avatar'])): ?>
                                <img src="../<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" id="avatarPreview">
                            <?php elseif (!empty($user['github_avatar'])): ?>
                                <img src="<?= htmlspecialchars($user['github_avatar']) ?>" alt="Avatar" id="avatarPreview">
                            <?php else: ?>
                                <span id="avatarLetter"><?= mb_strtoupper(mb_substr($user['full_name'], 0, 1, 'UTF-8'), 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <label for="avatar" class="btn btn-outline btn-sm" style="cursor: pointer; display: inline-block;">
                                <svg style="width: 16px; height: 16px; display: inline;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                Загрузить фото
                            </label>
                            <input type="file" id="avatar" name="avatar" accept="image/*" style="display: none;" onchange="previewAvatar(event)">
                            <p style="color: var(--color-text-muted); font-size: 0.85rem; margin-top: 8px;">
                                JPG, PNG или GIF. Максимум 2MB.
                            </p>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Имя *</label>
                            <input type="text" name="first_name" class="form-input" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Фамилия *</label>
                            <input type="text" name="last_name" class="form-input" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-input" value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Телефон</label>
                            <input type="tel" name="phone" class="form-input" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="+7 (999) 123-45-67">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Telegram</label>
                        <input type="text" name="telegram_username" class="form-input" value="<?= htmlspecialchars($user['telegram_username'] ?? '') ?>" placeholder="@username">
                    </div>

                    <div style="margin-top: 25px;">
                        <button type="submit" class="btn btn-primary">
                            <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            Сохранить изменения
                        </button>
                    </div>
                </form>
            </div>

            <!-- Смена пароля -->
            <div class="profile-section">
                <h2 class="profile-section-title">Безопасность</h2>
                
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="form-group">
                        <label class="form-label">Текущий пароль *</label>
                        <input type="password" name="current_password" class="form-input" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Новый пароль *</label>
                            <input type="password" name="new_password" class="form-input" minlength="6" required>
                            <small style="color: var(--color-text-muted);">Минимум 6 символов</small>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Подтвердите пароль *</label>
                            <input type="password" name="confirm_password" class="form-input" minlength="6" required>
                        </div>
                    </div>

                    <div style="margin-top: 25px;">
                        <button type="submit" class="btn btn-outline">
                            <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                            </svg>
                            Изменить пароль
                        </button>
                    </div>
                </form>
            </div>

            <!-- Информация об аккаунте -->
            <div class="profile-section">
                <h2 class="profile-section-title">Информация об аккаунте</h2>
                
                <div style="display: grid; gap: 15px;">
                    <div style="display: flex; justify-content: space-between; padding: 12px; background: rgba(255,255,255,0.03); border-radius: 8px;">
                        <span style="color: var(--color-text-muted);">ID пользователя:</span>
                        <span style="font-weight: 600;">#<?= $user['id'] ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 12px; background: rgba(255,255,255,0.03); border-radius: 8px;">
                        <span style="color: var(--color-text-muted);">Роль:</span>
                        <span class="admin-badge">Администратор</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 12px; background: rgba(255,255,255,0.03); border-radius: 8px;">
                        <span style="color: var(--color-text-muted);">Дата регистрации:</span>
                        <span style="font-weight: 600;"><?= formatDate($user['created_at'], 'd.m.Y H:i') ?></span>
                    </div>
                    <?php if ($user['updated_at']): ?>
                    <div style="display: flex; justify-content: space-between; padding: 12px; background: rgba(255,255,255,0.03); border-radius: 8px;">
                        <span style="color: var(--color-text-muted);">Последнее обновление:</span>
                        <span style="font-weight: 600;"><?= formatDate($user['updated_at'], 'd.m.Y H:i') ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        function previewAvatar(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.querySelector('.avatar-preview');
                    const letter = document.getElementById('avatarLetter');
                    
                    if (letter) {
                        letter.remove();
                    }
                    
                    let img = document.getElementById('avatarPreview');
                    if (!img) {
                        img = document.createElement('img');
                        img.id = 'avatarPreview';
                        img.style.width = '100%';
                        img.style.height = '100%';
                        img.style.objectFit = 'cover';
                        preview.appendChild(img);
                    }
                    img.src = e.target.result;
                }
                reader.readAsDataURL(file);
            }
        }
    </script>

    <script src="../assets/js/main.js"></script>
</body>
</html>
