<?php
require_once 'config.php';
require_once 'functions.php';

if (isset($_POST['import'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    $handle = fopen($file, "r");
    fgetcsv($handle); // Laktawan ang Header Row

    try {
        db()->beginTransaction();

        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $name = $data[0];
            $emp_id = $data[1];
            $subject_code = $data[2]; // e.g., CS1A
            $day = $data[3];          // e.g., MWF o Monday
            $t_start = date("H:i:s", strtotime($data[4]));
            $t_end = date("H:i:s", strtotime($data[5]));

            // 1. Kuhanin ang Teacher ID
            $stmt = db()->prepare("SELECT id FROM teachers WHERE employee_id = ?");
            $stmt->execute([$emp_id]);
            $teacher = $stmt->fetch();
            if (!$teacher) continue; // Skip kung wala ang teacher sa records
            $tid = $teacher['id'];

            // 2. CHECK AVAILABILITY: Available ba si Prof sa oras na ito?
            // (Reference sa Image 1: teacher_availability table)
            $availCheck = db()->prepare("SELECT COUNT(*) FROM teacher_availability 
                WHERE teacher_id = ? AND day_of_week LIKE ? 
                AND time_start <= ? AND time_end >= ?");
            $availCheck->execute([$tid, "%$day%", $t_start, $t_end]);

            if ($availCheck->fetchColumn() == 0) {
                // Skip o mag-error kung hindi available ang prof sa oras na iyon
                continue; 
            }

            // 3. CHECK CONFLICT: May naka-assign na bang prof sa subject na ito sa oras na iyon?
            // (Reference sa Image 2: class_schedule table)
            $schedCheck = db()->prepare("SELECT COUNT(*) FROM class_schedule 
                WHERE subject_code = ? AND days = ? 
                AND ((time_start < ? AND time_end > ?) OR (time_start < ? AND time_end > ?))");
            // Dito chine-check kung may "agawan" sa subject slot
            $schedCheck->execute([$subject_code, $day, $t_end, $t_start, $t_start, $t_end]);

            if ($schedCheck->fetchColumn() == 0) {
                // 4. UPDATE O INSERT: I-assign ang Prof sa Subject Schedule
                $updateSched = db()->prepare("UPDATE class_schedule SET teacher_id = ? 
                    WHERE subject_code = ? AND days = ? AND time_start = ?");
                $updateSched->execute([$tid, $subject_code, $day, $t_start]);
            }
        }

        db()->commit();
        header("Location: teachers.php?msg=import_done");
    } catch (Exception $e) {
        db()->rollBack();
        die("Import Error: " . $e->getMessage());
    }
}