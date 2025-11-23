<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();

if (!isLoggedIn() || !hasRole('judge')) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$db = getDBConnection();

if (!$db) {
    die('Ошибка подключения к базе данных');
}

$projectId = intval($_GET['id'] ?? 0);
if (!$projectId) {
    redirect('index.php');
}

// Получаем проект
$project = $db->fetchOne(
    "SELECT p.*, t.team_name, u.full_name as captain_name
     FROM projects p
     JOIN teams t ON p.team_id = t.id
     JOIN users u ON t.captain_id = u.id
     WHERE p.id = ?",
    [$projectId]
);

if (!$project) {
    redirect('index.php');
}

// Получаем критерии оценки
$criteria = $db->fetchAll(
    "SELECT * FROM evaluation_criteria WHERE is_active = 1 ORDER BY display_order"
);

// Получаем существующие оценки этого судьи
$existingScores = [];
foreach ($criteria as $criterion) {
    $score = $db->fetchOne(
        "SELECT * FROM project_evaluations WHERE project_id = ? AND judge_id = ? AND criteria_id = ?",
        [$projectId, $user['id'], $criterion['id']]
    );
    if ($score) {
        $existingScores[$criterion['id']] = $score;
    }
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $scores = $_POST['scores'] ?? [];
    $comments = $_POST['comments'] ?? [];
    
    $hasError = false;
    foreach ($criteria as $criterion) {
        $score = floatval($scores[$criterion['id']] ?? 0);
        if ($score < 0 || $score > $criterion['max_score']) {
            $hasError = true;
            break;
        }
    }
    
    if ($hasError) {
        $error = 'Некорректные оценки. Проверьте введённые значения';
    } else {
        try {
            $db->beginTransaction();
            
            foreach ($criteria as $criterion) {
                $score = floatval($scores[$criterion['id']] ?? 0);
                $comment = sanitize($comments[$criterion['id']] ?? '');
                
                // Проверяем, есть ли уже оценка
                $existing = $db->fetchOne(
                    "SELECT id FROM project_evaluations WHERE project_id = ? AND judge_id = ? AND criteria_id = ?",
                    [$projectId, $user['id'], $criterion['id']]
                );
                
                if ($existing) {
                    // Обновляем
                    $db->query(
                        "UPDATE project_evaluations SET score = ?, comment = ?, evaluated_at = NOW() WHERE id = ?",
                        [$score, $comment, $existing['id']]
                    );
                } else {
                    // Создаём новую
                    $db->query(
                        "INSERT INTO project_evaluations (project_id, judge_id, criteria_id, score, comment) VALUES (?, ?, ?, ?, ?)",
                        [$projectId, $user['id'], $criterion['id'], $score, $comment]
                    );
                }
            }
            
            // Обновляем статус проекта
            $db->query(
                "UPDATE projects SET status = 'evaluated' WHERE id = ?",
                [$projectId]
            );
            
            $db->commit();
            
            logActivity('project_evaluated', 'project', $projectId);
            $success = 'Оценка успешно сохранена!';
            
            // Обновляем существующие оценки для отображения
            $existingScores = [];
            foreach ($criteria as $criterion) {
                $score = $db->fetchOne(
                    "SELECT * FROM project_evaluations WHERE project_id = ? AND judge_id = ? AND criteria_id = ?",
                    [$projectId, $user['id'], $criterion['id']]
                );
                if ($score) {
                    $existingScores[$criterion['id']] = $score;
                }
            }
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Ошибка при сохранении оценки: ' . $e->getMessage();
            error_log("Evaluation error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оценка проекта - HackPlatform</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
                <span>Судейская панель</span>
            </div>
            <nav class="sidebar-nav">
                <a href="index.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                    Главная
                </a>
            </nav>
            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-avatar"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
                    <div class="user-details">
                        <div class="user-name"><?= htmlspecialchars($user['full_name']) ?></div>
                        <div class="user-role">Судья</div>
                    </div>
                </div>
                <a href="../auth/logout.php" class="btn btn-outline btn-sm">Выход</a>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Оценка проекта</h1>
                <p style="color: var(--color-text-muted); margin-top: 10px;">
                    <?= htmlspecialchars($project['project_name']) ?> - <?= htmlspecialchars($project['team_name']) ?>
                </p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-error">
                <div class="alert-content">
                    <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div class="alert-text"><p><?= htmlspecialchars($error) ?></p></div>
                    <button onclick="this.parentElement.parentElement.style.display='none'" class="alert-close">&times;</button>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert alert-success">
                <div class="alert-content">
                    <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div class="alert-text"><p><?= htmlspecialchars($success) ?></p></div>
                    <button onclick="this.parentElement.parentElement.style.display='none'" class="alert-close">&times;</button>
                </div>
            </div>
            <?php endif; ?>

            <!-- Информация о проекте -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Информация о проекте</h2>
                </div>
                <div class="card-body">
                    <div style="margin-bottom: 15px;">
                        <p style="color: var(--color-text-muted); line-height: 1.8;">
                            <?= nl2br(htmlspecialchars($project['description'])) ?>
                        </p>
                    </div>
                    <?php if ($project['github_link'] || $project['demo_link'] || $project['video_link']): ?>
                    <div style="border-top: 1px solid rgba(255,255,255,0.1); padding-top: 15px; margin-top: 15px;">
                        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <?php if ($project['github_link']): ?>
                            <a href="<?= htmlspecialchars($project['github_link']) ?>" target="_blank" class="btn btn-outline btn-sm">GitHub</a>
                            <?php endif; ?>
                            <?php if ($project['demo_link']): ?>
                            <a href="<?= htmlspecialchars($project['demo_link']) ?>" target="_blank" class="btn btn-outline btn-sm">Демо</a>
                            <?php endif; ?>
                            <?php if ($project['video_link']): ?>
                            <a href="<?= htmlspecialchars($project['video_link']) ?>" target="_blank" class="btn btn-outline btn-sm">Видео</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Форма оценки -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Критерии оценки</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <?php foreach ($criteria as $criterion): ?>
                        <div style="margin-bottom: 30px; padding-bottom: 30px; border-bottom: 1px solid rgba(255,255,255,0.1);">
                            <h3 style="margin-bottom: 5px;"><?= htmlspecialchars($criterion['criteria_name']) ?></h3>
                            <p style="color: var(--color-text-muted); margin-bottom: 15px; font-size: 0.9rem;">
                                <?= htmlspecialchars($criterion['description']) ?>
                            </p>
                            
                            <div class="form-group">
                                <label for="score_<?= $criterion['id'] ?>" class="form-label">
                                    Оценка (от 0 до <?= $criterion['max_score'] ?>)
                                </label>
                                <input 
                                    type="number" 
                                    id="score_<?= $criterion['id'] ?>" 
                                    name="scores[<?= $criterion['id'] ?>]" 
                                    class="form-input"
                                    min="0"
                                    max="<?= $criterion['max_score'] ?>"
                                    step="0.5"
                                    value="<?= isset($existingScores[$criterion['id']]) ? $existingScores[$criterion['id']]['score'] : '' ?>"
                                    required
                                    style="max-width: 200px;"
                                >
                            </div>
                            
                            <div class="form-group">
                                <label for="comment_<?= $criterion['id'] ?>" class="form-label">Комментарий (необязательно)</label>
                                <textarea 
                                    id="comment_<?= $criterion['id'] ?>" 
                                    name="comments[<?= $criterion['id'] ?>]" 
                                    class="form-input"
                                    rows="3"
                                    placeholder="Оставьте комментарий по этому критерию..."
                                ><?= isset($existingScores[$criterion['id']]) ? htmlspecialchars($existingScores[$criterion['id']]['comment']) : '' ?></textarea>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <div class="action-buttons">
                            <button type="submit" class="btn btn-success">
                                <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                                Сохранить оценку
                            </button>
                            <a href="index.php" class="btn btn-outline">Вернуться к списку</a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
