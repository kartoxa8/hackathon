<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль - HackPlatform</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/profile.css">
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
                <a href="solution.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    Решение
                </a>
                <?php
                // Получаем команду пользователя для меню
                $db = getDBConnection();
                $userTeam = $db->fetchOne(
                    "SELECT t.* FROM team_members tm
                     JOIN teams t ON tm.team_id = t.id
                     WHERE tm.user_id = ?
                     LIMIT 1",
                    [$user['id']]
                );
                if ($userTeam):
                    // Проверяем наличие диплома
                    $teamDiploma = $db->fetchOne(
                        "SELECT * FROM diplomas WHERE team_id = ?",
                        [$userTeam['id']]
                    );
                ?>
                <?php if ($userTeam && $teamDiploma): ?>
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
                <h1 class="page-title">Мой профиль</h1>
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

            <div class="profile-header">
                <div class="profile-avatar-large">
                    <?php if (!empty($user['avatar'])): ?>
                        <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar">
                    <?php elseif (!empty($user['github_avatar'])): ?>
                        <img src="<?= htmlspecialchars($user['github_avatar']) ?>" alt="Avatar">
                    <?php else: ?>
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                    <?php endif; ?>
                </div>
                <div class="profile-info">
                    <h1><?= htmlspecialchars($user['full_name']) ?></h1>
                    <div class="profile-meta">
                        <div class="profile-meta-item">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                            </svg>
                            <?= htmlspecialchars($user['email']) ?>
                        </div>
                        <?php if (!empty($user['city'])): ?>
                        <div class="profile-meta-item">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            <?= htmlspecialchars($user['city']) ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Предупреждение -->
            <div class="warning-banner">
                <div class="warning-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <div class="warning-content">
                    <h3>⚠️ Важно! Проверьте данные перед сохранением</h3>
                    <p>Убедитесь, что <strong>username Telegram</strong> и <strong>GitHub</strong> указаны верно. От этого зависит:</p>
                    <ul>
                        <li>Получение приглашения в репозиторий проекта</li>
                        <li>Доступ к командной работе и материалам</li>
                        <li>Возможность отправки решений</li>
                    </ul>
                    <p class="warning-danger">⚡ Неверные данные могут привести к дисквалификации всей команды!</p>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Редактирование профиля</h2>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="avatar-upload">
                            <div class="avatar-preview" id="avatar-preview">
                                <?php if (!empty($user['avatar'])): ?>
                                    <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" id="avatar-preview-img">
                                <?php elseif (!empty($user['github_avatar'])): ?>
                                    <img src="<?= htmlspecialchars($user['github_avatar']) ?>" alt="Avatar" id="avatar-preview-img">
                                <?php else: ?>
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" id="avatar-preview-svg">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                    </svg>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label for="avatar" class="btn btn-outline btn-sm" style="cursor: pointer; display: inline-block;">
                                    Выбрать аватар
                                </label>
                                <input type="file" id="avatar" name="avatar" accept="image/*" style="display: none;">
                                <p style="color: var(--color-text-muted); font-size: 0.875rem; margin: 5px 0 0 0;">
                                    Рекомендуемый размер: 200x200px. Максимум 5 МБ.
                                </p>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label required-field">Имя</label>
                                <input type="text" name="first_name" class="form-control" 
                                       value="<?= htmlspecialchars($user['first_name'] ?? '') ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label required-field">Фамилия</label>
                                <input type="text" name="last_name" class="form-control" 
                                       value="<?= htmlspecialchars($user['last_name'] ?? '') ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label required-field">Email/Логин</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?= htmlspecialchars($user['email']) ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label required-field">Телефон</label>
                                <input type="tel" name="phone" class="form-control" 
                                       value="<?= htmlspecialchars($user['phone'] ?? '') ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Telegram</label>
                                <input type="text" name="telegram_username" class="form-control" 
                                       placeholder="@username" value="<?= htmlspecialchars($user['telegram_username'] ?? '') ?>">
                            </div>

                            <div class="form-group">
                                <label class="form-label">Дата рождения</label>
                                <input type="date" name="birthdate" class="form-control" 
                                       value="<?= htmlspecialchars($user['birthdate'] ?? '') ?>">
                            </div>

                            <div class="form-group">
                                <label class="form-label">Город</label>
                                <input type="text" name="city" class="form-control" 
                                       value="<?= htmlspecialchars($user['city'] ?? '') ?>">
                            </div>
                        </div>

                        <div style="margin-top: 30px;">
                            <button type="submit" class="btn btn-primary">
                                <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                                Сохранить изменения
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">GitHub аккаунт</h2>
                </div>
                <div class="card-body">
                    <div class="github-section">
                        <?php if (!empty($user['github_username'])): ?>
                            <div class="github-connected">
                                <img src="<?= htmlspecialchars($user['github_avatar']) ?>" alt="GitHub Avatar" class="github-avatar">
                                <div class="github-info">
                                    <div class="github-username"><?= htmlspecialchars($user['github_username']) ?></div>
                                    <div style="color: var(--color-text-muted); font-size: 0.875rem;">GitHub аккаунт подключен</div>
                                </div>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="remove_github">
                                    <button type="submit" class="btn btn-outline" onclick="return confirm('Вы уверены, что хотите отвязать GitHub аккаунт?')">
                                        Удалить
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="github-search">
                                <label class="form-label">Найти GitHub аккаунт</label>
                                <input type="text" id="github-search-input" class="form-control" 
                                       placeholder="Введите username GitHub" autocomplete="off">
                                <div id="github-results" class="github-results"></div>
                            </div>
                            <p style="color: var(--color-text-muted); font-size: 0.875rem; margin-top: 10px;">
                                Введите ваш username на GitHub для поиска и привязки аккаунта
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/main.js"></script>
    <script src="assets/js/profile.js"></script>
</body>
</html>