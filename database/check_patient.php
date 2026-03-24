<?php
require_once __DIR__ . "/../config/database.php";
$pdo = getDatabaseConnection();

echo "=== Patients with email ashim@bmcteachinghospital.com ===\n";
$stmt = $pdo->prepare("SELECT id, patient_id, first_name, last_name, full_name, email, phone, primary_patient_id, relationship, relationship_note FROM patients WHERE email = ?");
$stmt->execute(["ashim@bmcteachinghospital.com"]);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($patients);

echo "\n=== Users linked to these patients ===\n";
foreach ($patients as $p) {
    $stmt = $pdo->prepare("SELECT id, username, email, patient_id, role_id FROM users WHERE patient_id = ?");
    $stmt->execute([$p["id"]]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Patient " . $p["patient_id"] . " (db id: " . $p["id"] . "): ";
    if ($user) {
        echo "Has user account - " . $user["username"] . "\n";
    } else {
        echo "NO user account\n";
    }
}

echo "\n=== Family Relationships ===\n";
foreach ($patients as $p) {
    echo $p["patient_id"] . " (" . $p["full_name"] . "): ";
    if ($p["primary_patient_id"]) {
        $stmt = $pdo->prepare("SELECT patient_id, full_name FROM patients WHERE id = ?");
        $stmt->execute([$p["primary_patient_id"]]);
        $head = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "Member of family headed by " . $head["patient_id"] . " (" . $head["full_name"] . "), relationship: " . $p["relationship"] . "\n";
    } else {
        echo "HEAD of family (or standalone)\n";
    }
}
