<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();

// Если пользователь уже авторизован, перенаправляем на дашборд
if (isLoggedIn()) {
    redirect('../dashboard.php');
}

$error = '';
$success = '';

// Проверяем, открыта ли регистрация
$registrationEnabled = isRegistrationEnabled();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $registrationEnabled) {
    $fullName = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Валидация
    if (empty($fullName) || empty($email) || empty($password)) {
        $error = 'Пожалуйста, заполните все обязательные поля';
    } elseif (!validateEmail($email)) {
        $error = 'Некорректный email адрес';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен содержать минимум 6 символов';
    } elseif ($password !== $confirmPassword) {
        $error = 'Пароли не совпадают';
    } else {
        $db = getDBConnection();
        if (!$db) {
            $error = 'Ошибка подключения к базе данных';
        } else {
            // Проверяем, существует ли уже такой email
            $existingUser = $db->fetchOne(
                "SELECT id FROM users WHERE email = ?",
                [$email]
            );
            
            if ($existingUser) {
                $error = 'Пользователь с таким email уже зарегистрирован';
            } else {
                // Регистрируем пользователя
                $hashedPassword = hashPassword($password);
                
                // Получаем случайную аватарку для участника
                $defaultAvatar = getRandomDefaultAvatar('participant');
                
                try {
                    $db->query(
                        "INSERT INTO users (email, password, full_name, phone, role, avatar) VALUES (?, ?, ?, ?, 'participant', ?)",
                        [$email, $hashedPassword, $fullName, $phone, $defaultAvatar]
                    );
                    
                    $userId = $db->lastInsertId();
                    
                    // Логируем регистрацию
                    $_SESSION['user_id'] = $userId;
                    logActivity('user_registered');
                    unset($_SESSION['user_id']);
                    
                    $success = 'Регистрация прошла успешно! Теперь вы можете войти в систему';
                    
                    // Перенаправляем на страницу входа через 2 секунды
                    header("refresh:2;url=login.php");
                } catch (Exception $e) {
                    $error = 'Ошибка при регистрации. Пожалуйста, попробуйте позже';
                    error_log("Registration error: " . $e->getMessage());
                }
            }
        }
    }
}

$hackathonInfo = getHackathonInfo();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - <?= htmlspecialchars($hackathonInfo['name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/auth.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Экран загрузки -->
    <div id="loading-screen" class="loading-screen">
        <div class="loader-container">
            <div class="loader"></div>
            <div class="loading-text">Загрузка...</div>
        </div>
    </div>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <a href="../index.php" class="auth-logo">
                    <svg class="logo-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                    </svg>
                    <span>HackPlatform</span>
                </a>
                <h1 class="auth-title">Регистрация</h1>
                <p class="auth-subtitle">Создайте аккаунт для участия в хакатоне</p>
            </div>

            <?php if (!$registrationEnabled): ?>
            <div class="alert-message alert-warning">
                <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
                Регистрация временно закрыта
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert-message alert-error">
                <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert-message alert-success">
                <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <?= htmlspecialchars($success) ?>
            </div>
            <?php endif; ?>

            <?php if ($registrationEnabled): ?>
            <form method="POST" action="" class="auth-form" id="registerForm">
                <div class="form-group">
                    <label for="full_name" class="form-label">Полное имя *</label>
                    <div class="input-with-icon">
                        <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        <input 
                            type="text" 
                            id="full_name" 
                            name="full_name" 
                            class="form-input"
                            placeholder="Иван Иванов"
                            value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email *</label>
                    <div class="input-with-icon">
                        <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"></path>
                        </svg>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-input"
                            placeholder="your@email.com"
                            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="phone" class="form-label">Телефон</label>
                    <div class="input-with-icon">
                        <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                        </svg>
                        <input 
                            type="tel" 
                            id="phone" 
                            name="phone" 
                            class="form-input"
                            placeholder="+7 (999) 123-45-67"
                            value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Пароль *</label>
                    <div class="input-with-icon">
                        <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-input"
                            placeholder="••••••••"
                            required
                        >
                    </div>
                    <small class="form-hint">Минимум 6 символов</small>
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">Подтвердите пароль *</label>
                    <div class="input-with-icon">
                        <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            class="form-input"
                            placeholder="••••••••"
                            required
                        >
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                    </svg>
                    Зарегистрироваться
                </button>
            </form>
            <?php endif; ?>

            <div class="auth-footer">
                <p>Уже есть аккаунт? <a href="login.php" class="auth-link">Войти</a></p>
                <a href="../index.php" class="auth-link">← Вернуться на главную</a>
            </div>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
