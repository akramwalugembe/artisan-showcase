<?php
require_once __DIR__ . '/../Config/helpers.php';
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Config/Auth.php';

define('PROFILE_IMAGES_PATH', __DIR__ . '/../assets/images/profiles/');
define('PORTFOLIO_IMAGES_PATH', __DIR__ . '/../assets/images/portfolio/');

$auth = new Auth();
if (!$auth->isArtisan()) {
    redirect('/auth/login.php');
}

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

// Get artisan profile and related data
$stmt = $db->prepare("
    SELECT a.*, u.username, u.email, u.status 
    FROM artisans a
    JOIN users u ON a.user_id = u.id
    WHERE a.user_id = ?
");
$stmt->execute([$userId]);
$artisan = $stmt->fetch();

// Get categories from database for dropdowns
$categories = $db->query("SELECT * FROM categories")->fetchAll();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add portfolio item
    if (isset($_POST['add_portfolio_item'])) {
        $title = sanitizeInput($_POST['title']);
        $description = sanitizeInput($_POST['description']);
        $category = sanitizeInput($_POST['category']);
        $priceRange = sanitizeInput($_POST['price_range']);
        
        // Handle file upload
        $imageUrl = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $imageUrl = uploadFile($_FILES['image'], PORTFOLIO_IMAGES_PATH);
        }
        
        $db->prepare("
            INSERT INTO portfolioitems 
            (artisan_id, title, description, category, image_url, price_range) 
            VALUES (?, ?, ?, ?, ?, ?)
        ")->execute([$artisan['id'], $title, $description, $category, $imageUrl, $priceRange]);
        
        flash('success', 'Portfolio item added successfully');
    }
    
    // Update profile
    if (isset($_POST['update_profile'])) {
        $businessName = sanitizeInput($_POST['business_name']);
        $description = sanitizeInput($_POST['description']);
        $specialization = sanitizeInput($_POST['specialization']);
        $location = sanitizeInput($_POST['location']);
        $contactPhone = sanitizeInput($_POST['contact_phone']);
        $yearsExperience = (int)$_POST['years_of_experience'];
        
        // Handle profile image upload
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $profileImage = uploadFile($_FILES['profile_image'], PROFILE_IMAGES_PATH);
            $db->prepare("UPDATE artisans SET profile_image = ? WHERE id = ?")
              ->execute([$profileImage, $artisan['id']]);
        }
        
        $db->prepare("
            UPDATE artisans SET 
            business_name = ?,
            description = ?,
            specialization = ?,
            location = ?,
            contact_phone = ?,
            years_of_experience = ?
            WHERE id = ?
        ")->execute([
            $businessName, $description, $specialization, 
            $location, $contactPhone, $yearsExperience, $artisan['id']
        ]);
        
        flash('success', 'Profile updated successfully');
    }
}

// Get portfolio items
if ($artisan && isset($artisan['id'])) {
    $stmt = $db->prepare("
        SELECT * FROM portfolioitems 
        WHERE artisan_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$artisan['id']]);
    $portfolioItems = $stmt->fetchAll();
} else {
    $portfolioItems = [];
}


// Get reviews
if ($artisan && isset($artisan['id'])) {
    $stmt = $db->prepare("
        SELECT r.*, u.username as customer_name
        FROM reviews r
        JOIN users u ON r.customer_id = u.id
        WHERE r.artisan_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$artisan['id']]);
    $reviews = $stmt->fetchAll();
} else {
    $reviews = [];
}


// Get messages
$stmt = $db->prepare("
    SELECT m.*, u.username as sender_name
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE m.receiver_id = ?
    ORDER BY m.created_at DESC
");
$stmt->execute([$userId]);
$messages = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artisan Dashboard | Digital Artisan Showcase</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/Assets/css/artisan.css">
</head>
<body class="artisan-dashboard">
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="#">
                <i class="bi bi-hammer me-2"></i>Artisan Dashboard
            </a>
            <div class="d-flex align-items-center">
                <span class="badge bg-light text-dark me-3">
                    <i class="bi bi-star-fill text-warning me-1"></i>
                    <?= number_format(calculateAverageRating($reviews), 1) ?> (<?= count($reviews) ?> reviews)
                </span>
                <div class="dropdown">
                    <button class="btn btn-outline-light dropdown-toggle" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown">
<?php if ($artisan && isset($artisan['username'])): ?>
    <i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($artisan['username']) ?>
<?php endif; ?>

                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                            <i class="bi bi-pencil me-2"></i>Edit Profile
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="/auth/logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container-fluid mt-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3">
                <div class="card shadow-sm mb-4">
                    <div class="card-body text-center">
                        <img src="<?= htmlspecialchars($artisan['profile_image'] ?? '/Assets/images/default-profile.jpg') ?>" 
                             class="rounded-circle mb-3" width="120" height="120">
<?php
if (!$artisan) {
    echo "<p>No artisan profile found.</p>";
} else {
    echo "<h4>" . htmlspecialchars($artisan['business_name'] ?? '') . "</h4>";
}

?>
                        <p class="text-muted mb-1">
                            <i class="bi bi-geo-alt"></i> <?= htmlspecialchars($artisan['location'] ?? 'Not specified') ?>
                        </p>
                        <span class="badge bg-primary mb-3"><?= htmlspecialchars((string)($artisan['specialization'] ?? 'Artisan')) ?></span>
                        <div class="d-grid">
                            <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                                <i class="bi bi-pencil"></i> Edit Profile
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-speedometer2 me-2"></i> Stats</h5>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Portfolio Items
                                <span class="badge bg-primary rounded-pill"><?= count($portfolioItems) ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Reviews
                                <span class="badge bg-primary rounded-pill"><?= count($reviews) ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Unread Messages
                                <span class="badge bg-primary rounded-pill">
                                    <?= count(array_filter($messages, fn($m) => !$m['is_read'])) ?>
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-9">
                <!-- Flash Messages -->
<?php if ($messages = flash('success')): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php 
        if (is_array($messages)) {
            foreach ($messages as $msg) {
                echo htmlspecialchars($msg) . "<br>";
            }
        } else {
            echo htmlspecialchars($messages);
        }
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

                
                <!-- Tab Navigation -->
                <ul class="nav nav-tabs mb-4" id="artisanTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="portfolio-tab" data-bs-toggle="tab" data-bs-target="#portfolio">
                            <i class="bi bi-images me-1"></i> Portfolio
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews">
                            <i class="bi bi-star me-1"></i> Reviews
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="messages-tab" data-bs-toggle="tab" data-bs-target="#messages">
                            <i class="bi bi-envelope me-1"></i> Messages
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="settings-tab" data-bs-toggle="tab" data-bs-target="#settings">
                            <i class="bi bi-gear me-1"></i> Settings
                        </button>
                    </li>
                </ul>
                
                <!-- Tab Content -->
                <div class="tab-content" id="artisanTabsContent">
                    <!-- Portfolio Tab -->
                    <div class="tab-pane fade show active" id="portfolio">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">My Portfolio</h5>
                                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPortfolioModal">
                                    <i class="bi bi-plus"></i> Add Item
                                </button>
                            </div>
                            <div class="card-body">
                                <?php if (empty($portfolioItems)): ?>
                                    <div class="alert alert-info">You haven't added any portfolio items yet.</div>
                                <?php else: ?>
                                    <div class="row">
                                        <?php foreach ($portfolioItems as $item): ?>
                                        <div class="col-md-4 mb-4">
                                            <div class="card h-100">
<img src="<?= htmlspecialchars($item['image_url'] ?? '/assets/images/default-portfolio.png') ?>" 
     class="card-img-top" style="height: 180px; object-fit: cover;">
                                                <div class="card-body">
                                                    <h5 class="card-title"><?= htmlspecialchars($item['title']) ?></h5>
                                                    <p class="card-text text-muted"><?= htmlspecialchars($item['category']) ?></p>
                                                    <p class="card-text"><?= htmlspecialchars(shortenText($item['description'], 100)) ?></p>
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <span class="badge bg-success"><?= htmlspecialchars($item['price_range']) ?></span>
                                                        <div>
                                                            <button class="btn btn-sm btn-outline-primary" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#editPortfolioModal"
                                                                data-id="<?= $item['id'] ?>">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                                                <button type="submit" name="delete_item" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this item?')">
                                                                    <i class="bi bi-trash"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reviews Tab -->
                    <div class="tab-pane fade" id="reviews">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Customer Reviews</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($reviews)): ?>
                                    <div class="alert alert-info">You haven't received any reviews yet.</div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover" id="reviewsTable">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Customer</th>
                                                    <th>Rating</th>
                                                    <th>Comment</th>
                                                    <th>Date</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($reviews as $review): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($review['customer_name']) ?></td>
                                                    <td>
                                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                                            <i class="bi bi-star<?= $i <= $review['rating'] ? '-fill text-warning' : '' ?>"></i>
                                                        <?php endfor; ?>
                                                    </td>
                                                    <td><?= htmlspecialchars(shortenText($review['comment'] ?? '', 50)) ?></td>
                                                    <td><?= date('M j, Y', strtotime($review['created_at'])) ?></td>
                                                    <td>
                                                        <button class="btn btn-sm btn-outline-primary" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#viewReviewModal"
                                                            data-id="<?= $review['id'] ?>">
                                                            <i class="bi bi-eye"></i> View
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
                    
                    <!-- Messages Tab -->
                    <div class="tab-pane fade" id="messages">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Messages</h5>
                                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                                    <i class="bi bi-plus"></i> New Message
                                </button>
                            </div>
                            <div class="card-body">
                                <?php if (empty($messages)): ?>
                                    <div class="alert alert-info">You don't have any messages yet.</div>
                                <?php else: ?>
                                    <div class="list-group">
                                        <?php foreach ($messages as $message): ?>
                                        <a href="#" class="list-group-item list-group-item-action <?= !$message['is_read'] ? 'list-group-item-primary' : '' ?>"
                                           data-bs-toggle="modal" data-bs-target="#viewMessageModal" data-id="<?= $message['id'] ?>">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1"><?= htmlspecialchars($message['sender_name']) ?></h6>
                                                <small><?= timeAgo($message['created_at']) ?></small>
                                            </div>
                                            <p class="mb-1"><?= htmlspecialchars(shortenText($message['message_text'], 100)) ?></p>
                                            <?php if (!$message['is_read']): ?>
                                                <span class="badge bg-primary">New</span>
                                            <?php endif; ?>
                                        </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Settings Tab -->
                    <div class="tab-pane fade" id="settings">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Account Settings</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="settings.php">
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" value="<?= htmlspecialchars($artisan['email']) ?>" disabled>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Change Password</label>
                                        <input type="password" class="form-control" name="new_password" placeholder="Enter new password">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Confirm Password</label>
                                        <input type="password" class="form-control" name="confirm_password" placeholder="Confirm new password">
                                    </div>
                                    <button type="submit" class="btn btn-primary">Update Settings</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Portfolio Item Modal -->
    <div class="modal fade" id="addPortfolioModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add Portfolio Item</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Title*</label>
                                <input type="text" class="form-control" name="title" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Category*</label>
                                <select class="form-select" name="category" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                    <option value="<?= htmlspecialchars($category['name']) ?>"><?= htmlspecialchars($category['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description*</label>
                            <textarea class="form-control" name="description" rows="3" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Price Range*</label>
                                <select class="form-select" name="price_range" required>
                                    <option value="">Select Price Range</option>
                                    <option value="$ - Budget">$ - Budget</option>
                                    <option value="$$ - Moderate">$$ - Moderate</option>
                                    <option value="$$$ - Premium">$$$ - Premium</option>
                                    <option value="$$$$ - Luxury">$$$$ - Luxury</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Image*</label>
                                <input type="file" class="form-control" name="image" accept="image/*" required>
                                <small class="text-muted">Max size: 5MB (JPEG, PNG, GIF)</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_portfolio_item" class="btn btn-primary">Add Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Profile Modal -->
    <div class="modal fade" id="editProfileModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-person-lines-fill me-2"></i>Edit Profile</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Business Name*</label>
                                <input type="text" class="form-control" name="business_name" 
                                       value="<?= htmlspecialchars($artisan['business_name']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Specialization*</label>
                                <select class="form-select" name="specialization" required>
                                    <option value="">Select Specialization</option>
                                    <?php 
                                    $specializations = ['Tailor', 'Carpenter', 'Craftsman', 'Other'];
                                    foreach ($specializations as $spec): ?>
                                    <option value="<?= $spec ?>" <?= $artisan['specialization'] === $spec ? 'selected' : '' ?>>
                                        <?= $spec ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($artisan['description']) ?></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Location*</label>
                                <input type="text" class="form-control" name="location" 
                                       value="<?= htmlspecialchars($artisan['location']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contact Phone*</label>
                                <input type="text" class="form-control" name="contact_phone" 
                                       value="<?= htmlspecialchars($artisan['contact_phone']) ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Years of Experience</label>
                                <input type="number" class="form-control" name="years_of_experience" 
                                       value="<?= htmlspecialchars($artisan['years_of_experience']) ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Profile Image</label>
                                <input type="file" class="form-control" name="profile_image" accept="image/*">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Review Modal (would be populated via JavaScript) -->
    <div class="modal fade" id="viewReviewModal" tabindex="-1" aria-hidden="true">
        <!-- Modal content -->
    </div>

    <!-- View Message Modal (would be populated via JavaScript) -->
    <div class="modal fade" id="viewMessageModal" tabindex="-1" aria-hidden="true">
        <!-- Modal content -->
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- Custom JS -->
    <script src="/Assets/js/artisan.js"></script>
    
    <script>
    $(document).ready(function() {
        $('#reviewsTable').DataTable({
            responsive: true
        });

    });
    </script>
</body>
</html>