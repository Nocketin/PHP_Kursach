<?php
require_once 'config.php';
requireAuth();
$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель управления - Платформа трансляций</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="header-content">
                <h1 class="logo"> ТВИТЧ</h1>
                <nav class="nav">
                    <a href="index.php" class="nav-link">Главная</a>
                    <a href="dashboard.php" class="nav-link active">Панель управления</a>
                    <?php if ($currentUser['role'] === 'admin'): ?>
                        <a href="admin.php" class="nav-link">Админ-панель</a>
                    <?php endif; ?>
                    <a href="profile.php" class="nav-link"><?php echo htmlspecialchars($currentUser['username']); ?></a>
                    <button id="logoutBtn" class="btn btn-secondary">Выйти</button>
                </nav>
            </div>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <section class="dashboard-header">
                <h2>Мои трансляции</h2>
                <button id="createStreamBtn" class="btn btn-primary">+ Создать трансляцию</button>
            </section>

            <section class="streams-section">
                <div id="myStreamsContainer" class="streams-grid">
                    <div class="loading">Загрузка ваших трансляций...</div>
                </div>
            </section>
        </div>
    </main>

    <!-- Модальное окно создания/редактирования трансляции -->
    <div id="streamModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2 id="modalTitle">Создать трансляцию</h2>
            <form id="streamForm">
                <input type="hidden" id="streamId" name="id">
                <div class="form-group">
                    <label for="title">Название трансляции *</label>
                    <input type="text" id="title" name="title" required>
                </div>
                <div class="form-group">
                    <label for="description">Описание</label>
                    <textarea id="description" name="description" rows="4"></textarea>
                </div>
                <div class="form-group">
                    <label for="stream_url">URL трансляции (YouTube, Twitch и т.д.) *</label>
                    <input type="url" id="stream_url" name="stream_url" required placeholder="https://www.youtube.com/watch?v=...">
                </div>
                <div class="form-group">
                    <label for="thumbnail_url">URL превью (опционально)</label>
                    <input type="url" id="thumbnail_url" name="thumbnail_url" placeholder="https://example.com/image.jpg">
                </div>
                <div class="form-group">
                    <label for="scheduled_time">Запланированное время</label>
                    <input type="datetime-local" id="scheduled_time" name="scheduled_time">
                </div>
                <div class="form-group">
                    <label for="status">Статус</label>
                    <select id="status" name="status">
                        <option value="scheduled">Запланировано</option>
                        <option value="live">В эфире</option>
                        <option value="ended">Завершено</option>
                        <option value="cancelled">Отменено</option>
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

    

    <script src="js/dashboard.js"></script>
    <script src="js/auth.js"></script>
</body>
</html>


