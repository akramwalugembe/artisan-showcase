<?php
require_once __DIR__ . '/../Config/helpers.php';
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Config/Auth.php';

$auth = new Auth();
if (!$auth->isAdmin()) {
    redirect('/auth/login.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int)$_POST['user_id'];
    $newPassword = $_POST['new_password'];
    
    if ($auth->adminResetPassword($userId, $newPassword)) {
        $success = 'Password has been reset successfully';
    } else {
        $error = 'Failed to reset password';
    }
}

// Get all artisans for selection
$artisans = $db->query("
    SELECT u.id, u.username, a.business_name 
    FROM users u
    JOIN artisans a ON u.id = a.user_id
    WHERE u.role = 'Artisan' AND u.status = 'Active'
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | Digital Artisan Showcase</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/Assets/css/auth.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card">
            <div class="text-center mb-4">
                <img src="/Assets/images/logo.png" alt="Logo" class="auth-logo">
                <h2 class="auth-title">Reset Artisan Password</h2>
                <p class="text-muted">Admin-only function</p>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= $success ?></div>
            <?php elseif ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Select Artisan</label>
                    <select class="form-select" name="user_id" required>
                        <option value="">Choose Artisan</option>
                        <?php foreach ($artisans as $artisan): ?>
                            <option value="<?= $artisan['id'] ?>">
                                <?= htmlspecialchars($artisan['business_name']) ?> (<?= htmlspecialchars($artisan['username']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-key"></i></span>
                        <input type="password" class="form-control" name="new_password" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Confirm New Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-key-fill"></i></span>
                        <input type="password" class="form-control" name="confirm_password" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="bi bi-arrow-repeat"></i> Reset Password
                </button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>