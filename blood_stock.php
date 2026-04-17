<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();

// Update expired blood status
$pdo->query("CALL UpdateExpiredBloodStatus()");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Bank - Blood Stock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .stock-card {
            transition: transform 0.3s;
            border-left: 5px solid;
        }
        .stock-card:hover {
            transform: translateY(-5px);
        }
        .blood-aplus { border-color: #ff6b6b; }
        .blood-aminus { border-color: #ff8787; }
        .blood-bplus { border-color: #94d82d; }
        .blood-bminus { border-color: #a9e34b; }
        .blood-abplus { border-color: #748ffc; }
        .blood-abminus { border-color: #91a7ff; }
        .blood-oplus { border-color: #fcc419; }
        .blood-ominus { border-color: #ffd43b; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row mb-4">
            <div class="col-md-12">
                <h2><i class="bi bi-graph-up"></i> Blood Stock Summary</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Blood Stock</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="row mb-4">
            <?php
            $stmt = $pdo->query("CALL GetBloodStock()");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $bloodTypeClass = strtolower(str_replace('+', 'plus', str_replace('-', 'minus', $row['blood_type'])));
                echo '<div class="col-md-3 mb-3">
                        <div class="card stock-card h-100 blood-' . $bloodTypeClass . '">
                            <div class="card-body">
                                <h5 class="card-title text-center">' . $row['blood_type'] . '</h5>
                                <div class="text-center mb-3">
                                    <span class="display-4">' . $row['available_units'] . '</span>
                                    <small class="text-muted">units</small>
                                </div>
                                <div class="progress mb-2" style="height: 10px;">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: ' . ($row['available_units'] / max(1, $row['total_units']) * 100) . '%"></div>
                                    <div class="progress-bar bg-warning" role="progressbar" style="width: ' . ($row['expired_units'] / max(1, $row['total_units']) * 100) . '%"></div>
                                    <div class="progress-bar bg-danger" role="progressbar" style="width: ' . ($row['used_units'] / max(1, $row['total_units']) * 100) . '%"></div>
                                </div>
                                <div class="d-flex justify-content-between small">
                                    <span>Available: ' . $row['available_units'] . '</span>
                                    <span>Used: ' . $row['used_units'] . '</span>
                                    <span>Expired: ' . $row['expired_units'] . '</span>
                                </div>
                            </div>
                        </div>
                    </div>';
            }
            $stmt->closeCursor();
            ?>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Expiring Soon (Next 7 days)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Blood Type</th>
                                <th>Units</th>
                                <th>Expiry Date</th>
                                <th>Donor</th>
                                <th>Days Left</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->prepare("SELECT bi.*, d.first_name, d.last_name 
                                                  FROM blood_inventory bi
                                                  LEFT JOIN donors d ON bi.donor_id = d.donor_id
                                                  WHERE bi.status = 'Available' 
                                                  AND bi.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                                                  ORDER BY bi.expiry_date ASC");
                            $stmt->execute();
                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                $daysLeft = floor((strtotime($row['expiry_date']) - time()) / (60 * 60 * 24));
                                echo "<tr>
                                        <td><span class='badge bg-danger'>" . $row['blood_type'] . "</span></td>
                                        <td>" . $row['units'] . "</td>
                                        <td>" . date('M d, Y', strtotime($row['expiry_date'])) . "</td>
                                        <td>" . ($row['first_name'] ? htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) : 'Anonymous') . "</td>
                                        <td><span class='badge bg-warning text-dark'>" . $daysLeft . " days</span></td>
                                      </tr>";
                            }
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