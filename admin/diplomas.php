<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();

// Проверка прав администратора
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('../auth/login.php');
}

$user = getCurrentUser();
$db = getDBConnection();

if (!$db) {
    die('Ошибка подключения к базе данных');
}

// Обработка загрузки диплома через AJAX - ДОЛЖНО БЫТЬ В НАЧАЛЕ!
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_diploma') {
    // Очищаем буфер вывода перед отправкой JSON
    if (ob_get_level()) ob_clean();
    header('Content-Type: application/json');
    
    try {
        $teamId = intval($_POST['team_id']);
        
        if (isset($_FILES['diploma_file']) && $_FILES['diploma_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/diplomas/';
            
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileExtension = strtolower(pathinfo($_FILES['diploma_file']['name'], PATHINFO_EXTENSION));
            
            if ($fileExtension !== 'pdf') {
                echo json_encode(['success' => false, 'error' => 'Разрешены только PDF файлы']);
                exit;
            }
            
            $fileName = 'team_' . $teamId . '_diploma_' . time() . '.pdf';
            $filePath = $uploadDir . $fileName;
            $dbPath = 'uploads/diplomas/' . $fileName;
            
            // Проверяем, что временный файл существует
            if (!file_exists($_FILES['diploma_file']['tmp_name'])) {
                echo json_encode(['success' => false, 'error' => 'Временный файл не найден']);
                exit;
            }
            
            // Проверяем права на запись в директорию
            if (!is_writable($uploadDir)) {
                echo json_encode(['success' => false, 'error' => 'Нет прав на запись в папку: ' . $uploadDir]);
                exit;
            }
            
            if (move_uploaded_file($_FILES['diploma_file']['tmp_name'], $filePath)) {
                // Проверяем, что файл действительно создан
                if (!file_exists($filePath)) {
                    echo json_encode(['success' => false, 'error' => 'Файл не был создан: ' . $filePath]);
                    exit;
                }
                
                // Проверяем, есть ли уже диплом
                $existing = $db->fetchOne("SELECT * FROM diplomas WHERE team_id = ?", [$teamId]);
                
                if ($existing) {
                    // Удаляем старый файл
                    if (file_exists(__DIR__ . '/../' . $existing['file_path'])) {
                        unlink(__DIR__ . '/../' . $existing['file_path']);
                    }
                    
                    // Обновляем
                    $db->query(
                        "UPDATE diplomas SET file_path = ?, uploaded_by = ?, uploaded_at = CURRENT_TIMESTAMP WHERE team_id = ?",
                        [$dbPath, $user['id'], $teamId]
                    );
                } else {
                    // Создаем новый
                    $db->query(
                        "INSERT INTO diplomas (team_id, file_path, uploaded_by, uploaded_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)",
                        [$teamId, $dbPath, $user['id']]
                    );
                }
                
                logActivity('diploma_uploaded', 'diploma', $teamId);
                echo json_encode(['success' => true, 'file_path' => $dbPath]);
                exit;
            } else {
                // move_uploaded_file вернул false
                $error = error_get_last();
                $errorMsg = $error ? $error['message'] : 'Не удалось переместить загруженный файл';
                echo json_encode(['success' => false, 'error' => 'Ошибка перемещения файла: ' . $errorMsg]);
                exit;
            }
        } else {
            // Ошибка загрузки файла или файл не был загружен
            $uploadError = isset($_FILES['diploma_file']['error']) ? $_FILES['diploma_file']['error'] : 'Файл не был загружен';
            echo json_encode(['success' => false, 'error' => 'Ошибка загрузки файла. Код ошибки: ' . $uploadError]);
            exit;
        }
        
        echo json_encode(['success' => false, 'error' => 'Неизвестная ошибка загрузки файла']);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Ошибка сервера: ' . $e->getMessage()]);
        exit;
    }
}

// Получаем все команды с информацией о дипломах
$teams = $db->fetchAll(
    "SELECT t.*, 
            u.full_name as captain_name,
            d.id as diploma_id,
            d.file_path as diploma_path,
            d.uploaded_at as diploma_uploaded_at
     FROM teams t
     JOIN users u ON t.captain_id = u.id
     LEFT JOIN diplomas d ON t.id = d.team_id
     ORDER BY t.team_name ASC"
);

$message = '';
$messageType = '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление дипломами - Админ-панель</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .teams-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .team-card {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .team-card:hover {
            border-color: var(--color-primary);
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(59, 130, 246, 0.3);
            background: rgba(59, 130, 246, 0.08);
        }
        
        .team-card.has-diploma {
            border-color: var(--color-success);
            background: rgba(16, 185, 129, 0.1);
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.2);
        }
        
        .team-card.has-diploma:hover {
            background: rgba(16, 185, 129, 0.15);
            box-shadow: 0 4px 16px rgba(16, 185, 129, 0.3);
        }
        
        .team-card-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 12px;
        }
        
        .team-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--color-text);
            margin-bottom: 5px;
        }
        
        .team-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.85rem;
            padding: 4px 10px;
            border-radius: 12px;
            font-weight: 500;
        }
        
        .team-status.has-diploma {
            background: var(--color-success);
            color: white;
        }
        
        .team-status.no-diploma {
            background: var(--color-warning);
            color: white;
        }
        
        .team-info {
            color: var(--color-text-muted);
            font-size: 0.9rem;
            margin-top: 8px;
        }
        
        /* Аватар команды */
        .team-avatar {
            width: 80px;
            height: 80px;
            margin: 0 auto 15px;
            border-radius: 50%;
            overflow: hidden;
            border: 3px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .team-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .team-avatar-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--gradient-primary);
            font-size: 2rem;
            font-weight: 700;
            color: white;
        }
        
        /* Статус диплома */
        .diploma-status {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 15px;
            padding: 12px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .diploma-status.diploma-exists {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        
        .diploma-status.diploma-missing {
            background: rgba(245, 158, 11, 0.15);
            border: 1px solid rgba(245, 158, 11, 0.3);
        }
        
        .diploma-status svg {
            flex-shrink: 0;
        }
        
        .diploma-status.diploma-exists svg {
            color: var(--color-success);
        }
        
        .diploma-status.diploma-missing svg {
            color: var(--color-warning);
        }
        
        .diploma-status-text {
            font-weight: 600;
            font-size: 0.95rem;
            color: var(--color-text);
        }
        
        .diploma-date {
            font-size: 0.8rem;
            color: var(--color-text-muted);
            margin-top: 2px;
        }
        
        .search-box {
            position: relative;
            margin-bottom: 20px;
        }
        
        .search-box input {
            width: 100%;
            padding: 12px 45px 12px 15px;
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            font-size: 1rem;
            background: rgba(255, 255, 255, 0.05);
            color: var(--color-text);
            transition: all 0.3s ease;
        }
        
        .search-box input::placeholder {
            color: var(--color-text-muted);
        }
        
        .search-box input:focus {
            outline: none;
            border-color: var(--color-primary);
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .search-box svg {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            color: var(--color-text-muted);
            pointer-events: none;
        }
        
        /* Модальное окно */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            animation: fadeIn 0.2s ease;
        }
        
        .modal.active {
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background: var(--color-dark);
            border-radius: 16px;
            padding: 30px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideIn {
            from { transform: scale(0.9); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
        
        .modal-close {
            position: absolute;
            top: 15px;
            right: 15px;
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: var(--color-text-muted);
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.2s;
        }
        
        .modal-close:hover {
            background: rgba(255, 255, 255, 0.1);
            color: var(--color-text);
        }
        
        .dropzone {
            border: 3px dashed var(--color-border);
            border-radius: 12px;
            padding: 60px 20px;
            text-align: center;
            transition: all 0.3s ease;
            margin-top: 20px;
            background: rgba(59, 130, 246, 0.05);
        }
        
        .dropzone.dragover {
            border-color: var(--color-primary);
            background: rgba(59, 130, 246, 0.15);
            transform: scale(1.02);
        }
        
        .dropzone-icon {
            width: 64px;
            height: 64px;
            margin: 0 auto 15px;
            color: var(--color-primary);
        }
        
        .dropzone-text {
            font-size: 1.1rem;
            color: var(--color-text);
            margin-bottom: 10px;
        }
        
        .dropzone-hint {
            font-size: 0.9rem;
            color: var(--color-text-muted);
        }
        
        .current-diploma {
            background: rgba(16, 185, 129, 0.1);
            border: 2px solid var(--color-success);
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .diploma-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .upload-progress {
            display: none;
            margin-top: 15px;
        }
        
        .progress-bar {
            width: 100%;
            height: 8px;
            background: var(--color-border);
            border-radius: 4px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: var(--color-primary);
            transition: width 0.3s ease;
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
                <a href="solutions.php" class="sidebar-link">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                    </svg>
                    Оценка решений
                </a>
                <a href="diplomas.php" class="sidebar-link active">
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
                <a href="../profile.php" class="user-info" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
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
                <a href="../auth/logout.php" class="btn btn-outline btn-sm">Выход</a>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Управление дипломами</h1>
                <p style="color: var(--color-text-muted); margin-top: 8px;">
                    Загрузите дипломы для команд. Кликните на команду для загрузки диплома.
                </p>
            </div>

            <div class="search-box">
                <input type="text" id="searchTeams" placeholder="Поиск команды..." onkeyup="filterTeams()">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
            </div>

            <div class="teams-grid" id="teamsGrid">
                <?php foreach ($teams as $team): ?>
                <div class="team-card <?= $team['diploma_id'] ? 'has-diploma' : '' ?>" 
                     data-team-name="<?= htmlspecialchars(strtolower($team['team_name'])) ?>"
                     onclick="openDiplomaModal(<?= $team['id'] ?>, '<?= htmlspecialchars($team['team_name']) ?>', '<?= $team['diploma_path'] ?? '' ?>')">
                    
                    <!-- Аватар команды -->
                    <div class="team-avatar">
                        <?php if (!empty($team['team_image'])): ?>
                            <img src="../<?= htmlspecialchars($team['team_image']) ?>" alt="<?= htmlspecialchars($team['team_name']) ?>">
                        <?php else: ?>
                            <div class="team-avatar-placeholder">
                                <?= mb_strtoupper(mb_substr($team['team_name'], 0, 1, 'UTF-8'), 'UTF-8') ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="team-card-header">
                        <div>
                            <div class="team-name"><?= htmlspecialchars($team['team_name']) ?></div>
                            <div style="color: var(--color-text-muted); font-size: 0.85rem; margin-top: 4px;">
                                Капитан: <?= htmlspecialchars($team['captain_name']) ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Статус диплома -->
                    <?php if ($team['diploma_id']): ?>
                    <div class="diploma-status diploma-exists">
                        <svg style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <div>
                            <div class="diploma-status-text">Диплом выдан</div>
                            <div class="diploma-date">Загружен: <?= formatDate($team['diploma_uploaded_at'], 'd.m.Y H:i') ?></div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="diploma-status diploma-missing">
                        <svg style="width: 20px; height: 20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <div>
                            <div class="diploma-status-text">Диплом не выдан</div>
                            <div class="diploma-date">Нажмите для загрузки</div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>

    <!-- Модальное окно загрузки диплома -->
    <div id="diplomaModal" class="modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeDiplomaModal()">&times;</button>
            <h2 id="modalTeamName" style="margin-bottom: 20px;">Загрузка диплома</h2>
            
            <div id="currentDiploma" style="display: none;">
                <div class="current-diploma">
                    <div class="diploma-info">
                        <svg style="width: 24px; height: 24px; color: var(--color-success);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>Диплом загружен</span>
                    </div>
                    <div>
                        <a id="viewDiplomaLink" href="javascript:void(0)" target="_blank" class="btn btn-sm btn-outline" style="margin-right: 10px;">
                            Просмотр
                        </a>
                    </div>
                </div>
                <p style="color: var(--color-text-muted); font-size: 0.9rem; margin-top: 10px;">
                    Загрузите новый файл, чтобы заменить текущий диплом
                </p>
            </div>
            
            <form id="diplomaUploadForm" enctype="multipart/form-data">
                <input type="hidden" id="modalTeamId" name="team_id">
                <input type="hidden" name="action" value="upload_diploma">
                
                <div class="dropzone" id="dropzone">
                    <svg class="dropzone-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                    </svg>
                    <div class="dropzone-text">Перетащите PDF файл сюда</div>
                    <div class="dropzone-hint">или кликните для выбора файла</div>
                    <input type="file" id="diplomaFile" name="diploma_file" accept=".pdf" style="display: none;" onchange="handleFileSelect(event)">
                </div>
            </form>
            
            <div class="upload-progress" id="uploadProgress">
                <div class="progress-bar">
                    <div class="progress-fill" id="progressFill" style="width: 0%"></div>
                </div>
                <p style="text-align: center; margin-top: 10px; color: var(--color-text-muted);" id="progressText">Загрузка...</p>
            </div>
        </div>
    </div>

    <script>
        let currentTeamId = null;
        let currentTeamName = null;
        
        function openDiplomaModal(teamId, teamName, diplomaPath) {
            currentTeamId = teamId;
            currentTeamName = teamName;
            
            document.getElementById('modalTeamId').value = teamId;
            document.getElementById('modalTeamName').textContent = 'Диплом для команды: ' + teamName;
            
            // Показываем/скрываем текущий диплом
            if (diplomaPath) {
                document.getElementById('currentDiploma').style.display = 'block';
                document.getElementById('viewDiplomaLink').href = '../' + diplomaPath;
            } else {
                document.getElementById('currentDiploma').style.display = 'none';
            }
            
            document.getElementById('diplomaModal').classList.add('active');
        }
        
        function closeDiplomaModal() {
            document.getElementById('diplomaModal').classList.remove('active');
            document.getElementById('diplomaUploadForm').reset();
            document.getElementById('uploadProgress').style.display = 'none';
            document.getElementById('progressFill').style.width = '0%';
        }
        
        // Drag & Drop
        const dropzone = document.getElementById('dropzone');
        const fileInput = document.getElementById('diplomaFile');
        
        dropzone.addEventListener('click', () => fileInput.click());
        
        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });
        
        dropzone.addEventListener('dragleave', () => {
            dropzone.classList.remove('dragover');
        });
        
        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                const file = files[0];
                if (file.type === 'application/pdf') {
                    uploadFile(file);
                } else {
                    alert('Пожалуйста, выберите PDF файл');
                }
            }
        });
        
        function handleFileSelect(event) {
            const file = event.target.files[0];
            if (file) {
                uploadFile(file);
            }
        }
        
        function uploadFile(file) {
            const formData = new FormData();
            formData.append('action', 'upload_diploma');
            formData.append('team_id', currentTeamId);
            formData.append('diploma_file', file);
            
            document.getElementById('uploadProgress').style.display = 'block';
            
            const xhr = new XMLHttpRequest();
            
            xhr.upload.addEventListener('progress', (e) => {
                if (e.lengthComputable) {
                    const percent = (e.loaded / e.total) * 100;
                    document.getElementById('progressFill').style.width = percent + '%';
                    document.getElementById('progressText').textContent = 'Загрузка: ' + Math.round(percent) + '%';
                }
            });
            
            xhr.addEventListener('load', () => {
                if (xhr.status === 200) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.success) {
                            document.getElementById('progressText').textContent = 'Загрузка завершена!';
                            setTimeout(() => {
                                closeDiplomaModal();
                                location.reload();
                            }, 1000);
                        } else {
                            alert('Ошибка: ' + response.error);
                            document.getElementById('uploadProgress').style.display = 'none';
                        }
                    } catch (e) {
                        console.error('Server response:', xhr.responseText);
                        alert('Ошибка обработки ответа сервера. Смотрите консоль для деталей.');
                        document.getElementById('uploadProgress').style.display = 'none';
                    }
                }
            });
            
            xhr.addEventListener('error', () => {
                alert('Ошибка загрузки файла');
                document.getElementById('uploadProgress').style.display = 'none';
            });
            
            xhr.open('POST', 'diplomas.php');
            xhr.send(formData);
        }
        
        function filterTeams() {
            const searchText = document.getElementById('searchTeams').value.toLowerCase();
            const cards = document.querySelectorAll('.team-card');
            
            cards.forEach(card => {
                const teamName = card.getAttribute('data-team-name');
                if (teamName.includes(searchText)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }
        
        // Закрытие модального окна по клику вне его
        window.onclick = function(event) {
            const modal = document.getElementById('diplomaModal');
            if (event.target === modal) {
                closeDiplomaModal();
            }
        }
    </script>

    <script src="../assets/js/main.js"></script>
</body>
</html>
