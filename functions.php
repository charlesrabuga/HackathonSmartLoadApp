<?php
require_once __DIR__ . '/config.php';

// ══════════════════════════════════════════
//  IMPORT TEACHERS CSV
//  Columns: employee_id, full_name, email, department, position,
//           max_units, expertise (pipe-separated), available_days
//           (pipe-separated e.g. Monday|Wednesday|Friday),
//           time_start (HH:MM), time_end (HH:MM)
// ══════════════════════════════════════════
function importTeachers(string $path): array {
    $pdo    = db();
    $handle = fopen($path, 'r');
    $header = array_map('strtolower', array_map('trim', fgetcsv($handle)));
    $count  = 0; $skipped = []; $errors = [];

    $ins = $pdo->prepare("INSERT INTO teachers
        (employee_id,full_name,email,department,position,max_units,status)
        VALUES (?,?,?,?,?,?,'active')
        ON DUPLICATE KEY UPDATE
          full_name=VALUES(full_name), email=VALUES(email),
          department=VALUES(department), position=VALUES(position),
          max_units=VALUES(max_units), status='active'");

    $delExp  = $pdo->prepare("DELETE FROM teacher_expertise    WHERE teacher_id=?");
    $delAvl  = $pdo->prepare("DELETE FROM teacher_availability WHERE teacher_id=?");
    $insExp  = $pdo->prepare("INSERT INTO teacher_expertise (teacher_id,subject_area) VALUES (?,?)");
    $insAvl  = $pdo->prepare("INSERT INTO teacher_availability
                               (teacher_id,day_of_week,time_start,time_end) VALUES (?,?,?,?)");
    $getId   = $pdo->prepare("SELECT id FROM teachers WHERE employee_id=?");

    $row = 1;
    while (($data = fgetcsv($handle)) !== false) {
        $row++;
        if (count($data) < 2) continue;
        $col = [];
        foreach ($header as $i => $h) $col[$h] = trim($data[$i] ?? '');

        // --- AUTOMATIC CLEANING ---
        $empId = strtoupper(preg_replace('/\s+/', '', $col['employee_id'] ?? ''));
        $name  = ucwords(strtolower($col['full_name'] ?? ''));
        $email = strtolower(trim($col['email'] ?? ''));
        
        if (!$empId || !$name) { $skipped[] = "Row $row: missing employee_id or full_name"; continue; }

        try {
            $ins->execute([
                $empId, $name,
                $email,
                ucwords(strtolower($col['department'] ?? '')),
                ucwords(strtolower($col['position'] ?? 'Instructor')),
                (int)($col['max_units'] ?? 21),
            ]);
            $getId->execute([$empId]);
            $tid = (int)$getId->fetchColumn();

            // Expertise - Auto-standardize (CS|it -> CS|IT)
            $delExp->execute([$tid]);
            foreach (explode('|', $col['expertise'] ?? '') as $area) {
                $area = strtoupper(trim($area));
                if ($area) $insExp->execute([$tid, $area]);
            }

            // Availability - Auto-standardize time format
            $delAvl->execute([$tid]);
            $ts = date("H:i", strtotime($col['time_start'] ?? '07:00'));
            $te = date("H:i", strtotime($col['time_end'] ?? '20:00'));
            
            $days = explode('|', $col['available_days'] ?? 'Monday|Tuesday|Wednesday|Thursday|Friday');
            $validDays = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
            foreach ($days as $d) {
                $d = ucwords(strtolower(trim($d)));
                if (in_array($d, $validDays)) {
                    $insAvl->execute([$tid, $d, $ts.':00', $te.':00']);
                }
            }
            $count++;
        } catch (PDOException $e) {
            $errors[] = "Row $row ($empId): " . $e->getMessage();
        }
    }
    fclose($handle);
    return compact('count','skipped','errors');
}

// ══════════════════════════════════════════
//  IMPORT SUBJECTS + SCHEDULES CSV
// ══════════════════════════════════════════
function importSubjectsSchedules(string $path): array {
    $pdo    = db();
    $handle = fopen($path, 'r');
    $header = array_map('strtolower', array_map('trim', fgetcsv($handle)));
    $subCount = 0; $schedCount = 0; $skipped = []; $errors = [];

    $insSub  = $pdo->prepare("INSERT INTO subjects
        (subject_code,subject_name,units,subject_area,year_level,semester,prerequisites)
        VALUES (?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE
          subject_name=VALUES(subject_name), units=VALUES(units),
          subject_area=VALUES(subject_area)");

    $getSubId = $pdo->prepare("SELECT id FROM subjects WHERE subject_code=?");

    $insSched = $pdo->prepare("INSERT INTO schedules
        (subject_id,section,days,time_start,time_end,room,academic_year,semester)
        VALUES (?,?,?,?,?,?,?,?)");

    $checkSched = $pdo->prepare("SELECT COUNT(*) FROM schedules
        WHERE subject_id=? AND section=? AND semester=? AND academic_year=?");

    $ay  = ACADEMIC_YEAR;
    $row = 1;
    while (($data = fgetcsv($handle)) !== false) {
        $row++;
        if (count($data) < 4) continue;
        $col = [];
        foreach ($header as $i => $h) $col[$h] = trim($data[$i] ?? '');

        // --- AUTOMATIC CLEANING ---
        $code = strtoupper(preg_replace('/\s+/', '', $col['subject_code'] ?? ''));
        $name = ucwords(strtolower($col['subject_name'] ?? ''));
        
        if (!$code || !$name) { $skipped[] = "Row $row: missing subject_code or subject_name"; continue; }

        try {
            $sem = ucwords(strtolower($col['semester'] ?? CURRENT_SEMESTER));
            $insSub->execute([
                $code, $name,
                (int)($col['units']  ?? 3),
                strtoupper(trim($col['subject_area'] ?? 'General')),
                ucwords(strtolower($col['year_level']   ?? '1st Year')),
                $sem,
                $col['prerequisites'] ?? 'None',
            ]);
            $getSubId->execute([$code]);
            $subId = (int)$getSubId->fetchColumn();
            $subCount++;

            // Schedule cleaning
            $section = strtoupper(trim($col['section'] ?? ''));
            $days    = strtoupper(trim($col['days'] ?? ''));
            $ts      = $col['time_start'] ? date("H:i", strtotime($col['time_start'])) : '';
            $te      = $col['time_end'] ? date("H:i", strtotime($col['time_end'])) : '';

            if ($section && $days && $ts && $te) {
                $checkSched->execute([$subId, $section, $sem, $ay]);
                if (!$checkSched->fetchColumn()) {
                    $insSched->execute([
                        $subId, $section, $days,
                        $ts.':00', $te.':00',
                        strtoupper(trim($col['room'] ?? '')), $ay, $sem
                    ]);
                    $schedCount++;
                }
            }
        } catch (PDOException $e) {
            $errors[] = "Row $row ($code): " . $e->getMessage();
        }
    }
    fclose($handle);
    return compact('subCount','schedCount','skipped','errors');
}

// ══════════════════════════════════════════
//  AUTO-ASSIGNMENT ALGORITHM (No Changes)
// ══════════════════════════════════════════
function expandDays(string $days): array {
    $map = [
        'MWF'    => ['Monday','Wednesday','Friday'],
        'TTh'    => ['Tuesday','Thursday'],
        'MTWThF' => ['Monday','Tuesday','Wednesday','Thursday','Friday'],
        'MW'     => ['Monday','Wednesday'],
        'WF'     => ['Wednesday','Friday'],
        'Sat'    => ['Saturday'],
        'TF'     => ['Tuesday','Friday'],
    ];
    if (isset($map[$days])) return $map[$days];
    return array_filter(array_map('trim', preg_split('/[,|]/', $days)));
}

function isAvailable(int $tid, array $days, string $ts, string $te): bool {
    $s = db()->prepare("SELECT COUNT(*) FROM teacher_availability
        WHERE teacher_id=? AND day_of_week=? AND time_start<=? AND time_end>=?");
    foreach ($days as $d) {
        $s->execute([$tid, $d, $ts, $te]);
        if (!(int)$s->fetchColumn()) return false;
    }
    return true;
}

function hasConflict(int $tid, array $days, string $ts, string $te,
                     string $sem, string $yr, int $excludeSchedId = 0): bool {
    foreach ($days as $d) {
        $s = db()->prepare("SELECT COUNT(*) FROM assignments a
            JOIN schedules sc ON a.schedule_id=sc.id
            WHERE a.teacher_id=? AND a.status='active'
              AND sc.semester=? AND sc.academic_year=? AND sc.id!=?
              AND sc.days LIKE ? AND sc.time_start < ? AND sc.time_end > ?");
        $s->execute([$tid, $sem, $yr, $excludeSchedId, "%$d%", $te, $ts]);
        if ((int)$s->fetchColumn()) return true;
    }
    return false;
}

function getLoad(int $tid, string $sem, string $yr): int {
    $s = db()->prepare("SELECT COALESCE(SUM(sub.units),0)
        FROM assignments a
        JOIN schedules sc ON a.schedule_id=sc.id
        JOIN subjects sub ON sc.subject_id=sub.id
        WHERE a.teacher_id=? AND a.status='active'
          AND sc.semester=? AND sc.academic_year=?");
    $s->execute([$tid, $sem, $yr]);
    return (int)$s->fetchColumn();
}

function runAutoAssign(string $sem, string $yr, int $userId): array {
    $pdo = db();
    $result = ['assigned'=>[], 'partial'=>[], 'unassigned'=>[], 'total'=>0];

    $pdo->prepare("UPDATE assignments a
        JOIN schedules sc ON a.schedule_id=sc.id
        SET a.status='cancelled'
        WHERE sc.semester=? AND sc.academic_year=? AND a.is_manual_override=0")
        ->execute([$sem, $yr]);

    $scheds = $pdo->prepare("
        SELECT sc.*, sub.subject_name, sub.subject_code, sub.units, sub.subject_area
        FROM schedules sc
        JOIN subjects sub ON sc.subject_id=sub.id
        WHERE sc.semester=? AND sc.academic_year=?
          AND NOT EXISTS (
              SELECT 1 FROM assignments a
              WHERE a.schedule_id=sc.id AND a.status='active' AND a.is_manual_override=1
          )
        ORDER BY sub.subject_area, sc.id");
    $scheds->execute([$sem, $yr]);
    $allScheds = $scheds->fetchAll();
    $result['total'] = count($allScheds);

    $teachers = $pdo->query("
        SELECT t.*, GROUP_CONCAT(te.subject_area SEPARATOR '|') AS exp_raw
        FROM teachers t
        LEFT JOIN teacher_expertise te ON t.id=te.teacher_id
        WHERE t.status='active'
        GROUP BY t.id")->fetchAll();

    foreach ($teachers as &$t) {
        $t['exp'] = $t['exp_raw'] ? array_map('strtolower', explode('|', $t['exp_raw'])) : [];
    }
    unset($t);

    $ins = $pdo->prepare("INSERT INTO assignments
        (schedule_id,teacher_id,rationale,rationale_detail,assigned_by,status)
        VALUES (?,?,?,?,?,'active')");

    foreach ($allScheds as $sc) {
        $days    = expandDays($sc['days']);
        $area    = strtolower($sc['subject_area']);
        $best    = null;
        $bestScore = -1;

        foreach ($teachers as $t) {
            $load = getLoad($t['id'], $sem, $yr);
            if ($load + $sc['units'] > $t['max_units']) continue;
            if (!isAvailable($t['id'], $days, $sc['time_start'], $sc['time_end'])) continue;
            if (hasConflict($t['id'], $days, $sc['time_start'], $sc['time_end'], $sem, $yr)) continue;

            $score  = in_array($area, $t['exp']) ? 50 : 0;
            $score += (($t['max_units'] - $load) / max($t['max_units'],1)) * 30;

            if ($score > $bestScore) { $bestScore = $score; $best = $t; }
        }

        if (!$best) {
            $result['unassigned'][] = $sc;
            continue;
        }

        $expert   = in_array($area, $best['exp']);
        $rationale = $expert ? 'expertise_match' : 'availability_only';
        $load      = getLoad($best['id'], $sem, $yr);
        $detail    = $expert
            ? "Expertise match: {$sc['subject_area']}. Load: ".($load+$sc['units'])." / {$best['max_units']} units."
            : "No expertise match. Best available teacher. Load: ".($load+$sc['units'])." / {$best['max_units']} units.";

        $ins->execute([$sc['id'], $best['id'], $rationale, $detail, $userId]);

        $sc['_teacher'] = $best;
        $sc['_load']    = $load + $sc['units'];
        $sc['_rationale'] = $rationale;
        if ($expert) $result['assigned'][] = $sc;
        else         $result['partial'][]  = $sc;
    }
    return $result;
}

// ══════════════════════════════════════════
//  REPORT DATA (No Changes)
// ══════════════════════════════════════════
function getReportData(string $sem, string $yr): array {
    $s = db()->prepare("
        SELECT t.id AS tid, t.employee_id, t.full_name, t.department,
               t.position, t.max_units,
               sub.subject_code, sub.subject_name, sub.units,
               sc.section, sc.days, sc.time_start, sc.time_end, sc.room,
               a.rationale, a.rationale_detail, a.is_manual_override,
               a.override_reason, a.created_at
        FROM assignments a
        JOIN teachers t   ON a.teacher_id = t.id
        JOIN schedules sc ON a.schedule_id = sc.id
        JOIN subjects sub ON sc.subject_id = sub.id
        WHERE a.status='active' AND sc.semester=? AND sc.academic_year=?
        ORDER BY t.full_name, sub.subject_code");
    $s->execute([$sem, $yr]);
    $rows = $s->fetchAll();
    $out  = [];
    foreach ($rows as $r) {
        $tid = $r['tid'];
        if (!isset($out[$tid])) {
            $out[$tid] = [
                'employee_id'  => $r['employee_id'],
                'full_name'    => $r['full_name'],
                'department'   => $r['department'],
                'position'     => $r['position'],
                'max_units'    => $r['max_units'],
                'total_units'  => 0,
                'subjects'     => [],
            ];
        }
        $out[$tid]['subjects'][]   = $r;
        $out[$tid]['total_units'] += (int)$r['units'];
    }
    return array_values($out);
}

function getStats(string $sem, string $yr): array {
    $pdo = db();
    $teachers  = (int)$pdo->query("SELECT COUNT(*) FROM teachers WHERE status='active'")->fetchColumn();
    $subjects  = (int)$pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
    $q = $pdo->prepare("SELECT COUNT(*) FROM schedules WHERE semester=? AND academic_year=?");
    $q->execute([$sem,$yr]); $schedules = (int)$q->fetchColumn();
    $q2 = $pdo->prepare("SELECT COUNT(DISTINCT a.schedule_id) FROM assignments a
        JOIN schedules sc ON a.schedule_id=sc.id
        WHERE a.status='active' AND sc.semester=? AND sc.academic_year=?");
    $q2->execute([$sem,$yr]); $assigned = (int)$q2->fetchColumn();
    $q3 = $pdo->prepare("SELECT COUNT(*) FROM (
        SELECT a.teacher_id, SUM(sub.units) AS tu
        FROM assignments a JOIN schedules sc ON a.schedule_id=sc.id
        JOIN subjects sub ON sc.subject_id=sub.id
        JOIN teachers t ON a.teacher_id=t.id
        WHERE a.status='active' AND sc.semester=? AND sc.academic_year=?
        GROUP BY a.teacher_id HAVING tu > ".POLICY_MAX_UNITS.") x");
    $q3->execute([$sem,$yr]); $overloaded = (int)$q3->fetchColumn();
    return compact('teachers','subjects','schedules','assigned','overloaded');
}

function clearAllData(): void {
    $pdo = db();
    $pdo->exec("SET FOREIGN_KEY_CHECKS=0");
    $pdo->exec("TRUNCATE TABLE assignments");
    $pdo->exec("TRUNCATE TABLE schedules");
    $pdo->exec("TRUNCATE TABLE teacher_availability");
    $pdo->exec("TRUNCATE TABLE teacher_expertise");
    $pdo->exec("TRUNCATE TABLE subjects");
    $pdo->exec("TRUNCATE TABLE teachers");
    $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
}