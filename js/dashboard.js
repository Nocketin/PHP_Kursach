document.addEventListener('DOMContentLoaded', function() {
    loadMyStreams();
    
    const createBtn = document.getElementById('createStreamBtn');
    const modal = document.getElementById('streamModal');
    const closeBtn = document.querySelector('.close');
    const cancelBtn = document.getElementById('cancelBtn');
    const streamForm = document.getElementById('streamForm');


    if (createBtn) {
        createBtn.addEventListener('click', function() {
            openModal();
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', closeModal);
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', closeModal);
    }

    window.onclick = function(event) {
        if (event.target === modal) {
            closeModal();
        }
    };

    if (streamForm) {
        streamForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            await saveStream();
        });
    }
});

async function loadMyStreams() {
    const container = document.getElementById('myStreamsContainer');
    container.innerHTML = '<div class="loading">Загрузка ваших трансляций...</div>';

    try {
        const response = await fetch('api/streams.php?action=list&user_id=my');
        const data = await response.json();

        if (data.success && data.streams.length > 0) {
            container.innerHTML = '';
            data.streams.forEach(stream => {
                container.appendChild(createStreamCardWithActions(stream));
            });
        } else {
            container.innerHTML = '<div class="loading">У вас пока нет трансляций. Создайте первую!</div>';
        }
    } catch (error) {
        container.innerHTML = '<div class="loading" style="color: #dc3545;">Ошибка загрузки трансляций</div>';
        console.error('Ошибка:', error);
    }
}

function createStreamCardWithActions(stream) {
    const card = document.createElement('div');
    card.className = 'stream-card';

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
                <span class="stream-status ${statusClass}">${statusText[stream.status] || stream.status}</span>
                <span>👁 ${stream.viewers_count || 0}</span>
            </div>
            <div class="stream-actions">
                <button class="btn btn-primary" onclick="viewStream(${stream.id})">Просмотр</button>
                <button class="btn btn-success" onclick="editStream(${stream.id})">Редактировать</button>
                <button class="btn btn-danger" onclick="deleteStream(${stream.id})">Удалить</button>
            </div>
        </div>
    `;

    return card;
}

function openModal(stream = null) {
    const modal = document.getElementById('streamModal');
    const form = document.getElementById('streamForm');
    const title = document.getElementById('modalTitle');
    
    if (stream) {
        title.textContent = 'Редактировать трансляцию';
        document.getElementById('streamId').value = stream.id;
        document.getElementById('title').value = stream.title;
        document.getElementById('description').value = stream.description || '';
        document.getElementById('stream_url').value = stream.stream_url;
        document.getElementById('thumbnail_url').value = stream.thumbnail_url || '';
        document.getElementById('status').value = stream.status;
        if (stream.scheduled_time) {
            const date = new Date(stream.scheduled_time);
            const localDateTime = new Date(date.getTime() - date.getTimezoneOffset() * 60000)
                .toISOString().slice(0, 16);
            document.getElementById('scheduled_time').value = localDateTime;
        }
    } else {
        title.textContent = 'Создать трансляцию';
        form.reset();
        document.getElementById('streamId').value = '';
    }
    
    modal.style.display = 'block';
}

function closeModal() {
    const modal = document.getElementById('streamModal');
    modal.style.display = 'none';
    const messageDiv = document.getElementById('modalMessage');
    messageDiv.className = 'message';
    messageDiv.textContent = '';
}

async function saveStream() {
    const messageDiv = document.getElementById('modalMessage');
    messageDiv.className = 'message';
    messageDiv.textContent = '';

    const streamId = document.getElementById('streamId').value;
    const formData = {
        title: document.getElementById('title').value,
        description: document.getElementById('description').value,
        stream_url: document.getElementById('stream_url').value,
        thumbnail_url: document.getElementById('thumbnail_url').value,
        scheduled_time: document.getElementById('scheduled_time').value,
        status: document.getElementById('status').value
    };

    try {
        const url = streamId 
            ? `api/streams.php?action=update&id=${streamId}`
            : 'api/streams.php?action=create';
        
        const method = streamId ? 'PUT' : 'POST';

        const response = await fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formData)
        });

        const data = await response.json();

        if (data.success) {
            messageDiv.className = 'message success';
            messageDiv.textContent = data.message;
            setTimeout(() => {
                closeModal();
                loadMyStreams();
            }, 1000);
        } else {
            messageDiv.className = 'message error';
            messageDiv.textContent = data.message;
        }
    } catch (error) {
        messageDiv.className = 'message error';
        messageDiv.textContent = 'Ошибка соединения с сервером';
        console.error('Ошибка:', error);
    }
}

async function editStream(id) {
    try {
        const response = await fetch(`api/streams.php?action=get&id=${id}`);
        const data = await response.json();

        if (data.success && data.stream) {
            openModal(data.stream);
        } else {
            alert('Ошибка загрузки трансляции');
        }
    } catch (error) {
        alert('Ошибка соединения с сервером');
        console.error('Ошибка:', error);
    }
}

async function deleteStream(id) {
    if (!confirm('Вы уверены, что хотите удалить эту трансляцию?')) {
        return;
    }

    try {
        const response = await fetch(`api/streams.php?action=delete&id=${id}`, {
            method: 'DELETE'
        });

        const data = await response.json();

        if (data.success) {
            loadMyStreams();
        } else {
            alert(data.message || 'Ошибка удаления');
        }
    } catch (error) {
        alert('Ошибка соединения с сервером');
        console.error('Ошибка:', error);
    }
}

function viewStream(id) {
    window.location.href = `stream.php?id=${id}`;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}




