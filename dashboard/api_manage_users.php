<?php
require_once '../init.php';
require_once '../db.php';

header('Content-Type: application/json');

// Security check: Only admins
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? '';
$response = ['status' => 'error', 'message' => 'Invalid action'];

try {
    if ($action === 'list_new_users') {
        // Fetch last 8 users (role != 'admin' to act as "new users" mostly, or just all users ordered by id desc)
        // User requested "8 users saved separately", usually implies latest registrations.
        // Assuming ID auto-increment corresponds to time.
        $stmt = $pdo->prepare("SELECT id, username, email, role FROM users ORDER BY id DESC LIMIT 8");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $response = ['status' => 'success', 'data' => $users];
        
    } elseif ($action === 'list_admins') {
        $stmt = $pdo->prepare("SELECT id, username, email, role FROM users WHERE role = 'admin' ORDER BY id DESC");
        $stmt->execute();
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $response = ['status' => 'success', 'data' => $admins];
        
    } elseif ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = $_POST['id'] ?? 0;
        
        // Prevent deleting self
        if ($id == $_SESSION['user_id']) {
            throw new Exception("لا يمكنك حذف حسابك الحالي.");
        }
        
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $response = ['status' => 'success', 'message' => 'تم حذف المستخدم بنجاح'];
        
    } elseif ($action === 'get_user') {
        $id = $_GET['id'] ?? 0;
        $stmt = $pdo->prepare("SELECT id, username, email, role FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            $response = ['status' => 'success', 'data' => $user];
        } else {
            $response = ['status' => 'error', 'message' => 'المستخدم غير موجود'];
        }
        
    } elseif ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = $_POST['id'] ?? 0;
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'user';
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($email)) {
            throw new Exception("جميع الحقول مطلوبة");
        }
        
        // Basic unique check excluding current user
        $stmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $stmt->execute([$username, $email, $id]);
        if ($stmt->rowCount() > 0) {
            throw new Exception("اسم المستخدم أو البريد الإلكتروني مستخدم بالفعل");
        }
        
        if (!empty($password)) {
            // Update with password
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, role = ?, password = ? WHERE id = ?");
            $stmt->execute([$username, $email, $role, $hashed, $id]);
        } else {
            // Update without password
            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, role = ? WHERE id = ?");
            $stmt->execute([$username, $email, $role, $id]);
        }
        
        $response = ['status' => 'success', 'message' => 'تم تحديث بيانات المستخدم بنجاح'];
    }
} catch (Exception $e) {
    $response = ['status' => 'error', 'message' => $e->getMessage()];
}

echo json_encode($response);
