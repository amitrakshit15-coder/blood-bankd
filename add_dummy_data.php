<?php
require_once 'config.php';

// Bangladeshi names for dummy data
$bangladeshiNames = [
    ['first' => 'Rahman', 'last' => 'Ahmed', 'gender' => 'Male'],
    ['first' => 'Fatima', 'last' => 'Begum', 'gender' => 'Female'],
    ['first' => 'Mohammad', 'last' => 'Islam', 'gender' => 'Male'],
    ['first' => 'Ayesha', 'last' => 'Khan', 'gender' => 'Female'],
    ['first' => 'Abdul', 'last' => 'Karim', 'gender' => 'Male'],
    ['first' => 'Rina', 'last' => 'Akter', 'gender' => 'Female'],
    ['first' => 'Hasan', 'last' => 'Mahmud', 'gender' => 'Male'],
    ['first' => 'Nusrat', 'last' => 'Jahan', 'gender' => 'Female'],
    ['first' => 'Kamal', 'last' => 'Hossain', 'gender' => 'Male'],
    ['first' => 'Shirin', 'last' => 'Sultana', 'gender' => 'Female'],
    ['first' => 'Jamal', 'last' => 'Uddin', 'gender' => 'Male'],
    ['first' => 'Laila', 'last' => 'Parvin', 'gender' => 'Female'],
    ['first' => 'Rafiq', 'last' => 'Islam', 'gender' => 'Male'],
    ['first' => 'Mina', 'last' => 'Khatun', 'gender' => 'Female'],
    ['first' => 'Sultan', 'last' => 'Ahmed', 'gender' => 'Male']
];

$bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
$dhakaAreas = ['Dhanmondi', 'Gulshan', 'Banani', 'Uttara', 'Mirpur', 'Mohammadpur', 'Old Dhaka', 'New Market'];

try {
    echo "<h2>Adding Dummy Data to Blood Bank Database</h2>";
    echo "<pre>";

    // Add donors
    echo "Adding Donors...\n";
    $donorIds = [];
    foreach ($bangladeshiNames as $index => $name) {
        $birthYear = rand(1980, 2005);
        $birthMonth = rand(1, 12);
        $birthDay = rand(1, 28);
        $dob = sprintf('%04d-%02d-%02d', $birthYear, $birthMonth, $birthDay);

        $bloodType = $bloodTypes[array_rand($bloodTypes)];
        $phone = '01' . rand(7, 9) . rand(10000000, 99999999);
        $email = strtolower($name['first'] . '.' . $name['last'] . '@gmail.com');
        $address = rand(1, 999) . ' ' . ['Road', 'Lane', 'Street'][rand(0, 2)] . ', ' . $dhakaAreas[array_rand($dhakaAreas)];
        $city = 'Dhaka';
        $state = 'Dhaka';
        $zip = rand(1000, 1999);

        $stmt = $pdo->prepare("CALL AddDonor(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, @donor_id)");
        $stmt->execute([
            $name['first'],
            $name['last'],
            $name['gender'],
            $dob,
            $bloodType,
            $phone,
            $email,
            $address,
            $city,
            $state,
            $zip
        ]);

        // Get the inserted donor ID
        $result = $pdo->query("SELECT @donor_id as donor_id");
        $donorId = $result->fetch(PDO::FETCH_ASSOC)['donor_id'];
        $donorIds[] = $donorId;

        echo "✓ Added donor: {$name['first']} {$name['last']} (ID: $donorId, Blood: $bloodType)\n";
    }

    // Add blood inventory for some donors
    echo "\nAdding Blood Inventory...\n";
    $collectionMethods = ['Whole Blood', 'Plasma', 'Platelets'];
    $inventoryCount = 0;

    foreach ($donorIds as $donorId) {
        // Add 1-3 donations per donor
        $numDonations = rand(1, 3);

        for ($i = 0; $i < $numDonations; $i++) {
            $donationDate = date('Y-m-d', strtotime('-' . rand(1, 365) . ' days'));
            $expiryDate = date('Y-m-d', strtotime($donationDate . ' +42 days')); // 42 days expiry for whole blood
            $units = rand(1, 2) + (rand(0, 1) * 0.5); // 1.0, 1.5, or 2.0 units
            $collectionMethod = $collectionMethods[array_rand($collectionMethods)];

            // Get donor's blood type
            $stmt = $pdo->prepare("SELECT blood_type FROM donors WHERE donor_id = ?");
            $stmt->execute([$donorId]);
            $donor = $stmt->fetch(PDO::FETCH_ASSOC);
            $bloodType = $donor['blood_type'];

            $stmt = $pdo->prepare("CALL AddBloodInventory(?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([
                $donorId,
                $bloodType,
                $units,
                $donationDate,
                $expiryDate,
                $collectionMethod
            ]);

            $inventoryCount++;
            echo "✓ Added inventory: Donor $donorId, $units units $bloodType, $collectionMethod\n";
        }
    }

    // Update expired blood status
    echo "\nUpdating expired blood status...\n";
    $pdo->query("CALL UpdateExpiredBloodStatus()");

    echo "\n" . str_repeat("=", 50) . "\n";
    echo "SUMMARY:\n";
    echo "- Added " . count($donorIds) . " donors\n";
    echo "- Added $inventoryCount blood inventory records\n";
    echo "- Updated expired blood status\n";
    echo str_repeat("=", 50) . "\n";

    echo "\n✅ Dummy data added successfully!\n";
    echo "You can now view the data in your application.\n";

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>