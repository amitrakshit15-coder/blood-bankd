<?php
require_once 'config.php';

try {
    echo "<h2>Adding Blood Inventory Data</h2>";
    echo "<pre>";

    // Get all donors
    $stmt = $pdo->query("SELECT donor_id, blood_type FROM donors");
    $donors = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $collectionMethods = ['Whole Blood', 'Plasma', 'Platelets'];
    $inventoryCount = 0;

    echo "Adding blood inventory for each donor...\n";

    foreach ($donors as $donor) {
        // Add 1-3 donations per donor
        $numDonations = rand(1, 3);

        for ($i = 0; $i < $numDonations; $i++) {
            $donationDate = date('Y-m-d', strtotime('-' . rand(1, 365) . ' days'));
            $expiryDate = date('Y-m-d', strtotime($donationDate . ' +42 days'));
            $units = rand(1, 2) + (rand(0, 1) * 0.5); // 1.0, 1.5, or 2.0 units
            $collectionMethod = $collectionMethods[array_rand($collectionMethods)];

            // Insert directly into blood_inventory
            $stmt = $pdo->prepare("INSERT INTO blood_inventory (donor_id, blood_type, units, donation_date, expiry_date, collection_method, added_by) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([
                $donor['donor_id'],
                $donor['blood_type'],
                $units,
                $donationDate,
                $expiryDate,
                $collectionMethod
            ]);

            $inventoryCount++;
            echo "✓ Added: Donor {$donor['donor_id']}, {$units} units {$donor['blood_type']}, {$collectionMethod}\n";
        }
    }

    // Update expired blood status
    echo "\nUpdating expired blood status...\n";
    $pdo->query("CALL UpdateExpiredBloodStatus()");

    echo "\n" . str_repeat("=", 50) . "\n";
    echo "SUMMARY:\n";
    echo "- Added $inventoryCount blood inventory records\n";
    echo "- Updated expired blood status\n";
    echo str_repeat("=", 50) . "\n";

    echo "\n✅ Blood inventory data added successfully!\n";

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>