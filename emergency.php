<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();

$bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
$searchType = $_GET['blood_type'] ?? '';
$lowStockThreshold = 2.0;
$formErrors = [];
$formSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_emergency_contact'])) {
    $name = trim($_POST['name'] ?? '');
    $contactNumber = trim($_POST['contact_number'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($name === '') {
        $formErrors[] = 'Name is required.';
    }
    if ($contactNumber === '') {
        $formErrors[] = 'Contact number is required.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $formErrors[] = 'Please enter a valid email address.';
    }

    if (empty($formErrors)) {
        try {
            $insertStmt = $pdo->prepare("
                INSERT INTO emergency_contacts (name, contact_number, email, city, state, notes, is_active)
                VALUES (?, ?, ?, ?, ?, ?, 1)
            ");
            $insertStmt->execute([
                $name,
                $contactNumber,
                $email !== '' ? $email : null,
                $city !== '' ? $city : null,
                $state !== '' ? $state : null,
                $notes !== '' ? $notes : null
            ]);

            $formSuccess = 'Emergency contact added successfully.';
            $_POST = [];
        } catch (PDOException $e) {
            $formErrors[] = 'Could not save emergency contact: ' . $e->getMessage();
        }
    }
}

$stockStmt = $pdo->query("
    SELECT blood_type, available_units, used_units, expired_units, total_units
    FROM blood_stock_view
    ORDER BY FIELD(blood_type, 'O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-')
");
$stock = $stockStmt->fetchAll(PDO::FETCH_ASSOC);

$donorStmt = $pdo->prepare("
    SELECT first_name, last_name, blood_type, contact_number, city, state, last_donation_date
    FROM donors
    WHERE is_active = 1
      AND (? = '' OR blood_type = ?)
    ORDER BY last_donation_date DESC
    LIMIT 50
");
$donorStmt->execute([$searchType, $searchType]);
$donors = $donorStmt->fetchAll(PDO::FETCH_ASSOC);

$partnerStmt = $pdo->prepare("
    SELECT name, contact_number, email, city, state, notes
    FROM emergency_contacts
    WHERE is_active = 1
    ORDER BY created_at DESC
");
$partnerStmt->execute();
$partnerBanks = $partnerStmt->fetchAll(PDO::FETCH_ASSOC);

$lowStock = array_filter($stock, function ($row) use ($lowStockThreshold) {
    return (float) $row['available_units'] <= $lowStockThreshold;
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Bank - Emergency Contacts</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .hero-card {
            border: 0;
            overflow: hidden;
            background: linear-gradient(135deg, #dc3545 0%, #b02a37 100%);
            color: #fff;
        }
        .hero-card .badge {
            width: fit-content;
        }
        .metric-card,
        .contact-card {
            border: 1px solid rgba(220, 53, 69, 0.1);
            border-radius: 14px;
            background-color: #fff;
        }
        .metric-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            font-size: 1.2rem;
        }
        .contact-card {
            height: 100%;
            box-shadow: 0 0.5rem 1rem rgba(33, 37, 41, 0.05);
        }
        .form-card {
            border: 1px solid rgba(220, 53, 69, 0.12);
            border-radius: 14px;
            background-color: #fff;
        }
        .contact-card p:last-child {
            margin-bottom: 0;
        }
        .section-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        @media (max-width: 767.98px) {
            .section-title {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row mb-4">
            <div class="col-md-12">
                <h2><i class="bi bi-exclamation-triangle-fill text-danger"></i> Emergency Blood Panel</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Emergency</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card hero-card shadow-sm">
                    <div class="card-body p-4">
                        <div class="row g-4 align-items-center">
                            <div class="col-lg-8">
                                <span class="badge bg-light text-danger mb-3">Emergency Coordination</span>
                                <h3 class="mb-2">Reach donors fast when blood stock runs low</h3>
                                <p class="mb-0">This page is connected to your `emergency_contacts` table and active donor list, so staff can find urgent contacts quickly in the same red dashboard theme.</p>
                            </div>
                            <div class="col-lg-4">
                                <div class="row g-3">
                                    <div class="col-6">
                                        <div class="metric-card p-3 h-100 text-dark">
                                            <div class="metric-icon mb-2"><i class="bi bi-building"></i></div>
                                            <div class="small text-muted">Active Partners</div>
                                            <div class="h4 mb-0"><?php echo count($partnerBanks); ?></div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="metric-card p-3 h-100 text-dark">
                                            <div class="metric-icon mb-2"><i class="bi bi-exclamation-octagon"></i></div>
                                            <div class="small text-muted">Low Stock Groups</div>
                                            <div class="h4 mb-0"><?php echo count($lowStock); ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12 mb-4">
                <div class="card shadow-sm form-card">
                    <div class="card-header bg-white">
                        <div class="section-title">
                            <h5 class="mb-0"><i class="bi bi-plus-circle-fill"></i> Add New Emergency Info</h5>
                            <span class="text-muted small">Save a new hospital, club, or partner contact</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($formErrors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($formErrors as $error): ?>
                                        <li><?php echo htmlspecialchars($error); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if ($formSuccess): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($formSuccess); ?></div>
                        <?php endif; ?>

                        <form method="post" action="emergency.php<?php echo $searchType !== '' ? '?blood_type=' . urlencode($searchType) : ''; ?>">
                            <input type="hidden" name="add_emergency_contact" value="1">
                            <div class="row g-3">
                                <div class="col-md-6 col-xl-4">
                                    <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6 col-xl-4">
                                    <label for="contact_number" class="form-label">Contact Number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="contact_number" name="contact_number" value="<?php echo htmlspecialchars($_POST['contact_number'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6 col-xl-4">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 col-xl-3">
                                    <label for="city" class="form-label">City</label>
                                    <input type="text" class="form-control" id="city" name="city" value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 col-xl-3">
                                    <label for="state" class="form-label">State</label>
                                    <input type="text" class="form-control" id="state" name="state" value="<?php echo htmlspecialchars($_POST['state'] ?? ''); ?>">
                                </div>
                                <div class="col-xl-6">
                                    <label for="notes" class="form-label">Notes</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="1" placeholder="Optional emergency details"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                                </div>
                                <div class="col-12 d-flex justify-content-end">
                                    <button type="submit" class="btn btn-danger">
                                        <i class="bi bi-save"></i> Add Emergency Info
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white">
                        <div class="section-title">
                            <h5 class="mb-0"><i class="bi bi-graph-up-arrow"></i> Current Stock Status</h5>
                            <span class="badge bg-danger">Low stock when &lt;= <?php echo number_format($lowStockThreshold, 1); ?> units</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Blood Type</th>
                                        <th class="text-end">Available</th>
                                        <th class="text-end">Used</th>
                                        <th class="text-end">Expired</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($stock as $row): ?>
                                        <tr class="<?php echo (float) $row['available_units'] <= $lowStockThreshold ? 'table-danger' : ''; ?>">
                                            <td><strong><?php echo htmlspecialchars($row['blood_type']); ?></strong></td>
                                            <td class="text-end"><?php echo number_format($row['available_units'], 2); ?></td>
                                            <td class="text-end"><?php echo number_format($row['used_units'], 2); ?></td>
                                            <td class="text-end"><?php echo number_format($row['expired_units'], 2); ?></td>
                                            <td class="text-end"><?php echo number_format($row['total_units'], 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white">
                        <div class="section-title">
                            <h5 class="mb-0"><i class="bi bi-people-fill"></i> Active Donor Contacts</h5>
                            <span class="text-muted small">Responsive donor list by blood group</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <form class="row g-2 mb-3" method="get" action="emergency.php">
                            <div class="col-md-8">
                                <select name="blood_type" class="form-select">
                                    <option value="">All Blood Types</option>
                                    <?php foreach ($bloodTypes as $type): ?>
                                        <option value="<?php echo $type; ?>" <?php echo $type === $searchType ? 'selected' : ''; ?>><?php echo $type; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-danger w-100"><i class="bi bi-search"></i> Filter</button>
                            </div>
                        </form>

                        <?php if (empty($donors)): ?>
                            <div class="alert alert-info mb-0">No active donors found for this blood type.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Donor</th>
                                            <th>Blood</th>
                                            <th>Contact</th>
                                            <th>Location</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($donors as $donor): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($donor['first_name'] . ' ' . $donor['last_name']); ?></td>
                                                <td><span class="badge bg-danger"><?php echo htmlspecialchars($donor['blood_type']); ?></span></td>
                                                <td>
                                                    <a href="tel:<?php echo htmlspecialchars($donor['contact_number']); ?>">
                                                        <?php echo htmlspecialchars($donor['contact_number']); ?>
                                                    </a>
                                                </td>
                                                <td><?php echo htmlspecialchars(trim(($donor['city'] ?? '') . ' ' . ($donor['state'] ?? '')) ?: 'N/A'); ?></td>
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

        <div class="row">
            <div class="col-md-12 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <div class="section-title">
                            <h5 class="mb-0"><i class="bi bi-building"></i> Partner Banks and Emergency Clubs</h5>
                            <span class="text-muted small">Loaded from `emergency_contacts`</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($partnerBanks)): ?>
                            <div class="alert alert-info mb-0">No active emergency partners found in the `emergency_contacts` table.</div>
                        <?php else: ?>
                            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                                <?php foreach ($partnerBanks as $bank): ?>
                                    <div class="col">
                                        <div class="card contact-card border-danger">
                                            <div class="card-body">
                                                <h6 class="card-title mb-2"><?php echo htmlspecialchars($bank['name']); ?></h6>
                                                <p class="mb-1"><strong>Location:</strong> <?php echo htmlspecialchars(trim(($bank['city'] ?? '') . ', ' . ($bank['state'] ?? ''), ', ') ?: 'N/A'); ?></p>
                                                <p class="mb-1">
                                                    <strong>Phone:</strong>
                                                    <a href="tel:<?php echo htmlspecialchars($bank['contact_number']); ?>">
                                                        <?php echo htmlspecialchars($bank['contact_number']); ?>
                                                    </a>
                                                </p>
                                                <p class="mb-2">
                                                    <strong>Email:</strong>
                                                    <?php if (!empty($bank['email'])): ?>
                                                        <a href="mailto:<?php echo htmlspecialchars($bank['email']); ?>">
                                                            <?php echo htmlspecialchars($bank['email']); ?>
                                                        </a>
                                                    <?php else: ?>
                                                        N/A
                                                    <?php endif; ?>
                                                </p>
                                                <p class="text-muted small"><?php echo htmlspecialchars($bank['notes'] ?: 'Emergency support contact'); ?></p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
