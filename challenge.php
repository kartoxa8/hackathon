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

// Получаем ID выбранной задачи из GET параметра
$selectedChallengeId = isset($_GET['id']) ? intval($_GET['id']) : null;

// Получаем все активные задачи
$challenges = $db->fetchAll(
    "SELECT * FROM challenges WHERE is_active = 1 ORDER BY created_at DESC"
);

// Если не выбрана конкретная задача, берем первую
if (!$selectedChallengeId && !empty($challenges)) {
    $selectedChallengeId = $challenges[0]['id'];
}

// Получаем выбранную задачу
$challenge = null;
if ($selectedChallengeId) {
    $challenge = $db->fetchOne(
        "SELECT * FROM challenges WHERE id = ? AND is_active = 1",
        [$selectedChallengeId]
    );
}

$noChallenge = empty($challenge);

// Получаем доп. ресурсы для задачи
$resources = [];
if ($challenge && !empty($challenge['resources'])) {
    $resources = json_decode($challenge['resources'], true) ?? [];
}

// Получаем команду пользователя
$userTeam = $db->fetchOne(
    "SELECT t.* FROM team_members tm
     JOIN teams t ON tm.team_id = t.id
     WHERE tm.user_id = ?
     LIMIT 1",
    [$user['id']]
);

$message = '';
$messageType = '';

require_once 'includes/challenge_view.php';
?>