<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();

if (!isset($_GET['id'])) {
    header("Location: donors.php");
    exit();
}

$donorId = $_GET['id'];

// Get donor details
$stmt = $pdo->prepare("CALL GetDonorById(?)");
$stmt->execute([$donorId]);
$donor = $stmt->fetch(PDO::FETCH_ASSOC);
$stmt->closeCursor();

if (!$donor) {
    header("Location: donors.php");
    exit();
}

// Get donor's donation history
$stmt = $pdo->prepare("SELECT * FROM donation_history WHERE donor_id = ? ORDER BY donation_date DESC");
$stmt->execute([$donorId]);
$donations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Bank - View Donor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .donor-header {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .donor-name {
            color: #dc3545;
        }
        .info-label {
            font-weight: 600;
            color: #6c757d;
        }
        .donation-card {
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
                <h2><i class="bi bi-person-lines-fill"></i> Donor Details</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item"><a href="donors.php">Donors</a></li>
                        <li class="breadcrumb-item active" aria-current="page">View Donor</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="donor-header">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h3 class="donor-name"><?php echo htmlspecialchars($donor['first_name'] . ' ' . $donor['last_name']); ?></h3>
                    <p class="text-muted">Donor ID: <?php echo htmlspecialchars($donor['donor_id']); ?></p>
                </div>
                <div>
                    <span class="badge bg-<?php echo $donor['is_active'] ? 'success' : 'secondary'; ?>">
                        <?php echo $donor['is_active'] ? 'Active' : 'Inactive'; ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="bi bi-info-circle"></i> Personal Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-4 info-label">Blood Type:</div>
                            <div class="col-md-8">
                                <span class="badge bg-danger"><?php echo htmlspecialchars($donor['blood_type']); ?></span>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 info-label">Gender:</div>
                            <div class="col-md-8"><?php echo htmlspecialchars($donor['gender']); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 info-label">Date of Birth:</div>
                            <div class="col-md-8"><?php echo date('M d, Y', strtotime($donor['date_of_birth'])); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 info-label">Age:</div>
                            <div class="col-md-8"><?php echo date_diff(date_create($donor['date_of_birth']), date_create('today'))->y; ?> years</div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 info-label">Contact:</div>
                            <div class="col-md-8"><?php echo htmlspecialchars($donor['contact_number']); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 info-label">Email:</div>
                            <div class="col-md-8"><?php echo htmlspecialchars($donor['email'] ?? 'N/A'); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 info-label">Last Donation:</div>
                            <div class="col-md-8"><?php echo $donor['last_donation_date'] ? date('M d, Y', strtotime($donor['last_donation_date'])) : 'Never'; ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="bi bi-geo-alt"></i> Address Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-4 info-label">Address:</div>
                            <div class="col-md-8"><?php echo htmlspecialchars($donor['address'] ?? 'N/A'); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 info-label">City:</div>
                            <div class="col-md-8"><?php echo htmlspecialchars($donor['city'] ?? 'N/A'); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 info-label">State:</div>
                            <div class="col-md-8"><?php echo htmlspecialchars($donor['state'] ?? 'N/A'); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 info-label">Zip Code:</div>
                            <div class="col-md-8"><?php echo htmlspecialchars($donor['zip_code'] ?? 'N/A'); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 info-label">Registered On:</div>
                            <div class="col-md-8"><?php echo date('M d, Y H:i', strtotime($donor['registration_date'])); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 info-label">Registered By:</div>
                            <div class="col-md-8"><?php echo htmlspecialchars($donor['registered_by'] ?? 'System'); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5><i class="bi bi-clock-history"></i> Donation History</h5>
                    <a href="add_inventory.php?donor_id=<?php echo $donor['donor_id']; ?>" class="btn btn-danger btn-sm">
                        <i class="bi bi-plus-circle"></i> Add Donation
                    </a>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($donations)): ?>
                    <p class="text-muted">No donation history found for this donor.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Blood Type</th>
                                    <th>Units</th>
                                    <th>Method</th>
                                    <th>Recorded On</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($donations as $donation): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($donation['donation_date'])); ?></td>
                                    <td><span class="badge bg-danger"><?php echo htmlspecialchars($donation['blood_type']); ?></span></td>
                                    <td><?php echo htmlspecialchars($donation['units']); ?></td>
                                    <td><?php echo htmlspecialchars($donation['collection_method']); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($donation['recorded_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex justify-content-between mb-4">
            <a href="donors.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Donors
            </a>
            <div>
                <a href="edit_donor.php?id=<?php echo $donor['donor_id']; ?>" class="btn btn-warning">
                    <i class="bi bi-pencil"></i> Edit Donor
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>