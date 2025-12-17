let currentRoleFilter = '';
let currentSearch = '';

document.addEventListener('DOMContentLoaded', function() {
    loadStats();
    loadUsers();
    
    const createBtn = document.getElementById('createUserBtn');
    const modal = document.getElementById('userModal');
    const closeBtn = document.querySelector('.close');
    const cancelBtn = document.getElementById('cancelBtn');
    const userForm = document.getElementById('userForm');
    const searchInput = document.getElementById('searchInput');
    const filterButtons = document.querySelectorAll('.filter-btn');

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

    if (userForm) {
        userForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            await saveUser();
        });
    }

    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                currentSearch = this.value;
                loadUsers();
            }, 300);
        });
    }

    filterButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            filterButtons.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentRoleFilter = this.dataset.role || '';
            loadUsers();
        });
    });
});

async function loadStats() {
    try {
        const response = await fetch('api/users.php?action=stats');
        const data = await response.json();

        if (data.success) {
            document.getElementById('statTotalUsers').textContent = data.stats.total_users || 0;
            document.getElementById('statAdminUsers').textContent = data.stats.admin_users || 0;
            document.getElementById('statRegularUsers').textContent = data.stats.regular_users || 0;
            document.getElementById('statTotalStreams').textContent = data.stats.total_streams || 0;
        }
    } catch (error) {
        console.error('Ошибка загрузки статистики:', error);
    }
}

async function loadUsers() {
    const container = document.getElementById('usersContainer');
    container.innerHTML = '<div class="loading">Загрузка пользователей...</div>';

    try {
        let url = 'api/users.php?action=list';
        if (currentSearch) {
            url += `&search=${encodeURIComponent(currentSearch)}`;
        }
        if (currentRoleFilter) {
            url += `&role=${encodeURIComponent(currentRoleFilter)}`;
        }

        const response = await fetch(url);
        const data = await response.json();

        if (data.success) {
            displayUsers(data.users);
        } else {
            container.innerHTML = `<div class="message error">${data.message || 'Ошибка загрузки пользователей'}</div>`;
        }
    } catch (error) {
        container.innerHTML = '<div class="message error">Ошибка подключения к серверу</div>';
        console.error('Ошибка:', error);
    }
}

function displayUsers(users) {
    const container = document.getElementById('usersContainer');
    
    if (!users || users.length === 0) {
        container.innerHTML = '<div class="loading">Пользователи не найдены</div>';
        return;
    }

    let html = `
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Имя пользователя</th>
                    <th>Email</th>
                    <th>Роль</th>
                    <th>Трансляций</th>
                    <th>Комментариев</th>
                    <th>Дата регистрации</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
    `;

    users.forEach(user => {
        const roleClass = user.role === 'admin' ? 'admin' : 'user';
        const roleText = user.role === 'admin' ? 'Админ' : 'Пользователь';
        const date = new Date(user.created_at);
        const formattedDate = date.toLocaleDateString('ru-RU', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
        });

        html += `
            <tr>
                <td>${user.id}</td>
                <td><strong>${escapeHtml(user.username)}</strong></td>
                <td>${escapeHtml(user.email)}</td>
                <td><span class="role-badge ${roleClass}">${roleText}</span></td>
                <td>${user.streams_count || 0}</td>
                <td>${user.comments_count || 0}</td>
                <td>${formattedDate}</td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-sm btn-edit" onclick="editUser(${user.id})">Редактировать</button>
                        <button class="btn-sm btn-delete" onclick="deleteUser(${user.id}, '${escapeHtml(user.username)}')">Удалить</button>
                    </div>
                </td>
            </tr>
        `;
    });

    html += `
            </tbody>
        </table>
    `;

    container.innerHTML = html;
}

// Открытие модального окна
function openModal(userId = null) {
    const modal = document.getElementById('userModal');
    const form = document.getElementById('userForm');
    const title = document.getElementById('modalTitle');
    const passwordInput = document.getElementById('password');
    const passwordLabel = document.getElementById('passwordLabel');
    const messageDiv = document.getElementById('modalMessage');

    messageDiv.innerHTML = '';
    messageDiv.className = 'message';

    if (userId) {
        title.textContent = 'Редактировать пользователя';
        passwordInput.required = false;
        passwordLabel.textContent = '(оставьте пустым, чтобы не менять)';
        loadUserData(userId);
    } else {
        title.textContent = 'Создать пользователя';
        form.reset();
        document.getElementById('userId').value = '';
        passwordInput.required = true;
        passwordLabel.textContent = '*';
    }

    modal.style.display = 'block';
}

function closeModal() {
    const modal = document.getElementById('userModal');
    modal.style.display = 'none';
    const form = document.getElementById('userForm');
    form.reset();
    document.getElementById('modalMessage').innerHTML = '';
}

// Загрузка данных пользователя для редактирования
async function loadUserData(userId) {
    try {
        const response = await fetch(`api/users.php?action=get&id=${userId}`);
        const data = await response.json();

        if (data.success && data.user) {
            document.getElementById('userId').value = data.user.id;
            document.getElementById('username').value = data.user.username;
            document.getElementById('email').value = data.user.email;
            document.getElementById('role').value = data.user.role;
            document.getElementById('password').value = '';
        } else {
            showMessage('modalMessage', data.message || 'Ошибка загрузки данных пользователя', 'error');
        }
    } catch (error) {
        showMessage('modalMessage', 'Ошибка подключения к серверу', 'error');
        console.error('Ошибка:', error);
    }
}

async function saveUser() {
    const form = document.getElementById('userForm');
    const formData = new FormData(form);
    const userId = document.getElementById('userId').value;
    const messageDiv = document.getElementById('modalMessage');

    const data = {
        username: formData.get('username'),
        email: formData.get('email'),
        role: formData.get('role')
    };

    const password = formData.get('password');
    if (password) {
        data.password = password;
    }

    try {
        let url = 'api/users.php?action=create';
        let method = 'POST';

        if (userId) {
            url = `api/users.php?action=update&id=${userId}`;
            method = 'PUT';
        }

        const response = await fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            showMessage('modalMessage', result.message || 'Пользователь сохранен', 'success');
            setTimeout(() => {
                closeModal();
                loadUsers();
                loadStats();
            }, 1000);
        } else {
            showMessage('modalMessage', result.message || 'Ошибка сохранения', 'error');
        }
    } catch (error) {
        showMessage('modalMessage', 'Ошибка подключения к серверу', 'error');
        console.error('Ошибка:', error);
    }
}

// Редактирование пользователя
async function editUser(userId) {
    openModal(userId);
}

async function deleteUser(userId, username) {
    if (!confirm(`Вы уверены, что хотите удалить пользователя "${username}"?\n\nЭто действие нельзя отменить. Все трансляции и комментарии пользователя также будут удалены.`)) {
        return;
    }

    try {
        const response = await fetch(`api/users.php?action=delete&id=${userId}`, {
            method: 'DELETE'
        });

        const result = await response.json();

        if (result.success) {
            alert('Пользователь успешно удален');
            loadUsers();
            loadStats();
        } else {
            alert(result.message || 'Ошибка удаления пользователя');
        }
    } catch (error) {
        alert('Ошибка подключения к серверу');
        console.error('Ошибка:', error);
    }
}

// Показ сообщения
function showMessage(elementId, message, type) {
    const element = document.getElementById(elementId);
    element.textContent = message;
    element.className = `message ${type}`;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
