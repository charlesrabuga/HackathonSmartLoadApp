<?php
require_once 'config.php'; require_once 'functions.php';
$pageTitle='Subjects & Schedules'; $page='subjects';
require_once 'includes/header.php';

$sem = $_GET['semester'] ?? CURRENT_SEMESTER;
$yearFilter = $_GET['year_level'] ?? ''; 
$deptFilter = $_GET['department'] ?? ''; // New variable for department
$SEMS = ['1st Semester','2nd Semester','Summer'];
$YEAR_CHOICES = ['1st Year', '2nd Year', '3rd Year', '4th Year']; 

// Fetch unique departments for the dropdown
$deptStmt = db()->query("SELECT DISTINCT subject_area FROM subjects WHERE subject_area IS NOT NULL AND subject_area != '' ORDER BY subject_area ASC");
$DEPARTMENTS = $deptStmt->fetchAll(PDO::FETCH_COLUMN);

/**
 * 1. IMPROVED SQL 
 * Dinagdag ang filtering logic para sa subject_area (Department)
 */
$params = [$sem, ACADEMIC_YEAR];
$whereClause = "";
if ($deptFilter !== '') {
    $whereClause = " AND sub.subject_area = ? ";
    $params[] = $deptFilter;
}

$sql = "SELECT 
    sub.subject_code, sub.subject_name, sub.units, sub.subject_area, sub.year_level as sub_year,
    sc.id as schedule_id, sc.section, sc.days, sc.time_start, sc.time_end, sc.room,
    a.id AS aid, t.full_name AS tname, a.rationale
    FROM subjects sub
    LEFT JOIN schedules sc ON sub.id = sc.subject_id AND sc.semester = ? AND sc.academic_year = ?
    LEFT JOIN assignments a ON a.schedule_id = sc.id AND a.status = 'active'
    LEFT JOIN teachers t ON a.teacher_id = t.id
    WHERE 1=1 $whereClause
    ORDER BY sub.subject_code ASC, sc.section ASC";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$all_records = $stmt->fetchAll();

// 2. SMART GROUPING LOGIC
$grouped = [];
$total_displayed = 0;

foreach($all_records as $r) {
    preg_match('/\d/', $r['subject_code'], $matches);
    $digit = $matches[0] ?? null;

    $detectedYear = "Other / Electives";
    if($digit == '1') $detectedYear = "1st Year";
    elseif($digit == '2') $detectedYear = "2nd Year";
    elseif($digit == '3') $detectedYear = "3rd Year";
    elseif($digit == '4') $detectedYear = "4th Year";

    if ($yearFilter !== '' && $detectedYear !== $yearFilter) continue;

    $grouped[$detectedYear]['items'][] = $r;
    if(!isset($grouped[$detectedYear]['count'])) $grouped[$detectedYear]['count'] = 0;
    if(!isset($grouped[$detectedYear]['total_units'])) $grouped[$detectedYear]['total_units'] = 0;
    
    if($r['schedule_id']) $grouped[$detectedYear]['count']++;
    $grouped[$detectedYear]['total_units'] += $r['units'];
    $total_displayed++;
}

ksort($grouped);
?>

<style>
/* Print optimization */
@media print {
    .sec-hd-r, .sidebar, .nav, nav, .search-ctrl, .no-print { display: none !important; }
    .card { box-shadow: none !important; border: 1px solid #eee !important; }
    body { background: #fff !important; }
    .tbl-wrap { overflow: visible !important; }
    .year-separator { background: #f0f0f0 !important; -webkit-print-color-adjust: exact; }
}
.gap-1 { gap: 8px; }
</style>

<div class="sec-hd">
  <div class="sec-hd-l">
    <h2 style="font-family: var(--serif); font-size: 26px;">Subjects & Schedules</h2>
    <p style="color: var(--g500);"><?= $total_displayed ?> Subjects/Sections found in Registry</p>
  </div>
  
  <div class="sec-hd-r flex aic gap-2">
    <form method="GET" class="flex gap-2">
      <select name="semester" onchange="this.form.submit()" class="btn btn-secondary" style="width:auto; height: 42px;">
        <?php foreach($SEMS as $s) echo "<option".($s===$sem?' selected':'').">$s</option>"; ?>
      </select>

      <select name="department" onchange="this.form.submit()" class="btn btn-secondary" style="width:auto; height: 42px;">
        <option value="">All Departments</option>
        <?php foreach($DEPARTMENTS as $d): ?>
            <option value="<?= e($d) ?>" <?= $deptFilter === $d ? 'selected' : '' ?>><?= e($d) ?></option>
        <?php endforeach; ?>
      </select>

      <select name="year_level" onchange="this.form.submit()" class="btn btn-secondary" style="width:auto; height: 42px;">
        <option value="">All Year Levels (Auto Detect)</option>
        <?php foreach($YEAR_CHOICES as $y): ?>
            <option value="<?= $y ?>" <?= $yearFilter == $y ? 'selected' : '' ?>><?= $y ?></option>
        <?php endforeach; ?>
      </select>
    </form>

    <div class="flex aic gap-1 no-print">
        <button onclick="window.print()" class="btn btn-secondary" title="Print" style="height:42px; width:42px; padding:0;">🖨️</button>
        <button onclick="exportTableToCSV('subjects_schedules.csv')" class="btn btn-secondary" title="Export CSV" style="height:42px; width:42px; padding:0;">📥</button>
        <div class="search-ctrl" style="position:relative;">
            <input type="text" id="q" placeholder="Search..." class="btn btn-secondary" style="width:150px; height: 42px; padding-left: 35px;">
        </div>
    </div>
  </div>
</div>

<div class="card" style="border:none; box-shadow: var(--sh-md);">
  <div class="tbl-wrap">
    <table id="main-table" style="width:100%; border-collapse: collapse;">
      <thead>
        <tr style="background: var(--g50); text-align: left;">
            <th style="padding: 15px 20px; font-size: 11px; text-transform: uppercase; color: var(--g600);">Code</th>
            <th style="padding: 15px 20px; font-size: 11px; text-transform: uppercase; color: var(--g600);">Subject Name</th>
            <th style="padding: 15px 20px; font-size: 11px; text-transform: uppercase; color: var(--g600);">Area</th>
            <th style="padding: 15px 20px; font-size: 11px; text-transform: uppercase; color: var(--g600);">Section</th>
            <th style="padding: 15px 20px; font-size: 11px; text-transform: uppercase; color: var(--g600);">Days</th>
            <th style="padding: 15px 20px; font-size: 11px; text-transform: uppercase; color: var(--g600);">Time</th>
            <th style="padding: 15px 20px; font-size: 11px; text-transform: uppercase; color: var(--g600);">Room</th>
            <th style="padding: 15px 20px; font-size: 11px; text-transform: uppercase; color: var(--g600); text-align:center;">Units</th>
            <th style="padding: 15px 20px; font-size: 11px; text-transform: uppercase; color: var(--g600);">Teacher</th>
        </tr>
      </thead>
      <tbody>
      <?php if(empty($grouped)): ?>
        <tr><td colspan="9" style="padding: 50px; text-align: center; color: var(--g400);">No data found for the selected filters.</td></tr>
      <?php else: ?>
        <?php foreach($grouped as $yearLabel => $data): ?>
          <tr class="year-separator" style="background: #fdfdfd; border-bottom: 2px solid #eee;">
            <td colspan="9" style="padding: 12px 20px;">
              <div style="display:flex; justify-content:space-between; align-items:center;">
                <b style="color:var(--red); text-transform:uppercase; font-size:12px; border-left:4px solid var(--red); padding-left:10px;">
                    <?= e($yearLabel) ?> (Series <?= substr($yearLabel,0,1) ?>xx)
                </b>
                <div style="font-size: 11px; color: var(--g500);">
                    Total Items: <span style="color:var(--g800); font-weight:700;"><?= count($data['items']) ?></span> | 
                    Total Units: <span style="color:var(--g800); font-weight:700;"><?= $data['total_units'] ?></span>
                </div>
              </div>
            </td>
          </tr>
          <?php foreach($data['items'] as $sc): ?>
            <tr style="border-bottom: 1px solid #eee;">
                <td class="mono text-red" style="padding: 12px 20px; font-weight:600;"><?= e($sc['subject_code']) ?></td>
                <td style="padding: 12px 20px; font-weight:500;"><?= e($sc['subject_name']) ?></td>
                <td style="padding: 12px 20px;"><span class="tag" style="font-size:10px; background:#f1f1f1; padding:2px 6px; border-radius:4px;"><?= e($sc['subject_area']) ?></span></td>
                
                <?php if($sc['schedule_id']): ?>
                    <td style="padding: 12px 20px;"><span class="bdg bdg-gray"><?= e($sc['section']) ?></span></td>
                    <td style="padding: 12px 20px;"><span class="bdg bdg-blue"><?= e($sc['days']) ?></span></td>
                    <td class="text-sm" style="padding: 12px 20px; color:#666;"><?= fmtTime($sc['time_start']) ?>–<?= fmtTime($sc['time_end']) ?></td>
                    <td style="padding: 12px 20px;"><?= e($sc['room']) ?></td>
                <?php else: ?>
                    <td colspan="4" style="padding: 12px 20px; color: var(--g400); font-style: italic; font-size: 12px; text-align: center;">
                        No schedule entry found
                    </td>
                <?php endif; ?>

                <td style="text-align:center; font-weight:700;"><?= $sc['units'] ?></td>
                
                <td style="padding: 12px 20px; color:<?= $sc['tname']?'var(--g900)':'var(--red)' ?>; font-weight:<?= $sc['tname']?'600':'400' ?>;">
                    <?= $sc['tname'] ? e($sc['tname']) : ($sc['schedule_id'] ? 'UNASSIGNED' : '---') ?>
                </td>
            </tr>
          <?php endforeach; ?>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
// Search
document.getElementById('q').addEventListener('keyup', function() {
    let q = this.value.toLowerCase();
    document.querySelectorAll('#main-table tbody tr:not(.year-separator)').forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});

// CSV Export
function exportTableToCSV(filename) {
    let csv = [];
    let rows = document.querySelectorAll("#main-table tr");
    for (let i = 0; i < rows.length; i++) {
        if (rows[i].classList.contains('year-separator')) continue;
        let row = [], cols = rows[i].querySelectorAll("td, th");
        for (let j = 0; j < cols.length; j++) {
            let data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, "").replace(/,/g, ";");
            row.push('"' + data.trim() + '"');
        }
        csv.push(row.join(","));
    }
    let csvFile = new Blob([csv.join("\n")], {type: "text/csv"});
    let downloadLink = document.createElement("a");
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = "none";
    document.body.appendChild(downloadLink);
    downloadLink.click();
}
</script>

<?php require_once 'includes/footer.php'; ?>