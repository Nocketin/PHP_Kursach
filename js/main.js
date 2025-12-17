let currentStatus = '';
let currentSearch = '';

document.addEventListener('DOMContentLoaded', function() {
    loadStreams();
    
    const filterButtons = document.querySelectorAll('.filter-btn');
    filterButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            filterButtons.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentStatus = this.dataset.status || '';
            loadStreams();
        });
    });

    const searchInput = document.getElementById('searchInput');
    const clearSearchBtn = document.getElementById('clearSearchBtn');
    
    function updateClearButton() {
        if (clearSearchBtn) {
            clearSearchBtn.style.display = searchInput.value.trim() ? 'block' : 'none';
        }
    }
    
    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            updateClearButton();
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                currentSearch = this.value.trim();
                loadStreams();
            }, 300);
        });

        // Очистка поиска при нажатии Escape
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                this.value = '';
                currentSearch = '';
                updateClearButton();
                loadStreams();
            }
        });

        if (clearSearchBtn) {
            clearSearchBtn.addEventListener('click', function() {
                searchInput.value = '';
                currentSearch = '';
                updateClearButton();
                loadStreams();
                searchInput.focus();
            });
        }

        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                searchInput.focus();
            }
        });
    }
});

async function loadStreams() {
    const container = document.getElementById('streamsContainer');
    container.innerHTML = '<div class="loading">Загрузка трансляций...</div>';

    try {
        let url = 'api/streams.php?action=list';
        const params = [];
        
        if (currentStatus) {
            params.push(`status=${encodeURIComponent(currentStatus)}`);
        }
        if (currentSearch) {
            params.push(`search=${encodeURIComponent(currentSearch)}`);
        }
        
        if (params.length > 0) {
            url += '&' + params.join('&');
        }
        
        const response = await fetch(url);
        const data = await response.json();

        if (data.success && data.streams.length > 0) {
            container.innerHTML = '';
            data.streams.forEach(stream => {
                container.appendChild(createStreamCard(stream));
            });
            
        
        } else {
            if (currentSearch) {
                container.innerHTML = `<div class="loading">По запросу "${escapeHtml(currentSearch)}" ничего не найдено</div>`;
            } else {
                container.innerHTML = '<div class="loading">Трансляции не найдены</div>';
            }
        }
    } catch (error) {
        container.innerHTML = '<div class="loading" style="color: #dc3545;">Ошибка загрузки трансляций</div>';
        console.error('Ошибка:', error);
    }
}

function createStreamCard(stream) {
    const card = document.createElement('div');
    card.className = 'stream-card';
    card.onclick = () => window.location.href = `stream.php?id=${stream.id}`;

    const statusClass = `status-${stream.status}`;
    const statusText = {
        'live': 'В эфире',
        'scheduled': 'Запланировано',
        'ended': 'Завершено',
        'cancelled': 'Отменено'
    };

    const thumbnail = stream.thumbnail_url 
        ? `<img src="${escapeHtml(stream.thumbnail_url)}" alt="${escapeHtml(stream.title)}" class="stream-thumbnail">`
        : '<div class="stream-thumbnail">📺</div>';

    card.innerHTML = `
        ${thumbnail}
        <div class="stream-info">
            <div class="stream-title">${escapeHtml(stream.title)}</div>
            <div class="stream-description">${escapeHtml(stream.description || '')}</div>
            <div class="stream-meta">
                <span>${escapeHtml(stream.username)}</span>
                <span class="stream-status ${statusClass}">${statusText[stream.status] || stream.status}</span>
            </div>
            ${stream.scheduled_time ? `<div style="margin-top: 0.5rem; font-size: 0.85rem; color: #999;">📅 ${formatDateTime(stream.scheduled_time)}</div>` : ''}
        </div>
    `;

    return card;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDateTime(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleString('ru-RU', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    });
}




