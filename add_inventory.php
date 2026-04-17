<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();
$errors = [];
$success = '';

// Fetch active donors for dropdown
$donors = $pdo->query("SELECT donor_id, first_name, last_name, blood_type FROM donors WHERE is_active = TRUE ORDER BY last_name, first_name")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $donorId = $_POST['donor_id'] ?: null; // Allow null for anonymous donations
    $bloodType = $_POST['blood_type'];
    $units = $_POST['units'];
    $donationDate = $_POST['donation_date'];
    $collectionMethod = $_POST['collection_method'];
    
    // Calculate expiry date (42 days for whole blood)
    $expiryDate = date('Y-m-d', strtotime($donationDate . ' +42 days'));
    
    // Validate inputs
    if (empty($units) || $units <= 0 || $units > 2) {
        $errors[] = 'Units must be between 0.1 and 2.0';
    }
    if (empty($donationDate)) {
        $errors[] = 'Donation date is required';
    }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Call the stored procedure with all required parameters
            $stmt = $pdo->prepare("CALL AddBloodInventory(?, ?, ?, ?, ?, ?, ?, @inventory_id)");
            $stmt->execute([
                $donorId, 
                $bloodType, 
                $units, 
                $donationDate, 
                $expiryDate, 
                $collectionMethod, 
                $user['user_id']
            ]);
            
            // Get the inserted inventory ID
            $inventoryId = $pdo->query("SELECT @inventory_id AS inventory_id")->fetch(PDO::FETCH_ASSOC)['inventory_id'];
            
            $pdo->commit();
            
            $success = '<div class="alert alert-success">Blood inventory added successfully! <a href="inventory.php">View Inventory</a></div>';
            
            // Clear form if success
            $_POST = [];
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Error adding blood inventory: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Bank - Add Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .form-section {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .section-title {
            color: #dc3545;
            margin-bottom: 15px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row mb-4">
            <div class="col-md-12">
                <h2><i class="bi bi-plus-circle"></i> Add Blood Inventory</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item"><a href="inventory.php">Inventory</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Add Inventory</li>
                    </ol>
                </nav>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php echo $success; ?>

        <form method="POST">
            <div class="form-section">
                <h5 class="section-title"><i class="bi bi-droplet-fill"></i> Donation Information</h5>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="donor_id" class="form-label">Donor (optional for anonymous donations)</label>
                        <select class="form-select" id="donor_id" name="donor_id">
                            <option value="">Select Donor (or leave blank for anonymous)</option>
                            <?php foreach ($donors as $donor): ?>
                                <option value="<?php echo $donor['donor_id']; ?>" 
                                    <?php echo ($_POST['donor_id'] ?? '') == $donor['donor_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($donor['last_name'] . ', ' . $donor['first_name'] . ' (' . $donor['blood_type'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="blood_type" class="form-label">Blood Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="blood_type" name="blood_type" required>
                            <option value="A+" <?php echo ($_POST['blood_type'] ?? '') === 'A+' ? 'selected' : ''; ?>>A+</option>
                            <option value="A-" <?php echo ($_POST['blood_type'] ?? '') === 'A-' ? 'selected' : ''; ?>>A-</option>
                            <option value="B+" <?php echo ($_POST['blood_type'] ?? '') === 'B+' ? 'selected' : ''; ?>>B+</option>
                            <option value="B-" <?php echo ($_POST['blood_type'] ?? '') === 'B-' ? 'selected' : ''; ?>>B-</option>
                            <option value="AB+" <?php echo ($_POST['blood_type'] ?? '') === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                            <option value="AB-" <?php echo ($_POST['blood_type'] ?? '') === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                            <option value="O+" <?php echo ($_POST['blood_type'] ?? '') === 'O+' ? 'selected' : ''; ?>>O+</option>
                            <option value="O-" <?php echo ($_POST['blood_type'] ?? '') === 'O-' ? 'selected' : ''; ?>>O-</option>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="units" class="form-label">Units <span class="text-danger">*</span></label>
                        <input type="number" step="0.1" min="0.1" max="2" class="form-control" id="units" name="units" 
                               value="<?php echo $_POST['units'] ?? ''; ?>" required>
                        <small class="text-muted">Between 0.1 and 2.0 units</small>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="donation_date" class="form-label">Donation Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="donation_date" name="donation_date" 
                               value="<?php echo $_POST['donation_date'] ?? date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="collection_method" class="form-label">Collection Method <span class="text-danger">*</span></label>
                        <select class="form-select" id="collection_method" name="collection_method" required>
                            <option value="Whole Blood" <?php echo ($_POST['collection_method'] ?? '') === 'Whole Blood' ? 'selected' : ''; ?>>Whole Blood</option>
                            <option value="Plasma" <?php echo ($_POST['collection_method'] ?? '') === 'Plasma' ? 'selected' : ''; ?>>Plasma</option>
                            <option value="Platelets" <?php echo ($_POST['collection_method'] ?? '') === 'Platelets' ? 'selected' : ''; ?>>Platelets</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between">
                <a href="inventory.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Inventory
                </a>
                <button type="submit" class="btn btn-danger">
                    <i class="bi bi-save"></i> Save Inventory
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update blood type when donor is selected
        document.getElementById('donor_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                const bloodType = selectedOption.textContent.match(/\((.*?)\)/)[1];
                document.getElementById('blood_type').value = bloodType;
            }
        });
    </script>
</body>
</html>