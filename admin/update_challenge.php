<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();

header('Content-Type: application/json');

// Проверка прав администратора
if (!isLoggedIn() || !hasRole('admin')) {
    echo json_encode(['success' => false, 'error' => 'Доступ запрещен']);
    exit;
}

$db = getDBConnection();
if (!$db) {
    echo json_encode(['success' => false, 'error' => 'Ошибка подключения к БД']);
    exit;
}

// Получаем данные из запроса
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['id']) || !isset($data['title']) || !isset($data['description'])) {
    echo json_encode(['success' => false, 'error' => 'Неверные данные']);
    exit;
}

$challengeId = intval($data['id']);
$title = trim($data['title']);
$description = trim($data['description']);

if (empty($title) || empty($description)) {
    echo json_encode(['success' => false, 'error' => 'Название и описание не могут быть пустыми']);
    exit;
}

// Обновляем задачу
$success = $db->query(
    "UPDATE challenges SET title = ?, description = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?",
    [$title, $description, $challengeId]
);

if ($success) {
    logActivity('challenge_updated', 'challenge', $challengeId);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Ошибка при обновлении']);
}
?>