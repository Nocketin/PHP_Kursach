<?php
require_once 'config.php';
requireAdmin(); // Только для администраторов
$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель - Платформа трансляций</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e0e0e0;
        }
        .admin-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .stat-card h3 {
            margin: 0 0 10px 0;
            font-size: 14px;
            opacity: 0.9;
        }
        .stat-card .value {
            font-size: 32px;
            font-weight: bold;
            margin: 0;
        }
        .admin-controls {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .search-box {
            flex: 1;
            min-width: 200px;
        }
        .search-box input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .filter-buttons {
            display: flex;
            gap: 10px;
        }
        .filter-btn {
            padding: 10px 20px;
            border: 1px solid #ddd;
            background: white;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .filter-btn:hover {
            background: #f5f5f5;
        }
        .filter-btn.active {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }
        .users-table {
            width: 100%;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .users-table table {
            width: 100%;
            border-collapse: collapse;
        }
        .users-table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #e0e0e0;
        }
        .users-table td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        .users-table tr:hover {
            background: #f8f9fa;
        }
        .role-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .role-badge.admin {
            background: #ffc107;
            color: #856404;
        }
        .role-badge.user {
            background: #17a2b8;
            color: white;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-edit {
            background: #28a745;
            color: white;
        }
        .btn-edit:hover {
            background: #218838;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        .btn-delete:hover {
            background: #c82333;
        }
        .btn-create {
            background: #007bff;
            color: white;
        }
        .btn-create:hover {
            background: #0056b3;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .close:hover {
            color: #000;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }
        .message {
            margin-top: 15px;
            padding: 10px;
            border-radius: 4px;
        }
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .loading {
            text-align: center;
            padding: 40px;
            color: #666;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="header-content">
                <h1 class="logo">📺 Платформа трансляций</h1>
                <nav class="nav">
                    <a href="index.php" class="nav-link">Главная</a>
                    <a href="dashboard.php" class="nav-link">Панель управления</a>
                    <a href="admin.php" class="nav-link active">Админ-панель</a>
                    <a href="profile.php" class="nav-link"><?php echo htmlspecialchars($currentUser['username']); ?></a>
                    <button id="logoutBtn" class="btn btn-secondary">Выйти</button>
                </nav>
            </div>
        </div>
    </header>

    <main class="main">
        <div class="admin-container">
            <div class="admin-header">
                <h2>Админ-панель - Управление пользователями</h2>
                <button id="createUserBtn" class="btn btn-primary">+ Создать пользователя</button>
            </div>

            <!-- Статистика -->
            <div class="admin-stats" id="statsContainer">
                <div class="stat-card">
                    <h3>Всего пользователей</h3>
                    <p class="value" id="statTotalUsers">-</p>
                </div>
                <div class="stat-card">
                    <h3>Администраторов</h3>
                    <p class="value" id="statAdminUsers">-</p>
                </div>
                <div class="stat-card">
                    <h3>Обычных пользователей</h3>
                    <p class="value" id="statRegularUsers">-</p>
                </div>
                <div class="stat-card">
                    <h3>Всего трансляций</h3>
                    <p class="value" id="statTotalStreams">-</p>
                </div>
            </div>

            <!-- Поиск и фильтры -->
            <div class="admin-controls">
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Поиск по имени или email...">
                </div>
                <div class="filter-buttons">
                    <button class="filter-btn active" data-role="">Все</button>
                    <button class="filter-btn" data-role="admin">Админы</button>
                    <button class="filter-btn" data-role="user">Пользователи</button>
                </div>
            </div>

            <!-- Таблица пользователей -->
            <div class="users-table">
                <div id="usersContainer">
                    <div class="loading">Загрузка пользователей...</div>
                </div>
            </div>
        </div>
    </main>

    <!-- Модальное окно создания/редактирования пользователя -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2 id="modalTitle">Создать пользователя</h2>
            <form id="userForm">
                <input type="hidden" id="userId" name="id">
                <div class="form-group">
                    <label for="username">Имя пользователя *</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Пароль <span id="passwordLabel">*</span></label>
                    <input type="password" id="password" name="password">
                    <small style="color: #666; font-size: 12px;">Минимум 6 символов. Оставьте пустым, чтобы не менять пароль при редактировании.</small>
                </div>
                <div class="form-group">
                    <label for="role">Роль *</label>
                    <select id="role" name="role" required>
                        <option value="user">Пользователь</option>
                        <option value="admin">Администратор</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                    <button type="button" class="btn btn-secondary" id="cancelBtn">Отмена</button>
                </div>
                <div id="modalMessage" class="message"></div>
            </form>
        </div>
    </div>

    

    <script src="js/admin.js"></script>
    <script src="js/auth.js"></script>
</body>
</html>
