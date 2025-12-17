<?php
require_once '../config.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$pdo = getDB();

if ($method === 'GET' && $action === 'list') {
    $status = $_GET['status'] ?? '';
    $user_id = $_GET['user_id'] ?? '';
    $search = $_GET['search'] ?? '';
    
    if ($user_id === 'my') {
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Требуется авторизация']);
            exit;
        }
        $user_id = $_SESSION['user_id'];
    }
    
    $sql = "SELECT s.*, u.username, u.email 
            FROM streams s 
            JOIN users u ON s.user_id = u.id";
    $params = [];
    
    $conditions = [];
    if ($status) {
        $conditions[] = "s.status = ?";
        $params[] = $status;
    }
    if ($user_id) {
        $conditions[] = "s.user_id = ?";
        $params[] = $user_id;
    }
    if ($search) {
        $conditions[] = "(s.title LIKE ? OR s.description LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }
    
    $sql .= " ORDER BY s.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $streams = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'streams' => $streams]);
} elseif ($method === 'GET' && $action === 'get') {
    $id = $_GET['id'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT s.*, u.username, u.email 
                          FROM streams s 
                          JOIN users u ON s.user_id = u.id 
                          WHERE s.id = ?");
    $stmt->execute([$id]);
    $stream = $stmt->fetch();
    
    if ($stream) {
        $stmt = $pdo->prepare("SELECT c.*, u.username 
                              FROM comments c 
                              JOIN users u ON c.user_id = u.id 
                              WHERE c.stream_id = ? 
                              ORDER BY c.created_at DESC");
        $stmt->execute([$id]);
        $stream['comments'] = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'stream' => $stream]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Трансляция не найдена']);
    }
} elseif ($method === 'POST' && $action === 'create') {
    requireAuth();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $title = trim($data['title'] ?? '');
    $description = trim($data['description'] ?? '');
    $stream_url = trim($data['stream_url'] ?? '');
    $thumbnail_url = trim($data['thumbnail_url'] ?? '');
    $scheduled_time = $data['scheduled_time'] ?? null;
    
    if (empty($title) || empty($stream_url)) {
        echo json_encode(['success' => false, 'message' => 'Заполните обязательные поля']);
        exit;
    }
    
    if (!filter_var($stream_url, FILTER_VALIDATE_URL)) {
        echo json_encode(['success' => false, 'message' => 'Некорректный URL трансляции']);
        exit;
    }
    
    $stmt = $pdo->prepare("INSERT INTO streams (user_id, title, description, stream_url, thumbnail_url, scheduled_time, status) 
                          VALUES (?, ?, ?, ?, ?, ?, 'scheduled')");
    
    try {
        $stmt->execute([
            $_SESSION['user_id'],
            $title,
            $description,
            $stream_url,
            $thumbnail_url,
            $scheduled_time ?: null
        ]);
        
        $stream_id = $pdo->lastInsertId();
        echo json_encode(['success' => true, 'message' => 'Трансляция создана', 'id' => $stream_id]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Ошибка создания трансляции']);
    }
} elseif ($method === 'PUT' && $action === 'update') {
    requireAuth();
    
    $id = $_GET['id'] ?? 0;
    $data = json_decode(file_get_contents('php://input'), true);
    
    $stmt = $pdo->prepare("SELECT user_id FROM streams WHERE id = ?");
    $stmt->execute([$id]);
    $stream = $stmt->fetch();
    
    if (!$stream) {
        echo json_encode(['success' => false, 'message' => 'Трансляция не найдена']);
        exit;
    }
    
    if ($stream['user_id'] != $_SESSION['user_id'] && $_SESSION['role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Нет доступа']);
        exit;
    }
    
    $title = trim($data['title'] ?? '');
    $description = trim($data['description'] ?? '');
    $stream_url = trim($data['stream_url'] ?? '');
    $thumbnail_url = trim($data['thumbnail_url'] ?? '');
    $status = $data['status'] ?? '';
    $scheduled_time = $data['scheduled_time'] ?? null;
    
    $updates = [];
    $params = [];
    
    if ($title) {
        $updates[] = "title = ?";
        $params[] = $title;
    }
    if ($description !== null) {
        $updates[] = "description = ?";
        $params[] = $description;
    }
    if ($stream_url) {
        $updates[] = "stream_url = ?";
        $params[] = $stream_url;
    }
    if ($thumbnail_url !== null) {
        $updates[] = "thumbnail_url = ?";
        $params[] = $thumbnail_url;
    }
    if ($status) {
        $updates[] = "status = ?";
        $params[] = $status;
        if ($status === 'live') {
            $updates[] = "start_time = NOW()";
        } elseif ($status === 'ended') {
            $updates[] = "end_time = NOW()";
        }
    }
    if ($scheduled_time !== null) {
        $updates[] = "scheduled_time = ?";
        $params[] = $scheduled_time;
    }
    
    if (empty($updates)) {
        echo json_encode(['success' => false, 'message' => 'Нет данных для обновления']);
        exit;
    }
    
    $params[] = $id;
    $sql = "UPDATE streams SET " . implode(", ", $updates) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    
    try {
        $stmt->execute($params);
        echo json_encode(['success' => true, 'message' => 'Трансляция обновлена']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Ошибка обновления']);
    }
} elseif ($method === 'DELETE' && $action === 'delete') {
    requireAuth();
    
    $id = $_GET['id'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT user_id FROM streams WHERE id = ?");
    $stmt->execute([$id]);
    $stream = $stmt->fetch();
    
    if (!$stream) {
        echo json_encode(['success' => false, 'message' => 'Трансляция не найдена']);
        exit;
    }
    
    if ($stream['user_id'] != $_SESSION['user_id'] && $_SESSION['role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Нет доступа']);
        exit;
    }
    
    $stmt = $pdo->prepare("DELETE FROM streams WHERE id = ?");
    try {
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Трансляция удалена']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Ошибка удаления']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Неверный запрос']);
}
?>

