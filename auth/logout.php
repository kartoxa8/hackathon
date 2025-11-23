<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();

// Логируем выход
if (isLoggedIn()) {
    logActivity('user_logout');
}

// Уничтожаем сессию
session_unset();
session_destroy();

// Удаляем cookies
if (isset($_SERVER['HTTP_COOKIE'])) {
    $cookies = explode(';', $_SERVER['HTTP_COOKIE']);
    foreach($cookies as $cookie) {
        $parts = explode('=', $cookie);
        $name = trim($parts[0]);
        setcookie($name, '', time()-3600, '/');
        setcookie($name, '', time()-3600, '/', $_SERVER['HTTP_HOST']);
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Выход - HackPlatform</title>
</head>
<body>
    <script>
        // Очищаем localStorage
        localStorage.clear();
        
        // Очищаем sessionStorage
        sessionStorage.clear();
        
        // Перенаправляем на главную
        window.location.href = '../index.php';
    </script>
</body>
</html>
