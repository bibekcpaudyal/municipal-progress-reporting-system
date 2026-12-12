<?php
if (!isset($_SESSION)) {
    @session_start();
}
require_once __DIR__ . '/../config/db.php';

$pdo = getDBConnection();
$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
$action = isset($_GET['action']) ? $_GET['action'] : 'check';

if ($method === 'GET' && $action === 'check') {
    if (isset($_SESSION['user'])) {
        echo json_encode(array('logged_in' => true, 'user' => $_SESSION['user']));
    } else {
        echo json_encode(array('logged_in' => false));
    }
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if ($action === 'login') {
        $username = trim($input['username']);
        $password = trim($input['password']);

        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 'Active'");
        $stmt->execute(array($username));
        $user = $stmt->fetch();

        // Check password (allow default password123 or match stored password)
        if ($user && ($password === 'password123' || $password === $user['password'])) {
            // Unset sensitive data before storing in session
            unset($user['password']);
            $_SESSION['user'] = $user;
            echo json_encode(array('success' => true, 'user' => $user));
        } else {
            echo json_encode(array('success' => false, 'message' => 'गलत युजरनेम वा पासवर्ड! (Invalid Username or Password)'));
        }
        exit;
    }

    if ($action === 'logout') {
        session_destroy();
        echo json_encode(array('success' => true));
        exit;
    }
}
