// Модальное окно команды

function showTeamModal(team) {
    const modal = document.getElementById('teamModal');
    const modalBody = document.getElementById('teamModalBody');
    
    // Форматируем дату
    const date = new Date(team.created_at);
    const formattedDate = date.toLocaleDateString('ru-RU', { 
        day: '2-digit', 
        month: '2-digit', 
        year: 'numeric' 
    });
    
    // Формируем HTML с участниками
    let membersHTML = '';
    if (team.members && team.members.length > 0) {
        membersHTML = team.members.map(member => {
            const roleLabel = member.role === 'captain' ? '👑 Капитан' : '👤 Участник';
            const joinDate = new Date(member.joined_at).toLocaleDateString('ru-RU', { 
                day: '2-digit', 
                month: '2-digit', 
                year: 'numeric' 
            });
            
            return `
                <div class="team-member-item">
                    <div class="team-member-avatar">${member.full_name.charAt(0).toUpperCase()}</div>
                    <div class="team-member-info">
                        <div class="team-member-name">${escapeHtml(member.full_name)}</div>
                        <div class="team-member-role">${roleLabel}</div>
                        <div class="team-member-date">Присоединился: ${joinDate}</div>
                    </div>
                </div>
            `;
        }).join('');
    } else {
        membersHTML = '<p style="color: var(--color-text-muted); text-align: center;">Нет участников</p>';
    }
    
    // Формируем полный HTML modal
    modalBody.innerHTML = `
        <div class="team-modal-header">
            <div class="team-modal-avatar">${team.name.charAt(0).toUpperCase()}</div>
            <div>
                <h2 class="team-modal-title">${escapeHtml(team.name)}</h2>
                <p class="team-modal-meta">Создана: ${formattedDate}</p>
            </div>
        </div>
        
        ${team.university ? `
            <div class="team-modal-section">
                <h3>🎓 Университет</h3>
                <p>${escapeHtml(team.university)}</p>
            </div>
        ` : ''}
        
        ${team.description ? `
            <div class="team-modal-section">
                <h3>📝 Описание</h3>
                <p style="white-space: pre-line; line-height: 1.6;">${escapeHtml(team.description)}</p>
            </div>
        ` : ''}
        
        <div class="team-modal-section">
            <h3>👥 Участники (${team.members.length})</h3>
            <div class="team-members-list">
                ${membersHTML}
            </div>
        </div>
    `;
    
    modal.style.display = 'flex';
    setTimeout(() => modal.classList.add('active'), 10);
    
    // Закрытие по клику вне modal
    modal.onclick = function(event) {
        if (event.target === modal) {
            closeTeamModal();
        }
    };
}

function closeTeamModal() {
    const modal = document.getElementById('teamModal');
    modal.classList.remove('active');
    setTimeout(() => {
        modal.style.display = 'none';
    }, 300);
}

// Закрытие по Escape
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeTeamModal();
    }
});

function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, m => map[m]);
}
