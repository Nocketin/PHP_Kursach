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
    <title>Профиль - Платформа трансляций</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="header-content">
                <h1 class="logo">📺 ТВИТЧ</h1>
                <nav class="nav">
                    <a href="index.php" class="nav-link">Главная</a>
                    <a href="dashboard.php" class="nav-link">Панель управления</a>
                    <?php if ($currentUser['role'] === 'admin'): ?>
                        <a href="admin.php" class="nav-link">Админ-панель</a>
                    <?php endif; ?>
                    <a href="profile.php" class="nav-link active">Профиль</a>
                    <button id="logoutBtn" class="btn btn-secondary">Выйти</button>
                </nav>
            </div>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <section class="profile-section">
                <h2>Мой профиль</h2>
                <div class="profile-info">
                    <div class="info-item">
                        <strong>Имя пользователя:</strong>
                        <span><?php echo htmlspecialchars($currentUser['username']); ?></span>
                    </div>
                    <div class="info-item">
                        <strong>Email:</strong>
                        <span><?php echo htmlspecialchars($currentUser['email']); ?></span>
                    </div>
                    <div class="info-item">
                        <strong>Роль:</strong>
                        <span><?php echo $currentUser['role'] === 'admin' ? 'Администратор' : 'Пользователь'; ?></span>
                    </div>
                </div>
            </section>
        </div>
    </main>

    

    <script src="js/auth.js"></script>
</body>
</html>




