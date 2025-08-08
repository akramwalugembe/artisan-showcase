<?php
require_once __DIR__ . '/../Config/helpers.php';
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Config/Auth.php';

$auth = new Auth();
$db = Database::getInstance()->getConnection();
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username']);
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    $role = sanitizeInput($_POST['role']);
    $businessName = sanitizeInput($_POST['business_name'] ?? '');
    $location = sanitizeInput($_POST['location'] ?? '');
    $contactPhone = sanitizeInput($_POST['contact_phone'] ?? '');
    $specialization = sanitizeInput($_POST['specialization'] ?? '');

    if ($password !== $confirmPassword) {
        $error = 'Passwords do not match';
    } else {
        try {
            $db->beginTransaction();
            
            // Create user (status Pending)
            $userId = $auth->register([
                'username' => $username,
                'email' => $email,
                'password' => $password,
                'status' => 'Pending'
            ], $role);
            
            // If artisan, create artisan profile
            if ($role === 'Artisan') {

                $db->prepare("
                    INSERT INTO artisans 
                    (user_id, business_name, specialization, location, contact_phone, verified) 
                    VALUES (?, ?, ?, ?, ?, 0)
                ")->execute([$userId, $businessName, $specialization, $location, $contactPhone]);

            }
            
            $db->commit();
            $success = 'Registration successful! Your account is pending admin approval.';
        } catch (Exception $e) {
            $db->rollBack();
            $error = 'Registration failed: ' . $e->getMessage();
        }

    }
}

// Get specializations from database
$specializations = $db->query("SELECT name FROM categories")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Digital Artisan Showcase</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/Assets/css/auth.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card">
            <div class="text-center mb-4">
                <img src="/Assets/images/logo.png" alt="Logo" class="auth-logo">
                <h2 class="auth-title">Create Account</h2>
                <p class="text-muted">Join our artisan community</p>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= $success ?></div>
            <?php elseif ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Account Type</label>
                    <select class="form-select" name="role" id="roleSelect" required>
                        <option value="">Select Account Type</option>
                        <option value="Artisan">I'm an Artisan</option>
                        <option value="Customer">I'm a Customer</option>
                    </select>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                </div>

                <div class="row">
                    <div class="mb-3">
                        <label class="form-label">Location</label>
                        <input type="text" class="form-control" name="location" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contact Phone</label>
                        <input type="text" class="form-control" name="contact_phone" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" name="confirm_password" required>
                    </div>
                </div>
                
                <!-- Artisan-specific fields (hidden by default) -->
                <div id="artisanFields" style="display: none;">
                    <div class="mb-3">
                        <label class="form-label">Business Name</label>
                        <input type="text" class="form-control" name="business_name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Specialization</label>
                        <select class="form-select" name="specialization">
                            <option value="">Select Specialization</option>
                            <?php foreach ($specializations as $spec): ?>
                                <option value="<?= htmlspecialchars($spec) ?>"><?= htmlspecialchars($spec) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                    <i class="bi bi-person-plus"></i> Register
                </button>
                
                <div class="text-center">
                    <p class="text-muted">Already have an account? <a href="login.php" class="text-decoration-none">Login</a></p>
                </div>
            </form>
        </div>
    </div>

    <script>
    // Show/hide artisan fields based on role selection
    document.getElementById('roleSelect').addEventListener('change', function() {
        const artisanFields = document.getElementById('artisanFields');
        artisanFields.style.display = this.value === 'Artisan' ? 'block' : 'none';
        
        // Make business name required if artisan
        const bizName = document.querySelector('input[name="business_name"]');
        if (bizName) bizName.required = this.value === 'Artisan';
    });
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>