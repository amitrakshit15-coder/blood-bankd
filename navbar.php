<?php
require_once 'config.php';
$user = getCurrentUser();
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-danger shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">
            <i class="bi bi-droplet-fill"></i> Blood Bank
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?php echo in_array(basename($_SERVER['PHP_SELF']), ['add_donor.php', 'donors.php', 'view_donor.php', 'edit_donor.php']) ? 'active' : ''; ?>" href="#" id="donorDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-people-fill"></i> Donors
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="add_donor.php"><i class="bi bi-plus-circle"></i> Add Donor</a></li>
                        <li><a class="dropdown-item" href="donors.php"><i class="bi bi-list-ul"></i> Donor List</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?php echo in_array(basename($_SERVER['PHP_SELF']), ['add_inventory.php', 'inventory.php', 'blood_stock.php']) ? 'active' : ''; ?>" href="#" id="inventoryDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-clipboard2-pulse"></i> Inventory
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="add_inventory.php"><i class="bi bi-plus-circle"></i> Add Inventory</a></li>
                        <li><a class="dropdown-item" href="inventory.php"><i class="bi bi-list-ul"></i> View Inventory</a></li>
                        <li><a class="dropdown-item" href="blood_stock.php"><i class="bi bi-graph-up"></i> Blood Stock</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'emergency.php' ? 'active' : ''; ?>" href="emergency.php">
                        <i class="bi bi-exclamation-triangle-fill"></i> Emergency Panel
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'donations.php' ? 'active' : ''; ?>" href="donations.php">
                        <i class="bi bi-clock-history"></i> Donation History
                    </a>
                </li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($user['username']); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person"></i> Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>
