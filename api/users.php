<?php
require_once '../config.php';
header('Content-Type: application/json');

requireAdmin();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$pdo = getDB();

if ($method === 'GET' && $action === 'list') {
   
    $search = $_GET['search'] ?? '';
    $role = $_GET['role'] ?? '';
    
    $sql = "SELECT u.id, u.username, u.email, u.role, u.created_at,
                   COUNT(DISTINCT s.id) as streams_count,
                   COUNT(DISTINCT c.id) as comments_count
            FROM users u
            LEFT JOIN streams s ON u.id = s.user_id
            LEFT JOIN comments c ON u.id = c.user_id";
    
    $conditions = [];
    $params = [];
    
    if ($search) {
        $conditions[] = "(u.username LIKE ? OR u.email LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if ($role) {
        $conditions[] = "u.role = ?";
        $params[] = $role;
    }
    
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }
    
    $sql .= " GROUP BY u.id ORDER BY u.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'users' => $users]);
    
} elseif ($method === 'GET' && $action === 'get') {
    $id = $_GET['id'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT id, username, email, role, created_at FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    
    if ($user) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM streams WHERE user_id = ?");
        $stmt->execute([$id]);
        $user['streams_count'] = $stmt->fetch()['count'];
        
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM comments WHERE user_id = ?");
        $stmt->execute([$id]);
        $user['comments_count'] = $stmt->fetch()['count'];
        
        echo json_encode(['success' => true, 'user' => $user]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Пользователь не найден']);
    }
    
} elseif ($method === 'POST' && $action === 'create') {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = trim($data['username'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $role = $data['role'] ?? 'user';
    
    if (empty($username) || empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Заполните все обязательные поля']);
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Некорректный email']);
        exit;
    }
    
    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Пароль должен содержать минимум 6 символов']);
        exit;
    }
    
    if (!in_array($role, ['user', 'admin'])) {
        echo json_encode(['success' => false, 'message' => 'Некорректная роль']);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Пользователь с таким именем или email уже существует']);
        exit;
    }
    
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
    
    try {
        $stmt->execute([$username, $email, $hashed_password, $role]);
        $user_id = $pdo->lastInsertId();
        echo json_encode(['success' => true, 'message' => 'Пользователь создан', 'id' => $user_id]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Ошибка создания пользователя']);
    }
    
} elseif ($method === 'PUT' && $action === 'update') {
    $id = $_GET['id'] ?? 0;
    
    if ($id == $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'Нельзя редактировать свой собственный аккаунт через админ-панель']);
        exit;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Пользователь не найден']);
        exit;
    }
    
    $updates = [];
    $params = [];
    
    if (isset($data['username'])) {
        $username = trim($data['username']);
        if (empty($username)) {
            echo json_encode(['success' => false, 'message' => 'Имя пользователя не может быть пустым']);
            exit;
        }
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$username, $id]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Пользователь с таким именем уже существует']);
            exit;
        }
        $updates[] = "username = ?";
        $params[] = $username;
    }
    
    if (isset($data['email'])) {
        $email = trim($data['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Некорректный email']);
            exit;
        }
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $id]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Пользователь с таким email уже существует']);
            exit;
        }
        $updates[] = "email = ?";
        $params[] = $email;
    }
    
    if (isset($data['password']) && !empty($data['password'])) {
        $password = $data['password'];
        if (strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'Пароль должен содержать минимум 6 символов']);
            exit;
        }
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $updates[] = "password = ?";
        $params[] = $hashed_password;
    }
    
    if (isset($data['role'])) {
        $role = $data['role'];
        if (!in_array($role, ['user', 'admin'])) {
            echo json_encode(['success' => false, 'message' => 'Некорректная роль']);
            exit;
        }
        // Нельзя убрать права админа у самого себя
        if ($id == $_SESSION['user_id'] && $role !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Нельзя изменить свою собственную роль']);
            exit;
        }
        $updates[] = "role = ?";
        $params[] = $role;
    }
    
    if (empty($updates)) {
        echo json_encode(['success' => false, 'message' => 'Нет данных для обновления']);
        exit;
    }
    
    $params[] = $id;
    $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    
    try {
        $stmt->execute($params);
        echo json_encode(['success' => true, 'message' => 'Пользователь обновлен']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Ошибка обновления']);
    }
    
} elseif ($method === 'DELETE' && $action === 'delete') {
    $id = $_GET['id'] ?? 0;
    
    if ($id == $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'Нельзя удалить свой собственный аккаунт']);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Пользователь не найден']);
        exit;
    }
    
    try {
        // Каскадное удаление благодаря FOREIGN KEY ON DELETE CASCADE
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Пользователь удален']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Ошибка удаления']);
    }
    
} elseif ($method === 'GET' && $action === 'stats') {
    $stats = [];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $stats['total_users'] = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
    $stats['admin_users'] = $stmt->fetch()['count'];
    
    $stats['regular_users'] = $stats['total_users'] - $stats['admin_users'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM streams");
    $stats['total_streams'] = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM streams GROUP BY status");
    $stats['streams_by_status'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM comments");
    $stats['total_comments'] = $stmt->fetch()['count'];
    
    echo json_encode(['success' => true, 'stats' => $stats]);
    
} else {
    echo json_encode(['success' => false, 'message' => 'Неверный запрос']);
}
?>
