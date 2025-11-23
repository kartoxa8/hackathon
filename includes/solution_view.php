<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Решение - HackPlatform</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .solution-editor {
            min-height: 300px;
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
                <a href="dashboard.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                    Главная
                </a>
                <a href="challenge.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                    </svg>
                    Задача
                </a>
                <a href="solution.php" class="sidebar-link active">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    Решение
                </a>
                <?php if ($userTeam): 
                    // Проверяем наличие диплома
                    $db = getDBConnection();
                    $teamDiploma = $db->fetchOne(
                        "SELECT * FROM diplomas WHERE team_id = ?",
                        [$userTeam['id']]
                    );
                ?>
                <?php if ($teamDiploma): ?>
                <a href="diploma.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Мой диплом
                </a>
                <?php endif; ?>
                <?php endif; ?>
                <a href="teams.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                    Команды
                </a>
                <?php if (getSetting('ratings_enabled', '0') === '1'): ?>
                <a href="ratings.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    Рейтинг
                </a>
                <?php endif; ?>
                <a href="index.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                    </svg>
                    На сайт
                </a>
            </nav>
            
            <div class="sidebar-footer">
                <a href="profile.php" class="user-info" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
                    <div class="user-avatar user-select-none">
                        <?php if (!empty($user['avatar'])): ?>
                            <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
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
                <a href="auth/logout.php" class="btn btn-outline btn-sm" style="width: 100%;">Выход</a>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Отправить решение</h1>
                <div style="margin-top: 10px; padding: 15px; background: rgba(16, 185, 129, 0.1); border-left: 4px solid var(--color-primary); border-radius: 8px;">
                    <div style="font-size: 0.9rem; color: var(--color-text-muted); margin-bottom: 5px;">Задача:</div>
                    <div style="font-size: 1.1rem; font-weight: 600; color: var(--color-primary);">
                        <?= htmlspecialchars($challenge['title']) ?>
                    </div>
                    <div style="font-size: 0.85rem; color: var(--color-text-muted); margin-top: 5px;">
                        Баллы: <?= $challenge['points'] ?> | 
                        <a href="challenge.php?id=<?= $challenge['id'] ?>" style="color: var(--color-primary); text-decoration: underline;">
                            Посмотреть задачу
                        </a>
                    </div>
                </div>
            </div>

            <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
            <?php endif; ?>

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
                    <h2 class="card-title"><?= htmlspecialchars($challenge['title']) ?></h2>
                    <?php if ($solution): 
                        $solutionStatus = $statusLabels[$solution['status']] ?? ['', 'badge-info'];
                    ?>
                    <span class="badge <?= $solutionStatus[1] ?>"><?= $solutionStatus[0] ?></span>
                    <?php endif; ?>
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
                        <?php else: ?>
                        <div class="alert alert-info" style="margin-top: 20px;">
                            <strong>Решение отправлено!</strong> Дождитесь результатов проверки от жюри.
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>