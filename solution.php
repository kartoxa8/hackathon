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

// Получаем активную задачу
$challenge = $db->fetchOne(
    "SELECT * FROM challenges WHERE is_active = 1 ORDER BY id DESC LIMIT 1"
);

if (!$challenge) {
    $_SESSION['message'] = 'Нет активной задачи';
    $_SESSION['message_type'] = 'error';
    redirect('dashboard.php');
}

// Получаем решение пользователя
$solution = $db->fetchOne(
    "SELECT * FROM solutions WHERE challenge_id = ? AND user_id = ?",
    [$challenge['id'], $user['id']]
);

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

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_solution') {
        $solutionText = trim($_POST['solution_text'] ?? '');
        $githubLink = sanitize($_POST['github_link'] ?? '');
        $demoLink = sanitize($_POST['demo_link'] ?? '');
        $status = $_POST['submit_type'] ?? 'draft';
        
        if (empty($solutionText)) {
            $message = 'Пожалуйста, введите текст решения';
            $messageType = 'error';
        } else {
            $teamId = $userTeam ? $userTeam['id'] : null;
            
            if ($solution) {
                // Обновляем существующее решение
                $success = $db->query(
                    "UPDATE solutions SET 
                        solution_text = ?,
                        github_link = ?,
                        demo_link = ?,
                        status = ?,
                        team_id = ?,
                        submitted_at = ?,
                        updated_at = CURRENT_TIMESTAMP
                     WHERE id = ?",
                    [
                        $solutionText,
                        $githubLink,
                        $demoLink,
                        $status,
                        $teamId,
                        $status === 'submitted' ? date('Y-m-d H:i:s') : $solution['submitted_at'],
                        $solution['id']
                    ]
                );
                
                if ($success) {
                    $message = $status === 'submitted' ? 'Решение успешно отправлено на проверку!' : 'Решение сохранено как черновик';
                    $messageType = 'success';
                    logActivity('solution_' . ($status === 'submitted' ? 'submitted' : 'updated'), 'solution', $solution['id']);
                    
                    // Обновляем данные решения
                    $solution = $db->fetchOne(
                        "SELECT * FROM solutions WHERE challenge_id = ? AND user_id = ?",
                        [$challenge['id'], $user['id']]
                    );
                } else {
                    $message = 'Ошибка при сохранении решения';
                    $messageType = 'error';
                }
            } else {
                // Создаем новое решение
                $success = $db->query(
                    "INSERT INTO solutions (challenge_id, user_id, team_id, solution_text, github_link, demo_link, status, submitted_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $challenge['id'],
                        $user['id'],
                        $teamId,
                        $solutionText,
                        $githubLink,
                        $demoLink,
                        $status,
                        $status === 'submitted' ? date('Y-m-d H:i:s') : null
                    ]
                );
                
                if ($success) {
                    $message = $status === 'submitted' ? 'Решение успешно отправлено на проверку!' : 'Решение сохранено как черновик';
                    $messageType = 'success';
                    logActivity('solution_created', 'solution', $db->lastInsertId());
                    
                    // Получаем созданное решение
                    $solution = $db->fetchOne(
                        "SELECT * FROM solutions WHERE challenge_id = ? AND user_id = ?",
                        [$challenge['id'], $user['id']]
                    );
                } else {
                    $message = 'Ошибка при создании решения';
                    $messageType = 'error';
                }
            }
        }
    }
}

$statusLabels = [
    'draft' => ['Черновик', 'badge-info'],
    'submitted' => ['Отправлено', 'badge-success'],
    'under_review' => ['На проверке', 'badge-warning'],
    'approved' => ['Одобрено', 'badge-success'],
    'rejected' => ['Отклонено', 'badge-error']
];

require_once 'includes/solution_view.php';
?>