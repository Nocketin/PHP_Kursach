document.addEventListener('DOMContentLoaded', function() {
    loadStream();
});

async function loadStream() {
    const container = document.getElementById('streamContainer');
    container.innerHTML = '<div class="loading">Загрузка трансляции...</div>';

    try {
        const response = await fetch(`api/streams.php?action=get&id=${streamId}`);
        const data = await response.json();

        if (data.success && data.stream) {
            displayStream(data.stream);
        } else {
            container.innerHTML = '<div class="loading" style="color: #dc3545;">Трансляция не найдена</div>';
        }
    } catch (error) {
        container.innerHTML = '<div class="loading" style="color: #dc3545;">Ошибка загрузки трансляции</div>';
        console.error('Ошибка:', error);
    }
}

function displayStream(stream) {
    const container = document.getElementById('streamContainer');
    
    const statusClass = `status-${stream.status}`;
    const statusText = {
        'live': 'В эфире',
        'scheduled': 'Запланировано',
        'ended': 'Завершено',
        'cancelled': 'Отменено'
    };

    const embedUrl = getEmbedUrl(stream.stream_url);

    container.innerHTML = `
        <div class="stream-details">
            <h2>${escapeHtml(stream.title)}</h2>
            <div class="stream-meta">
                <span>Автор: <strong>${escapeHtml(stream.username)}</strong></span>
                <span class="stream-status ${statusClass}">${statusText[stream.status] || stream.status}</span>
                <span>👁 ${stream.viewers_count || 0} просмотров</span>
            </div>
            ${stream.description ? `<div class="stream-description-full">${escapeHtml(stream.description)}</div>` : ''}
            
            <div class="stream-player">
                ${embedUrl ? `<iframe src="${embedUrl}" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="width: 100%; height: 100%; border-radius: 10px;"></iframe>` : `<div style="display: flex; align-items: center; justify-content: center; height: 100%; color: white;">Не удалось загрузить плеер</div>`}
            </div>
        </div>
        
        <div class="comments-section">
            <h3>Комментарии</h3>
            ${isLoggedIn ? `
                <div class="comment-form">
                    <textarea id="commentText" placeholder="Напишите комментарий..." rows="3"></textarea>
                    <button class="btn btn-primary" onclick="addComment()" style="margin-top: 0.5rem;">Отправить</button>
                </div>
            ` : '<p style="color: #999; margin-bottom: 1rem;">Войдите, чтобы оставить комментарий</p>'}
            <div id="commentsList" class="comments-list">
                ${loadComments(stream.comments || [])}
            </div>
        </div>
    `;
}

function getEmbedUrl(url) {
    if (!url) return null;
    
    const youtubeRegex = /(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([^&\n?#]+)/;
    const youtubeMatch = url.match(youtubeRegex);
    if (youtubeMatch) {
        return `https://www.youtube.com/embed/${youtubeMatch[1]}`;
    }
    
    const twitchRegex = /(?:twitch\.tv\/videos\/|twitch\.tv\/)([^&\n?#]+)/;
    const twitchMatch = url.match(twitchRegex);
    if (twitchMatch) {
        return `https://player.twitch.tv/?video=${twitchMatch[1]}&parent=${window.location.hostname}`;
    }
    
    return url;
}

function loadComments(comments) {
    if (comments.length === 0) {
        return '<p style="color: #999;">Комментариев пока нет</p>';
    }
    
    return comments.map(comment => `
        <div class="comment-item">
            <div class="comment-header">
                <span class="comment-author">${escapeHtml(comment.username)}</span>
                <span class="comment-date">${formatDateTime(comment.created_at)}</span>
            </div>
            <div class="comment-text">${escapeHtml(comment.comment)}</div>
        </div>
    `).join('');
}

async function addComment() {
    const commentText = document.getElementById('commentText');
    const text = commentText.value.trim();
    
    if (!text) {
        alert('Введите текст комментария');
        return;
    }
    
    try {
        const response = await fetch('api/comments.php?action=add', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                stream_id: streamId,
                comment: text
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            commentText.value = '';
            await reloadComments();
        } else {
            alert(data.message || 'Ошибка добавления комментария');
        }
    } catch (error) {
        alert('Ошибка соединения с сервером');
        console.error('Ошибка:', error);
    }
}

async function reloadComments() {
    try {
        const response = await fetch(`api/comments.php?action=list&stream_id=${streamId}`);
        const data = await response.json();
        
        if (data.success) {
            const commentsList = document.getElementById('commentsList');
            commentsList.innerHTML = loadComments(data.comments);
        }
    } catch (error) {
        console.error('Ошибка загрузки комментариев:', error);
    }
}

function escapeHtml(text) {
    if (!text) return '';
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




