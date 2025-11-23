// Управление экраном загрузки
function hideLoadingScreen() {
    const loadingScreen = document.getElementById('loading-screen');
    if (loadingScreen) {
        loadingScreen.classList.add('hidden');
        // Удаляем элемент через 500ms после скрытия
        setTimeout(() => {
            loadingScreen.remove();
        }, 500);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Показываем загрузку минимум 500ms для плавности
    setTimeout(hideLoadingScreen, 500);
});

// Исправление для browser back/forward - событие pageshow срабатывает при восстановлении из кэша
window.addEventListener('pageshow', function(event) {
    // Если страница загружена из кэша (browser back/forward)
    if (event.persisted) {
        hideLoadingScreen();
    }
});

// Показать загрузку при переходах
window.addEventListener('beforeunload', function() {
    showLoading();
});

// Функция для показа загрузки
function showLoading(text = 'Загрузка...') {
    let loadingScreen = document.getElementById('loading-screen');
    
    if (!loadingScreen) {
        loadingScreen = document.createElement('div');
        loadingScreen.id = 'loading-screen';
        loadingScreen.className = 'loading-screen';
        loadingScreen.innerHTML = `
            <div class="loader-container">
                <div class="loader"></div>
                <div class="loading-text">${text}</div>
            </div>
        `;
        document.body.appendChild(loadingScreen);
    }
    
    loadingScreen.classList.remove('hidden');
    return loadingScreen;
}

// Функция для скрытия загрузки
function hideLoading() {
    const loadingScreen = document.getElementById('loading-screen');
    if (loadingScreen) {
        loadingScreen.classList.add('hidden');
        setTimeout(() => {
            loadingScreen.remove();
        }, 500);
    }
}

// Автоматическое скрытие алертов через 5 секунд
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        // Добавляем возможность закрытия по клику на крестик
        const closeBtn = alert.querySelector('.alert-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                hideAlert(alert);
            });
        }
        
        // Автоматическое скрытие через 5 секунд
        setTimeout(() => {
            hideAlert(alert);
        }, 5000);
    });
});

// Функция для плавного скрытия alert
function hideAlert(alertElement) {
    if (!alertElement) return;
    
    alertElement.classList.add('hiding');
    setTimeout(() => {
        alertElement.remove();
    }, 300);
}

// Плавная прокрутка для якорных ссылок
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        const href = this.getAttribute('href');
        // Проверяем, что href начинается с # и это не просто #
        if (href && href.startsWith('#') && href !== '#') {
            e.preventDefault();
            try {
                const target = document.querySelector(href);
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            } catch (err) {
                // Игнорируем ошибки неверных селекторов
                console.warn('Invalid selector:', href);
            }
        }
    });
});

// Функция для отображения уведомлений
function showNotification(message, type = 'success') {
    const iconPaths = {
        success: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        error: 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
        warning: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        info: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'
    };
    
    const notification = document.createElement('div');
    notification.className = `alert alert-${type}`;
    notification.innerHTML = `
        <div class="alert-content">
            <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="${iconPaths[type]}"></path>
            </svg>
            <div class="alert-text">
                <p>${message}</p>
            </div>
            <button class="alert-close">&times;</button>
            <div class="alert-progress"></div>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Добавляем обработчик для кнопки закрытия
    const closeBtn = notification.querySelector('.alert-close');
    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            hideAlert(notification);
        });
    }
    
    // Автоматически убрать через 5 секунд
    setTimeout(() => {
        hideAlert(notification);
    }, 5000);
    
    return notification;
}

// AJAX запросы с обработкой загрузки
async function ajaxRequest(url, options = {}) {
    const loadingScreen = showLoading('Обработка запроса...');
    
    try {
        const response = await fetch(url, {
            ...options,
            headers: {
                'Content-Type': 'application/json',
                ...options.headers
            }
        });
        
        const data = await response.json();
        
        hideLoading();
        return data;
    } catch (error) {
        hideLoading();
        showNotification('Произошла ошибка при выполнении запроса', 'error');
        console.error('AJAX Error:', error);
        throw error;
    }
}

// Функция для отправки формы через AJAX
async function submitFormAjax(formElement, successCallback, errorCallback) {
    const formData = new FormData(formElement);
    const data = Object.fromEntries(formData.entries());
    
    try {
        const result = await ajaxRequest(formElement.action, {
            method: formElement.method || 'POST',
            body: JSON.stringify(data)
        });
        
        if (result.success) {
            if (successCallback) {
                successCallback(result);
            } else {
                showNotification(result.message || 'Операция выполнена успешно', 'success');
            }
        } else {
            if (errorCallback) {
                errorCallback(result);
            } else {
                showNotification(result.message || 'Произошла ошибка', 'error');
            }
        }
        
        return result;
    } catch (error) {
        if (errorCallback) {
            errorCallback({success: false, message: error.message});
        }
        throw error;
    }
}

// Валидация форм
function validateForm(formElement) {
    const inputs = formElement.querySelectorAll('input[required], textarea[required], select[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        // Удаляем предыдущие сообщения об ошибках
        const existingError = input.parentElement.querySelector('.form-error');
        if (existingError) {
            existingError.remove();
        }
        
        if (!input.value.trim()) {
            isValid = false;
            showFieldError(input, 'Это поле обязательно для заполнения');
        } else if (input.type === 'email' && !validateEmail(input.value)) {
            isValid = false;
            showFieldError(input, 'Введите корректный email адрес');
        } else if (input.type === 'password' && input.value.length < 6) {
            isValid = false;
            showFieldError(input, 'Пароль должен содержать минимум 6 символов');
        }
    });
    
    return isValid;
}

function showFieldError(inputElement, message) {
    inputElement.style.borderColor = '#ef4444';
    const errorDiv = document.createElement('div');
    errorDiv.className = 'form-error';
    errorDiv.textContent = message;
    inputElement.parentElement.appendChild(errorDiv);
    
    // Убрать ошибку при вводе
    inputElement.addEventListener('input', function() {
        this.style.borderColor = '';
        const error = this.parentElement.querySelector('.form-error');
        if (error) {
            error.remove();
        }
    }, { once: true });
}

function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// Подтверждение действий
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

// Форматирование даты
function formatDate(dateString) {
    const date = new Date(dateString);
    const day = String(date.getDate()).padStart(2, '0');
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const year = date.getFullYear();
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    
    return `${day}.${month}.${year} ${hours}:${minutes}`;
}

// Debounce функция для поиска
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Экспорт функций для использования в других скриптах
// User Dropdown Toggle
document.addEventListener('DOMContentLoaded', function() {
    const userDropdown = document.querySelector('.user-dropdown');
    if (userDropdown) {
        const toggle = userDropdown.querySelector('.user-dropdown-toggle');
        
        toggle.addEventListener('click', function(e) {
            e.stopPropagation();
            userDropdown.classList.toggle('active');
        });
        
        // Закрытие при клике вне dropdown
        document.addEventListener('click', function(e) {
            if (!userDropdown.contains(e.target)) {
                userDropdown.classList.remove('active');
            }
        });
        
        // Закрытие по Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                userDropdown.classList.remove('active');
            }
        });
    }
});

window.showLoading = showLoading;
window.hideLoading = hideLoading;
window.showNotification = showNotification;
window.hideAlert = hideAlert;
window.ajaxRequest = ajaxRequest;
window.submitFormAjax = submitFormAjax;
window.validateForm = validateForm;
window.confirmAction = confirmAction;
window.formatDate = formatDate;
window.debounce = debounce;
