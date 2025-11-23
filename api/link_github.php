<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();

header('Content-Type: application/json; charset=utf-8');

// Проверка авторизации
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Не авторизован']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Неверный метод запроса']);
    exit;
}

$user = getCurrentUser();
$db = getDBConnection();

if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Ошибка подключения к БД']);
    exit;
}

// Получение данных
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($action === 'link_github') {
    $githubUsername = isset($_POST['github_username']) ? sanitize($_POST['github_username']) : '';
    $githubAvatar = isset($_POST['github_avatar']) ? sanitize($_POST['github_avatar']) : '';
    
    if (empty($githubUsername)) {
        echo json_encode(['success' => false, 'message' => 'GitHub username не указан']);
        exit;
    }
    
    // Проверяем, не используется ли уже этот GitHub аккаунт
    $existing = $db->fetchOne(
        "SELECT id FROM users WHERE github_username = ? AND id != ?",
        [$githubUsername, $user['id']]
    );
    
    if ($existing) {
        echo json_encode(['success' => false, 'message' => 'Этот GitHub аккаунт уже привязан к другому пользователю']);
        exit;
    }
    
    // Привязываем GitHub аккаунт
    $success = $db->query(
        "UPDATE users SET github_username = ?, github_avatar = ? WHERE id = ?",
        [$githubUsername, $githubAvatar, $user['id']]
    );
    
    if ($success) {
        logActivity('github_linked', 'user', $user['id']);
        echo json_encode(['success' => true, 'message' => 'GitHub аккаунт успешно привязан']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка при сохранении данных']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Неизвестное действие']);
}
