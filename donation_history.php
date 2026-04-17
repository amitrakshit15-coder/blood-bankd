<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();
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
        .history-card {
            border-left: 4px solid #dc3545;
            margin-bottom: 15px;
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

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">All Donations</h5>
                    <a href="add_inventory.php" class="btn btn-danger btn-sm">
                        <i class="bi bi-plus-circle"></i> Add New Donation
                    </a>
                </div>
            </div>
            <div class="card-body">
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
                            <?php
                            $stmt = $pdo->query("CALL GetAllDonationHistory()");
                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                echo "<tr>
                                        <td>" . date('M d, Y', strtotime($row['donation_date'])) . "</td>
                                        <td>" . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . "</td>
                                        <td><span class='badge bg-danger'>" . $row['blood_type'] . "</span></td>
                                        <td>" . $row['units'] . "</td>
                                        <td>" . $row['collection_method'] . "</td>
                                        <td>" . ($row['recorded_by'] ?? 'System') . "</td>
                                        <td>" . date('M d, Y H:i', strtotime($row['recorded_at'])) . "</td>
                                      </tr>";
                            }
                            $stmt->closeCursor();
                            ?>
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