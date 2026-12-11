<?php
require_once 'init.php';
require_once 'login/security.php';

header('Content-Type: application/json');

if (!isset($pdo)) {
    http_response_code(503);
    echo json_encode(['error' => 'قاعدة البيانات غير متاحة حالياً']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Fetch last 50 messages
    try {
        $stmt = $pdo->prepare("SELECT m.id, m.user_id, m.username, m.message, m.created_at, u.username as registered_name, u.avatar 
                               FROM chat_messages m 
                               LEFT JOIN users u ON m.user_id = u.id 
                               ORDER BY m.created_at DESC LIMIT 100");
        $stmt->execute();
        $messages = $stmt->fetchAll();
        
        // Reverse to show in chronological order
        echo json_encode(array_reverse($messages));
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error']);
    }
} elseif ($method === 'POST') {
    // 1. Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'يجب تسجيل الدخول أولاً']);
        exit;
    }

    // 2. CSRF Protection
    $headers = getallheaders();
    $csrf_token = $headers['X-CSRF-Token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        http_response_code(403);
        echo json_encode(['error' => 'خطأ في التحقق من الأمان (CSRF)']);
        exit;
    }

    // 3. Rate Limiting (Cooldown: 3 seconds)
    $last_post_time = $_SESSION['last_chat_time'] ?? 0;
    if (time() - $last_post_time < 3) {
        http_response_code(429);
        echo json_encode(['error' => 'يرجى الانتظار 3 ثواني قبل إرسال رسالة أخرى']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $message = isset($input['message']) ? trim($input['message']) : '';

    // 4. Input Sanitization
    $message = sanitize_input($message);

    if (empty($message)) {
        http_response_code(400);
        echo json_encode(['error' => 'الرسالة فارغة']);
        exit;
    }

    if (mb_strlen($message) > 500) {
        http_response_code(400);
        echo json_encode(['error' => 'الرسالة طويلة جداً (الحد الأقصى 500 حرف)']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO chat_messages (user_id, username, message) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $_SESSION['username'], $message]);
        
        // --- Database Cleanup: Keep only last 100 messages ---
        $pdo->exec("DELETE FROM chat_messages WHERE id NOT IN (
            SELECT id FROM (
                SELECT id FROM chat_messages 
                ORDER BY created_at DESC 
                LIMIT 100
            ) tmp
        )");

        $_SESSION['last_chat_time'] = time();
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'خطأ في قاعدة البيانات']);
    }
} elseif ($method === 'DELETE') {
    // 1. Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'يجب تسجيل الدخول أولاً']);
        exit;
    }

    // 2. CSRF Protection
    $headers = getallheaders();
    $csrf_token = $headers['X-CSRF-Token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        http_response_code(403);
        echo json_encode(['error' => 'خطأ في التحقق من الأمان (CSRF)']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $message_id = isset($input['message_id']) ? intval($input['message_id']) : 0;

    if (!$message_id) {
        http_response_code(400);
        echo json_encode(['error' => 'معرف الرسالة غير صالح']);
        exit;
    }

    try {
        // Fetch message to check ownership
        $stmt = $pdo->prepare("SELECT user_id FROM chat_messages WHERE id = ?");
        $stmt->execute([$message_id]);
        $message = $stmt->fetch();

        if (!$message) {
            http_response_code(404);
            echo json_encode(['error' => 'الرسالة غير موجودة']);
            exit;
        }

        $is_admin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
        if ($message['user_id'] != $_SESSION['user_id'] && !$is_admin) {
            http_response_code(403);
            echo json_encode(['error' => 'لا تملك صلاحية حذف هذه الرسالة']);
            exit;
        }

        // Delete message
        $stmt = $pdo->prepare("DELETE FROM chat_messages WHERE id = ?");
        $stmt->execute([$message_id]);

        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'خطأ في قاعدة البيانات']);
    }
}
?>
