<?php
require_once 'config.php';
require_once 'functions.php';

// Kunin ang parameters mula sa URL
$id = $_GET['id'] ?? null;
$currentStatus = $_GET['status'] ?? null;

if (!$id || !$currentStatus) {
    header("Location: teachers.php");
    exit;
}

// Baligtarin ang status
$newStatus = ($currentStatus == 'active') ? 'inactive' : 'active';

try {
    $pdo = db();
    $pdo->beginTransaction();

    // 1. I-update ang status sa teachers table
    $stmt = $pdo->prepare("UPDATE teachers SET status = ? WHERE id = ?");
    $stmt->execute([$newStatus, $id]);

    // 2. KUNG ginawang INACTIVE, i-cancel ang lahat ng active assignments niya
    if ($newStatus == 'inactive') {
        $stmt = $pdo->prepare("UPDATE assignments SET status = 'cancelled' WHERE teacher_id = ? AND status = 'active'");
        $stmt->execute([$id]);
        
        // Opsyonal: I-update ang schedules table status pabalik sa 'open' 
        // para lumitaw ulit sa unassigned list
        $stmt = $pdo->prepare("UPDATE schedules SET status = 'open' 
                               WHERE id IN (SELECT schedule_id FROM assignments WHERE teacher_id = ?)");
        $stmt->execute([$id]);
    }

    $pdo->commit();
    
    // Success! Balik sa teachers page na may success message
    header("Location: teachers.php?msg=status_updated");
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    // Sa production, mas mainam na i-log ang error imbes na i-die
    die("Database Error: " . $e->getMessage());
}