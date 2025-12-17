<?php
require_once 'config.php';
$stream_id = intval($_GET['id'] ?? 0);
$currentUser = getCurrentUser();

if (empty($stream_id)) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Просмотр трансляции - Платформа трансляций</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="header-content">
                <h1 class="logo">  ТВИТЧ</h1>
                <nav class="nav">
                    <a href="index.php" class="nav-link">Главная</a>
                    <?php if ($currentUser): ?>
                        <a href="dashboard.php" class="nav-link">Панель управления</a>
                        <span class="nav-link"><?php echo htmlspecialchars($currentUser['username']); ?></span>
                        <button id="logoutBtn" class="btn btn-secondary">Выйти</button>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-secondary">Войти</a>
                    <?php endif; ?>
                </nav>
            </div>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div id="streamContainer" class="stream-view">
                <div class="loading">Загрузка трансляции...</div>
            </div>
        </div>
    </main>

  

    <script>
        const streamId = <?php echo $stream_id; ?>;
        const isLoggedIn = <?php echo $currentUser ? 'true' : 'false'; ?>;
    </script>
    <script src="js/stream.js"></script>
    <?php if ($currentUser): ?>
    <script src="js/auth.js"></script>
    <?php endif; ?>
</body>
</html>




