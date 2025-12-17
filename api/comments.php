<?php
require_once '../config.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$pdo = getDB();

if ($method === 'POST' && $action === 'add') {
    requireAuth();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $stream_id = intval($data['stream_id'] ?? 0);
    $comment = trim($data['comment'] ?? '');
    
    if (empty($stream_id) || empty($comment)) {
        echo json_encode(['success' => false, 'message' => 'Заполните все поля']);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT id FROM streams WHERE id = ?");
    $stmt->execute([$stream_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Трансляция не найдена']);
        exit;
    }
    
    $stmt = $pdo->prepare("INSERT INTO comments (stream_id, user_id, comment) VALUES (?, ?, ?)");
    try {
        $stmt->execute([$stream_id, $_SESSION['user_id'], $comment]);
        $comment_id = $pdo->lastInsertId();
        
        $stmt = $pdo->prepare("SELECT c.*, u.username 
                              FROM comments c 
                              JOIN users u ON c.user_id = u.id 
                              WHERE c.id = ?");
        $stmt->execute([$comment_id]);
        $new_comment = $stmt->fetch();
        
        echo json_encode(['success' => true, 'message' => 'Комментарий добавлен', 'comment' => $new_comment]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Ошибка добавления комментария']);
    }
} elseif ($method === 'GET' && $action === 'list') {
    $stream_id = intval($_GET['stream_id'] ?? 0);
    
    if (empty($stream_id)) {
        echo json_encode(['success' => false, 'message' => 'Укажите ID трансляции']);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT c.*, u.username 
                          FROM comments c 
                          JOIN users u ON c.user_id = u.id 
                          WHERE c.stream_id = ? 
                          ORDER BY c.created_at DESC");
    $stmt->execute([$stream_id]);
    $comments = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'comments' => $comments]);
} else {
    echo json_encode(['success' => false, 'message' => 'Неверный запрос']);
}
?>




