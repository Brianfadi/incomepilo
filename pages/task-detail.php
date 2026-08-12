<?php
require_once '../core/bootstrap.php';
Session::start();
Auth::requireLogin();

$db = Database::getInstance();
$user = Auth::user();
$taskId = $_GET['id'] ?? null;

if (!$taskId) {
    redirect('tasks.php');
}

$task = $db->query("SELECT * FROM tasks WHERE id = ? AND status = 'active'", [$taskId])->fetch();

if (!$task) {
    flash('error', 'Task not found or no longer available');
    redirect('tasks.php');
}

$userCompleted = $db->query("SELECT COUNT(*) as count FROM task_completions WHERE task_id = ? AND user_id = ?", [$taskId, $user['id']])->fetch()['count'] ?? 0;
$todayCompletions = $db->query("SELECT COUNT(*) as count FROM task_completions WHERE task_id = ? AND user_id = ? AND DATE(created_at) = CURDATE()", [$taskId, $user['id']])->fetch()['count'] ?? 0;
$dailyLimit = $task['daily_limit'] ?? 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!CSRF::verify($csrfToken)) {
        flash('error', 'Invalid CSRF token');
        redirect("task-detail.php?id={$taskId}");
    }

    if ($todayCompletions >= $dailyLimit) {
        flash('error', 'You have reached the daily limit for this task');
        redirect("task-detail.php?id={$taskId}");
    }

    $proof = $_POST['proof'] ?? '';
    $proofFile = null;

    if ($task['require_proof']) {
        if (empty($proof) && empty($_FILES['proof_file']['name'])) {
            flash('error', 'Please provide proof of completion');
            redirect("task-detail.php?id={$taskId}");
        }

        if (!empty($_FILES['proof_file']['name'])) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
            if (!in_array($_FILES['proof_file']['type'], $allowedTypes)) {
                flash('error', 'Invalid file type. Allowed: JPG, PNG, GIF, PDF');
                redirect("task-detail.php?id={$taskId}");
            }

            $uploadDir = '../uploads/proofs/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fileName = uniqid() . '_' . basename($_FILES['proof_file']['name']);
            $uploadPath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['proof_file']['tmp_name'], $uploadPath)) {
                $proofFile = $fileName;
            }
        }
    }

    $status = $task['require_proof'] ? 'pending' : 'approved';
    $reward = $task['reward'];

    $completionId = $db->insert('task_completions', [
        'task_id' => $taskId,
        'user_id' => $user['id'],
        'proof' => $proof,
        'proof_file' => $proofFile,
        'status' => $status,
        'reward_amount' => $reward,
    ]);

    if (!$task['require_proof']) {
        $db->update('tasks', ['current_completions' => 'current_completions + 1'], 'id = ?', [$taskId]);
        $db->update('users', ['tasks_completed_today' => 'tasks_completed_today + 1', 'last_task_date' => date('Y-m-d')], 'id = ?', [$user['id']]);
        Wallet::credit($user['id'], $reward, 'task_earning', 'Task completed: ' . $task['title']);
        Notification::create($user['id'], 'Task Reward', 'You earned ' . format_amount($reward) . ' for completing "' . $task['title'] . '"', 'success');
        flash('success', 'Task completed! You earned ' . format_amount($reward) . '.');
    } else {
        flash('success', 'Task submitted successfully! Your submission is pending review.');
    }
    redirect("task-detail.php?id={$taskId}");
}

$currentPage = 'tasks';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($task['title']) ?> - IncomePilo.one</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="layout">
        <?php require __DIR__ . '/includes/user-sidebar.php'; ?>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-title">
                    <button class="sidebar-toggle" aria-label="Toggle sidebar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="16" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <h1 class="topbar-title">Task Details</h1>
                </div>
                <div class="topbar-actions">
                    <a href="notifications.php" class="notification-bell">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <?php if (Notification::unreadCount($user['id']) > 0): ?>
                            <span class="badge"><?= e(Notification::unreadCount($user['id'])) ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="user-menu">
                        <div class="avatar"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
                        <span class="user-name"><?= e($user['full_name']) ?></span>
                        <div class="dropdown">
                            <a href="profile.php">Profile</a>
                            <a href="logout.php">Logout</a>
                        </div>
                    </div>
                </div>
            </header>

            <div class="content">
                <?php flash(); ?>

                <a href="tasks.php" class="back-link">← Back to Tasks</a>

                <div class="task-detail-card">
                    <div class="task-detail-header">
                        <h2><?= e($task['title']) ?></h2>
                        <div class="task-badges">
                            <span class="type-badge"><?= e($task['type']) ?></span>
                            <span class="difficulty-badge <?= e($task['difficulty']) ?>"><?= e(ucfirst($task['difficulty'])) ?></span>
                            <span class="reward-badge"><?= format_amount($task['reward']) ?></span>
                        </div>
                    </div>

                    <div class="task-detail-body">
                        <div class="task-section">
                            <h3>Description</h3>
                            <p><?= nl2br(e($task['description'])) ?></p>
                        </div>

                        <?php if ($task['instructions']): ?>
                            <div class="task-section">
                                <h3>Instructions</h3>
                                <p><?= nl2br(e($task['instructions'])) ?></p>
                            </div>
                        <?php endif; ?>

                        <?php if ($task['url']): ?>
                            <div class="task-section">
                                <h3>Task URL</h3>
                                <a href="<?= e($task['url']) ?>" target="_blank" class="btn btn-secondary">Visit URL</a>
                            </div>
                        <?php endif; ?>

                        <div class="task-section">
                            <h3>Details</h3>
                            <ul class="task-details-list">
                                <li><strong>Daily Limit:</strong> <?= e($dailyLimit) ?> completion(s)</li>
                                <li><strong>Your Completions Today:</strong> <?= e($todayCompletions) ?></li>
                                <li><strong>Total Completions:</strong> <?= e($task['completion_count'] ?? 0) ?></li>
                            </ul>
                        </div>
                    </div>

                    <div class="task-detail-footer">
                        <?php if ($userCompleted > 0): ?>
                            <div class="alert alert-info">You have already completed this task</div>
                        <?php elseif ($todayCompletions >= $dailyLimit): ?>
                            <div class="alert alert-warning">Daily limit reached. Come back tomorrow!</div>
                        <?php else: ?>
                            <form method="POST" enctype="multipart/form-data" class="task-completion-form">
                                <input type="hidden" name="csrf_token" value="<?= CSRF::token() ?>">

                                <?php if ($task['require_proof']): ?>
                                    <div class="form-group">
                                        <label for="proof">Proof of Completion</label>
                                        <textarea name="proof" id="proof" class="form-control" rows="4" placeholder="Enter proof of completion..." required></textarea>
                                    </div>

                                    <div class="form-group">
                                        <label for="proof_file">Upload Proof (Optional)</label>
                                        <input type="file" name="proof_file" id="proof_file" class="form-control" accept=".jpg,.jpeg,.png,.gif,.pdf">
                                    </div>
                                <?php endif; ?>

                                <button type="submit" class="btn btn-primary btn-block">Submit Completion</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/js/app.js"></script>
</body>
</html>
