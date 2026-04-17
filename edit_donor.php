<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();
$errors = [];
$success = '';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $gender = $_POST['gender'];
    $dob = $_POST['date_of_birth'];
    $bloodType = $_POST['blood_type'];
    $contact = trim($_POST['contact_number']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $state = trim($_POST['state']);
    $zipCode = trim($_POST['zip_code']);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    // Validate inputs
    if (empty($firstName)) $errors[] = 'First name is required';
    if (empty($lastName)) $errors[] = 'Last name is required';
    if (empty($dob)) $errors[] = 'Date of birth is required';
    if (empty($contact)) $errors[] = 'Contact number is required';
    
    if (empty($errors)) {
        try {
            $pdo->prepare("CALL UpdateDonor(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
               ->execute([
                   $donorId,
                   $firstName, $lastName, $gender, $dob, $bloodType,
                   $contact, $email, $address, $city, $state, $zipCode,
                   $isActive, $user['user_id']
               ]);
            
            $success = '<div class="alert alert-success">Donor updated successfully! <a href="view_donor.php?id='.$donorId.'">View donor</a></div>';
            
            // Refresh donor data
            $stmt = $pdo->prepare("CALL GetDonorById(?)");
            $stmt->execute([$donorId]);
            $donor = $stmt->fetch(PDO::FETCH_ASSOC);
            $stmt->closeCursor();
        } catch (PDOException $e) {
            $errors[] = 'Error updating donor: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Bank - Edit Donor</title>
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
                <h2><i class="bi bi-person-fill-gear"></i> Edit Donor</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item"><a href="donors.php">Donors</a></li>
                        <li class="breadcrumb-item"><a href="view_donor.php?id=<?php echo $donorId; ?>">View Donor</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Edit Donor</li>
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
                <h5 class="section-title"><i class="bi bi-person-lines-fill"></i> Personal Information</h5>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="first_name" name="first_name" 
                               value="<?php echo htmlspecialchars($donor['first_name']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="last_name" name="last_name" 
                               value="<?php echo htmlspecialchars($donor['last_name']); ?>" required>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="gender" class="form-label">Gender <span class="text-danger">*</span></label>
                        <select class="form-select" id="gender" name="gender" required>
                            <option value="Male" <?php echo $donor['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo $donor['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo $donor['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="date_of_birth" class="form-label">Date of Birth <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" 
                               value="<?php echo htmlspecialchars($donor['date_of_birth']); ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="blood_type" class="form-label">Blood Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="blood_type" name="blood_type" required>
                            <option value="A+" <?php echo $donor['blood_type'] === 'A+' ? 'selected' : ''; ?>>A+</option>
                            <option value="A-" <?php echo $donor['blood_type'] === 'A-' ? 'selected' : ''; ?>>A-</option>
                            <option value="B+" <?php echo $donor['blood_type'] === 'B+' ? 'selected' : ''; ?>>B+</option>
                            <option value="B-" <?php echo $donor['blood_type'] === 'B-' ? 'selected' : ''; ?>>B-</option>
                            <option value="AB+" <?php echo $donor['blood_type'] === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                            <option value="AB-" <?php echo $donor['blood_type'] === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                            <option value="O+" <?php echo $donor['blood_type'] === 'O+' ? 'selected' : ''; ?>>O+</option>
                            <option value="O-" <?php echo $donor['blood_type'] === 'O-' ? 'selected' : ''; ?>>O-</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h5 class="section-title"><i class="bi bi-telephone-fill"></i> Contact Information</h5>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="contact_number" class="form-label">Contact Number <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control" id="contact_number" name="contact_number" 
                               value="<?php echo htmlspecialchars($donor['contact_number']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo htmlspecialchars($donor['email']); ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="address" class="form-label">Address</label>
                    <textarea class="form-control" id="address" name="address" rows="2"><?php echo htmlspecialchars($donor['address']); ?></textarea>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="city" class="form-label">City</label>
                        <input type="text" class="form-control" id="city" name="city" 
                               value="<?php echo htmlspecialchars($donor['city']); ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="state" class="form-label">State</label>
                        <input type="text" class="form-control" id="state" name="state" 
                               value="<?php echo htmlspecialchars($donor['state']); ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="zip_code" class="form-label">Zip Code</label>
                        <input type="text" class="form-control" id="zip_code" name="zip_code" 
                               value="<?php echo htmlspecialchars($donor['zip_code']); ?>">
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h5 class="section-title"><i class="bi bi-gear-fill"></i> Additional Settings</h5>
                <div class="mb-3 form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                           <?php echo $donor['is_active'] ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="is_active">Active Donor</label>
                </div>
            </div>

            <div class="d-flex justify-content-between">
                <a href="view_donor.php?id=<?php echo $donorId; ?>" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Donor
                </a>
                <div>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-save"></i> Update Donor
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>