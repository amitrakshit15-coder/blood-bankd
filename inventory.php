<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();
$message = '';

// Handle inventory removal
if (isset($_GET['remove'])) {
    $inventoryId = $_GET['remove'];
    try {
        $pdo->prepare("CALL RemoveFromStock(?, ?)")->execute([$inventoryId, $user['user_id']]);
        $message = '<div class="alert alert-success">Blood unit removed from stock successfully</div>';
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">Error removing blood unit: ' . $e->getMessage() . '</div>';
    }
}

// Fetch all inventory
$stmt = $pdo->query("CALL GetAllBloodInventory()");
$inventory = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stmt->closeCursor();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Bank - Blood Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .status-available {
            background-color: #d4edda;
        }
        .status-used {
            background-color: #f8d7da;
        }
        .status-expired {
            background-color: #fff3cd;
        }
        .status-badge {
            font-size: 0.8rem;
            padding: 0.35em 0.65em;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row mb-4">
            <div class="col-md-12">
                <h2><i class="bi bi-clipboard2-pulse"></i> Blood Inventory</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Inventory</li>
                    </ol>
                </nav>
            </div>
        </div>

        <?php echo $message; ?>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Current Blood Inventory</h5>
                    <div>
                        <a href="add_inventory.php" class="btn btn-danger btn-sm">
                            <i class="bi bi-plus-circle"></i> Add Inventory
                        </a>
                        <a href="blood_stock.php" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-graph-up"></i> View Stock
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Donor</th>
                                <th>Blood Type</th>
                                <th>Units</th>
                                <th>Donation Date</th>
                                <th>Expiry Date</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inventory as $item): ?>
                            <tr class="<?php 
                                if ($item['status'] === 'Available') echo 'status-available';
                                elseif ($item['status'] === 'Used') echo 'status-used';
                                elseif ($item['status'] === 'Expired') echo 'status-expired';
                            ?>">
                                <td><?php echo htmlspecialchars($item['inventory_id']); ?></td>
                                <td>
                                    <?php if ($item['donor_id']): ?>
                                        <a href="view_donor.php?id=<?php echo $item['donor_id']; ?>">
                                            <?php echo htmlspecialchars($item['first_name'] . ' ' . $item['last_name']); ?>
                                        </a>
                                    <?php else: ?>
                                        Anonymous
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-danger"><?php echo htmlspecialchars($item['blood_type']); ?></span></td>
                                <td><?php echo htmlspecialchars($item['units']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($item['donation_date'])); ?></td>
                                <td>
                                    <?php 
                                    $expiryClass = '';
                                    if (strtotime($item['expiry_date']) < time()) {
                                        $expiryClass = 'text-danger';
                                    } elseif ((strtotime($item['expiry_date']) - time()) < (7 * 24 * 60 * 60)) {
                                        $expiryClass = 'text-warning';
                                    }
                                    ?>
                                    <span class="<?php echo $expiryClass; ?>">
                                        <?php echo date('M d, Y', strtotime($item['expiry_date'])); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($item['collection_method']); ?></td>
                                <td>
                                    <span class="badge status-badge 
                                        <?php 
                                        if ($item['status'] === 'Available') echo 'bg-success';
                                        elseif ($item['status'] === 'Used') echo 'bg-danger';
                                        elseif ($item['status'] === 'Expired') echo 'bg-warning text-dark';
                                        ?>">
                                        <?php echo htmlspecialchars($item['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($item['status'] === 'Available'): ?>
                                        <a href="inventory.php?remove=<?php echo $item['inventory_id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to mark this unit as used?')">
                                            <i class="bi bi-trash"></i> Remove
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-start mb-4">
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>