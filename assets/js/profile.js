// Профиль пользователя - JavaScript

// Превью аватарки
const avatarInput = document.getElementById('avatar');
if (avatarInput) {
    avatarInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                const preview = document.getElementById('avatar-preview');
                const existingImg = preview.querySelector('img');
                const existingSvg = preview.querySelector('svg');
                
                if (existingSvg) {
                    existingSvg.remove();
                }
                
                if (existingImg) {
                    existingImg.src = event.target.result;
                } else {
                    const img = document.createElement('img');
                    img.src = event.target.result;
                    img.alt = 'Avatar';
                    img.id = 'avatar-preview-img';
                    img.style.width = '100%';
                    img.style.height = '100%';
                    img.style.objectFit = 'cover';
                    preview.appendChild(img);
                }
            };
            reader.readAsDataURL(file);
        }
    });
}

// Поиск GitHub аккаунтов
const githubSearchInput = document.getElementById('github-search-input');
const githubResults = document.getElementById('github-results');
let searchTimeout;

if (githubSearchInput && githubResults) {
    githubSearchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();
        
        if (query.length < 2) {
            githubResults.classList.remove('active');
            return;
        }
        
        searchTimeout = setTimeout(() => {
            searchGithubUsers(query);
        }, 500);
    });
    
    // Закрытие результатов при клике вне
    document.addEventListener('click', function(e) {
        if (!githubSearchInput.contains(e.target) && !githubResults.contains(e.target)) {
            githubResults.classList.remove('active');
        }
    });
}

async function searchGithubUsers(query) {
    // Показываем анимацию загрузки
    githubResults.innerHTML = `
        <div class="github-loading">
            <div class="github-loading-spinner"></div>
            <div>Поиск аккаунтов...</div>
        </div>
    `;
    githubResults.classList.add('active');
    
    try {
        const response = await fetch(`api/github_search.php?q=${encodeURIComponent(query)}`);
        const data = await response.json();
        
        if (data.success && data.users && data.users.length > 0) {
            displayGithubResults(data.users);
        } else {
            githubResults.innerHTML = '<div style="padding: 20px; text-align: center; color: var(--color-text-muted);">Пользователи не найдены</div>';
            githubResults.classList.add('active');
        }
    } catch (error) {
        console.error('Ошибка поиска GitHub:', error);
        githubResults.innerHTML = '<div style="padding: 20px; text-align: center; color: var(--color-error);">Ошибка поиска</div>';
        githubResults.classList.add('active');
    }
}

function displayGithubResults(users) {
    githubResults.innerHTML = users.map(user => `
        <div class="github-result-item" onclick='showGithubConfirm(${JSON.stringify({
            login: user.login,
            avatar_url: user.avatar_url,
            name: user.name || ''
        })})'>
            <img src="${escapeHtml(user.avatar_url)}" alt="${escapeHtml(user.login)}" class="github-result-avatar">
            <div class="github-result-info">
                <div class="github-result-login">${escapeHtml(user.login)}</div>
                ${user.name ? `<div class="github-result-name">${escapeHtml(user.name)}</div>` : ''}
            </div>
        </div>
    `).join('');
    githubResults.classList.add('active');
}

function showGithubConfirm(user) {
    githubResults.classList.remove('active');
    
    // Создаем модальное окно
    const modal = document.createElement('div');
    modal.className = 'github-confirm-modal';
    modal.innerHTML = `
        <div class="github-confirm-content">
            <div class="github-confirm-header">
                <img src="${escapeHtml(user.avatar_url)}" alt="${escapeHtml(user.login)}" class="github-confirm-avatar">
                <div class="github-confirm-info">
                    <h3>${escapeHtml(user.login)}</h3>
                    ${user.name ? `<p>${escapeHtml(user.name)}</p>` : ''}
                </div>
            </div>
            <div class="github-confirm-question">
                Это ваш GitHub аккаунт?
            </div>
            <div class="github-confirm-actions">
                <button class="btn btn-outline" onclick="closeGithubConfirm()">Отмена</button>
                <button class="btn btn-primary" onclick="confirmGithubLink('${escapeHtml(user.login)}', '${escapeHtml(user.avatar_url)}')">Да, подтвердить</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    setTimeout(() => modal.classList.add('active'), 10);
    
    // Закрытие по клику вне модального окна
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeGithubConfirm();
        }
    });
}

function closeGithubConfirm() {
    const modal = document.querySelector('.github-confirm-modal');
    if (modal) {
        modal.classList.remove('active');
        setTimeout(() => modal.remove(), 200);
    }
    githubSearchInput.value = '';
}

async function confirmGithubLink(login, avatarUrl) {
    try {
        const formData = new FormData();
        formData.append('action', 'link_github');
        formData.append('github_username', login);
        formData.append('github_avatar', avatarUrl);
        
        const response = await fetch('api/link_github.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            window.location.reload();
        } else {
            alert('Ошибка при привязке аккаунта: ' + (data.message || 'Неизвестная ошибка'));
            closeGithubConfirm();
        }
    } catch (error) {
        console.error('Ошибка привязки GitHub:', error);
        alert('Ошибка при привязке аккаунта');
        closeGithubConfirm();
    }
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, m => map[m]);
}
