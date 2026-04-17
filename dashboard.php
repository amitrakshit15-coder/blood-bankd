<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();

$emergencyContacts = [];
$lowStockGroups = [];
$lowStockThreshold = 2.0;

try {
    $emergencyStmt = $pdo->query("
        SELECT emergency_id, name, contact_number, city, state, notes
        FROM emergency_contacts
        WHERE is_active = 1
        ORDER BY created_at DESC
        LIMIT 3
    ");
    $emergencyContacts = $emergencyStmt->fetchAll(PDO::FETCH_ASSOC);

    $lowStockStmt = $pdo->query("
        SELECT blood_type, available_units
        FROM blood_stock_view
        WHERE available_units <= {$lowStockThreshold}
        ORDER BY available_units ASC, blood_type ASC
    ");
    $lowStockGroups = $lowStockStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $emergencyContacts = [];
    $lowStockGroups = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Bank - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .card-stat {
            transition: transform 0.3s;
        }
        .card-stat:hover {
            transform: translateY(-5px);
        }
        .blood-type-card {
            border-left: 5px solid #dc3545;
        }
        .error-message {
            color: #dc3545;
            font-size: 0.9rem;
        }
        .icon-circle {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }
        .emergency-panel {
            border: 1px solid rgba(220, 53, 69, 0.15);
            overflow: hidden;
        }
        .emergency-panel .card-body {
            background: linear-gradient(135deg, #fff5f5 0%, #ffffff 55%, #fff1f2 100%);
        }
        .emergency-highlight {
            border-radius: 12px;
            background-color: rgba(220, 53, 69, 0.08);
            padding: 1rem;
            height: 100%;
        }
        .emergency-contact-card {
            border: 1px solid rgba(220, 53, 69, 0.12);
            border-radius: 12px;
            background-color: #fff;
            padding: 1rem;
            height: 100%;
        }
        .emergency-contact-card p:last-child {
            margin-bottom: 0;
        }
        .mini-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row mb-4">
            <div class="col-md-12">
                <h2><i class="bi bi-speedometer2"></i> Dashboard</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item active" aria-current="page">Home</li>
                    </ol>
                </nav>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card card-stat h-100 bg-white shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="text-muted">Total Donors</h6>
                                <?php
                                $stmt = $pdo->query("SELECT COUNT(*) FROM donors");
                                $count = $stmt->fetchColumn();
                                ?>
                                <h3><?php echo $count; ?></h3>
                            </div>
                            <div class="icon-circle bg-danger text-white">
                                <i class="bi bi-people-fill"></i>
                            </div>
                        </div>
                        <a href="donors.php" class="stretched-link"></a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card card-stat h-100 bg-white shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="text-muted">Available Blood</h6>
                                <?php
                                $stmt = $pdo->query("SELECT SUM(units) FROM blood_inventory WHERE status = 'Available' AND expiry_date >= CURDATE()");
                                $units = $stmt->fetchColumn();
                                ?>
                                <h3><?php echo number_format($units ?? 0, 2); ?> Units</h3>
                            </div>
                            <div class="icon-circle bg-success text-white">
                                <i class="bi bi-droplet-fill"></i>
                            </div>
                        </div>
                        <a href="inventory.php" class="stretched-link"></a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card card-stat h-100 bg-white shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="text-muted">Recent Donations</h6>
                                <?php
                                $stmt = $pdo->query("SELECT COUNT(*) FROM donation_history WHERE donation_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
                                $recent = $stmt->fetchColumn();
                                ?>
                                <h3><?php echo $recent ?? 0; ?></h3>
                            </div>
                            <div class="icon-circle bg-info text-white">
                                <i class="bi bi-clock-history"></i>
                            </div>
                        </div>
                        <a href="donations.php" class="stretched-link"></a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card card-stat shadow-sm emergency-panel">
                    <div class="card-header bg-danger text-white border-0">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                            <div>
                                <h5 class="mb-1"><i class="bi bi-exclamation-triangle-fill"></i> Emergency Blood Panel</h5>
                                <p class="mb-0 small">Instant access to low stock alerts, emergency contacts, and donor support.</p>
                            </div>
                            <a href="emergency.php" class="btn btn-light text-danger fw-semibold">
                                Open Emergency Panel
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 align-items-stretch">
                            <div class="col-lg-4">
                                <div class="emergency-highlight">
                                    <div class="mini-label mb-2">Low Stock Alert</div>
                                    <?php if (empty($lowStockGroups)): ?>
                                        <h4 class="text-success mb-2">All Stable</h4>
                                        <p class="mb-0 text-muted">No blood groups are currently below <?php echo number_format($lowStockThreshold, 1); ?> units.</p>
                                    <?php else: ?>
                                        <h4 class="text-danger mb-2"><?php echo count($lowStockGroups); ?> group<?php echo count($lowStockGroups) > 1 ? 's' : ''; ?> need attention</h4>
                                        <div class="d-flex flex-wrap gap-2">
                                            <?php foreach ($lowStockGroups as $group): ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                                    <?php echo htmlspecialchars($group['blood_type']); ?>:
                                                    <?php echo number_format($group['available_units'], 2); ?> units
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="col-lg-8">
                                <div class="row g-3">
                                    <?php if (empty($emergencyContacts)): ?>
                                        <div class="col-12">
                                            <div class="emergency-contact-card">
                                                <div class="mini-label mb-2">Emergency Contacts</div>
                                                <p class="mb-0 text-muted">No active emergency contacts found in the `emergency_contacts` table yet.</p>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($emergencyContacts as $contact): ?>
                                            <div class="col-md-6 col-xl-4">
                                                <div class="emergency-contact-card">
                                                    <div class="mini-label mb-2">Emergency Contact</div>
                                                    <h6 class="mb-2"><?php echo htmlspecialchars($contact['name']); ?></h6>
                                                    <p class="mb-1">
                                                        <i class="bi bi-telephone-fill text-danger"></i>
                                                        <a class="text-decoration-none" href="tel:<?php echo htmlspecialchars($contact['contact_number']); ?>">
                                                            <?php echo htmlspecialchars($contact['contact_number']); ?>
                                                        </a>
                                                    </p>
                                                    <p class="mb-2 text-muted small">
                                                        <?php echo htmlspecialchars(trim(($contact['city'] ?? '') . ', ' . ($contact['state'] ?? ''), ', ')); ?>
                                                    </p>
                                                    <p class="small text-muted"><?php echo htmlspecialchars($contact['notes'] ?: 'Emergency support contact'); ?></p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Blood Stock Summary -->
            <div class="col-md-8 mb-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-clipboard2-pulse"></i> Blood Stock Summary</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Blood Type</th>
                                    <th>Available</th>
                                    <th>Used</th>
                                    <th>Expired</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $stmt = $pdo->query("CALL GetBloodStock()");
                                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    echo "<tr>
                                            <td><strong>{$row['blood_type']}</strong></td>
                                            <td>{$row['available_units']}</td>
                                            <td>{$row['used_units']}</td>
                                            <td>{$row['expired_units']}</td>
                                            <td><strong>{$row['total_units']}</strong></td>
                                          </tr>";
                                }
                                $stmt->closeCursor();
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Donor Statistics -->
            <div class="col-md-4 mb-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-pie-chart-fill"></i> Donor Statistics</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Blood Type</th>
                                    <th>Total</th>
                                    <th>Male</th>
                                    <th>Female</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $stmt = $pdo->query("CALL GetDonorStatistics('')");
                                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    echo "<tr>
                                            <td><strong>{$row['blood_type']}</strong></td>
                                            <td>{$row['donors_per_blood_type']}</td>
                                            <td>{$row['male_donors']}</td>
                                            <td>{$row['female_donors']}</td>
                                          </tr>";
                                }
                                $stmt->closeCursor();
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Donations -->
        <div class="row">
            <div class="col-md-12">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Donations</h5>
                            <a href="donations.php" class="btn btn-sm btn-outline-danger">View All</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Donor</th>
                                        <th>Blood Type</th>
                                        <th>Units</th>
                                        <th>Method</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    try {
                                        $stmt = $pdo->query("
                                            SELECT dh.donation_date, dh.blood_type, dh.units, 
                                                   dh.collection_method, d.first_name, d.last_name 
                                            FROM donation_history dh
                                            JOIN donors d ON dh.donor_id = d.donor_id
                                            ORDER BY dh.donation_date DESC 
                                            LIMIT 5
                                        ");
                                        
                                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                            echo "<tr>
                                                    <td>".date('M d, Y', strtotime($row['donation_date']))."</td>
                                                    <td>".htmlspecialchars($row['first_name'].' '.$row['last_name'])."</td>
                                                    <td><span class='badge bg-danger'>".htmlspecialchars($row['blood_type'])."</span></td>
                                                    <td>".htmlspecialchars($row['units'])."</td>
                                                    <td>".htmlspecialchars($row['collection_method'] ?? 'Unknown')."</td>
                                                  </tr>";
                                        }
                                    } catch (PDOException $e) {
                                        echo "<tr><td colspan='5' class='error-message'>Error loading recent donations: ".$e->getMessage()."</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
