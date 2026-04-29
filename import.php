<?php
require_once 'config.php'; require_once 'functions.php';
$pageTitle = 'Data Management | Import'; $page = 'import';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $type = $_POST['type'] ?? '';
    
    if (!empty($_FILES['csv']['tmp_name']) && $_FILES['csv']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['csv']['tmp_name'];
        
        // I-check kung CSV nga ang file
        $fileInfo = pathinfo($_FILES['csv']['name'], PATHINFO_EXTENSION);
        if (strtolower($fileInfo) !== 'csv') {
            flash('danger', 'Invalid file format. Please upload a CSV file.');
            redirect('/grc-tms/import.php');
        }

        if ($type === 'teachers') {
            $r = importTeachers($tmp);
            // Mas detalyadong message para sa Auto-Fix feedback
            $msg = "Successfully processed {$r['count']} teacher(s). Data has been auto-formatted (Proper Case, 24h Time, etc.).";
            if (!empty($r['errors'])) $msg .= ' <br><b>Issues found:</b> ' . implode('; ', $r['errors']);
            if (!empty($r['skipped'])) $msg .= ' <br><b>Skipped:</b> ' . count($r['skipped']) . ' invalid row(s).';
            
            flash(empty($r['errors']) ? 'success' : 'warning', $msg);
        } elseif ($type === 'subjects') {
            $r = importSubjectsSchedules($tmp);
            $msg = "Import complete: {$r['subCount']} subjects and {$r['schedCount']} schedules updated.";
            if (!empty($r['errors'])) $msg .= ' <br><b>Issues found:</b> ' . implode('; ', $r['errors']);
            
            flash(empty($r['errors']) ? 'success' : 'warning', $msg);
        }
    } else {
        flash('danger', 'Please select a valid CSV file.');
    }
    redirect('/grc-tms/import.php');
}

require_once 'includes/header.php';
?>

<style>
    :root { --accent-red: #dc3545; --accent-blue: #0d6efd; }
    .import-container { max-width: 1100px; margin: 0 auto; }
    .upload-zone {
        border: 2px dashed #dee2e6;
        background: #f8f9fa;
        border-radius: 12px;
        padding: 40px 20px;
        text-align: center;
        transition: all 0.3s ease;
        position: relative;
        cursor: pointer;
    }
    .upload-zone:hover, .upload-zone.dragover {
        border-color: var(--accent-blue);
        background: #f0f7ff;
    }
    .upload-zone input[type="file"] {
        position: absolute; width: 100%; height: 100%; top: 0; left: 0; opacity: 0; cursor: pointer;
    }
    .upload-icon { font-size: 32px; margin-bottom: 10px; display: block; }
    .tmpl-box {
        background: #212529;
        color: #adb5bd;
        padding: 15px;
        border-radius: 8px;
        font-family: 'Courier New', Courier, monospace;
        font-size: 11px;
        line-height: 1.5;
        overflow-x: auto;
    }
    .step-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: 10px;
    }
    .info-list { list-style: none; padding: 0; margin-top: 15px; }
    .info-list li {
        font-size: 12.5px;
        color: var(--g600);
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .info-list li::before { content: "•"; color: var(--g400); font-weight: bold; }
    
    /* Auto-fix indicator style */
    .autofix-badge {
        background: #e7f3ff;
        color: #0d6efd;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 10px;
        font-weight: bold;
        margin-left: 5px;
    }
</style>

<div class="import-container">
    <div class="sec-hd mb-4">
        <div class="sec-hd-l">
            <h2 style="font-family: var(--serif); font-size: 28px;">Bulk Data Import</h2>
            <p style="color: var(--g500);">Populate your registry. System will <b>automatically fix</b> formatting issues during upload.</p>
        </div>
    </div>

    <div class="grid-2 mb-4" style="gap: 20px;">
        <div class="card" id="teachers" style="border-top: 4px solid var(--accent-red);">
            <div class="card-bd" style="padding: 30px;">
                <span class="step-badge" style="background: #fff5f5; color: var(--accent-red);">Step 1: Personnel</span>
                <h3 style="font-size: 18px; margin-bottom: 5px;">Import Teachers <span class="autofix-badge">AUTO-FIX ENABLED</span></h3>
                <p style="font-size: 13px; color: var(--g500); margin-bottom: 25px;">Upload faculty list. Names and codes will be standardized.</p>

                <form method="POST" enctype="multipart/form-data" class="mb-4" onsubmit="return showLoading(this)">
                    <input type="hidden" name="csrf" value="<?= csrf() ?>">
                    <input type="hidden" name="type" value="teachers">
                    <div class="upload-zone" id="zone-t">
                        <input type="file" name="csv" accept=".csv" required onchange="updateFileName(this, 'fname-t')">
                        <span class="upload-icon">🧑‍🏫</span>
                        <div style="font-weight: 600; color: var(--g800);">Click or drag CSV file</div>
                        <div style="font-size: 12px; color: var(--g500);" id="fname-t">Max size: 2MB</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-3" style="background: var(--accent-red); border: none;">Start Teacher Import</button>
                </form>

                <div style="border-top: 1px solid #eee; pt-3;">
                    <div class="flex jcsb aic mb-2" style="margin-top:15px">
                        <span style="font-size:12px; font-weight:700; color:var(--g800)">REQUIRED FORMAT</span>
                        <a href="data:text/csv;charset=utf-8,employee_id,full_name,email,department,position,max_units,expertise,available_days,time_start,time_end%0AGRC-001,Dr. Maria Santos,msantos@grc.edu.ph,Computer Studies,Professor,21,Computer Science|IT,Monday|Tuesday|Wednesday|Thursday|Friday,07:00,20:00" download="teachers_sample.csv" style="font-size:11px; color:var(--accent-blue); text-decoration:none;">Download Sample</a>
                    </div>
                    <div class="tmpl-box">employee_id,full_name,email,department,position,max_units,expertise,available_days,time_start,time_end</div>
                </div>
            </div>
        </div>

        <div class="card" id="subjects" style="border-top: 4px solid var(--accent-blue);">
            <div class="card-bd" style="padding: 30px;">
                <span class="step-badge" style="background: #f0f7ff; color: var(--accent-blue);">Step 2: Academic</span>
                <h3 style="font-size: 18px; margin-bottom: 5px;">Import Subjects & Sched <span class="autofix-badge">AUTO-FIX ENABLED</span></h3>
                <p style="font-size: 13px; color: var(--g500); margin-bottom: 25px;">Upload catalog. Time formats (1pm, etc.) will be fixed to 24h.</p>

                <form method="POST" enctype="multipart/form-data" class="mb-4" onsubmit="return showLoading(this)">
                    <input type="hidden" name="csrf" value="<?= csrf() ?>">
                    <input type="hidden" name="type" value="subjects">
                    <div class="upload-zone" id="zone-s">
                        <input type="file" name="csv" accept=".csv" required onchange="updateFileName(this, 'fname-s')">
                        <span class="upload-icon">📚</span>
                        <div style="font-weight: 600; color: var(--g800);">Click or drag CSV file</div>
                        <div style="font-size: 12px; color: var(--g500);" id="fname-s">Max size: 2MB</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-3">Start Subject Import</button>
                </form>

                <div style="border-top: 1px solid #eee; pt-3;">
                    <div class="flex jcsb aic mb-2" style="margin-top:15px">
                        <span style="font-size:12px; font-weight:700; color:var(--g800)">REQUIRED FORMAT</span>
                        <a href="data:text/csv;charset=utf-8,subject_code,subject_name,units,subject_area,year_level,semester,section,days,time_start,time_end,room,prerequisites%0ACS101,Introduction to Computing,3,Computer Science,1st Year,1st Semester,CS1A,MWF,08:00,09:00,Room 101,None" download="subjects_sample.csv" style="font-size:11px; color:var(--accent-blue); text-decoration:none;">Download Sample</a>
                    </div>
                    <div class="tmpl-box">subject_code,subject_name,units,subject_area,year_level,semester,section,days,time_start,time_end,room,prerequisites</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function updateFileName(input, targetId) {
        const fileName = input.files[0] ? input.files[0].name : "Max size: 2MB";
        const target = document.getElementById(targetId);
        target.innerText = fileName;
        target.style.color = input.files[0] ? "var(--accent-blue)" : "var(--g500)";
        target.style.fontWeight = input.files[0] ? "700" : "400";
    }

    function showLoading(form) {
        const btn = form.querySelector('button[type="submit"]');
        btn.innerHTML = '<span class="spinner"></span> Processing & Fixing Data...';
        btn.style.opacity = '0.7';
        btn.disabled = true;
        return true;
    }

    // Drag & Drop visual effect
    document.querySelectorAll('.upload-zone').forEach(zone => {
        zone.addEventListener('dragover', (e) => {
            e.preventDefault();
            zone.classList.add('dragover');
        });
        zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
        zone.addEventListener('drop', (e) => {
            zone.classList.remove('dragover');
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>