<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();
$searchTerm = '';
$filterBloodType = '';
$filterMethod = '';
$filterDateFrom = '';
$filterDateTo = '';

// Handle search and filters
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $searchTerm = trim($_GET['search'] ?? '');
    $filterBloodType = $_GET['blood_type'] ?? '';
    $filterMethod = $_GET['collection_method'] ?? '';
    $filterDateFrom = $_GET['date_from'] ?? '';
    $filterDateTo = $_GET['date_to'] ?? '';
}

// Build base query
$query = "SELECT dh.*, d.first_name, d.last_name, u.username as recorded_by 
          FROM donation_history dh
          JOIN donors d ON dh.donor_id = d.donor_id
          LEFT JOIN users u ON dh.recorded_by = u.user_id";

// Add conditions based on filters
$conditions = [];
$params = [];

if (!empty($searchTerm)) {
    $conditions[] = "(CONCAT(d.first_name, ' ', d.last_name) LIKE ? OR d.donor_id = ?)";
    $params[] = "%$searchTerm%";
    $params[] = $searchTerm;
}

if (!empty($filterBloodType)) {
    $conditions[] = "dh.blood_type = ?";
    $params[] = $filterBloodType;
}

if (!empty($filterMethod)) {
    $conditions[] = "dh.collection_method = ?";
    $params[] = $filterMethod;
}

if (!empty($filterDateFrom)) {
    $conditions[] = "dh.donation_date >= ?";
    $params[] = $filterDateFrom;
}

if (!empty($filterDateTo)) {
    $conditions[] = "dh.donation_date <= ?";
    $params[] = $filterDateTo;
}

// Combine conditions
if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

// Add sorting
$query .= " ORDER BY dh.donation_date DESC";

// Prepare and execute query
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$donations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Bank - Donation History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .filter-card {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .donation-row {
            transition: background-color 0.2s;
        }
        .donation-row:hover {
            background-color: #f8f9fa;
        }
        .badge-blood {
            font-size: 0.9em;
            padding: 0.5em 0.75em;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row mb-4">
            <div class="col-md-12">
                <h2><i class="bi bi-clock-history"></i> Donation History</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Donation History</li>
                    </ol>
                </nav>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="card filter-card mb-4">
            <div class="card-body">
                <form method="GET">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="search" class="form-label">Search Donor</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo htmlspecialchars($searchTerm); ?>" 
                                   placeholder="Name or Donor ID">
                        </div>
                        <div class="col-md-2">
                            <label for="blood_type" class="form-label">Blood Type</label>
                            <select class="form-select" id="blood_type" name="blood_type">
                                <option value="">All Types</option>
                                <option value="A+" <?php echo $filterBloodType === 'A+' ? 'selected' : ''; ?>>A+</option>
                                <option value="A-" <?php echo $filterBloodType === 'A-' ? 'selected' : ''; ?>>A-</option>
                                <option value="B+" <?php echo $filterBloodType === 'B+' ? 'selected' : ''; ?>>B+</option>
                                <option value="B-" <?php echo $filterBloodType === 'B-' ? 'selected' : ''; ?>>B-</option>
                                <option value="AB+" <?php echo $filterBloodType === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                                <option value="AB-" <?php echo $filterBloodType === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                                <option value="O+" <?php echo $filterBloodType === 'O+' ? 'selected' : ''; ?>>O+</option>
                                <option value="O-" <?php echo $filterBloodType === 'O-' ? 'selected' : ''; ?>>O-</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="collection_method" class="form-label">Collection Method</label>
                            <select class="form-select" id="collection_method" name="collection_method">
                                <option value="">All Methods</option>
                                <option value="Whole Blood" <?php echo $filterMethod === 'Whole Blood' ? 'selected' : ''; ?>>Whole Blood</option>
                                <option value="Plasma" <?php echo $filterMethod === 'Plasma' ? 'selected' : ''; ?>>Plasma</option>
                                <option value="Platelets" <?php echo $filterMethod === 'Platelets' ? 'selected' : ''; ?>>Platelets</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="date_from" class="form-label">From Date</label>
                            <input type="date" class="form-control" id="date_from" name="date_from" 
                                   value="<?php echo htmlspecialchars($filterDateFrom); ?>">
                        </div>
                        <div class="col-md-2">
                            <label for="date_to" class="form-label">To Date</label>
                            <input type="date" class="form-control" id="date_to" name="date_to" 
                                   value="<?php echo htmlspecialchars($filterDateTo); ?>">
                        </div>
                        <div class="col-md-1 d-flex align-items-end">
                            <button type="submit" class="btn btn-danger w-100">
                                <i class="bi bi-funnel"></i> Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Donation Records</h5>
                    <div>
                        <a href="add_inventory.php" class="btn btn-danger btn-sm">
                            <i class="bi bi-plus-circle"></i> Add Donation
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($donations)): ?>
                    <div class="alert alert-info">No donation records found matching your criteria.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Donor</th>
                                    <th>Blood Type</th>
                                    <th>Units</th>
                                    <th>Method</th>
                                    <th>Recorded By</th>
                                    <th>Recorded On</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($donations as $donation): ?>
                                <tr class="donation-row">
                                    <td><?php echo date('M d, Y', strtotime($donation['donation_date'])); ?></td>
                                    <td>
                                        <a href="view_donor.php?id=<?php echo $donation['donor_id']; ?>">
                                            <?php echo htmlspecialchars($donation['first_name'] . ' ' . $donation['last_name']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge badge-blood bg-danger">
                                            <?php echo htmlspecialchars($donation['blood_type']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($donation['units']); ?></td>
                                    <td><?php echo htmlspecialchars($donation['collection_method']); ?></td>
                                    <td><?php echo htmlspecialchars($donation['recorded_by'] ?? 'System'); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($donation['recorded_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex justify-content-start mt-4">
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>