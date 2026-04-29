<?php
require_once 'config.php';
require_once 'functions.php';
$pageTitle = 'Faculty Management';
$page = 'teachers';
require_once 'includes/header.php';

// 1. Filters & Tabs
$deptFilter = $_GET['dept'] ?? '';
$statusTab = $_GET['tab'] ?? 'active';

// 2. Query - Optimized for Exact Time Availability
$sql = "SELECT t.*,
    GROUP_CONCAT(DISTINCT te.subject_area ORDER BY te.subject_area SEPARATOR ', ') AS expertise,
    GROUP_CONCAT(
        DISTINCT CONCAT('<div class=\"avail-slot\"><b>', LEFT(ta.day_of_week, 3), '</b> ', 
        DATE_FORMAT(ta.time_start, '%h:%i%p'), '-', 
        DATE_FORMAT(ta.time_end, '%h:%i%p'), '</div>') 
        ORDER BY FIELD(ta.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') 
        SEPARATOR ''
    ) AS avail_details
    FROM teachers t
    LEFT JOIN teacher_expertise te ON t.id = te.teacher_id
    LEFT JOIN teacher_availability ta ON t.id = ta.teacher_id ";

$where[] = "t.status = ?";
$params[] = $statusTab;

if ($deptFilter) {
    $where[] = "t.department = ?";
    $params[] = $deptFilter;
}

$sql .= " WHERE " . implode(" AND ", $where);
$sql .= " GROUP BY t.id ORDER BY t.full_name ASC";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$departments = db()->query("SELECT DISTINCT department FROM teachers WHERE department IS NOT NULL AND department != '' ORDER BY department")->fetchAll(PDO::FETCH_COLUMN);
?>

<?php if(isset($_GET['msg']) && $_GET['msg'] == 'updated_success'): ?>
    <div id="snackbar" style="position: fixed; top: 20px; right: 20px; background: #52c41a; color: white; padding: 15px 25px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); z-index: 9999; display: flex; align-items: center; gap: 12px; animation: slideIn 0.5s ease-out;">
        <span style="font-size: 20px;">✅</span> 
        <div style="display:flex; flex-direction:column;">
            <b style="font-size:14px;">Success!</b>
            <span style="font-size:12px; opacity:0.9;">Faculty profile has been updated.</span>
        </div>
    </div>

    <script>
        setTimeout(() => {
            const sb = document.getElementById('snackbar');
            if(sb) {
                sb.style.animation = 'slideOut 0.5s ease-in forwards';
                setTimeout(() => sb.remove(), 500);
            }
        }, 4000);
    </script>

    <style>
        @keyframes slideIn { from { transform: translateX(120%); } to { transform: translateX(0); } }
        @keyframes slideOut { from { transform: translateX(0); } to { transform: translateX(120%); } }
    </style>
<?php endif; ?>

<style>
    /* Professional Layout Overrides */
    .sec-hd { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 30px; border-bottom: 1px solid var(--g100); padding-bottom: 20px; }
    .sec-hd-r { display: flex; align-items: center; gap: 12px; }

    /* Modern Tabs */
    .tabs { display: flex; gap: 30px; margin-bottom: 25px; border-bottom: 1px solid var(--g200); }
    .tab-item { padding: 12px 2px; text-decoration: none; color: var(--g500); font-weight: 600; font-size: 14px; position: relative; transition: all 0.3s ease; }
    .tab-item.active { color: var(--red); }
    .tab-item.active::after { content: ''; position: absolute; bottom: -1px; left: 0; right: 0; height: 3px; background: var(--red); border-radius: 3px 3px 0 0; }
    .tab-count { background: var(--g100); padding: 2px 8px; border-radius: 20px; font-size: 11px; margin-left: 8px; color: var(--g600); }
    .tab-item.active .tab-count { background: var(--red-lt); color: var(--red); }

    /* Teacher Profile Cell */
    .teacher-cell { display: flex; align-items: center; gap: 14px; cursor: pointer; padding: 6px 0; }
    .p-avatar { width: 44px; height: 44px; border-radius: 12px; object-fit: cover; background: var(--g100); display: flex; align-items: center; justify-content: center; font-weight: 700; color: var(--red); border: 1px solid var(--g200); flex-shrink: 0; }
    .t-name-text { font-weight: 700; color: var(--g900); font-size: 15px; margin-bottom: 2px; transition: color 0.2s; }
    .teacher-cell:hover .t-name-text { color: var(--red); }

    /* Availability Slots UI */
    .avail-slot { font-size: 11px; background: #fff5f5; color: #c92a2a; padding: 4px 10px; border-radius: 6px; border-left: 4px solid #ff8787; margin-bottom: 6px; display: inline-block; width: 100%; max-width: 200px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
    .avail-slot b { color: #862e2e; margin-right: 5px; text-transform: uppercase; }

    /* Professional Table */
    #main-table { width: 100%; border-collapse: separate; border-spacing: 0; }
    #main-table th { background: var(--g50); color: var(--g600); font-size: 11px; text-transform: uppercase; letter-spacing: 1px; padding: 15px 20px; border-bottom: 2px solid var(--g100); text-align: left; }
    #main-table td { padding: 15px 20px; vertical-align: middle; border-bottom: 1px solid var(--g100); }

    /* Search Input Styling */
    .search-ctrl { position: relative; }
    .search-ctrl input { padding-left: 35px !important; background: var(--white) url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="gray" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>') no-repeat 12px center; }

    /* Modal Styling */
    .modal-overlay { position: fixed; inset: 0; background: rgba(15, 15, 15, 0.7); backdrop-filter: blur(5px); display: none; align-items: center; justify-content: center; z-index: 1000; padding: 20px; }
    .modal-content { background: var(--white); width: 100%; max-width: 500px; border-radius: 24px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5); }
    .m-body { padding: 30px; }
    .m-item label { display: block; font-size: 11px; color: var(--g500); text-transform: uppercase; font-weight: 700; margin-bottom: 4px; }
    .m-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px; }
    .modal-p-pix { width: 80px; height: 80px; border-radius: 20px; object-fit: cover; border: 3px solid var(--white); box-shadow: var(--sh-md); display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 800; background: var(--red-lt); color: var(--red); }
</style>

<div class="sec-hd">
    <div class="sec-hd-l">
        <h2 style="font-family: var(--serif); font-size: 28px; color: var(--g900);">Faculty Registry</h2>
        <p style="color: var(--g500); font-size: 14px;">Manage academic staff profiles and availability schedules.</p>
    </div>
    <div class="sec-hd-r">
        <select onchange="filterDept(this.value)" class="btn btn-secondary" style="height: 42px;">
            <option value="">All Departments</option>
            <?php foreach($departments as $d): ?>
                <option value="<?= e($d) ?>" <?= $deptFilter == $d ? 'selected' : '' ?>><?= e($d) ?></option>
            <?php endforeach; ?>
        </select>
        
        <div class="search-ctrl">
            <input type="text" id="q" placeholder="Search faculty..." class="btn btn-secondary" style="width:200px; text-align:left; height: 42px;">
        </div>
    </div>
</div>

<div class="tabs">
    <a href="?tab=active&dept=<?= urlencode($deptFilter) ?>" class="tab-item <?= $statusTab == 'active' ? 'active' : '' ?>">
        Active Personnel <span class="tab-count"><?= $statusTab == 'active' ? count($rows) : '0' ?></span>
    </a>
    <a href="?tab=inactive&dept=<?= urlencode($deptFilter) ?>" class="tab-item <?= $statusTab == 'inactive' ? 'active' : '' ?>">
        Archived <span class="tab-count"><?= $statusTab == 'inactive' ? count($rows) : '0' ?></span>
    </a>
</div>

<div class="card" style="border: none; box-shadow: var(--sh-md);">
    <div class="tbl-wrap">
        <table id="main-table">
            <thead>
                <tr>
                    <th>Faculty Information</th>
                    <th>Academic Department</th>
                    <th>Core Expertise</th>
                    <th>Weekly Availability</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($rows as $t): 
                    $initials = implode('', array_map(fn($n) => $n[0], explode(' ', $t['full_name'])));
                ?>
                <tr style="transition: background 0.2s;">
                    <td>
                        <div class="teacher-cell" onclick="viewTeacher(<?= htmlspecialchars(json_encode($t)) ?>, '<?= $initials ?>')">
                            <?php if(!empty($t['profile_pix'])): ?>
                                <img src="uploads/<?= e($t['profile_pix']) ?>" class="p-avatar">
                            <?php else: ?>
                                <div class="p-avatar"><?= e($initials) ?></div>
                            <?php endif; ?>
                            <div>
                                <div class="t-name-text"><?= e($t['full_name']) ?></div>
                                <small style="color: var(--g500);"><?= e($t['employee_id']) ?> • <?= e($t['position']) ?></small>
                            </div>
                        </div>
                    </td>
                    <td><span class="bdg bdg-gray" style="font-weight: 600; padding: 4px 12px;"><?= e($t['department']) ?></span></td>
                    <td>
                        <div style="max-width:180px">
                            <?php 
                            $exps = explode(',', $t['expertise'] ?? '');
                            foreach(array_slice($exps, 0, 1) as $x): if(!trim($x)) continue; ?>
                                <span class="tag" style="background: var(--g100); color: var(--g700); padding: 4px 8px; border-radius: 4px; font-size: 11px;"><?= e(trim($x)) ?></span>
                            <?php endforeach; 
                            if(count($exps) > 1) echo '<br><small class="text-muted" style="margin-left:2px;">+'.(count($exps)-1).' more specializations</small>';
                            ?>
                        </div>
                    </td>
                    <td>
                        <div style="min-width:180px;">
                            <?= $t['avail_details'] ?: '<span class="text-muted" style="font-style:italic; font-size:11px;">No schedule set</span>' ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="teacherModal" class="modal-overlay" onclick="closeModal()">
    <div class="modal-content" onclick="event.stopPropagation()">
        <div class="m-body">
            <div id="m-pix-container" style="display:flex; justify-content:center; margin-bottom: 25px;"></div>
            <div style="text-align: center; margin-bottom: 30px;">
                <h2 id="m-name" style="font-family:var(--serif); font-size: 26px; color: var(--g900); margin-bottom:4px;"></h2>
                <p id="m-pos" style="color:var(--red); font-weight: 700; font-size:14px; text-transform: uppercase; letter-spacing: 0.5px;"></p>
            </div>
            
            <div class="m-grid">
                <div class="m-item"><label>Employee ID</label><p id="m-id" style="font-size: 15px; font-weight: 600;"></p></div>
                <div class="m-item"><label>Department</label><p id="m-dept" style="font-size: 15px; font-weight: 600;"></p></div>
                <div class="m-item" style="grid-column: span 2;"><label>Specialization / Expertise</label><p id="m-exp" style="color: var(--g700); font-size: 14px; line-height: 1.5;"></p></div>
                <div class="m-item" style="grid-column: span 2;"><label>Full Weekly Schedule</label><div id="m-avail" style="margin-top:10px;"></div></div>
            </div>
        </div>
        <div class="card-ft" style="display:flex; justify-content:space-between; align-items:center; background:var(--g50); padding: 25px 35px; border-top: 1px solid var(--g100);">
            <button class="btn btn-ghost" onclick="closeModal()">Close</button>
            <a id="m-edit-btn" href="#" class="btn btn-primary" style="padding: 12px 30px; border-radius: 12px; font-weight: 700;">Edit Profile</a>
        </div>
    </div>
</div>

<script>
function viewTeacher(data, initials) {
    const pixContainer = document.getElementById('m-pix-container');
    if(data.profile_pix) {
        pixContainer.innerHTML = `<img src="uploads/${data.profile_pix}" class="modal-p-pix">`;
    } else {
        pixContainer.innerHTML = `<div class="modal-p-pix">${initials}</div>`;
    }

    document.getElementById('m-name').innerText = data.full_name;
    document.getElementById('m-pos').innerText = data.position || 'No Position Listed';
    document.getElementById('m-id').innerText = data.employee_id;
    document.getElementById('m-dept').innerText = data.department;
    document.getElementById('m-exp').innerText = data.expertise || 'General Instruction';
    document.getElementById('m-avail').innerHTML = data.avail_details || '<span class="text-muted">No active schedule found in registry.</span>';
    
    // Set the link for the Edit button
    document.getElementById('m-edit-btn').href = `edit_teacher.php?id=${data.id}`;
    
    document.getElementById('teacherModal').style.display = 'flex';
}

function closeModal() { 
    document.getElementById('teacherModal').style.display = 'none'; 
}

function filterDept(val) { 
    window.location.href = `?tab=<?= $statusTab ?>&dept=${encodeURIComponent(val)}`; 
}

// Live Search logic
document.getElementById('q').addEventListener('keyup', function() {
    let q = this.value.toLowerCase();
    document.querySelectorAll('#main-table tbody tr').forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});

// Close modal on escape key
window.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});
</script>

<?php require_once 'includes/footer.php'; ?>