-- ============================================
-- HackPlatform - Полная схема базы данных
-- Дата создания: 24 октября 2025
-- ============================================

CREATE DATABASE IF NOT EXISTS hackathon_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hackathon_platform;

-- ============================================
-- Таблица: users - Пользователи системы
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'participant', 'judge') DEFAULT 'participant',
    university VARCHAR(255),
    course VARCHAR(50),
    phone VARCHAR(20),
    github_username VARCHAR(255),
    github_id VARCHAR(50),
    github_avatar TEXT,
    avatar VARCHAR(500),
    bio TEXT,
    skills TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Таблица: teams - Команды участников
-- ============================================
CREATE TABLE IF NOT EXISTS teams (
    id INT PRIMARY KEY AUTO_INCREMENT,
    team_name VARCHAR(255) NOT NULL UNIQUE,
    captain_id INT NOT NULL,
    university VARCHAR(255),
    description TEXT,
    avatar VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (captain_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_captain (captain_id),
    INDEX idx_team_name (team_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Таблица: team_members - Участники команд
-- ============================================
CREATE TABLE IF NOT EXISTS team_members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    team_id INT NOT NULL,
    user_id INT NOT NULL,
    role VARCHAR(100) DEFAULT 'Участник',
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_team (team_id, user_id),
    INDEX idx_team (team_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Таблица: challenges - Задачи хакатона
-- ============================================
CREATE TABLE IF NOT EXISTS challenges (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(500) NOT NULL,
    description TEXT NOT NULL,
    additional_links TEXT,
    points INT DEFAULT 100,
    difficulty ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
    is_active BOOLEAN DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Таблица: solutions - Решения участников
-- ============================================
CREATE TABLE IF NOT EXISTS solutions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    challenge_id INT NOT NULL,
    user_id INT NOT NULL,
    team_id INT,
    solution_text TEXT NOT NULL,
    github_link VARCHAR(500),
    demo_link VARCHAR(500),
    status ENUM('draft', 'submitted', 'under_review', 'approved', 'rejected') DEFAULT 'draft',
    score INT,
    feedback TEXT,
    submitted_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (challenge_id) REFERENCES challenges(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE SET NULL,
    INDEX idx_challenge (challenge_id),
    INDEX idx_user (user_id),
    INDEX idx_team (team_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Таблица: diplomas - Дипломы команд
-- ============================================
CREATE TABLE IF NOT EXISTS diplomas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    team_id INT NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    uploaded_by INT NOT NULL,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id),
    UNIQUE KEY unique_team_diploma (team_id),
    INDEX idx_team_id (team_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Таблица: projects - Проекты (legacy, опционально)
-- ============================================
CREATE TABLE IF NOT EXISTS projects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    team_id INT NOT NULL,
    project_name VARCHAR(255) NOT NULL,
    description TEXT,
    github_url VARCHAR(500),
    demo_url VARCHAR(500),
    presentation_url VARCHAR(500),
    submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    INDEX idx_team (team_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Таблица: evaluations - Оценки проектов (legacy, опционально)
-- ============================================
CREATE TABLE IF NOT EXISTS evaluations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    judge_id INT NOT NULL,
    score INT NOT NULL,
    feedback TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (judge_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_project (project_id),
    INDEX idx_judge (judge_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Таблица: activity_logs - Логи активности
-- ============================================
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id INT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Таблица: settings - Настройки системы
-- ============================================
CREATE TABLE IF NOT EXISTS settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Вставка начальных данных
-- ============================================

-- Администратор по умолчанию (пароль: admin123)
INSERT INTO users (full_name, email, password, role) VALUES 
('Администратор', 'admin@hackplatform.ru', '$2y$10$YTkzOWVmZGQyNmU4N2Q4Z.XxZJqK5vZQzJ3qYVxLKjXGzN8BvWHO6', 'admin');

-- Настройки системы по умолчанию
INSERT INTO settings (setting_key, setting_value) VALUES 
('registration_enabled', '1'),
('hackathon_name', 'HackPlatform 2025'),
('hackathon_date', '2025-12-01'),
('hackathon_description', 'Добро пожаловать на платформу проведения хакатонов!');

-- Пример задачи
INSERT INTO challenges (title, description, points, difficulty, is_active) VALUES 
('Система рекомендаций на основе ML', 
'Создайте систему рекомендаций товаров/контента с использованием алгоритмов машинного обучения.\n\nТребования:\n- Использование ML алгоритмов (collaborative filtering, content-based и т.д.)\n- API для получения рекомендаций\n- Документация по использованию\n- Примеры работы системы', 
100, 
'hard', 
1);

-- ============================================
-- Создание индексов для оптимизации
-- ============================================

-- Составные индексы для частых запросов
CREATE INDEX idx_team_members_lookup ON team_members(user_id, team_id);
CREATE INDEX idx_solutions_lookup ON solutions(user_id, challenge_id, status);
CREATE INDEX idx_activity_user_time ON activity_logs(user_id, created_at DESC);

-- ============================================
-- Триггеры для автоматических действий
-- ============================================

DELIMITER //

-- Триггер: автоматическое добавление капитана в команду
CREATE TRIGGER after_team_insert
AFTER INSERT ON teams
FOR EACH ROW
BEGIN
    INSERT INTO team_members (team_id, user_id, role)
    VALUES (NEW.id, NEW.captain_id, 'Капитан команды');
END//

DELIMITER ;

-- ============================================
-- Представления (Views) для удобства
-- ============================================

-- Представление: команды с количеством участников
CREATE OR REPLACE VIEW teams_with_stats AS
SELECT 
    t.*,
    u.full_name as captain_name,
    u.email as captain_email,
    COUNT(tm.id) as members_count,
    d.id as has_diploma
FROM teams t
JOIN users u ON t.captain_id = u.id
LEFT JOIN team_members tm ON t.id = tm.team_id
LEFT JOIN diplomas d ON t.id = d.team_id
GROUP BY t.id;

-- Представление: решения с информацией о пользователе и команде
CREATE OR REPLACE VIEW solutions_with_details AS
SELECT 
    s.*,
    u.full_name as user_name,
    u.email as user_email,
    t.team_name,
    c.title as challenge_title,
    c.points as max_points
FROM solutions s
JOIN users u ON s.user_id = u.id
LEFT JOIN teams t ON s.team_id = t.id
JOIN challenges c ON s.challenge_id = c.id;

-- ============================================
-- Комментарии к таблицам
-- ============================================

ALTER TABLE users COMMENT = 'Пользователи системы (участники, админы, жюри)';
ALTER TABLE teams COMMENT = 'Команды участников хакатона';
ALTER TABLE team_members COMMENT = 'Связь пользователей с командами';
ALTER TABLE challenges COMMENT = 'Задачи хакатона';
ALTER TABLE solutions COMMENT = 'Решения участников для задач';
ALTER TABLE diplomas COMMENT = 'Дипломы команд (загружаются администратором)';
ALTER TABLE projects COMMENT = 'Проекты команд (legacy, для совместимости)';
ALTER TABLE evaluations COMMENT = 'Оценки проектов жюри (legacy)';
ALTER TABLE activity_logs COMMENT = 'Логи действий пользователей';
ALTER TABLE settings COMMENT = 'Настройки системы';

-- ============================================
-- Завершение
-- ============================================

SELECT 'Database created successfully!' as Status;
SELECT COUNT(*) as Tables FROM information_schema.tables WHERE table_schema = 'hackathon_platform';
