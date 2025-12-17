<?php
require_once 'config.php';
$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Платформа онлайн-трансляций</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        #searchInput:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
        }
        #clearSearchBtn:hover {
            color: #dc3545;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="header-content">
                <h1 class="logo">📺 ТВИТЧ</h1>
                <nav class="nav">
                    <?php if ($currentUser): ?>
                        <a href="dashboard.php" class="nav-link">Панель управления</a>
                        <?php if ($currentUser['role'] === 'admin'): ?>
                            <a href="admin.php" class="nav-link">Админ-панель</a>
                        <?php endif; ?>
                        <a href="profile.php" class="nav-link"><?php echo htmlspecialchars($currentUser['username']); ?></a>
                        <button id="logoutBtn" class="btn btn-secondary">Выйти</button>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-secondary">Войти</a>
                        <a href="register.php" class="btn btn-primary">Регистрация</a>
                    <?php endif; ?>
                </nav>
            </div>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <section class="hero">
                <h2>Онлайн-трансляции</h2>
                <p>Смотрите трансляции и управляйте своими вещаниями</p>
            </section>

            <section class="filters">
                <div class="search-container" style="margin-bottom: 20px; position: relative; display: inline-block; width: 100%; max-width: 500px;">
                    <input type="text" id="searchInput" placeholder="Поиск трансляции" 
                           style="width: 100%; padding: 12px 40px 12px 15px; border: 2px solid #ddd; border-radius: 8px; font-size: 16px; box-sizing: border-box; transition: border-color 0.3s;">
                    <button id="clearSearchBtn" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: none; border: none; font-size: 20px; cursor: pointer; color: #999; display: none; padding: 5px 10px;" title="Очистить поиск">✕</button>
                </div>
                <div class="filter-buttons">
                    <button class="filter-btn active" data-status="">Все</button>
                    <button class="filter-btn" data-status="live">В эфире</button>
                    <button class="filter-btn" data-status="scheduled">Запланированные</button>
                    <button class="filter-btn" data-status="ended">Завершенные</button>
                </div>
            </section>

            <section class="streams-section">
                <div id="streamsContainer" class="streams-grid">
                    <div class="loading">Загрузка трансляций...</div>
                </div>
            </section>
        </div>
    </main>

    

    <script src="js/main.js"></script>
    <?php if ($currentUser): ?>
    <script src="js/auth.js"></script>
    <?php endif; ?>
</body>
</html>




