<?php
require_once __DIR__ . '/../Config/helpers.php';
require_once __DIR__ . '/../Config/Database.php';

$db = Database::getInstance()->getConnection();

// Get categories from database for filtering
$categories = $db->query("SELECT * FROM categories")->fetchAll();

// Get artisans with their portfolio counts
$artisans = $db->query("
    SELECT a.*, u.username, u.email, u.status,
    (SELECT COUNT(*) FROM portfolioitems p WHERE p.artisan_id = a.id) as portfolio_count,
    (SELECT AVG(r.rating) FROM reviews r WHERE r.artisan_id = a.id) as avg_rating
    FROM artisans a
    JOIN users u ON a.user_id = u.id
    WHERE u.status = 'Active'
    ORDER BY a.business_name
")->fetchAll();

// Handle search/filter
$searchTerm = $_GET['search'] ?? '';
$categoryFilter = $_GET['category'] ?? '';

if ($searchTerm || $categoryFilter) {
    $query = "
        SELECT a.*, u.username, u.email, u.status,
        (SELECT COUNT(*) FROM portfolioitems p WHERE p.artisan_id = a.id) as portfolio_count,
        (SELECT AVG(r.rating) FROM reviews r WHERE r.artisan_id = a.id) as avg_rating
        FROM artisans a
        JOIN users u ON a.user_id = u.id
        WHERE u.status = 'Active'
    ";
    
    $params = [];
    
    if ($searchTerm) {
        $query .= " AND (a.business_name LIKE ? OR a.description LIKE ? OR a.specialization LIKE ?)";
        $searchParam = "%$searchTerm%";
        $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
    }
    
    if ($categoryFilter) {
        $query .= " AND a.specialization = ?";
        $params[] = $categoryFilter;
    }
    
    $query .= " ORDER BY a.business_name";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $artisans = $stmt->fetchAll();
}

// Get featured portfolio items
$featuredItems = $db->query("
    SELECT p.*, a.business_name, a.specialization
    FROM portfolioitems p
    JOIN artisans a ON p.artisan_id = a.id
    JOIN users u ON a.user_id = u.id
    WHERE u.status = 'Active'
    ORDER BY p.created_at DESC
    LIMIT 6
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard | Digital Artisan Showcase</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/Assets/css/customer.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
</head>
<body class="customer-dashboard">
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="/customer/dashboard.php">
                <i class="bi bi-shop me-2"></i>Artisan Showcase
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarCustomer">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarCustomer">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link active" href="#browse">Browse Artisans</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#featured">Featured Work</a>
                    </li>
                </ul>
                <div class="d-flex">
                    <a href="../auth/login.php" class="btn btn-outline-light me-2">
                        <i class="bi bi-box-arrow-in-right"></i> Login
                    </a>
                    <a href="/auth/register.php" class="btn btn-light">
                        <i class="bi bi-person-plus"></i> Register
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section bg-light py-5 mb-4">
        <div class="container text-center">
            <h1 class="display-5 fw-bold">Discover Skilled Artisans</h1>
            <p class="lead">Find the perfect craftsman for your project from our verified community</p>
            
            <!-- Search Form -->
            <form class="row g-3 justify-content-center" method="GET">
                <div class="col-md-6">
                    <div class="input-group">
                        <input type="text" class="form-control form-control-lg" 
                               name="search" placeholder="Search artisans..." 
                               value="<?= htmlspecialchars($searchTerm) ?>">
                        <select class="form-select" name="category" style="max-width: 200px;">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?= htmlspecialchars($category['name']) ?>" 
                                <?= $categoryFilter === $category['name'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($category['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-search"></i> Search
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Container -->
    <div class="container mb-5">
        <!-- Tab Navigation -->
        <ul class="nav nav-tabs mb-4" id="customerTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="browse-tab" data-bs-toggle="tab" data-bs-target="#browse">
                    <i class="bi bi-people me-1"></i> Browse Artisans
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="featured-tab" data-bs-toggle="tab" data-bs-target="#featured">
                    <i class="bi bi-star me-1"></i> Featured Work
                </button>
            </li>
        </ul>
        
        <!-- Tab Content -->
        <div class="tab-content" id="customerTabsContent">
            <!-- Browse Artisans Tab -->
            <div class="tab-pane fade show active" id="browse">
                <div class="row">
                    <?php if (empty($artisans)): ?>
                        <div class="col-12">
                            <div class="alert alert-info">No artisans found matching your criteria.</div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($artisans as $artisan): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100 shadow-sm">
                                <div class="card-img-top bg-light" style="height: 200px; overflow: hidden;">
                                    <img src="<?= htmlspecialchars($artisan['profile_image'] ?? '/Assets/images/default-profile.jpg') ?>" 
                                         class="img-fluid w-100 h-100 object-fit-cover">
                                </div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="card-title mb-0"><?= htmlspecialchars($artisan['business_name']) ?></h5>
                                        <span class="badge bg-primary"><?= htmlspecialchars($artisan['specialization']) ?></span>
                                    </div>
                                    <p class="text-muted mb-2">
                                        <i class="bi bi-geo-alt"></i> <?= htmlspecialchars($artisan['location']) ?>
                                    </p>
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="rating-stars me-2">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="bi bi-star<?= $i <= round($artisan['avg_rating'] ?? 0) ? '-fill' : '' ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <small class="text-muted">(<?= $artisan['portfolio_count'] ?> items)</small>
                                    </div>
                                    <p class="card-text"><?= htmlspecialchars(shortenText($artisan['description'], 100)) ?></p>
                                </div>
                                <div class="card-footer bg-white border-top-0">
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-outline-primary" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#viewArtisanModal"
                                                data-id="<?= $artisan['id'] ?>">
                                            <i class="bi bi-eye"></i> View Profile
                                        </button>
                                        <button class="btn btn-primary" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#contactArtisanModal"
                                                data-id="<?= $artisan['id'] ?>">
                                            <i class="bi bi-envelope"></i> Contact
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Featured Work Tab -->
            <div class="tab-pane fade" id="featured">
                <div class="row">
                    <?php if (empty($featuredItems)): ?>
                        <div class="col-12">
                            <div class="alert alert-info">No featured items available at this time.</div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($featuredItems as $item): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100 shadow-sm">
                                <div class="card-img-top bg-light" style="height: 200px; overflow: hidden;">
                                    <img src="<?= htmlspecialchars($item['image_url'] ?? '/Assets/images/default-portfolio.jpg') ?>" 
                                         class="img-fluid w-100 h-100 object-fit-cover">
                                </div>
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($item['title']) ?></h5>
                                    <p class="text-muted mb-2">
                                        <i class="bi bi-person"></i> <?= htmlspecialchars($item['business_name']) ?>
                                        <span class="badge bg-info ms-2"><?= htmlspecialchars($item['specialization']) ?></span>
                                    </p>
                                    <p class="card-text"><?= htmlspecialchars(shortenText($item['description'], 100)) ?></p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="badge bg-success"><?= htmlspecialchars($item['price_range']) ?></span>
                                        <button class="btn btn-sm btn-outline-primary" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#viewPortfolioModal"
                                                data-id="<?= $item['id'] ?>">
                                            View Details
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- View Artisan Modal -->
    <div class="modal fade" id="viewArtisanModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Artisan Profile</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="artisanModalContent">
                    <!-- Content will be loaded via AJAX -->
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" data-bs-target="#contactArtisanModal" data-bs-toggle="modal" data-bs-dismiss="modal">
                        <i class="bi bi-envelope"></i> Contact Artisan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Contact Artisan Modal -->
    <div class="modal fade" id="contactArtisanModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Contact Artisan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="contactForm" method="POST" action="/api/contact.php">
                    <div class="modal-body">
                        <input type="hidden" name="artisan_id" id="contactArtisanId">
                        <div class="mb-3">
                            <label for="contactName" class="form-label">Your Name</label>
                            <input type="text" class="form-control" id="contactName" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="contactEmail" class="form-label">Your Email</label>
                            <input type="email" class="form-control" id="contactEmail" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="contactMessage" class="form-label">Message</label>
                            <textarea class="form-control" id="contactMessage" name="message" rows="5" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Send Message</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Portfolio Modal -->
    <div class="modal fade" id="viewPortfolioModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Portfolio Item</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="portfolioModalContent">
                    <!-- Content will be loaded via AJAX -->
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" data-bs-target="#contactArtisanModal" data-bs-toggle="modal" data-bs-dismiss="modal">
                        <i class="bi bi-envelope"></i> Contact Artisan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <h5>Artisan Showcase</h5>
                    <p>Connecting customers with skilled artisans since 2023.</p>
                </div>
                <div class="col-md-4 mb-3">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-white">Browse Artisans</a></li>
                        <li><a href="#" class="text-white">Featured Work</a></li>
                        <li><a href="/auth/register.php" class="text-white">Register</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-3">
                    <h5>Contact</h5>
                    <ul class="list-unstyled">
                        <li><i class="bi bi-envelope me-2"></i> info@artisanshowcase.com</li>
                        <li><i class="bi bi-telephone me-2"></i> +1 (555) 123-4567</li>
                    </ul>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <p class="mb-0">&copy; 2023 Digital Artisan Showcase. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript Libraries -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- Custom JS -->
    <script src="/Assets/js/customer.js"></script>
    
    <script>
    $(document).ready(function() {
        // Handle artisan modal
        $('#viewArtisanModal').on('show.bs.modal', function(event) {
            var button = $(event.relatedTarget);
            var artisanId = button.data('id');
            var modal = $(this);
            
            // Load content via AJAX
            modal.find('#artisanModalContent').load('/api/get_artisan.php?id=' + artisanId);
        });
        
        // Handle portfolio modal
        $('#viewPortfolioModal').on('show.bs.modal', function(event) {
            var button = $(event.relatedTarget);
            var itemId = button.data('id');
            var modal = $(this);
            
            // Load content via AJAX
            modal.find('#portfolioModalContent').load('/api/get_portfolio_item.php?id=' + itemId);
        });
        
        // Handle contact modal artisan ID
        $('#contactArtisanModal').on('show.bs.modal', function(event) {
            var button = $(event.relatedTarget);
            var artisanId = button.data('id');
            $(this).find('#contactArtisanId').val(artisanId);
        });
    });
    </script>
</body>
</html>