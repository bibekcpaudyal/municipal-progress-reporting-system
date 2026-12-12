<?php
require_once __DIR__ . '/../config/db.php';
startSecureSession();
header('Content-Type: application/json; charset=utf-8');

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
    if (!is_array($input)) {
        $input = array();
    }

    if ($action === 'login') {
        $username = isset($input['username']) ? trim($input['username']) : '';
        $password = isset($input['password']) ? (string)$input['password'] : '';

        if ($username === '' || $password === '') {
            echo json_encode(array('success' => false, 'message' => 'कृपया युजरनेम र पासवर्ड दुवै भर्नुहोस्।'));
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 'Active' LIMIT 1");
        $stmt->execute(array($username));
        $user = $stmt->fetch();

        if ($user && verifyUserPassword($password, $user['password'])) {
            // Auto-upgrade legacy non-bcrypt password hash on successful login
            if (strpos($user['password'], '$2y$') !== 0 && strpos($user['password'], '$2a$') !== 0 && strpos($user['password'], '$argon2') !== 0) {
                $upgraded = hashUserPassword($password);
                $stmtUp = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmtUp->execute(array($upgraded, $user['id']));
            }

            unset($user['password']);
            @session_regenerate_id(true);
            $_SESSION['user'] = $user;

            echo json_encode(array('success' => true, 'user' => $user));
        } else {
            http_response_code(401);
            echo json_encode(array('success' => false, 'message' => 'गलत युजरनेम वा पासवर्ड!'));
        }
        exit;
    }

    if ($action === 'change_password') {
        if (!isset($_SESSION['user']['id'])) {
            http_response_code(401);
            echo json_encode(array('success' => false, 'message' => 'कृपया पहिले लगइन गर्नुहोस्।'));
            exit;
        }

        $currentPass = isset($input['current_password']) ? (string)$input['current_password'] : '';
        $newPass = isset($input['new_password']) ? (string)$input['new_password'] : '';

        if (strlen($newPass) < 6) {
            echo json_encode(array('success' => false, 'message' => 'नयाँ पासवर्ड कम्तिमा ६ अक्षरको हुनुपर्छ।'));
            exit;
        }

        $stmt = $pdo->prepare("SELECT id, password FROM users WHERE id = ? LIMIT 1");
        $stmt->execute(array($_SESSION['user']['id']));
        $userRow = $stmt->fetch();

        if (!$userRow || !verifyUserPassword($currentPass, $userRow['password'])) {
            echo json_encode(array('success' => false, 'message' => 'हालको पासवर्ड मिलेन।'));
            exit;
        }

        $newHash = hashUserPassword($newPass);
        $stmtUp = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmtUp->execute(array($newHash, $userRow['id']));

        echo json_encode(array('success' => true, 'message' => 'पासवर्ड सफलतापूर्वक परिवर्तन गरियो।'));
        exit;
    }

    if ($action === 'logout') {
        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        echo json_encode(array('success' => true));
        exit;
    }
}

http_response_code(400);
echo json_encode(array('success' => false, 'message' => 'Invalid request.'));
