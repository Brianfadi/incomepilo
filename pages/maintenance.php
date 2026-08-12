<?php
require_once '../core/bootstrap.php';
Session::start();

$siteName = Settings::get('site_name', 'IncomePilo.one');
$message = Settings::get('maintenance_message', 'We are currently performing maintenance. Please check back later.');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance - <?= e($siteName) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .maintenance-wrapper {
            min-height: 100vh; display: flex; flex-direction: column;
            align-items: center; justify-content: center; text-align: center;
            background: linear-gradient(135deg, #4F46E5 0%, #7C3AED 100%); color: #fff; padding: 20px;
        }
        .maintenance-wrapper h1 { font-size: 42px; margin-bottom: 16px; }
        .maintenance-wrapper p { font-size: 18px; opacity: 0.9; max-width: 500px; }
        .spinner {
            width: 60px; height: 60px; border: 6px solid rgba(255,255,255,0.3);
            border-top-color: #fff; border-radius: 50%; animation: spin 1s linear infinite; margin: 30px 0;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <div class="maintenance-wrapper">
        <h1>🛠️ Under Maintenance</h1>
        <div class="spinner"></div>
        <p><?= e($message) ?></p>
    </div>
</body>
</html>
