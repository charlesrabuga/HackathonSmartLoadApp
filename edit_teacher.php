<?php
require_once 'config.php';
require_once 'functions.php';
$pageTitle = 'Edit Teacher Profile';
$page = 'teachers';
require_once 'includes/header.php';

$id = $_GET['id'] ?? 0;
$msg = '';
$error = '';

// 1. Kunin ang kasalukuyang data ng teacher
$stmt = db()->prepare("SELECT * FROM teachers WHERE id = ?");
$stmt->execute([$id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    die("Teacher not found.");
}

// 2. Dynamic Department List
$deptQuery = db()->query("SELECT DISTINCT department FROM teachers WHERE department IS NOT NULL AND department != '' ORDER BY department ASC");
$existingDepts = $deptQuery->fetchAll(PDO::FETCH_COLUMN);
$defaultDepts = ['Computer Studies', 'Business Administration', 'Education', 'Hospitality Management', 'Engineering'];
$allDepts = array_unique(array_merge($defaultDepts, $existingDepts));

// 3. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = $_POST['full_name'];
    $department = ($_POST['department'] === 'NEW') ? $_POST['new_dept_name'] : $_POST['department'];
    $position = $_POST['position'];
    $status = $_POST['status']; 

    try {
        // UPDATE query: Basic info at status lang ang ina-update dito.
        $upd = db()->prepare("UPDATE teachers SET full_name=?, department=?, position=?, status=? WHERE id=?");
        $upd->execute([$full_name, $department, $position, $status, $id]);
        
        // Redirect sa teachers.php na may success message
        header("Location: teachers.php?tab=" . $status . "&msg=updated_success");
        exit;
    } catch (Exception $e) {
        $error = "Update failed: " . $e->getMessage();
    }
}

$is_active = ($teacher['status'] === 'active');
?>

<?php if($error): ?>
    <div style="background:#fff2f0; border:1px solid #ffccc7; padding:15px; color:#ff4d4f; border-radius:8px; margin-bottom:20px;">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<div class="grid-2" style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px;">
    <div class="card" style="text-align: center; padding: 30px;">
        <div style="margin-bottom: 15px;">
            <?php if(!empty($teacher['profile_pix'])): ?>
                <img src="uploads/<?= e($teacher['profile_pix']) ?>" style="width:110px; height:110px; border-radius:50%; object-fit:cover; border: 3px solid var(--g100);">
            <?php else: ?>
                <div style="width:110px; height:110px; border-radius:50%; background:var(--g100); margin:0 auto; display:flex; align-items:center; justify-content:center; font-size:40px;">👤</div>
            <?php endif; ?>
        </div>
        <h3 style="margin-bottom:5px;"><?= e($teacher['full_name']) ?></h3>
        <span class="bdg <?= $is_active ? 'bdg-blue' : 'bdg-gray' ?>"><?= e($teacher['department']) ?></span>
    </div>

    <div class="card">
        <div class="card-hd"><span class="card-title">Update Faculty Information</span></div>
        <form action="" method="POST" class="card-bd">
            <div class="grid-2" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                <div class="fg">
                    <label style="display:block; font-size:12px; font-weight:700; margin-bottom:5px;">Full Name</label>
                    <input type="text" name="full_name" value="<?= e($teacher['full_name']) ?>" required style="width:100%; padding:10px; border:1px solid var(--g300); border-radius:6px;">
                </div>
                <div class="fg">
                    <label style="display:block; font-size:12px; font-weight:700; margin-bottom:5px;">Employee ID</label>
                    <input type="text" name="employee_id" value="<?= e($teacher['employee_id']) ?>" readonly style="width:100%; padding:10px; border:1px solid var(--g300); border-radius:6px; background-color: #f5f5f5; cursor: not-allowed;">
                </div>
            </div>

            <div class="fg" style="margin-bottom: 15px;">
                <label style="display:block; font-size:12px; font-weight:700; margin-bottom:5px;">Academic Department</label>
                <select name="department" id="deptSelect" onchange="toggleNewDept(this.value)" style="width:100%; padding:10px; border:1px solid var(--g300); border-radius:6px;">
                    <?php foreach($allDepts as $dept): ?>
                        <option value="<?= e($dept) ?>" <?= ($teacher['department'] ?? '') == $dept ? 'selected' : '' ?>><?= e($dept) ?></option>
                    <?php endforeach; ?>
                    <option value="NEW" style="font-weight:bold; color:var(--red);">+ Add New Department...</option>
                </select>
            </div>

            <div id="newDeptGroup" class="fg" style="display:none; background: #fffbe6; padding: 15px; border-radius: 8px; border: 1px solid #ffe58f; margin-bottom: 15px;">
                <label style="display:block; font-size:12px; font-weight:700; margin-bottom:5px;">Enter New Department Name</label>
                <input type="text" name="new_dept_name" placeholder="e.g., Computer Studies" style="width:100%; padding:10px; border:1px solid #ffe58f; border-radius:6px;">
            </div>

            <div class="grid-2" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                <div class="fg">
                    <label style="display:block; font-size:12px; font-weight:700; margin-bottom:5px;">Position</label>
                    <input type="text" name="position" value="<?= e($teacher['position']) ?>" style="width:100%; padding:10px; border:1px solid var(--g300); border-radius:6px;">
                </div>
                <div class="fg">
                    <label style="display:block; font-size:12px; font-weight:700; margin-bottom:5px;">Status</label>
                    <select name="status" id="statusSelect" style="width:100%; padding:10px; border:1px solid var(--g300); border-radius:6px; font-weight:700;">
                        <option value="active" <?= ($teacher['status'] ?? '') == 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($teacher['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>Inactive (Move to Archive)</option>
                    </select>
                </div>
            </div>

            <div style="margin-top:20px; display:flex; gap:10px;">
                <button type="submit" class="btn btn-primary" style="padding: 10px 25px;">Update Profile</button>
                <a href="teachers.php" class="btn btn-secondary" style="padding: 10px 25px; text-decoration:none;">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
function toggleNewDept(val) {
    const group = document.getElementById('newDeptGroup');
    const input = group.querySelector('input');
    if(val === 'NEW') {
        group.style.display = 'block';
        input.required = true;
        input.focus();
    } else {
        group.style.display = 'none';
        input.required = false;
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>