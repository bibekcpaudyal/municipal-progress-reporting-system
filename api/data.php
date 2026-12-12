<?php
require_once __DIR__ . '/../config/db.php';
startSecureSession();
header('Content-Type: application/json; charset=utf-8');

$currentUser = isset($_SESSION['user']) ? $_SESSION['user'] : null;
if (!$currentUser) {
    http_response_code(401);
    echo json_encode(array('success' => false, 'message' => 'कृपया पहिले लगइन गर्नुहोस्।'));
    exit;
}

function requireAdminRole($user) {
    if (!$user || !isset($user['role']) || $user['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(array('success' => false, 'message' => 'यो कार्य गर्न प्रशासक (Admin) अधिकार आवश्यक छ।'));
        exit;
    }
}

$pdo = getDBConnection();
$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
$action = isset($_GET['action']) ? $_GET['action'] : 'init';

if ($method === 'GET' && $action === 'init') {
    $isBranch = ($currentUser['role'] === 'branch');

    $branches = $pdo->query("SELECT * FROM branches ORDER BY id ASC")->fetchAll();
    $fiscalYears = $pdo->query("SELECT * FROM fiscal_years ORDER BY id DESC")->fetchAll();
    $periods = $pdo->query("SELECT * FROM periods ORDER BY id ASC")->fetchAll();

    // Admin sees all users (without password hashes); branch users do not receive user list
    if ($isBranch) {
        $users = array();
        $stmtAlerts = $pdo->prepare("SELECT * FROM alerts WHERE target_branch_id = 'ALL' OR target_branch_id = ? ORDER BY id DESC");
        $stmtAlerts->execute(array((string)$currentUser['branch_id']));
        $alerts = $stmtAlerts->fetchAll();
    } else {
        $users = $pdo->query("SELECT id, username, name, role, branch_id, status, created_date FROM users ORDER BY id ASC")->fetchAll();
        $alerts = $pdo->query("SELECT * FROM alerts ORDER BY id DESC")->fetchAll();
    }

    // Decode JSON strings in templates
    $templatesRaw = $pdo->query("SELECT * FROM templates")->fetchAll();
    $templates = array();
    foreach ($templatesRaw as $t) {
        $templates[$t['branch_id']] = is_string($t['schema_json']) ? json_decode($t['schema_json'], true) : $t['schema_json'];
    }

    // Role-based Submission Records Isolation
    if ($isBranch) {
        $stmtSub = $pdo->prepare("SELECT * FROM submissions WHERE branch_id = ? ORDER BY id DESC");
        $stmtSub->execute(array($currentUser['branch_id']));
        $submissionsRaw = $stmtSub->fetchAll();
    } else {
        $submissionsRaw = $pdo->query("SELECT * FROM submissions ORDER BY id DESC")->fetchAll();
    }

    $submissions = array();
    foreach ($submissionsRaw as $s) {
        $s['template_data'] = is_string($s['template_data']) ? json_decode($s['template_data'], true) : $s['template_data'];
        if (!is_array($s['template_data'])) $s['template_data'] = array();
        $s['custom_tables'] = (isset($s['custom_tables']) && is_string($s['custom_tables'])) ? json_decode($s['custom_tables'], true) : (isset($s['custom_tables']) && is_array($s['custom_tables']) ? $s['custom_tables'] : array());
        if (!is_array($s['custom_tables'])) $s['custom_tables'] = array();
        $s['entry_mode'] = !empty($s['entry_mode']) ? $s['entry_mode'] : 'template';
        $submissions[] = $s;
    }

    echo json_encode(array(
        'success'     => true,
        'currentUser' => $currentUser,
        'branches'    => $branches,
        'users'       => $users,
        'fiscalYears' => $fiscalYears,
        'periods'     => $periods,
        'templates'   => $templates,
        'alerts'      => $alerts,
        'submissions' => $submissions
    ));
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = array();
    }

    // Submission Handling (Independent Modules: 'template' vs 'freewriting')
    if ($action === 'save_submission') {
        $id = isset($input['id']) ? $input['id'] : null;

        // Server-enforced branch & active FY/Period lock for branch users
        if ($currentUser['role'] === 'branch') {
            $branch_id = $currentUser['branch_id'];
            $stmtBr = $pdo->prepare("SELECT name FROM branches WHERE id = ? LIMIT 1");
            $stmtBr->execute(array($branch_id));
            $brRow = $stmtBr->fetch();
            $branch_name = $brRow ? $brRow['name'] : '';

            $activeFy = $pdo->query("SELECT id, title FROM fiscal_years WHERE is_current = 1 LIMIT 1")->fetch();
            $activeP = $pdo->query("SELECT id, title FROM periods WHERE is_current = 1 LIMIT 1")->fetch();
            if (!$activeFy || !$activeP) {
                echo json_encode(array('success' => false, 'message' => 'सक्रिय आर्थिक वर्ष वा प्रतिवेदन अवधि तोकिएको छैन।'));
                exit;
            }
            $fiscal_year_id = $activeFy['id'];
            $fiscal_year_title = $activeFy['title'];
            $period_id = $activeP['id'];
            $period_title = $activeP['title'];
        } else {
            $branch_id = isset($input['branch_id']) ? $input['branch_id'] : 0;
            $branch_name = isset($input['branch_name']) ? $input['branch_name'] : '';
            $fiscal_year_id = isset($input['fiscal_year_id']) ? $input['fiscal_year_id'] : 0;
            $fiscal_year_title = isset($input['fiscal_year_title']) ? $input['fiscal_year_title'] : '';
            $period_id = isset($input['period_id']) ? $input['period_id'] : 0;
            $period_title = isset($input['period_title']) ? $input['period_title'] : '';
        }

        $entry_mode = (isset($input['entry_mode']) && $input['entry_mode'] === 'freewriting') ? 'freewriting' : 'template';
        $status = (isset($input['status']) && $input['status'] === 'Submitted') ? 'Submitted' : 'Draft';
        $submitted_at = $status === 'Submitted' ? date('Y-m-d H:i') : null;
        $rows = isset($input['template_data']) && is_array($input['template_data']) ? $input['template_data'] : array();
        $free_writing_text = isset($input['free_writing_text']) ? $input['free_writing_text'] : '';
        $custom_tables = isset($input['custom_tables']) && is_array($input['custom_tables']) ? $input['custom_tables'] : array();

        // Strict Server-Side Validation per Independent Module on Final Submit
        if ($status === 'Submitted') {
            if ($entry_mode === 'template') {
                $stmtTpl = $pdo->prepare("SELECT schema_json FROM templates WHERE branch_id = ? LIMIT 1");
                $stmtTpl->execute(array((string)$branch_id));
                $tplRow = $stmtTpl->fetch();
                if (!$tplRow) {
                    $stmtTplDef = $pdo->prepare("SELECT schema_json FROM templates WHERE branch_id = 'default' LIMIT 1");
                    $stmtTplDef->execute();
                    $tplRow = $stmtTplDef->fetch();
                }

                $schema = ($tplRow && !empty($tplRow['schema_json'])) ? json_decode($tplRow['schema_json'], true) : array();
                $requiredCols = array();
                if (is_array($schema)) {
                    foreach ($schema as $col) {
                        $colKey = isset($col['key']) ? $col['key'] : '';
                        $isReadOnly = !empty($col['readOnly']);
                        if (!empty($col['required']) && $colKey !== 'sn' && !$isReadOnly) {
                            $requiredCols[] = $col;
                        }
                    }
                }

                if (count($requiredCols) > 0) {
                    if (count($rows) === 0) {
                        echo json_encode(array(
                            'success' => false,
                            'message' => 'अन्तिम पेस गर्न कम्तिमा १ हरफमा अनिवार्य (*) विवरण प्रविष्टि गर्नुपर्छ।'
                        ));
                        exit;
                    }

                    $missingList = array();
                    foreach ($rows as $rIdx => $row) {
                        $missingInRow = array();
                        foreach ($requiredCols as $col) {
                            $k = $col['key'];
                            $val = (is_array($row) && array_key_exists($k, $row)) ? $row[$k] : '';
                            if ($val === null || trim((string)$val) === '') {
                                $missingInRow[] = isset($col['label']) ? $col['label'] : $k;
                            }
                        }
                        if (count($missingInRow) > 0) {
                            $missingList[] = 'हरफ ' . ($rIdx + 1) . ' (' . implode(', ', $missingInRow) . ')';
                        }
                    }

                    if (count($missingList) > 0) {
                        echo json_encode(array(
                            'success' => false,
                            'message' => 'अनिवार्य (*) स्तम्भ खाली भएकोले पेस गर्न मिलेन: ' . implode(' | ', $missingList),
                            'missing' => $missingList
                        ));
                        exit;
                    }
                }
            } else {
                $hasText = trim((string)$free_writing_text) !== '';
                $hasTableContent = false;
                foreach ($custom_tables as $tbl) {
                    if (isset($tbl['rows']) && is_array($tbl['rows'])) {
                        foreach ($tbl['rows'] as $tRow) {
                            if (is_array($tRow)) {
                                foreach ($tRow as $cellVal) {
                                    if ($cellVal !== null && trim((string)$cellVal) !== '') {
                                        $hasTableContent = true;
                                        break 3;
                                    }
                                }
                            }
                        }
                    }
                }

                if (!$hasText && !$hasTableContent) {
                    echo json_encode(array(
                        'success' => false,
                        'message' => 'खुला प्रतिवेदन पेस गर्न कृपया खुला लेखन बक्समा विवरण लेख्नुहोस् वा आफ्नै तालिकामा डाटा भर्नुहोस्।'
                    ));
                    exit;
                }
            }
        }

        $template_data_json = json_encode($entry_mode === 'template' ? $rows : array());
        $free_text_save = $entry_mode === 'freewriting' ? $free_writing_text : '';
        $custom_tables_json = json_encode($entry_mode === 'freewriting' ? $custom_tables : array());
        $is_edit = !empty($input['is_edit']);

        // Enforce: Only ONE submitted report per (branch_id, fiscal_year_id, period_id) across BOTH modes
        $stmtSubmitted = $pdo->prepare("SELECT id, entry_mode FROM submissions WHERE branch_id = ? AND fiscal_year_id = ? AND period_id = ? AND status = 'Submitted' ORDER BY id DESC LIMIT 1");
        $stmtSubmitted->execute(array($branch_id, $fiscal_year_id, $period_id));
        $existingSubmitted = $stmtSubmitted->fetch();

        if ($existingSubmitted) {
            if ($is_edit && $id && (string)$id === (string)$existingSubmitted['id']) {
                $stmt = $pdo->prepare("UPDATE submissions SET entry_mode = ?, status = 'Submitted', submitted_at = ?, template_data = ?, free_writing_text = ?, custom_tables = ? WHERE id = ? AND branch_id = ?");
                $stmt->execute(array($entry_mode, $submitted_at, $template_data_json, $free_text_save, $custom_tables_json, $existingSubmitted['id'], $branch_id));
                echo json_encode(array('success' => true, 'updated' => true, 'message' => 'पेस गरिएको प्रतिवेदन सफलतापूर्वक अद्यावधिक गरियो।'));
                exit;
            } else {
                echo json_encode(array(
                    'success' => false,
                    'already_submitted' => true,
                    'message' => 'यस आर्थिक वर्ष र प्रतिवेदन अवधिको रिपोर्ट पहिले नै पेस भइसकेको छ। एउटै अवधिको रिपोर्ट एक पटक मात्र पेस गर्न मिल्छ; परिवर्तन गर्नुपरेमा पेस भएको विवरण सम्पादन (Edit) गर्नुहोस्।'
                ));
                exit;
            }
        }

        // No submitted report yet: update active Draft or insert new
        $stmtCheck = $pdo->prepare("SELECT id FROM submissions WHERE branch_id = ? AND fiscal_year_id = ? AND period_id = ? AND COALESCE(entry_mode, 'template') = ? AND status = 'Draft' ORDER BY id DESC LIMIT 1");
        $stmtCheck->execute(array($branch_id, $fiscal_year_id, $period_id, $entry_mode));
        $existing = $stmtCheck->fetch();

        if ($existing) {
            $stmt = $pdo->prepare("UPDATE submissions SET entry_mode = ?, status = ?, submitted_at = ?, template_data = ?, free_writing_text = ?, custom_tables = ? WHERE id = ?");
            $stmt->execute(array($entry_mode, $status, $submitted_at, $template_data_json, $free_text_save, $custom_tables_json, $existing['id']));
        } else {
            $stmt = $pdo->prepare("INSERT INTO submissions (branch_id, branch_name, fiscal_year_id, fiscal_year_title, period_id, period_title, entry_mode, status, submitted_at, template_data, free_writing_text, custom_tables) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute(array($branch_id, $branch_name, $fiscal_year_id, $fiscal_year_title, $period_id, $period_title, $entry_mode, $status, $submitted_at, $template_data_json, $free_text_save, $custom_tables_json));
        }

        if ($status === 'Submitted') {
            $stmtClean = $pdo->prepare("DELETE FROM submissions WHERE branch_id = ? AND fiscal_year_id = ? AND period_id = ? AND status = 'Draft'");
            $stmtClean->execute(array($branch_id, $fiscal_year_id, $period_id));
        }

        echo json_encode(array('success' => true, 'message' => 'प्रगति विवरण सफलतापूर्वक सुरक्षित गरियो।'));
        exit;
    }

    // All actions below require Admin role
    requireAdminRole($currentUser);

    // Branch CRUD Operations
    if ($action === 'save_branch') {
        $id = isset($input['id']) ? $input['id'] : null;
        $code = trim($input['code']);
        $name = trim($input['name']);
        $head = isset($input['head']) ? trim($input['head']) : '';
        $phone = isset($input['phone']) ? trim($input['phone']) : '';
        $email = isset($input['email']) ? trim($input['email']) : '';
        $status = isset($input['status']) ? $input['status'] : 'Active';

        if ($id) {
            $stmt = $pdo->prepare("UPDATE branches SET code = ?, name = ?, head = ?, phone = ?, email = ?, status = ? WHERE id = ?");
            $stmt->execute(array($code, $name, $head, $phone, $email, $status, $id));
        } else {
            $stmt = $pdo->prepare("INSERT INTO branches (code, name, head, phone, email, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute(array($code, $name, $head, $phone, $email, $status));
        }
        echo json_encode(array('success' => true));
        exit;
    }

    if ($action === 'delete_branch') {
        $id = $input['id'];
        $stmt = $pdo->prepare("DELETE FROM branches WHERE id = ?");
        $stmt->execute(array($id));
        echo json_encode(array('success' => true));
        exit;
    }

    // Fiscal Year CRUD & Active Status Operations
    if ($action === 'save_fiscal_year') {
        $id = isset($input['id']) ? $input['id'] : null;
        $title = trim($input['title']);
        if ($id) {
            $stmt = $pdo->prepare("UPDATE fiscal_years SET title = ? WHERE id = ?");
            $stmt->execute(array($title, $id));
        } else {
            $stmt = $pdo->prepare("INSERT INTO fiscal_years (title, is_current, status) VALUES (?, 0, 'Inactive')");
            $stmt->execute(array($title));
        }
        echo json_encode(array('success' => true));
        exit;
    }

    if ($action === 'toggle_active_fy') {
        $id = $input['id'];
        $pdo->exec("UPDATE fiscal_years SET is_current = 0, status = 'Inactive'");
        $stmt = $pdo->prepare("UPDATE fiscal_years SET is_current = 1, status = 'Active' WHERE id = ?");
        $stmt->execute(array($id));
        echo json_encode(array('success' => true));
        exit;
    }

    if ($action === 'delete_fiscal_year') {
        $id = $input['id'];
        $stmt = $pdo->prepare("DELETE FROM fiscal_years WHERE id = ?");
        $stmt->execute(array($id));
        echo json_encode(array('success' => true));
        exit;
    }

    // Period CRUD & Active Status Operations
    if ($action === 'save_period') {
        $id = isset($input['id']) ? $input['id'] : null;
        $title = trim($input['title']);
        $type = trim($input['type']);
        $deadline = isset($input['deadline']) ? trim($input['deadline']) : '';

        if ($id) {
            $stmt = $pdo->prepare("UPDATE periods SET title = ?, type = ?, deadline = ? WHERE id = ?");
            $stmt->execute(array($title, $type, $deadline, $id));
        } else {
            $stmt = $pdo->prepare("INSERT INTO periods (title, type, is_current, deadline, status) VALUES (?, ?, 0, ?, 'Inactive')");
            $stmt->execute(array($title, $type, $deadline));
        }
        echo json_encode(array('success' => true));
        exit;
    }

    if ($action === 'toggle_active_period') {
        $id = $input['id'];
        $pdo->exec("UPDATE periods SET is_current = 0, status = 'Inactive'");
        $stmt = $pdo->prepare("UPDATE periods SET is_current = 1, status = 'Active' WHERE id = ?");
        $stmt->execute(array($id));
        echo json_encode(array('success' => true));
        exit;
    }

    if ($action === 'delete_period') {
        $id = $input['id'];
        $stmt = $pdo->prepare("DELETE FROM periods WHERE id = ?");
        $stmt->execute(array($id));
        echo json_encode(array('success' => true));
        exit;
    }

    // Template Schema Operation
    if ($action === 'save_template') {
        $branch_id = (string)$input['branch_id'];
        $schema_json = json_encode($input['schema']);

        $stmtCheck = $pdo->prepare("SELECT id FROM templates WHERE branch_id = ?");
        $stmtCheck->execute(array($branch_id));
        if ($stmtCheck->fetch()) {
            $stmt = $pdo->prepare("UPDATE templates SET schema_json = ? WHERE branch_id = ?");
            $stmt->execute(array($schema_json, $branch_id));
        } else {
            $stmt = $pdo->prepare("INSERT INTO templates (branch_id, schema_json) VALUES (?, ?)");
            $stmt->execute(array($branch_id, $schema_json));
        }
        echo json_encode(array('success' => true));
        exit;
    }

    // Alerts Operation
    if ($action === 'save_alert') {
        $title = trim($input['title']);
        $message = trim($input['message']);
        $priority = isset($input['priority']) ? $input['priority'] : 'Urgent';
        $target_branch_id = isset($input['target_branch_id']) ? (string)$input['target_branch_id'] : 'ALL';
        $sender = isset($input['sender']) ? trim($input['sender']) : 'गाउँ कार्यपालिकाको कार्यालय (Admin)';
        $date = date('Y/m/d');

        $stmt = $pdo->prepare("INSERT INTO alerts (title, message, priority, target_branch_id, sender, date) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute(array($title, $message, $priority, $target_branch_id, $sender, $date));
        echo json_encode(array('success' => true));
        exit;
    }

    // User Operations (Hashed Passwords + Duplicate Username Check)
    if ($action === 'save_user') {
        $username = isset($input['username']) ? trim($input['username']) : '';
        $rawPassword = isset($input['password']) ? (string)$input['password'] : '';
        $name = isset($input['name']) ? trim($input['name']) : '';
        $role = (isset($input['role']) && $input['role'] === 'admin') ? 'admin' : 'branch';
        $branch_id = ($role === 'admin') ? null : (isset($input['branch_id']) && $input['branch_id'] !== '' ? $input['branch_id'] : null);
        $created_date = date('Y-m-d');

        if ($username === '' || $name === '' || strlen($rawPassword) < 6) {
            echo json_encode(array('success' => false, 'message' => 'युजरनेम, पूरा नाम र कम्तिमा ६ अक्षरको पासवर्ड अनिवार्य छ।'));
            exit;
        }

        $stmtExists = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $stmtExists->execute(array($username));
        if ($stmtExists->fetch()) {
            echo json_encode(array('success' => false, 'message' => 'यो युजरनेम पहिले नै प्रयोगमा छ। कृपया अर्को युजरनेम रोज्नुहोस्।'));
            exit;
        }

        $passwordHash = hashUserPassword($rawPassword);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, name, role, branch_id, status, created_date) VALUES (?, ?, ?, ?, ?, 'Active', ?)");
        $stmt->execute(array($username, $passwordHash, $name, $role, $branch_id, $created_date));
        echo json_encode(array('success' => true));
        exit;
    }
}

http_response_code(400);
echo json_encode(array('success' => false, 'message' => 'Invalid request.'));
