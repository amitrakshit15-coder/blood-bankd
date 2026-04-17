<?php
require_once 'config.php';

try {
    echo "<h2>Database Population Verification</h2>";
    echo "<pre>";

    // Check donors count
    $stmt = $pdo->query("SELECT COUNT(*) as total_donors FROM donors");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Total Donors: " . $result['total_donors'] . "\n\n";

    // Check blood inventory count
    $stmt = $pdo->query("SELECT COUNT(*) as total_inventory FROM blood_inventory");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Total Blood Inventory Records: " . $result['total_inventory'] . "\n\n";

    // Show some sample donors
    echo "Sample Donors:\n";
    echo str_repeat("-", 60) . "\n";
    $stmt = $pdo->query("SELECT donor_id, first_name, last_name, blood_type, city FROM donors LIMIT 5");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo sprintf("%-3s %-15s %-15s %-3s %-10s\n",
            $row['donor_id'],
            $row['first_name'],
            $row['last_name'],
            $row['blood_type'],
            $row['city']
        );
    }

    echo "\nBlood Stock Summary:\n";
    echo str_repeat("-", 40) . "\n";
    $stmt = $pdo->query("SELECT * FROM blood_stock_view ORDER BY blood_type");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo sprintf("%-3s Available: %-4s Used: %-4s Expired: %-4s Total: %-4s\n",
            $row['blood_type'],
            $row['available_units'],
            $row['used_units'],
            $row['expired_units'],
            $row['total_units']
        );
    }

    echo "\n✅ Database populated successfully!\n";

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>