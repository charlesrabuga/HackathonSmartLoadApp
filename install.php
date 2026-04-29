<?php
error_reporting(E_ALL); ini_set('display_errors',1);
$msg=''; $ok=false;
if($_SERVER['REQUEST_METHOD']==='POST'){
    $h=$_POST['db_host'];$u=$_POST['db_user'];$p=$_POST['db_pass'];$d=$_POST['db_name'];
    try{
        $pdo=new PDO("mysql:host=$h;charset=utf8mb4",$u,$p,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$d` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$d`");
        $pdo->exec("
        CREATE TABLE IF NOT EXISTS users(id INT AUTO_INCREMENT PRIMARY KEY,username VARCHAR(50) UNIQUE NOT NULL,password_hash VARCHAR(255) NOT NULL,full_name VARCHAR(100) NOT NULL,role ENUM('admin','program_chair','viewer') DEFAULT 'program_chair',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
        CREATE TABLE IF NOT EXISTS teachers(id INT AUTO_INCREMENT PRIMARY KEY,employee_id VARCHAR(20) UNIQUE NOT NULL,full_name VARCHAR(100) NOT NULL,email VARCHAR(100),department VARCHAR(100),position VARCHAR(50) DEFAULT 'Instructor',max_units INT DEFAULT 21,status ENUM('active','inactive') DEFAULT 'active',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
        CREATE TABLE IF NOT EXISTS teacher_expertise(id INT AUTO_INCREMENT PRIMARY KEY,teacher_id INT NOT NULL,subject_area VARCHAR(100) NOT NULL,FOREIGN KEY(teacher_id) REFERENCES teachers(id) ON DELETE CASCADE) ENGINE=InnoDB;
        CREATE TABLE IF NOT EXISTS teacher_availability(id INT AUTO_INCREMENT PRIMARY KEY,teacher_id INT NOT NULL,day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,time_start TIME NOT NULL,time_end TIME NOT NULL,FOREIGN KEY(teacher_id) REFERENCES teachers(id) ON DELETE CASCADE) ENGINE=InnoDB;
        CREATE TABLE IF NOT EXISTS subjects(id INT AUTO_INCREMENT PRIMARY KEY,subject_code VARCHAR(20) UNIQUE NOT NULL,subject_name VARCHAR(150) NOT NULL,units INT DEFAULT 3,subject_area VARCHAR(100) NOT NULL,year_level VARCHAR(20) DEFAULT '1st Year',semester ENUM('1st Semester','2nd Semester','Summer') DEFAULT '1st Semester',prerequisites VARCHAR(255) DEFAULT 'None',description TEXT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
        CREATE TABLE IF NOT EXISTS schedules(id INT AUTO_INCREMENT PRIMARY KEY,subject_id INT NOT NULL,section VARCHAR(20) NOT NULL,days VARCHAR(50) NOT NULL,time_start TIME NOT NULL,time_end TIME NOT NULL,room VARCHAR(50),academic_year VARCHAR(20) DEFAULT '2024-2025',semester ENUM('1st Semester','2nd Semester','Summer') DEFAULT '1st Semester',status ENUM('open','assigned','closed') DEFAULT 'open',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(subject_id) REFERENCES subjects(id)) ENGINE=InnoDB;
        CREATE TABLE IF NOT EXISTS assignments(id INT AUTO_INCREMENT PRIMARY KEY,schedule_id INT NOT NULL,teacher_id INT NOT NULL,rationale ENUM('expertise_match','availability_only','manual_override') DEFAULT 'expertise_match',rationale_detail TEXT,override_reason TEXT,is_manual_override TINYINT(1) DEFAULT 0,assigned_by INT NOT NULL,status ENUM('active','cancelled') DEFAULT 'active',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,FOREIGN KEY(schedule_id) REFERENCES schedules(id),FOREIGN KEY(teacher_id) REFERENCES teachers(id),FOREIGN KEY(assigned_by) REFERENCES users(id)) ENGINE=InnoDB;
        ");
        $hash=password_hash('admin123',PASSWORD_DEFAULT);
        $pdo->exec("INSERT IGNORE INTO users(username,password_hash,full_name,role) VALUES('admin','$hash','Administrator','admin')");
        // Write config
        file_put_contents(__DIR__.'/config.php',"<?php\nif(session_status()===PHP_SESSION_NONE)session_start();\ndefine('DB_HOST','".addslashes($h)."');\ndefine('DB_USER','".addslashes($u)."');\ndefine('DB_PASS','".addslashes($p)."');\ndefine('DB_NAME','".addslashes($d)."');\ndefine('SCHOOL_NAME','Global Reciprocal Colleges');\ndefine('POLICY_MAX_UNITS',21);\ndefine('POLICY_OVERLOAD',27);\ndefine('ACADEMIC_YEAR','2024-2025');\ndefine('CURRENT_SEMESTER','1st Semester');\nfunction db():PDO{static \$pdo=null;if(\$pdo===null){try{\$pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);}catch(PDOException \$e){if(basename(\$_SERVER['PHP_SELF'])!=='install.php'){header('Location: /grc-tms/install.php');exit;}}}return \$pdo;}\nfunction isLoggedIn():bool{return !empty(\$_SESSION['user_id']);}\nfunction requireLogin():void{if(!isLoggedIn()){header('Location: /grc-tms/login.php');exit;}}\nfunction currentUser():array{return \$_SESSION['user']??[];}\nfunction flash(string \$type,string \$msg):void{\$_SESSION['flash']=compact('type','msg');}\nfunction getFlash():?array{if(!empty(\$_SESSION['flash'])){\$f=\$_SESSION['flash'];unset(\$_SESSION['flash']);return \$f;}return null;}\nfunction csrf():string{if(empty(\$_SESSION['csrf']))\$_SESSION['csrf']=bin2hex(random_bytes(32));return \$_SESSION['csrf'];}\nfunction verifyCsrf():void{if((\$_POST['csrf']??'')!==(\$_SESSION['csrf']??'')){flash('danger','Invalid request.');header('Location: '.\$_SERVER['HTTP_REFERER']);exit;}}\nfunction e(string \$s):string{return htmlspecialchars(\$s,ENT_QUOTES,'UTF-8');}\nfunction redirect(string \$u):void{header(\"Location: \$u\");exit;}\nfunction fmtTime(string \$t):string{return date('h:i A',strtotime(\$t));}\n");
        $ok=true; $msg='Installation complete!';
    }catch(PDOException $e){ $msg='Error: '.htmlspecialchars($e->getMessage()); }
}
?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Install — GRC TL-MS</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css"></head>
<body>
<div class="login-page">
  <div class="login-card" style="max-width:460px">
    <div class="login-logo">
      <div class="login-badge">GRC</div>
      <div class="login-school">Global Reciprocal Colleges</div>
      <div class="login-sys">System Installation</div>
    </div>
    <?php if($msg): ?>
    <div class="alert alert-<?= $ok?'success':'danger' ?>"><?= $msg ?></div>
    <?php endif; ?>
    <?php if($ok): ?>
      <div style="text-align:center;padding-top:8px"><a href="/grc-tms/login.php" class="btn btn-primary btn-lg">→ Go to Login</a></div>
    <?php else: ?>
    <form method="POST">
      <div class="grid-2">
        <div class="fg"><label>DB Host</label><input type="text" name="db_host" value="localhost" required></div>
        <div class="fg"><label>DB Name</label><input type="text" name="db_name" value="grc_tms" required></div>
      </div>
      <div class="grid-2">
        <div class="fg"><label>Username</label><input type="text" name="db_user" value="root" required></div>
        <div class="fg"><label>Password</label><input type="password" name="db_pass" value=""></div>
      </div>
      <div class="alert alert-info" style="font-size:12px;margin-bottom:16px">Creates database, all tables, and default admin account (<strong>admin / admin123</strong>).</div>
      <button type="submit" class="btn btn-primary w-100">Install System</button>
    </form>
    <?php endif; ?>
  </div>
</div>
</body></html>
