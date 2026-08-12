<?php
/**
 * IncomePilo.one Installer
 * Run this once to set up the database and create an admin account.
 * Delete this folder after installation for security.
 */

require_once __DIR__ . '/../core/bootstrap.php';
Session::start();

$step = $_GET['step'] ?? 1;
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['db_config'])) {
        $host = trim($_POST['db_host'] ?? 'localhost');
        $dbname = trim($_POST['db_name'] ?? 'incomepilo');
        $dbuser = trim($_POST['db_user'] ?? 'root');
        $dbpass = $_POST['db_pass'] ?? '';
        $siteUrl = rtrim(trim($_POST['site_url'] ?? 'http://localhost/IncomePilo'), '/');

        try {
            $pdo = new PDO("mysql:host={$host};charset=utf8mb4", $dbuser, $dbpass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);

            // Drop and recreate the database for a guaranteed-clean schema import.
            $pdo->exec("DROP DATABASE IF EXISTS `{$dbname}`");
            $pdo->exec("CREATE DATABASE `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `{$dbname}`");

            // Import schema using mysqli multi_query (the correct tool for a SQL dump).
            // PDO::exec runs only a single statement per call and would silently drop the
            // rest when statements get merged, so we use mysqli here.
            $schema = file_get_contents(__DIR__ . '/database.sql');
            $mysqli = new mysqli($host, $dbuser, $dbpass, $dbname);
            if ($mysqli->connect_error) {
                throw new Exception('MySQL connect error: ' . $mysqli->connect_error);
            }
            $mysqli->set_charset('utf8mb4');
            if (!$mysqli->multi_query($schema)) {
                throw new Exception('Schema import error: ' . $mysqli->error);
            }
            do {
                if ($res = $mysqli->store_result()) {
                    $res->free();
                }
            } while ($mysqli->more_results() && $mysqli->next_result());
            if ($mysqli->error) {
                throw new Exception('Schema import error: ' . $mysqli->error);
            }
            $mysqli->close();

            // Write config file
            $configContent = "<?php\n";
            $configContent .= "define('DB_HOST', " . var_export($host, true) . ");\n";
            $configContent .= "define('DB_NAME', " . var_export($dbname, true) . ");\n";
            $configContent .= "define('DB_USER', " . var_export($dbuser, true) . ");\n";
            $configContent .= "define('DB_PASS', " . var_export($dbpass, true) . ");\n";
            $configContent .= "define('DB_CHARSET', 'utf8mb4');\n\n";
            $configContent .= "define('SITE_NAME', 'IncomePilo.one');\n";
            $configContent .= "define('SITE_URL', " . var_export($siteUrl, true) . ");\n";
            $configContent .= "if (!defined('BASE_PATH')) { define('BASE_PATH', dirname(__DIR__)); }\n\n";
            $configContent .= "define('SESSION_LIFETIME', 86400);\n";
            $configContent .= "define('CSRF_TOKEN_NAME', '_csrf_token');\n\n";
            $configContent .= "date_default_timezone_set('Africa/Lagos');\n\n";
            $configContent .= "error_reporting(E_ALL);\n";
            $configContent .= "ini_set('display_errors', 0);\n";
            $configContent .= "ini_set('log_errors', 1);\n";
            $configContent .= "ini_set('error_log', BASE_PATH . '/logs/error.log');\n";
            file_put_contents(__DIR__ . '/../config/database.php', $configContent);

            $step = 2;
            $success = 'Database created successfully! Now create your admin account.';
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    } elseif (isset($_POST['create_admin'])) {
        $db = Database::getInstance();

        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($fullName) || empty($email) || empty($username) || strlen($password) < 6) {
            $error = 'All fields required. Password must be at least 6 characters.';
        } else {
            $existing = $db->fetch("SELECT id FROM users WHERE email = ? OR username = ?", [$email, $username]);
            if ($existing) {
                $error = 'Email or username already exists.';
            } else {
                $referralCode = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
                $db->insert('users', [
                    'full_name' => $fullName,
                    'username' => $username,
                    'email' => $email,
                    'password' => password_hash($password, PASSWORD_BCRYPT),
                    'referral_code' => $referralCode,
                    'email_verified' => 1,
                    'role' => 'admin',
                    'status' => 'active',
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                ]);

                // Mark installed
                if (!is_dir(__DIR__ . '/../logs')) mkdir(__DIR__ . '/../logs', 0755, true);
                file_put_contents(__DIR__ . '/../logs/installed.lock', date('Y-m-d H:i:s'));

                $success = 'Admin account created! You can now login.';
                $step = 3;
            }
        }
    }
}

$alreadyInstalled = file_exists(__DIR__ . '/../logs/installed.lock');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IncomePilo.one Installer</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card" style="max-width:520px;">
            <div class="logo"><h1>IncomePilo<span style="color:var(--primary);">.one</span></h1><p>Installation Wizard</p></div>

            <?php if ($alreadyInstalled && $step != 3): ?>
                <div class="alert alert-warning">IncomePilo.one appears to be already installed. If you need to reinstall, delete <code>logs/installed.lock</code> and the database.</div>
            <?php endif; ?>

            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

            <?php if ($step == 1): ?>
                <h2>Step 1: Database Configuration</h2>
                <p class="subtitle">Enter your MySQL database credentials.</p>
                <form method="POST">
                    <div class="form-group"><label>Database Host</label><input type="text" name="db_host" class="form-control" value="localhost" required></div>
                    <div class="form-group"><label>Database Name</label><input type="text" name="db_name" class="form-control" value="incomepilo" required></div>
                    <div class="form-group"><label>Database User</label><input type="text" name="db_user" class="form-control" value="root" required></div>
                    <div class="form-group"><label>Database Password</label><input type="password" name="db_pass" class="form-control"></div>
                    <div class="form-group"><label>Site URL</label><input type="text" name="site_url" class="form-control" value="http://localhost/IncomePilo" required></div>
                    <button type="submit" name="db_config" class="btn btn-primary btn-block btn-lg">Install Database</button>
                </form>
            <?php elseif ($step == 2): ?>
                <h2>Step 2: Create Admin Account</h2>
                <p class="subtitle">Set up your administrator login.</p>
                <form method="POST">
                    <div class="form-group"><label>Full Name</label><input type="text" name="full_name" class="form-control" required></div>
                    <div class="form-group"><label>Username</label><input type="text" name="username" class="form-control" required></div>
                    <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" required></div>
                    <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" required></div>
                    <button type="submit" name="create_admin" class="btn btn-primary btn-block btn-lg">Create Admin</button>
                </form>
            <?php else: ?>
                <h2>Installation Complete! 🎉</h2>
                <p class="subtitle">IncomePilo.one has been installed successfully.</p>
                <div class="alert alert-warning">For security, please delete the <code>install/</code> folder from your server.</div>
                <a href="../index.php" class="btn btn-primary btn-block btn-lg">Go to Homepage</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
