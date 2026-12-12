<?php
// Centralized Production-Ready Database Connection & Session Helper

function startSecureSession() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

    if (PHP_VERSION_ID >= 70300) {
        @session_set_cookie_params(array(
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax'
        ));
    } else {
        @session_set_cookie_params(0, '/; samesite=Lax', '', $isHttps, true);
    }
    @session_start();
}

function getAppConfig() {
    static $cfg = null;
    if ($cfg !== null) {
        return $cfg;
    }

    // Defaults for local XAMPP development
    $cfg = array(
        'app_env'   => getenv('APP_ENV') ?: 'development',
        'db_host'   => getenv('DB_HOST') ?: '127.0.0.1',
        'db_port'   => getenv('DB_PORT') ?: '3306',
        'db_name'   => getenv('DB_NAME') ?: 'mprs_db',
        'db_user'   => getenv('DB_USER') ?: 'root',
        'db_pass'   => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
        'auto_seed' => true
    );

    // Override with untracked config/local.php (used on cPanel / Live Server)
    $localFile = __DIR__ . '/local.php';
    if (file_exists($localFile)) {
        $localCfg = include $localFile;
        if (is_array($localCfg)) {
            $cfg = array_merge($cfg, $localCfg);
        }
    }

    return $cfg;
}

function hashUserPassword($plainPassword) {
    if (function_exists('password_hash')) {
        return password_hash($plainPassword, PASSWORD_DEFAULT);
    }
    return hash('sha256', $plainPassword);
}

function verifyUserPassword($plainPassword, $storedHash) {
    if (function_exists('password_verify') && (strpos($storedHash, '$2y$') === 0 || strpos($storedHash, '$2a$') === 0 || strpos($storedHash, '$argon2') === 0)) {
        return password_verify($plainPassword, $storedHash);
    }
    // Legacy plaintext or sha256 fallback (auto-upgraded on successful login)
    if (strlen($storedHash) === 64 && ctype_xdigit($storedHash)) {
        return hash_equals($storedHash, hash('sha256', $plainPassword));
    }
    return hash_equals((string)$storedHash, (string)$plainPassword);
}

function getDBConnection() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $cfg = getAppConfig();
    $isProd = ($cfg['app_env'] === 'production');
    $db_host = $cfg['db_host'];
    $db_port = $cfg['db_port'];
    $db_name = $cfg['db_name'];
    $db_user = $cfg['db_user'];
    $db_pass = $cfg['db_pass'];

    $pdoOptions = array(
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false
    );

    try {
        // Connect directly to target database (works on cPanel/Shared Hosting without CREATE DATABASE privilege)
        $dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4";
        $pdo = new PDO($dsn, $db_user, $db_pass, $pdoOptions);
    } catch (PDOException $e) {
        // On local development, auto-create the database if it doesn't exist yet (SQLSTATE 1049)
        if (!$isProd) {
            try {
                $dsnNoDb = "mysql:host=$db_host;port=$db_port;charset=utf8mb4";
                $tempPdo = new PDO($dsnNoDb, $db_user, $db_pass, $pdoOptions);
                $safeDbName = str_replace('`', '', $db_name);
                $tempPdo->exec("CREATE DATABASE IF NOT EXISTS `$safeDbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $tempPdo->exec("USE `$safeDbName`");
                $pdo = $tempPdo;
            } catch (PDOException $e2) {
                // Development-only SQLite fallback
                $sqlite_file = __DIR__ . '/mprs_db.sqlite';
                $pdo = new PDO("sqlite:" . $sqlite_file, null, null, $pdoOptions);
            }
        } else {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array(
                'success' => false,
                'message' => 'डाटाबेस कनेक्सन असफल भयो। कृपया config/local.php जाँच गर्नुहोस्।'
            ));
            exit;
        }
    }

    initDatabaseSchema($pdo, !empty($cfg['auto_seed']));

    return $pdo;
}

function initDatabaseSchema($pdo, $autoSeed = true) {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $autoInc = $driver === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
    $jsonType = 'LONGTEXT';

    $pdo->exec("CREATE TABLE IF NOT EXISTS fiscal_years (
        id $autoInc,
        title VARCHAR(50) NOT NULL,
        is_current TINYINT(1) DEFAULT 0,
        status VARCHAR(20) DEFAULT 'Active'
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS periods (
        id $autoInc,
        title VARCHAR(100) NOT NULL,
        type VARCHAR(50) NOT NULL,
        is_current TINYINT(1) DEFAULT 0,
        deadline VARCHAR(50),
        status VARCHAR(20) DEFAULT 'Active'
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS branches (
        id $autoInc,
        code VARCHAR(20) NOT NULL,
        name VARCHAR(150) NOT NULL,
        head VARCHAR(100),
        phone VARCHAR(30),
        email VARCHAR(100),
        status VARCHAR(20) DEFAULT 'Active'
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id $autoInc,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        name VARCHAR(100) NOT NULL,
        role VARCHAR(20) NOT NULL,
        branch_id INT NULL,
        status VARCHAR(20) DEFAULT 'Active',
        created_date VARCHAR(20)
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS templates (
        id $autoInc,
        branch_id VARCHAR(50) NOT NULL,
        schema_json $jsonType NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS alerts (
        id $autoInc,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        priority VARCHAR(20) DEFAULT 'Urgent',
        target_branch_id VARCHAR(50) DEFAULT 'ALL',
        sender VARCHAR(100) NOT NULL,
        date VARCHAR(30) NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS submissions (
        id $autoInc,
        branch_id INT NOT NULL,
        branch_name VARCHAR(150) NOT NULL,
        fiscal_year_id INT NOT NULL,
        fiscal_year_title VARCHAR(50) NOT NULL,
        period_id INT NOT NULL,
        period_title VARCHAR(100) NOT NULL,
        entry_mode VARCHAR(30) DEFAULT 'template',
        status VARCHAR(20) DEFAULT 'Draft',
        submitted_at VARCHAR(50) NULL,
        template_data $jsonType,
        free_writing_text TEXT,
        custom_tables $jsonType
    )");

    // Safe auto-migration for existing databases missing entry_mode or custom_tables
    $existingCols = array();
    if ($driver === 'sqlite') {
        $colsRaw = $pdo->query("PRAGMA table_info(submissions)")->fetchAll();
        foreach ($colsRaw as $c) {
            $existingCols[] = $c['name'];
        }
    } else {
        $colsRaw = $pdo->query("SHOW COLUMNS FROM submissions")->fetchAll();
        foreach ($colsRaw as $c) {
            $existingCols[] = $c['Field'];
        }
    }
    if (!in_array('entry_mode', $existingCols)) {
        $pdo->exec("ALTER TABLE submissions ADD COLUMN entry_mode VARCHAR(30) DEFAULT 'template'");
    }
    if (!in_array('custom_tables', $existingCols)) {
        $pdo->exec("ALTER TABLE submissions ADD COLUMN custom_tables $jsonType");
    }

    if ($autoSeed) {
        seedInitialData($pdo);
    }
}

function seedInitialData($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM branches");
    $row = $stmt->fetch();
    if ($row['cnt'] > 0) return; // Already seeded

    // Seed Fiscal Years (2083/084 Active)
    $pdo->exec("INSERT INTO fiscal_years (title, is_current, status) VALUES 
        ('२०८३/०८४', 1, 'Active'),
        ('२०८२/०८३', 0, 'Inactive')");

    // Seed Periods (पहिलो चौमासिक Active)
    $pdo->exec("INSERT INTO periods (title, type, is_current, deadline, status) VALUES 
        ('पहिलो चौमासिक (साउन - कात्तिक)', '४ महिने (चौमासिक)', 1, '२०८३/०७/३०', 'Active'),
        ('दोस्रो चौमासिक (मंसिर - फागुन)', '४ महिने (चौमासिक)', 0, '२०८३/११/३०', 'Inactive'),
        ('तेस्रो चौमासिक (चैत - असार)', '४ महिने (चौमासिक)', 0, '२०८४/०३/३०', 'Inactive'),
        ('वार्षिक समग्र प्रगति', '१ वर्ष (वार्षिक)', 0, '२०८४/०४/१५', 'Inactive')");

    // Seed Branches (6 Official Branches)
    $pdo->exec("INSERT INTO branches (code, name, head, phone, email, status) VALUES 
        ('EDU', 'शिक्षा, युवा तथा खेलकुद शाखा', 'रामबहादुर श्रेष्ठ', '९८४१२३४५६७', 'edu@sandakpur.gov.np', 'Active'),
        ('HLT', 'स्वास्थ्य शाखा', 'डा. अनिता थापा', '९८५१२३४५६८', 'health@sandakpur.gov.np', 'Active'),
        ('AGR', 'कृषि तथा पशु विकास शाखा', 'सुरेश खड्का', '९८६१२३४५६९', 'agri@sandakpur.gov.np', 'Active'),
        ('INF', 'भौतिक पूर्वाधार विकास शाखा', 'इन्जिनियर विकास शर्मा', '९८०१२३४५७०', 'infra@sandakpur.gov.np', 'Active'),
        ('ADM', 'योजना, अनुगमन तथा प्रशासन शाखा', 'गोपाल पौडेल', '९८११२३४५७१', 'admin@sandakpur.gov.np', 'Active'),
        ('SOC', 'महिला, बालबालिका तथा जेष्ठ नागरिक शाखा', 'सुनिता राई', '९८२१२३४५७२', 'social@sandakpur.gov.np', 'Active')");

    // Seed Users with Secure Bcrypt Password Hashes (Initial default password: ChangeMe@2083 — change immediately after login!)
    $defaultAdminHash = hashUserPassword('Admin@2083');
    $defaultBranchHash = hashUserPassword('Branch@2083');

    $stmtU = $pdo->prepare("INSERT INTO users (username, password, name, role, branch_id, status, created_date) VALUES (?, ?, ?, ?, ?, 'Active', ?)");
    $seedUsers = array(
        array('admin',        $defaultAdminHash,  'मुख्य प्रशासकीय अधिकृत (Admin)', 'admin',  null, '2083-04-01'),
        array('edu_user',     $defaultBranchHash, 'रामबहादुर श्रेष्ठ (शिक्षा शाखा)', 'branch', 1,    '2083-04-02'),
        array('health_user',  $defaultBranchHash, 'डा. अनिता थापा (स्वास्थ्य शाखा)', 'branch', 2,    '2083-04-02'),
        array('agri_user',    $defaultBranchHash, 'सुरेश खड्का (कृषि शाखा)', 'branch', 3,    '2083-04-02'),
        array('infra_user',   $defaultBranchHash, 'इन्जिनियर विकास शर्मा (पूर्वाधार शाखा)', 'branch', 4, '2083-04-02'),
        array('admin_branch', $defaultBranchHash, 'गोपाल पौडेल (योजना तथा प्रशासन शाखा)', 'branch', 5, '2083-04-02'),
        array('social_user',  $defaultBranchHash, 'सुनिता राई (महिला तथा सामाजिक शाखा)', 'branch', 6, '2083-04-02')
    );
    foreach ($seedUsers as $u) {
        $stmtU->execute($u);
    }

    // Seed Default Schema Template
    $defaultSchema = json_encode(array(
        array("key" => "sn", "label" => "क्र.सं.", "type" => "number", "readOnly" => true, "width" => "60px"),
        array("key" => "activity", "label" => "कार्यक्रम / क्रियाकलापको नाम", "type" => "text", "required" => true, "width" => "250px"),
        array("key" => "unit", "label" => "इकाई", "type" => "text", "required" => true, "width" => "90px"),
        array("key" => "targetPhysical", "label" => "वार्षिक लक्ष्य (भौतिक)", "type" => "number", "required" => false, "width" => "110px"),
        array("key" => "achievedPhysical", "label" => "हालसम्म हासिल प्रगति", "type" => "text", "required" => true, "width" => "130px"),
        array("key" => "expenditureRs", "label" => "खर्च रकम (रु.)", "type" => "currency", "required" => true, "width" => "140px"),
        array("key" => "remarks", "label" => "कैफियत / स्थिति", "type" => "text", "required" => false, "width" => "150px")
    ));

    $healthSchema = json_encode(array(
        array("key" => "sn", "label" => "क्र.सं.", "type" => "number", "readOnly" => true, "width" => "60px"),
        array("key" => "activity", "label" => "स्वास्थ्य कार्यक्रम/स्वास्थ्य सेवा नाम", "type" => "text", "required" => true, "width" => "250px"),
        array("key" => "unit", "label" => "इकाई (पटक/संख्या)", "type" => "text", "required" => true, "width" => "100px"),
        array("key" => "beneficiaries", "label" => "लाभान्वित जनसंख्या", "type" => "number", "required" => false, "width" => "120px"),
        array("key" => "targetPhysical", "label" => "लक्ष्य", "type" => "number", "required" => false, "width" => "100px"),
        array("key" => "achievedPhysical", "label" => "हासिल उपलब्धि", "type" => "text", "required" => true, "width" => "120px"),
        array("key" => "expenditureRs", "label" => "खर्च रकम (रु.)", "type" => "currency", "required" => true, "width" => "140px"),
        array("key" => "remarks", "label" => "स्वास्थ्य चौकी/कैफियत", "type" => "text", "required" => false, "width" => "150px")
    ));

    $stmtT = $pdo->prepare("INSERT INTO templates (branch_id, schema_json) VALUES (?, ?)");
    $stmtT->execute(array('default', $defaultSchema));
    $stmtT->execute(array('2', $healthSchema));

    // Seed Official Alert
    $pdo->exec("INSERT INTO alerts (title, message, priority, target_branch_id, sender, date) VALUES 
        ('आ.व. २०८३/०८४ पहिलो चौमासिक प्रगति प्रतिवेदन पेस सम्बन्धी सूचना', 'सन्दकपुर गाउँपालिकाका सम्पूर्ण विषयगत शाखाहरूले आ.व. २०८३/०८४ को पहिलो चौमासिक (साउन - कात्तिक) को भौतिक तथा वित्तीय प्रगति विवरण कार्तिक ३० गतेभित्र अनिवार्य रूपमा यस प्रणालीमार्फत पेस गर्नुहुन अनुरोध छ।', 'Urgent', 'ALL', 'गाउँ कार्यपालिकाको कार्यालय (Admin)', '२०८३/०७/१५')");

    // Seed Sample Submitted Reports for ALL 6 Branches (आ.व. २०८३/०८४ - पहिलो चौमासिक)
    $eduData = json_encode(array(
        array("sn" => 1, "activity" => "सामुदायिक विद्यालयहरूमा स्मार्ट बोर्ड तथा डिजिटल शिक्षण सामग्री वितरण", "unit" => "विद्यालय", "targetPhysical" => 12, "achievedPhysical" => "१० विद्यालयमा सम्पन्न", "expenditureRs" => 450000, "remarks" => "बाँकी २ विद्यालयमा जडान कार्य जारी"),
        array("sn" => 2, "activity" => "आधारभूत तह दिवा खाजा तथा छात्रवृत्ति वितरण कार्यक्रम", "unit" => "विद्यार्थी", "targetPhysical" => 1850, "achievedPhysical" => "१,८२० विद्यार्थी लाभान्वित", "expenditureRs" => 620000, "remarks" => "पहिलो चौमासिकको निकासा सम्पन्न"),
        array("sn" => 3, "activity" => "प्रधानाध्यापक तथा विषयगत शिक्षक क्षमता विकास कार्यशाला", "unit" => "पटक", "targetPhysical" => 2, "achievedPhysical" => "१ पटक सम्पन्न (६५ सहभागी)", "expenditureRs" => 145000, "remarks" => "सफलतापूर्वक सम्पन्न")
    ));

    $healthData = json_encode(array(
        array("sn" => 1, "activity" => "आधारभूत निःशुल्क औषधि खरिद तथा स्वास्थ्य चौकी आपूर्ति", "unit" => "पटक", "beneficiaries" => 5200, "targetPhysical" => 3, "achievedPhysical" => "पहिलो लट १००% आपूर्ति", "expenditureRs" => 480000, "remarks" => "सबै ५ वटै स्वास्थ्य चौकीमा उपलब्ध"),
        array("sn" => 2, "activity" => "नियमित खोप, गर्भवती जाँच तथा मातृशिशु पोषण शिविर", "unit" => "शिविर", "beneficiaries" => 1450, "targetPhysical" => 10, "achievedPhysical" => "५ शिविर सम्पन्न", "expenditureRs" => 210000, "remarks" => "सबै वडामा नियमित सञ्चालन"),
        array("sn" => 3, "activity" => "स्वास्थ्य चौकी प्रयोगशाला उपकरण मर्मत तथा रिएजेन्ट आपूर्ति", "unit" => "केन्द्र", "beneficiaries" => 2300, "targetPhysical" => 5, "achievedPhysical" => "४ केन्द्रमा सम्पन्न", "expenditureRs" => 175000, "remarks" => "नियमित सेवा सुचारु")
    ));

    $agriData = json_encode(array(
        array("sn" => 1, "activity" => "उन्नत जातको अलैँची, आलु तथा तरकारी बिउ ५०% अनुदान वितरण", "unit" => "कृषक समूह", "targetPhysical" => 25, "achievedPhysical" => "२० कृषक समूहलाई वितरण", "expenditureRs" => 380000, "remarks" => "रोपाइँ तथा अनुगमन जारी"),
        array("sn" => 2, "activity" => "पशु स्वास्थ्य शिविर तथा खोरेत/पीपीआर खोप अभियान", "unit" => "पशु संख्या", "targetPhysical" => 4000, "achievedPhysical" => "२,८५० पशुमा खोप सम्पन्न", "expenditureRs" => 195000, "remarks" => "वडा नं. १ देखि ५ सम्म सम्पन्न"),
        array("sn" => 3, "activity" => "कृषि यान्त्रिकरण (मिनिटिलर तथा स्प्रेयर) सहयोग कार्यक्रम", "unit" => "थान", "targetPhysical" => 15, "achievedPhysical" => "१२ थान वितरण सम्पन्न", "expenditureRs" => 420000, "remarks" => "लक्षित कृषकद्वारा प्रयोग सुरु")
    ));

    $infraData = json_encode(array(
        array("sn" => 1, "activity" => "माइपोखरी–सन्दकपुर ग्रामीण कृषि सडक स्तरोन्नति तथा ग्राभेल", "unit" => "कि.मी.", "targetPhysical" => 8, "achievedPhysical" => "३.५ कि.मी. स्तरोन्नति सम्पन्न", "expenditureRs" => 1850000, "remarks" => "वर्षातपछिको मर्मत तथा नाली निर्माण जारी"),
        array("sn" => 2, "activity" => "वडा नं. २ र ४ एकीकृत खानेपानी मर्मत तथा पाइप विस्तार आयोजना", "unit" => "योजना", "targetPhysical" => 4, "achievedPhysical" => "२ योजना सम्पन्न (१८० घरधुरी)", "expenditureRs" => 760000, "remarks" => "नियमित खानेपानी आपूर्ति सुरु"),
        array("sn" => 3, "activity" => "सामुदायिक भवन तथा झोलुङ्गे पुल मर्मत सम्भार कार्य", "unit" => "संख्या", "targetPhysical" => 3, "achievedPhysical" => "२ वटा मर्मत सम्पन्न", "expenditureRs" => 340000, "remarks" => "प्राविधिक मूल्याङ्कन सम्पन्न")
    ));

    $adminData = json_encode(array(
        array("sn" => 1, "activity" => "आ.व. २०८३/०८४ का योजना सम्झौता तथा उपभोक्ता समिति अभिमुखीकरण", "unit" => "योजना", "targetPhysical" => 85, "achievedPhysical" => "५४ योजना सम्झौता सम्पन्न", "expenditureRs" => 165000, "remarks" => "६३.५% योजना सम्झौता भइसकेको"),
        array("sn" => 2, "activity" => "उपाध्यक्षस्तरीय योजना अनुगमन तथा सार्वजनिक सुनुवाइ कार्यक्रम", "unit" => "पटक", "targetPhysical" => 3, "achievedPhysical" => "१ पटक सम्पन्न", "expenditureRs" => 120000, "remarks" => "नागरिक सुझाव सङ्कलन तथा अभिलेखीकरण"),
        array("sn" => 3, "activity" => "एकीकृत डिजिटल पञ्जीकरण तथा अनलाइन राजस्व प्रणाली सुदृढीकरण", "unit" => "वडा", "targetPhysical" => 5, "achievedPhysical" => "सबै ५ वडामा सञ्चालन", "expenditureRs" => 235000, "remarks" => "सेवा प्रवाह छिटो र पारदर्शी")
    ));

    $socialFreeText = "आ.व. २०८३/०८४ को पहिलो चौमासिक अवधिमा सन्दकपुर गाउँपालिकाका सबै ५ वटै वडामा सामाजिक सुरक्षा भत्ता नवीकरण तथा पहिलो चौमासिक वितरण कार्य बैंकिङ प्रणालीमार्फत शतप्रतिशत सम्पन्न गरिएको छ।\n\nमहिला उद्यमशीलता प्रवर्द्धन, लैङ्गिक हिंसा निवारण सचेतना तथा जेष्ठ नागरिक स्वास्थ्य सम्मान कार्यक्रम प्रभावकारी रूपमा सञ्चालन भई लक्षित वर्गको प्रत्यक्ष सहभागिता उत्साहजनक रहेको छ।";
    $socialCustomTables = json_encode(array(
        array(
            "title" => "लक्षित वर्ग तथा सामाजिक सुरक्षा कार्यक्रम प्रगति विवरण (पहिलो चौमासिक)",
            "headers" => array("क्र.सं.", "कार्यक्रमको नाम", "लाभान्वित संख्या", "खर्च रकम (रु.)", "कैफियत"),
            "rows" => array(
                array("१", "सामाजिक सुरक्षा भत्ता नवीकरण तथा वितरण सहजीकरण", "२,१४० जना", "१,८५,०००", "सबै वडामा बैंकिङ वितरण सम्पन्न"),
                array("२", "महिला सीप विकास (सिलाइ–कटाइ तथा ढाका बुनाइ तालिम)", "४५ महिला", "२,४०,०००", "उद्यम दर्ता प्रक्रियामा"),
                array("३", "जेष्ठ नागरिक तथा अपाङ्गता परिचयपत्र वितरण र सम्मान शिविर", "१६० जना", "१,१५,०००", "सफलतापूर्वक सम्पन्न")
            )
        )
    ));

    $stmtS = $pdo->prepare("INSERT INTO submissions (branch_id, branch_name, fiscal_year_id, fiscal_year_title, period_id, period_title, entry_mode, status, submitted_at, template_data, free_writing_text, custom_tables) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmtS->execute(array(1, 'शिक्षा, युवा तथा खेलकुद शाखा', 1, '२०८३/०८४', 1, 'पहिलो चौमासिक (साउन - कात्तिक)', 'template', 'Submitted', '२०८३/०७/२५ १०:१५', $eduData, '', '[]'));
    $stmtS->execute(array(2, 'स्वास्थ्य शाखा', 1, '२०८३/०८४', 1, 'पहिलो चौमासिक (साउन - कात्तिक)', 'template', 'Submitted', '२०८३/०७/२५ १४:३०', $healthData, '', '[]'));
    $stmtS->execute(array(3, 'कृषि तथा पशु विकास शाखा', 1, '२०८३/०८४', 1, 'पहिलो चौमासिक (साउन - कात्तिक)', 'template', 'Submitted', '२०८३/०७/२६ ११:२०', $agriData, '', '[]'));
    $stmtS->execute(array(4, 'भौतिक पूर्वाधार विकास शाखा', 1, '२०८३/०८४', 1, 'पहिलो चौमासिक (साउन - कात्तिक)', 'template', 'Submitted', '२०८३/०७/२६ १६:००', $infraData, '', '[]'));
    $stmtS->execute(array(5, 'योजना, अनुगमन तथा प्रशासन शाखा', 1, '२०८३/०८४', 1, 'पहिलो चौमासिक (साउन - कात्तिक)', 'template', 'Submitted', '२०८३/०७/२७ १२:४५', $adminData, '', '[]'));
    $stmtS->execute(array(6, 'महिला, बालबालिका तथा जेष्ठ नागरिक शाखा', 1, '२०८३/०८४', 1, 'पहिलो चौमासिक (साउन - कात्तिक)', 'freewriting', 'Submitted', '२०८३/०७/२७ १५:१०', '[]', $socialFreeText, $socialCustomTables));
}
