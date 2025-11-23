<?php
require_once __DIR__ . '/includes/functions.php';
startSession();

if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$user = getCurrentUser();
$db = getDBConnection();

if (!$db) {
    die('Ошибка подключения к базе данных');
}

// Получаем команду пользователя
$userTeam = $db->fetchOne(
    "SELECT t.* FROM team_members tm
     JOIN teams t ON tm.team_id = t.id
     WHERE tm.user_id = ?
     LIMIT 1",
    [$user['id']]
);

if (!$userTeam) {
    $_SESSION['message'] = 'Для просмотра диплома необходимо состоять в команде';
    $_SESSION['message_type'] = 'error';
    redirect('dashboard.php');
}

// Проверяем наличие диплома
$diploma = $db->fetchOne(
    "SELECT * FROM diplomas WHERE team_id = ? ORDER BY uploaded_at DESC LIMIT 1",
    [$userTeam['id']]
);

$message = '';
$messageType = '';

if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $messageType = $_SESSION['message_type'];
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}

require_once 'includes/diploma_view.php';
?>