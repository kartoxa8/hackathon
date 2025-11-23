<?php
require_once __DIR__ . '/../config/database.php';

// Начало сессии
function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', 0); // Установите 1 для HTTPS
        session_start();
    }
}

// Проверка авторизации
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Получение текущего пользователя
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $db = getDBConnection();
    if (!$db) return null;
    
    $user = $db->fetchOne(
        "SELECT id, email, full_name, first_name, last_name, avatar, phone, telegram_username, 
                birthdate, city, github_username, github_avatar, role, created_at, updated_at 
         FROM users WHERE id = ? AND is_active = 1",
        [$_SESSION['user_id']]
    );
    
    return $user;
}

// Проверка роли пользователя
function hasRole($role) {
    $user = getCurrentUser();
    return $user && $user['role'] === $role;
}

// Перенаправление
function redirect($url) {
    header("Location: " . $url);
    exit;
}

// Санитизация ввода
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Валидация email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Хеширование пароля
function hashPassword($password) {
    return password_hash($password, HASH_ALGO, ['cost' => HASH_COST]);
}

// Проверка пароля
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Генерация CSRF токена
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Проверка CSRF токена
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Получение настройки из БД
function getSetting($key, $default = null) {
    $db = getDBConnection();
    if (!$db) return $default;
    
    $setting = $db->fetchOne(
        "SELECT setting_value FROM settings WHERE setting_key = ?",
        [$key]
    );
    
    return $setting ? $setting['setting_value'] : $default;
}

// Установка настройки в БД
function setSetting($key, $value) {
    $db = getDBConnection();
    if (!$db) return false;
    
    try {
        $db->query(
            "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
             ON DUPLICATE KEY UPDATE setting_value = ?",
            [$key, $value, $value]
        );
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Проверка, открыта ли регистрация
function isRegistrationEnabled() {
    return getSetting('registration_enabled', '1') === '1';
}

// Добавление уведомления
function addNotification($userId, $title, $message) {
    $db = getDBConnection();
    if (!$db) return false;
    
    try {
        $db->query(
            "INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)",
            [$userId, $title, $message]
        );
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Логирование действий
function logActivity($action, $entityType = null, $entityId = null) {
    $db = getDBConnection();
    if (!$db) return false;
    
    $userId = $_SESSION['user_id'] ?? null;
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    
    try {
        $db->query(
            "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, ip_address, user_agent) 
             VALUES (?, ?, ?, ?, ?, ?)",
            [$userId, $action, $entityType, $entityId, $ipAddress, $userAgent]
        );
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Форматирование даты
function formatDate($date, $format = 'd.m.Y H:i') {
    if (empty($date)) return '';
    $timestamp = strtotime($date);
    return date($format, $timestamp);
}

// Проверка загруженного файла
function validateUpload($file, $allowedTypes = ALLOWED_EXTENSIONS) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Ошибка при загрузке файла'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'error' => 'Файл слишком большой'];
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedTypes)) {
        return ['success' => false, 'error' => 'Недопустимый тип файла'];
    }
    
    return ['success' => true];
}

// Безопасное сохранение файла
function saveUploadedFile($file, $directory = 'projects') {
    $validation = validateUpload($file);
    if (!$validation['success']) {
        return $validation;
    }
    
    $uploadPath = UPLOAD_DIR . $directory . '/';
    if (!file_exists($uploadPath)) {
        mkdir($uploadPath, 0755, true);
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $uploadPath . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return [
            'success' => true,
            'filename' => $filename,
            'filepath' => $directory . '/' . $filename
        ];
    }
    
    return ['success' => false, 'error' => 'Не удалось сохранить файл'];
}

// JSON ответ
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Получение информации о хакатоне
function getHackathonInfo() {
    return [
        'name' => getSetting('hackathon_name', 'IT-Хакатон'),
        'date' => getSetting('hackathon_date', ''),
        'description' => getSetting('hackathon_description', ''),
        'registration_enabled' => isRegistrationEnabled()
    ];
}

/**
 * Отправка пароля на email пользователя
 * 
 * @param string $email Email пользователя
 * @param string $fullName Имя пользователя
 * @param string $password Новый пароль
 * @return bool Успешность отправки
 */
function sendPasswordEmail($email, $fullName, $password) {
    $subject = "Новый пароль для доступа к HackPlatform";
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f4f4f4; }
            .content { background: white; padding: 30px; border-radius: 8px; }
            .password-box { background: #f8f9fa; border: 2px solid #007bff; border-radius: 4px; padding: 15px; margin: 20px 0; text-align: center; }
            .password { font-size: 24px; font-weight: bold; color: #007bff; letter-spacing: 2px; }
            .footer { margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='content'>
                <h2>Здравствуйте, " . htmlspecialchars($fullName) . "!</h2>
                <p>Администратор сменил ваш пароль для доступа к платформе HackPlatform.</p>
                
                <div class='password-box'>
                    <p style='margin: 0 0 10px 0; font-size: 14px; color: #666;'>Ваш новый пароль:</p>
                    <div class='password'>" . htmlspecialchars($password) . "</div>
                </div>
                
                <p><strong>Важно:</strong></p>
                <ul>
                    <li>Сохраните этот пароль в надежном месте</li>
                    <li>Рекомендуем сменить пароль после первого входа</li>
                    <li>Не сообщайте пароль третьим лицам</li>
                </ul>
                
                <p>Для входа используйте:</p>
                <ul>
                    <li>Email: " . htmlspecialchars($email) . "</li>
                    <li>Пароль: указан выше</li>
                </ul>
                
                <div class='footer'>
                    <p>С уважением,<br>Команда HackPlatform</p>
                    <p style='margin-top: 10px;'>Это автоматическое письмо. Пожалуйста, не отвечайте на него.</p>
                </div>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Заголовки для HTML письма
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: HackPlatform <noreply@hackplatform.ru>" . "\r\n";
    
    // Попытка отправить email
    // ВАЖНО: Для работы требуется настроенный SMTP или mail() функция на сервере
    try {
        $sent = @mail($email, $subject, $message, $headers);
        
        // Логируем попытку отправки
        if ($sent) {
            error_log("Password email sent successfully to: " . $email);
        } else {
            error_log("Failed to send password email to: " . $email);
        }
        
        return $sent;
    } catch (Exception $e) {
        error_log("Email sending error: " . $e->getMessage());
        return false;
    }
}

/**
 * Получить случайную дефолтную аватарку для роли
 * 
 * @param string $role Роль пользователя (participant, admin, judge)
 * @return string|null Путь к аватарке или null
 */
function getRandomDefaultAvatar($role = 'participant') {
    $avatarDir = __DIR__ . '/../uploads/avatars/defaults';
    
    // Если папка не существует, создаём её
    if (!file_exists($avatarDir)) {
        mkdir($avatarDir, 0777, true);
    }
    
    // Определяем префикс в зависимости от роли
    $prefix = '';
    switch ($role) {
        case 'admin':
            $prefix = 'admin_';
            break;
        case 'judge':
            $prefix = 'judge_';
            break;
        default:
            $prefix = 'user_';
    }
    
    // Ищем файлы с нужным префиксом
    $files = glob($avatarDir . '/' . $prefix . '*.{jpg,jpeg,png,gif}', GLOB_BRACE);
    
    // Если файлов с префиксом нет, ищем любые файлы
    if (empty($files)) {
        $files = glob($avatarDir . '/*.{jpg,jpeg,png,gif}', GLOB_BRACE);
    }
    
    // Если файлы найдены, возвращаем случайный
    if (!empty($files)) {
        $randomFile = $files[array_rand($files)];
        // Возвращаем относительный путь
        return 'uploads/avatars/defaults/' . basename($randomFile);
    }
    
    return null;
}
