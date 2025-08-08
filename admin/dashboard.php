<?php
require_once __DIR__ . '/../Config/helpers.php';
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Config/Auth.php';

$auth = new Auth();
if (!$auth->isAdmin()) {
    redirect('../auth/login.php');
}

$db = Database::getInstance()->getConnection();

// Handle all form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Approve user
    if (isset($_POST['approve_user'])) {
        $userId = (int)$_POST['user_id'];
        $db->prepare("UPDATE users SET status = 'Active' WHERE id = ?")->execute([$userId]);
        flash('success', 'User approved successfully');
    }
    
    // Delete user
    if (isset($_POST['delete_user'])) {
        $userId = (int)$_POST['user_id'];
        $db->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);
        flash('success', 'User deleted successfully');
    }
    
    // Verify artisan
    if (isset($_POST['verify_artisan'])) {
        $artisanId = (int)$_POST['artisan_id'];
        $db->prepare("UPDATE artisans SET verified = 1 WHERE id = ?")->execute([$artisanId]);
        flash('success', 'Artisan verified successfully');
    }
}

// Fetch all data needed
$pendingUsers = $db->query("SELECT * FROM users WHERE status = 'Pending'")->fetchAll();
$allUsers = $db->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
$artisans = $db->query("
    SELECT a.*, u.username, u.email, u.status 
    FROM artisans a
    JOIN users u ON a.user_id = u.id
")->fetchAll();
$reviews = $db->query("
    SELECT r.*, u1.username AS customer_name, u2.username AS artisan_name
    FROM reviews r
    JOIN users u1 ON r.customer_id = u1.id
    JOIN artisans a ON r.artisan_id = a.id
    JOIN users u2 ON a.user_id = u2.id
    ORDER BY r.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Digital Artisan Showcase</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- Custom Admin CSS -->
    <link rel="stylesheet" href="/Assets/css/admin.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
</head>
<body class="admin-dashboard">
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="#">
                <i class="bi bi-shield-lock me-2"></i>Admin Dashboard
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarAdmin">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarAdmin">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i> Admin
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#"><i class="bi bi-gear me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="/auth/logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </a>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container-fluid mt-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-2">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <ul class="nav nav-pills flex-column">
                            <li class="nav-item">
                                <a class="nav-link active" href="#dashboard" data-bs-toggle="tab">
                                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#users" data-bs-toggle="tab">
                                    <i class="bi bi-people me-2"></i> User Management
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#artisans" data-bs-toggle="tab">
                                    <i class="bi bi-hammer me-2"></i> Artisan Management
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#reviews" data-bs-toggle="tab">
                                    <i class="bi bi-star me-2"></i> Reviews
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#categories" data-bs-toggle="tab">
                                    <i class="bi bi-tags me-2"></i> Categories
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-10">
                <!-- Flash Messages -->
<?php if ($message = flash('success')): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= is_array($message) ? implode('<br>', $message) : $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

                
                <div class="tab-content">
                    <!-- Dashboard Tab -->
                    <div class="tab-pane fade show active" id="dashboard">
                        <div class="row">
                            <!-- Stats Cards -->
                            <div class="col-md-3 mb-4">
                                <div class="card bg-primary text-white shadow">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <h6 class="text-uppercase">Total Users</h6>
                                                <h2 class="mb-0"><?= count($allUsers) ?></h2>
                                            </div>
                                            <div class="icon-circle">
                                                <i class="bi bi-people fs-4"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-3 mb-4">
                                <div class="card bg-success text-white shadow">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <h6 class="text-uppercase">Artisans</h6>
                                                <h2 class="mb-0"><?= count($artisans) ?></h2>
                                            </div>
                                            <div class="icon-circle">
                                                <i class="bi bi-hammer fs-4"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-3 mb-4">
                                <div class="card bg-warning text-dark shadow">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <h6 class="text-uppercase">Pending Users</h6>
                                                <h2 class="mb-0"><?= count($pendingUsers) ?></h2>
                                            </div>
                                            <div class="icon-circle">
                                                <i class="bi bi-clock fs-4"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-3 mb-4">
                                <div class="card bg-info text-white shadow">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <h6 class="text-uppercase">Reviews</h6>
                                                <h2 class="mb-0"><?= count($reviews) ?></h2>
                                            </div>
                                            <div class="icon-circle">
                                                <i class="bi bi-star fs-4"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Recent Activity -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Recent Activity</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Type</th>
                                                <th>Description</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><span class="badge bg-primary">User</span></td>
                                                <td>New registration: John Doe</td>
                                                <td>5 minutes ago</td>
                                            </tr>
                                            <!-- Dynamic content would go here -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Users Management Tab -->
                    <div class="tab-pane fade" id="users">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="bi bi-people me-2"></i>User Management</h5>
                                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
                                    <i class="bi bi-plus"></i> Add User
                                </button>
                            </div>
                            <div class="card-body">
                                <ul class="nav nav-tabs mb-4" id="usersTab" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending">
                                            Pending Approval (<?= count($pendingUsers) ?>)
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="all-tab" data-bs-toggle="tab" data-bs-target="#all">
                                            All Users (<?= count($allUsers) ?>)
                                        </button>
                                    </li>
                                </ul>
                                
                                <div class="tab-content" id="usersTabContent">
                                    <!-- Pending Users Tab -->
                                    <div class="tab-pane fade show active" id="pending">
                                        <?php if (empty($pendingUsers)): ?>
                                            <div class="alert alert-info">No users pending approval</div>
                                        <?php else: ?>
                                            <div class="table-responsive">
                                                <table class="table table-hover">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th>ID</th>
                                                            <th>Username</th>
                                                            <th>Email</th>
                                                            <th>Role</th>
                                                            <th>Registered</th>
                                                            <th>Actions</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($pendingUsers as $user): ?>
                                                        <tr>
                                                            <td><?= $user['id'] ?></td>
                                                            <td><?= htmlspecialchars($user['username']) ?></td>
                                                            <td><?= htmlspecialchars($user['email']) ?></td>
                                                            <td>
                                                                <span class="badge bg-<?= 
                                                                    $user['role'] === 'Admin' ? 'danger' : 
                                                                    ($user['role'] === 'Artisan' ? 'primary' : 'success')
                                                                ?>">
                                                                    <?= $user['role'] ?>
                                                                </span>
                                                            </td>
                                                            <td><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                                                            <td>
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                                    <button type="submit" name="approve_user" class="btn btn-success btn-sm">
                                                                        <i class="bi bi-check"></i> Approve
                                                                    </button>
                                                                </form>
                                                                <button class="btn btn-info btn-sm ms-1" data-bs-toggle="modal" data-bs-target="#viewUserModal" data-id="<?= $user['id'] ?>">
                                                                    <i class="bi bi-eye"></i> View
                                                                </button>
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                                    <button type="submit" name="delete_user" class="btn btn-danger btn-sm ms-1" onclick="return confirm('Are you sure?')">
                                                                        <i class="bi bi-trash"></i> Delete
                                                                    </button>
                                                                </form>
                                                            </td>
                                                        </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- All Users Tab -->
                                    <div class="tab-pane fade" id="all">
                                        <div class="table-responsive">
                                            <table class="table table-hover" id="usersTable">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Username</th>
                                                        <th>Email</th>
                                                        <th>Role</th>
                                                        <th>Status</th>
                                                        <th>Registered</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($allUsers as $user): ?>
                                                    <tr>
                                                        <td><?= $user['id'] ?></td>
                                                        <td><?= htmlspecialchars($user['username']) ?></td>
                                                        <td><?= htmlspecialchars($user['email']) ?></td>
                                                        <td>
                                                            <span class="badge bg-<?= 
                                                                $user['role'] === 'Admin' ? 'danger' : 
                                                                ($user['role'] === 'Artisan' ? 'primary' : 'success')
                                                            ?>">
                                                                <?= $user['role'] ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-<?= $user['status'] === 'Active' ? 'success' : 'warning' ?>">
                                                                <?= $user['status'] ?>
                                                            </span>
                                                        </td>
                                                        <td><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                                                        <td>
                                                            <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#viewUserModal" data-id="<?= $user['id'] ?>">
                                                                <i class="bi bi-eye"></i>
                                                            </button>
                                                            <button class="btn btn-primary btn-sm ms-1" data-bs-toggle="modal" data-bs-target="#editUserModal" data-id="<?= $user['id'] ?>">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                                <button type="submit" name="delete_user" class="btn btn-danger btn-sm ms-1" onclick="return confirm('Are you sure?')">
                                                                    <i class="bi bi-trash"></i>
                                                                </button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Artisans Management Tab -->
                    <div class="tab-pane fade" id="artisans">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-hammer me-2"></i>Artisan Management</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover" id="artisansTable">
                                        <thead class="table-light">
                                            <tr>
                                                <th>ID</th>
                                                <th>Business</th>
                                                <th>Owner</th>
                                                <th>Specialization</th>
                                                <th>Status</th>
                                                <th>Verified</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($artisans as $artisan): ?>
                                            <tr>
                                                <td><?= $artisan['id'] ?></td>
                                                <td><?= htmlspecialchars($artisan['business_name']) ?></td>
                                                <td><?= htmlspecialchars($artisan['username']) ?></td>
                                                <td>
                                                    <span class="badge bg-info text-dark">
                                                        <?= $artisan['specialization'] ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?= $artisan['status'] === 'Active' ? 'success' : 'warning' ?>">
                                                        <?= $artisan['status'] ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($artisan['verified']): ?>
                                                        <span class="badge bg-success"><i class="bi bi-check"></i> Verified</span>
                                                    <?php else: ?>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="artisan_id" value="<?= $artisan['id'] ?>">
                                                            <button type="submit" name="verify_artisan" class="btn btn-sm btn-outline-primary">
                                                                Verify
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#viewArtisanModal" data-id="<?= $artisan['id'] ?>">
                                                        <i class="bi bi-eye"></i>
                                                    </button>
                                                    <button class="btn btn-primary btn-sm ms-1" data-bs-toggle="modal" data-bs-target="#editArtisanModal" data-id="<?= $artisan['id'] ?>">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reviews Tab -->
                    <div class="tab-pane fade" id="reviews">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-star me-2"></i>Reviews Management</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover" id="reviewsTable">
                                        <thead class="table-light">
                                            <tr>
                                                <th>ID</th>
                                                <th>Artisan</th>
                                                <th>Customer</th>
                                                <th>Rating</th>
                                                <th>Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($reviews as $review): ?>
                                            <tr>
                                                <td><?= $review['id'] ?></td>
                                                <td><?= htmlspecialchars($review['artisan_name']) ?></td>
                                                <td><?= htmlspecialchars($review['customer_name']) ?></td>
                                                <td>
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="bi bi-star<?= $i <= $review['rating'] ? '-fill text-warning' : '' ?>"></i>
                                                    <?php endfor; ?>
                                                </td>
                                                <td><?= date('M j, Y', strtotime($review['created_at'])) ?></td>
                                                <td>
                                                    <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#viewReviewModal" data-id="<?= $review['id'] ?>">
                                                        <i class="bi bi-eye"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm ms-1">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Categories Tab -->
                    <div class="tab-pane fade" id="categories">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="bi bi-tags me-2"></i>Categories Management</h5>
                                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                                    <i class="bi bi-plus"></i> Add Category
                                </button>
                            </div>
                            <div class="card-body">
                                <?php 
                                $categories = $db->query("SELECT * FROM categories")->fetchAll();
                                ?>
                                <?php if (empty($categories)): ?>
                                    <div class="alert alert-info">No categories found</div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Name</th>
                                                    <th>Description</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($categories as $category): ?>
                                                <tr>
                                                    <td><?= $category['id'] ?></td>
                                                    <td><?= htmlspecialchars($category['name']) ?></td>
                                                    <td><?= htmlspecialchars($category['description'] ?? 'N/A') ?></td>
                                                    <td>
                                                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editCategoryModal" data-id="<?= $category['id'] ?>">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                        <button class="btn btn-danger btn-sm ms-1">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Add New User</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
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
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" class="form-control" name="password" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Role</label>
                                <select class="form-select" name="role" required>
                                    <option value="">Select Role</option>
                                    <option value="Admin">Admin</option>
                                    <option value="Artisan">Artisan</option>
                                    <option value="Customer">Customer</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View User Modal (would be populated via JavaScript) -->
    <div class="modal fade" id="viewUserModal" tabindex="-1" aria-hidden="true">
        <!-- Modal content -->
    </div>

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-tag me-2"></i>Add New Category</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="categories.php?action=add">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Category Name</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- Custom Admin JS -->
    <script src="/Assets/js/admin.js"></script>
    
    <script>
    // Initialize DataTables
    $(document).ready(function() {
        $('#usersTable, #artisansTable, #reviewsTable').DataTable({
            responsive: true
        });
        
    });
    </script>
</body>
</html>