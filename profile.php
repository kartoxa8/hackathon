<?php
require_once __DIR__ . '/includes/functions.php';
startSession();

if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$user = getCurrentUser();

// Перенаправление админов и судей на их страницы профиля
if (hasRole('admin')) {
    redirect('admin/profile.php');
}

if (hasRole('judge')) {
    redirect('judge/profile.php');
}

$db = getDBConnection();

if (!$db) {
    die('Ошибка подключения к базе данных');
}

$message = '';
$messageType = '';

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_profile') {
        $firstName = sanitize($_POST['first_name']);
        $lastName = sanitize($_POST['last_name']);
        $phone = sanitize($_POST['phone']);
        $telegramUsername = sanitize($_POST['telegram_username']);
        $birthdate = sanitize($_POST['birthdate']);
        $city = sanitize($_POST['city']);
        $email = sanitize($_POST['email']);
        
        if (empty($firstName) || empty($lastName) || empty($phone) || empty($email)) {
            $message = 'Пожалуйста, заполните все обязательные поля (отмечены *)';
            $messageType = 'error';
        } elseif (!validateEmail($email)) {
            $message = 'Некорректный email адрес';
            $messageType = 'error';
        } else {
            if ($email !== $user['email']) {
                $existingUser = $db->fetchOne(
                    "SELECT id FROM users WHERE email = ? AND id != ?",
                    [$email, $user['id']]
                );
                
                if ($existingUser) {
                    $message = 'Этот email уже используется другим пользователем';
                    $messageType = 'error';
                }
            }
            
            if (empty($message)) {
                $avatarPath = $user['avatar'];
                if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                    $result = saveUploadedFile($_FILES['avatar'], 'avatars');
                    
                    if ($result['success']) {
                        $avatarPath = 'uploads/' . $result['filepath'];
                    } else {
                        $message = $result['error'];
                        $messageType = 'error';
                    }
                }
                
                if (empty($message)) {
                    $fullName = trim($firstName . ' ' . $lastName);
                    
                    $success = $db->query(
                        "UPDATE users SET 
                            first_name = ?, 
                            last_name = ?, 
                            full_name = ?,
                            email = ?,
                            phone = ?, 
                            telegram_username = ?, 
                            birthdate = ?, 
                            city = ?,
                            avatar = ?
                         WHERE id = ?",
                        [$firstName, $lastName, $fullName, $email, $phone, $telegramUsername, 
                         $birthdate ?: null, $city, $avatarPath, $user['id']]
                    );
                    
                    if ($success) {
                        $message = 'Профиль успешно обновлен';
                        $messageType = 'success';
                        logActivity('profile_updated', 'user', $user['id']);
                        $user = getCurrentUser();
                    } else {
                        $message = 'Ошибка при обновлении профиля';
                        $messageType = 'error';
                    }
                }
            }
        }
    } elseif ($_POST['action'] === 'remove_github') {
        $success = $db->query(
            "UPDATE users SET github_username = NULL, github_avatar = NULL WHERE id = ?",
            [$user['id']]
        );
        
        if ($success) {
            $message = 'GitHub аккаунт успешно отвязан';
            $messageType = 'success';
            $user = getCurrentUser();
        } else {
            $message = 'Ошибка при удалении GitHub аккаунта';
            $messageType = 'error';
        }
    }
}

require_once 'includes/profile_view.php';
?>
