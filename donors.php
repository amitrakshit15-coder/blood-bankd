<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();
$message = '';

// Handle donor deletion
if (isset($_GET['delete'])) {
    $donorId = $_GET['delete'];
    try {
        $pdo->prepare("CALL DeleteDonor(?)")->execute([$donorId]);
        $message = '<div class="alert alert-success">Donor deleted successfully</div>';
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">Error deleting donor: ' . $e->getMessage() . '</div>';
    }
}

// Search functionality
$searchTerm = '';
$donors = [];
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['search'])) {
    $searchTerm = trim($_GET['search']);
    if (!empty($searchTerm)) {
        $stmt = $pdo->prepare("CALL SearchDonors(?)");
        $stmt->execute([$searchTerm]);
        $donors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
    }
} else {
    // Fetch all donors
    $stmt = $pdo->query("CALL GetAllDonors()");
    $donors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt->closeCursor();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Bank - Donor List</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .table-responsive {
            overflow-x: auto;
        }
        .status-badge {
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row mb-4">
            <div class="col-md-12">
                <h2><i class="bi bi-people-fill"></i> Donor Management</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Donors</li>
                    </ol>
                </nav>
            </div>
        </div>

        <?php echo $message; ?>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Donor List</h5>
                    <div>
                        <a href="add_donor.php" class="btn btn-danger btn-sm">
                            <i class="bi bi-plus-circle"></i> Add Donor
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form method="GET" class="mb-4">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Search donors..." value="<?php echo htmlspecialchars($searchTerm); ?>">
                        <button class="btn btn-outline-danger" type="submit">Search</button>
                        <?php if (!empty($searchTerm)): ?>
                            <a href="donors.php" class="btn btn-outline-secondary">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Blood Type</th>
                                <th>Contact</th>
                                <th>Last Donation</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($donors)): ?>
                                <tr>
                                    <td colspan="7" class="text-center">No donors found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($donors as $donor): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($donor['donor_id']); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($donor['first_name'] . ' ' . $donor['last_name']); ?></strong>
                                        <br>
                                        <small class="text-muted">Registered: <?php echo date('M d, Y', strtotime($donor['registration_date'])); ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-danger"><?php echo htmlspecialchars($donor['blood_type']); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($donor['contact_number']); ?></td>
                                    <td><?php echo $donor['last_donation_date'] ? date('M d, Y', strtotime($donor['last_donation_date'])) : 'Never'; ?></td>
                                    <td>
                                        <span class="badge status-badge bg-<?php echo $donor['is_active'] ? 'success' : 'secondary'; ?>">
                                            <?php echo $donor['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="view_donor.php?id=<?php echo $donor['donor_id']; ?>" class="btn btn-outline-primary" title="View">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="edit_donor.php?id=<?php echo $donor['donor_id']; ?>" class="btn btn-outline-warning" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="donors.php?delete=<?php echo $donor['donor_id']; ?>" class="btn btn-outline-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this donor?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>