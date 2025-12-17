<?php
require_once 'config.php';

// Если уже авторизован, перенаправляем
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход - Платформа трансляций</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <h1>Вход в систему</h1>
            <form id="loginForm">
                <div class="form-group">
                    <label for="username">Имя пользователя или Email</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary">Войти</button>
                <div class="auth-links">
                    <p>Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
                    <p><a href="index.php">На главную</a></p>
                </div>
                <div id="message" class="message"></div>
            </form>
        </div>
    </div>
    <script src="js/auth.js"></script>
</body>
</html>




