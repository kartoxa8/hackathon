<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();

if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$db = getDBConnection();

if (!$db) {
    die('Ошибка подключения к базе данных');
}

// Получаем ID задачи
$challengeId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$challengeId) {
    redirect('../challenges.php');
}

// Получаем информацию о задаче
$challenge = $db->fetchOne(
    "SELECT * FROM challenges WHERE id = ? AND is_active = 1",
    [$challengeId]
);

if (!$challenge) {
    redirect('../challenges.php');
}

// Получаем решение пользователя, если есть
$solution = $db->fetchOne(
    "SELECT * FROM solutions WHERE challenge_id = ? AND user_id = ?",
    [$challengeId, $user['id']]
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
        // Проверяем, что у пользователя есть команда
        if (!$userTeam) {
            $message = 'Для отправки решения необходимо создать или вступить в команду!';
            $messageType = 'error';
        } else {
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
                        [$challengeId, $user['id']]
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
                        $challengeId,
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
                        [$challengeId, $user['id']]
                    );
                } else {
                    $message = 'Ошибка при создании решения';
                    $messageType = 'error';
                }
            }
            }
        }
    }
}

$difficultyLabels = [
    'easy' => ['Лёгкая', 'badge-success', '🟢'],
    'medium' => ['Средняя', 'badge-warning', '🟡'],
    'hard' => ['Сложная', 'badge-error', '🔴']
];

$statusLabels = [
    'draft' => ['Черновик', 'badge-info'],
    'submitted' => ['Отправлено', 'badge-success'],
    'under_review' => ['На проверке', 'badge-warning'],
    'approved' => ['Одобрено', 'badge-success'],
    'rejected' => ['Отклонено', 'badge-error']
];

$difficulty = $difficultyLabels[$challenge['difficulty']] ?? ['Неизвестно', 'badge-info', '⚪'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($challenge['title']) ?> - HackPlatform</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .challenge-header {
            background: var(--color-gray);
            padding: 30px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            margin-bottom: 30px;
        }
        
        .challenge-meta {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 15px;
        }
        
        .challenge-section {
            margin-bottom: 25px;
        }
        
        .challenge-section h3 {
            font-size: 1.2rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .challenge-section h3 svg {
            width: 24px;
            height: 24px;
            color: var(--color-primary);
        }
        
        .requirements-list, .hints-list {
            list-style: none;
            padding: 0;
        }
        
        .requirements-list li, .hints-list li {
            padding: 10px 15px;
            background: rgba(255, 255, 255, 0.02);
            border-left: 3px solid var(--color-primary);
            margin-bottom: 10px;
            border-radius: 4px;
        }
        
        .hints-list li {
            border-left-color: var(--color-warning);
        }
        
        .solution-editor {
            min-height: 400px;
            font-family: 'Courier New', monospace;
            font-size: 0.95rem;
            resize: vertical;
        }
        
        .feedback-section {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid var(--color-error);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .feedback-section.approved {
            background: rgba(16, 185, 129, 0.1);
            border-color: var(--color-success);
        }
        
        .score-display {
            font-size: 2rem;
            font-weight: 700;
            color: var(--color-primary);
            margin-top: 10px;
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
                <span>HackPlatform</span>
            </div>
            
            <nav class="sidebar-nav">
                <a href="../dashboard.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                    Главная
                </a>
                <a href="../challenges.php" class="sidebar-link active">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                    </svg>
                    Задачи
                </a>
            </nav>
            
            <div class="sidebar-footer">
                <a href="../profile.php" class="user-info" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
                    <div class="user-avatar user-select-none">
                        <?php if (!empty($user['avatar'])): ?>
                            <img src="../<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                        <?php elseif (!empty($user['github_avatar'])): ?>
                            <img src="<?= htmlspecialchars($user['github_avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                        <?php else: ?>
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 24px; height: 24px;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                        <?php endif; ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name user-select-none"><?= htmlspecialchars($user['full_name']) ?></div>
                        <div class="user-role user-select-none">Участник</div>
                    </div>
                </a>
                <a href="../auth/logout.php" class="btn btn-outline btn-sm">Выход</a>
            </div>
        </aside>

        <main class="main-content">
            <div style="margin-bottom: 20px;">
                <a href="../challenges.php" style="color: var(--color-primary); text-decoration: none; display: inline-flex; align-items: center; gap: 5px;">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 20px; height: 20px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                    </svg>
                    Назад к задачам
                </a>
            </div>

            <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <div class="alert-content">
                    <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <?php if ($messageType === 'success'): ?>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        <?php else: ?>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        <?php endif; ?>
                    </svg>
                    <div class="alert-text">
                        <p><?= htmlspecialchars($message) ?></p>
                    </div>
                    <button onclick="this.parentElement.parentElement.style.display='none'" class="alert-close">&times;</button>
                </div>
            </div>
            <?php endif; ?>

            <div class="challenge-header">
                <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 20px;">
                    <div style="flex: 1;">
                        <h1 class="page-title" style="margin-bottom: 15px;"><?= htmlspecialchars($challenge['title']) ?></h1>
                        <div class="challenge-meta">
                            <span class="badge <?= $difficulty[1] ?>">
                                <?= $difficulty[2] ?> <?= $difficulty[0] ?>
                            </span>
                            <span class="badge badge-info">
                                💎 <?= $challenge['points'] ?> баллов
                            </span>
                            <?php if ($solution): 
                                $solutionStatus = $statusLabels[$solution['status']] ?? ['', 'badge-info'];
                            ?>
                            <span class="badge <?= $solutionStatus[1] ?>">
                                <?= $solutionStatus[0] ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($solution && $solution['status'] === 'approved' && $solution['score'] !== null): ?>
            <div class="feedback-section approved">
                <h3 style="margin-bottom: 10px; display: flex; align-items: center; gap: 10px;">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 24px; height: 24px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Решение одобрено!
                </h3>
                <div class="score-display"><?= $solution['score'] ?> / <?= $challenge['points'] ?> баллов</div>
                <?php if (!empty($solution['feedback'])): ?>
                <p style="margin-top: 15px; color: var(--color-text-muted);">
                    <strong>Отзыв:</strong><br>
                    <?= nl2br(htmlspecialchars($solution['feedback'])) ?>
                </p>
                <?php endif; ?>
            </div>
            <?php elseif ($solution && $solution['status'] === 'rejected'): ?>
            <div class="feedback-section">
                <h3 style="margin-bottom: 10px;">Решение отклонено</h3>
                <?php if (!empty($solution['feedback'])): ?>
                <p style="color: var(--color-text-muted);">
                    <strong>Причина:</strong><br>
                    <?= nl2br(htmlspecialchars($solution['feedback'])) ?>
                </p>
                <?php endif; ?>
                <p style="margin-top: 15px; color: var(--color-text-muted);">
                    Вы можете исправить решение и отправить его повторно
                </p>
            </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Описание задачи</h2>
                </div>
                <div class="card-body">
                    <p style="white-space: pre-line; line-height: 1.8;">
                        <?= htmlspecialchars($challenge['description']) ?>
                    </p>
                    
                    <?php if (!empty($challenge['requirements'])): ?>
                    <div class="challenge-section" style="margin-top: 30px;">
                        <h3>
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                            </svg>
                            Требования
                        </h3>
                        <ul class="requirements-list">
                            <?php foreach (explode("\n", $challenge['requirements']) as $req): 
                                $req = trim($req);
                                if (!empty($req)):
                            ?>
                            <li><?= htmlspecialchars($req) ?></li>
                            <?php endif; endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($challenge['hints'])): ?>
                    <div class="challenge-section" style="margin-top: 30px;">
                        <h3>
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                            </svg>
                            Подсказки
                        </h3>
                        <ul class="hints-list">
                            <?php foreach (explode("\n", $challenge['hints']) as $hint): 
                                $hint = trim($hint);
                                if (!empty($hint)):
                            ?>
                            <li><?= htmlspecialchars($hint) ?></li>
                            <?php endif; endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Ваше решение</h2>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="save_solution">
                        
                        <div class="form-group">
                            <label class="form-label">Описание решения *</label>
                            <textarea name="solution_text" class="form-control solution-editor" required 
                                      placeholder="Опишите ваше решение, подход к задаче, использованные технологии и результаты..."
                                      <?= $solution && in_array($solution['status'], ['submitted', 'under_review', 'approved']) ? 'disabled' : '' ?>
                            ><?= $solution ? htmlspecialchars($solution['solution_text']) : '' ?></textarea>
                            <small style="color: var(--color-text-muted); display: block; margin-top: 5px;">
                                Подробно опишите свой подход, архитектуру решения и результаты
                            </small>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Ссылка на GitHub репозиторий</label>
                            <input type="url" name="github_link" class="form-control" 
                                   placeholder="https://github.com/username/repo"
                                   value="<?= $solution ? htmlspecialchars($solution['github_link']) : '' ?>"
                                   <?= $solution && in_array($solution['status'], ['submitted', 'under_review', 'approved']) ? 'disabled' : '' ?>>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Ссылка на демо/презентацию</label>
                            <input type="url" name="demo_link" class="form-control" 
                                   placeholder="https://example.com/demo"
                                   value="<?= $solution ? htmlspecialchars($solution['demo_link']) : '' ?>"
                                   <?= $solution && in_array($solution['status'], ['submitted', 'under_review', 'approved']) ? 'disabled' : '' ?>>
                        </div>

                        <?php if (!$solution || !in_array($solution['status'], ['submitted', 'under_review', 'approved'])): ?>
                        <div style="display: flex; gap: 15px; margin-top: 30px; flex-wrap: wrap;">
                            <button type="submit" name="submit_type" value="draft" class="btn btn-outline">
                                Сохранить как черновик
                            </button>
                            <button type="submit" name="submit_type" value="submitted" class="btn btn-primary">
                                <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                                Отправить на проверку
                            </button>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
