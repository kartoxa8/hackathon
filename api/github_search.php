<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();

header('Content-Type: application/json; charset=utf-8');

// Проверка авторизации
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Не авторизован']);
    exit;
}

// Получение поискового запроса
$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (empty($query) || strlen($query) < 2) {
    echo json_encode(['success' => false, 'message' => 'Запрос слишком короткий']);
    exit;
}

// Поиск пользователей через GitHub API
$url = 'https://api.github.com/search/users?q=' . urlencode($query) . '&per_page=10';

$options = [
    'http' => [
        'header' => "User-Agent: HackPlatform\r\n"
    ]
];

$context = stream_context_create($options);
$response = @file_get_contents($url, false, $context);

if ($response === false) {
    echo json_encode(['success' => false, 'message' => 'Ошибка при обращении к GitHub API']);
    exit;
}

$data = json_decode($response, true);

if (!$data || !isset($data['items'])) {
    echo json_encode(['success' => false, 'message' => 'Некорректный ответ от GitHub']);
    exit;
}

// Получаем детальную информацию о каждом пользователе
$users = [];
foreach ($data['items'] as $item) {
    $userUrl = 'https://api.github.com/users/' . urlencode($item['login']);
    $userResponse = @file_get_contents($userUrl, false, $context);
    
    if ($userResponse !== false) {
        $userData = json_decode($userResponse, true);
        $users[] = [
            'login' => $userData['login'],
            'name' => $userData['name'],
            'avatar_url' => $userData['avatar_url'],
            'bio' => $userData['bio'],
            'public_repos' => $userData['public_repos']
        ];
    }
}

echo json_encode([
    'success' => true,
    'users' => $users
]);
