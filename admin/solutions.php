<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();

// Проверка прав администратора или судьи
if (!isLoggedIn() || (!hasRole('admin') && !hasRole('judge'))) {
    redirect('../auth/login.php');
}

// Судьи используют свою отдельную страницу
if (hasRole('judge')) {
    redirect('../judge/solutions.php');
}

$user = getCurrentUser();
$db = getDBConnection();

if (!$db) {
    die('Ошибка подключения к базе данных');
}

$message = '';
$messageType = '';

// Обработка оценки решения
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'evaluate_solution') {
        $solutionId = intval($_POST['solution_id']);
        $status = sanitize($_POST['status']);
        $score = $_POST['score'] !== '' ? intval($_POST['score']) : null;
        $feedback = trim($_POST['feedback']);
        
        $success = $db->query(
            "UPDATE solutions SET 
                status = ?,
                score = ?,
                feedback = ?,
                updated_at = CURRENT_TIMESTAMP
             WHERE id = ?",
            [$status, $score, $feedback, $solutionId]
        );
        
        if ($success) {
            $message = 'Решение успешно оценено';
            $messageType = 'success';
            logActivity('solution_evaluated', 'solution', $solutionId);
        } else {
            $message = 'Ошибка при оценке решения';
            $messageType = 'error';
        }
    }
}

// Получение всех решений
$solutions = $db->fetchAll(
    "SELECT s.*, 
            u.full_name as user_name, 
            u.email as user_email,
            t.team_name,
            c.title as challenge_title,
            c.points as max_points
     FROM solutions s
     JOIN users u ON s.user_id = u.id
     LEFT JOIN teams t ON s.team_id = t.id
     JOIN challenges c ON s.challenge_id = c.id
     ORDER BY 
        CASE s.status
            WHEN 'submitted' THEN 1
            WHEN 'under_review' THEN 2
            WHEN 'approved' THEN 3
            WHEN 'rejected' THEN 4
            WHEN 'draft' THEN 5
        END,
        s.submitted_at DESC"
);

$statusLabels = [
    'draft' => ['Черновик', 'badge-info'],
    'submitted' => ['Отправлено', 'badge-warning'],
    'under_review' => ['На проверке', 'badge-info'],
    'approved' => ['Одобрено', 'badge-success'],
    'rejected' => ['Отклонено', 'badge-error']
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оценка решений - Админ панель</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .solution-card {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            transition: var(--transition);
        }
        
        .solution-card:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: var(--color-primary);
        }
        
        .solution-header {
            display: flex;
            justify-space-between;
            align-items: start;
            margin-bottom: 15px;
        }
        
        .solution-text {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
            line-height: 1.6;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        
        /* Стилизация select */
        .form-control[name="status"] {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-color: var(--color-darker) !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%2310b981' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14L2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 16px;
            padding-right: 40px;
            cursor: pointer;
            font-weight: 500;
            color: var(--color-text) !important;
        }
        
        .form-control[name="status"]:hover {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }
        
        .form-control[name="status"]:focus {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
        }
        
        .form-control[name="status"] option {
            background-color: #1a1a1a !important;
            color: #ffffff !important;
            padding: 10px;
        }
        
        .form-control[name="status"] option:checked {
            background-color: var(--color-primary) !important;
            color: white !important;
        }
        
        /* Стилизация input number */
        .form-control[type="number"] {
            -moz-appearance: textfield;
            position: relative;
            font-weight: 600;
            font-size: 1.1rem;
            text-align: center;
        }
        
        .form-control[type="number"]::-webkit-inner-spin-button,
        .form-control[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        
        /* Кастомные стрелки для number input */
        .score-input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .score-buttons {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        
        .score-btn {
            width: 24px;
            height: 20px;
            background: var(--color-primary);
            border: none;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
            color: white;
            font-size: 14px;
            font-weight: bold;
        }
        
        .score-btn:hover {
            background: var(--color-primary-hover);
            transform: scale(1.1);
        }
        
        .score-btn:active {
            transform: scale(0.95);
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
                <span>Админ-панель</span>
            </div>
            
            <nav class="sidebar-nav">
                <a href="index.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                    Главная
                </a>
                <a href="users.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                    Пользователи
                </a>
                <a href="teams.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    Команды
                </a>
                <a href="challenges.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                    </svg>
                    Задачи
                </a>
                <a href="solutions.php" class="sidebar-link active">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                    </svg>
                    Оценка решений
                </a>
                <a href="diplomas.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Дипломы
                </a>
                <a href="ratings.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    Рейтинг
                </a>
                <a href="../index.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                    </svg>
                    На сайт
                </a>
            </nav>
            
            <div class="sidebar-footer">
                <a href="profile.php" class="user-info" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
                    <div class="user-avatar">
                        <?php if (!empty($user['avatar'])): ?>
                            <img src="../<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                        <?php elseif (!empty($user['github_avatar'])): ?>
                            <img src="<?= htmlspecialchars($user['github_avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                        <?php else: ?>
                            <?= mb_strtoupper(mb_substr($user['full_name'], 0, 1, 'UTF-8'), 'UTF-8') ?>
                        <?php endif; ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?= htmlspecialchars($user['full_name']) ?></div>
                        <div class="user-role">Администратор</div>
                    </div>
                </a>
                <a href="../auth/logout.php" class="btn btn-outline btn-sm" style="width: 100%;">Выход</a>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Оценка решений</h1>
            </div>

            <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
            <?php endif; ?>

            <?php if (empty($solutions)): ?>
            <div class="card">
                <div class="card-body" style="text-align: center; padding: 60px 20px;">
                    <svg style="width: 80px; height: 80px; color: var(--color-text-muted); margin-bottom: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <h3>Нет отправленных решений</h3>
                    <p style="color: var(--color-text-muted); margin-top: 10px;">
                        Как только участники отправят свои решения, они появятся здесь
                    </p>
                </div>
            </div>
            <?php else: ?>
            
            <?php foreach ($solutions as $solution):
                $statusInfo = $statusLabels[$solution['status']] ?? ['', 'badge-info'];
            ?>
            <div class="solution-card">
                <div class="solution-header">
                    <div>
                        <h3 style="margin-bottom: 8px;">
                            <?= htmlspecialchars($solution['challenge_title']) ?>
                        </h3>
                        <p style="color: var(--color-text-muted); font-size: 0.9rem;">
                            <strong><?= htmlspecialchars($solution['user_name']) ?></strong>
                            <?php if ($solution['team_name']): ?>
                            (Команда: <?= htmlspecialchars($solution['team_name']) ?>)
                            <?php endif; ?>
                        </p>
                    </div>
                    <span class="badge <?= $statusInfo[1] ?>"><?= $statusInfo[0] ?></span>
                </div>

                <div class="solution-text">
                    <?= nl2br(htmlspecialchars($solution['solution_text'])) ?>
                </div>

                <?php if ($solution['github_link'] || $solution['demo_link']): ?>
                <div style="display: flex; gap: 15px; margin-bottom: 15px;">
                    <?php if ($solution['github_link']): ?>
                    <a href="<?= htmlspecialchars($solution['github_link']) ?>" target="_blank" class="btn btn-sm btn-outline">
                        GitHub
                    </a>
                    <?php endif; ?>
                    <?php if ($solution['demo_link']): ?>
                    <a href="<?= htmlspecialchars($solution['demo_link']) ?>" target="_blank" class="btn btn-sm btn-outline">
                        Демо
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <form method="POST" style="background: rgba(0, 0, 0, 0.2); border-radius: 8px; padding: 20px; margin-top: 15px;">
                    <input type="hidden" name="action" value="evaluate_solution">
                    <input type="hidden" name="solution_id" value="<?= $solution['id'] ?>">
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div class="form-group">
                            <label class="form-label">Статус</label>
                            <select name="status" class="form-control" required>
                                <option value="submitted" <?= $solution['status'] === 'submitted' ? 'selected' : '' ?>>Отправлено</option>
                                <option value="under_review" <?= $solution['status'] === 'under_review' ? 'selected' : '' ?>>На проверке</option>
                                <option value="approved" <?= $solution['status'] === 'approved' ? 'selected' : '' ?>>Одобрено</option>
                                <option value="rejected" <?= $solution['status'] === 'rejected' ? 'selected' : '' ?>>Отклонено</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Оценка (из <?= $solution['max_points'] ?>)</label>
                            <div class="score-input-wrapper">
                                <input type="number" name="score" id="score-<?= $solution['id'] ?>" class="form-control" min="0" max="<?= $solution['max_points'] ?>" 
                                       value="<?= $solution['score'] ?>" placeholder="Баллы">
                                <div class="score-buttons">
                                    <button type="button" class="score-btn" onclick="incrementScore(<?= $solution['id'] ?>, <?= $solution['max_points'] ?>)">▲</button>
                                    <button type="button" class="score-btn" onclick="decrementScore(<?= $solution['id'] ?>)">▼</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Обратная связь</label>
                        <textarea name="feedback" class="form-control" rows="3" 
                                  placeholder="Комментарий для участника..."><?= htmlspecialchars($solution['feedback'] ?? '') ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        Сохранить оценку
                    </button>
                </form>
            </div>
            <?php endforeach; ?>
            
            <?php endif; ?>
        </main>
    </div>

    <script>
        function incrementScore(solutionId, maxPoints) {
            const input = document.getElementById('score-' + solutionId);
            let value = parseInt(input.value) || 0;
            if (value < maxPoints) {
                input.value = value + 1;
            }
        }
        
        function decrementScore(solutionId) {
            const input = document.getElementById('score-' + solutionId);
            let value = parseInt(input.value) || 0;
            if (value > 0) {
                input.value = value - 1;
            }
        }
    </script>
    <script src="../assets/js/main.js"></script>
</body>
</html>