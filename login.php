<?php
require_once 'config.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $un = trim($_POST['username'] ?? '');
    $pw = $_POST['password'] ?? '';

    if ($un && $pw) {
        $s = db()->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $s->execute([$un]);
        $user = $s->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($pw, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user'] = [
                'id'        => $user['id'],
                'username'  => $user['username'],
                'full_name' => $user['full_name'],
                'role'      => $user['role'],
            ];
            redirect('index.php');
            exit;
        } else {
            $err = 'The username or password you entered is incorrect.';
        }
    } else {
        $err = 'Please fill in all required fields.';
    }
}
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | GRC Teacher Load Management</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #b71c1c; /* GRC Crimson Red */
            --primary-hover: #7f0000;
            --accent: #fbc02d; /* Academic Gold */
            --bg: #fdfdfd;
            --card-bg: #ffffff;
            --text-main: #1a1a1a;
            --text-muted: #757575;
            --error-bg: #fff5f5;
            --error-text: #d32f2f;
            --input-border: #e0e0e0;
            --shadow: 0 15px 35px rgba(183, 28, 28, 0.08);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            font-family: 'Inter', sans-serif; 
            background: var(--bg); 
            /* Subtle background pattern */
            background-image: radial-gradient(var(--primary) 0.5px, transparent 0.5px);
            background-size: 30px 30px;
            background-color: #fafafa;
            color: var(--text-main);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .login-container { width: 100%; max-width: 400px; padding: 20px; z-index: 10; }
        
        .login-card {
            background: var(--card-bg);
            padding: 45px 35px;
            border-radius: 20px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(183, 28, 28, 0.05);
            position: relative;
            overflow: hidden;
        }

        /* Top Red Bar Accent */
        .login-card::before {
            content: "";
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 5px;
            background: var(--primary);
        }

        /* Logo Branding */
        .brand { text-align: center; margin-bottom: 35px; }
        .brand-badge {
            background: var(--primary);
            color: #fff;
            display: inline-block;
            padding: 5px 14px;
            border-radius: 4px;
            font-weight: 800;
            font-size: 13px;
            margin-bottom: 12px;
            letter-spacing: 1px;
        }
        .brand-school { 
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            color: var(--primary);
            display: block;
            margin-bottom: 4px;
        }
        .brand-sub {
            font-size: 12px;
            color: var(--text-muted);
            letter-spacing: 1px;
            text-transform: uppercase;
            font-weight: 600;
        }

        /* Form Styling */
        h2 { font-size: 18px; font-weight: 700; margin-bottom: 25px; text-align: center; color: #333; }
        
        .form-group { margin-bottom: 22px; position: relative; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px; color: #444; }
        
        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 13px 16px;
            border: 1.5px solid var(--input-border);
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.2s ease;
            outline: none;
            background: #fcfcfc;
        }

        input:focus { 
            border-color: var(--primary); 
            background: #fff;
            box-shadow: 0 0 0 4px rgba(183, 28, 28, 0.1); 
        }

        /* Alerts */
        .alert {
            padding: 14px;
            border-radius: 10px;
            font-size: 14px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            border: 1px solid transparent;
        }
        .alert-danger { 
            background: var(--error-bg); 
            color: var(--error-text); 
            border-color: #ffcdd2; 
        }

        /* Button */
        .btn-login {
            background: var(--primary);
            color: white;
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(183, 28, 28, 0.2);
        }
        .btn-login:hover { 
            background: var(--primary-hover); 
            box-shadow: 0 6px 15px rgba(183, 28, 28, 0.3);
            transform: translateY(-1px);
        }
        .btn-login:active { transform: translateY(0); }

        /* Password Toggle */
        .pass-wrapper { position: relative; }
        .toggle-pass {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--primary);
            cursor: pointer;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .footer-note {
            text-align: center;
            margin-top: 30px;
            font-size: 11px;
            color: var(--text-muted);
            line-height: 1.6;
        }
        .footer-note strong { color: var(--primary); }
    </style>
</head>
<body>

<div class="login-container">
    <div class="login-card">
        <div class="brand">
            <span class="brand-badge">GRC</span>
            <span class="brand-school">Global Reciprocal Colleges</span>
            <span class="brand-sub">Teacher Load Management</span>
        </div>

        <h2>Access Portal</h2>

        <?php if($err): ?>
            <div class="alert alert-danger">
                <svg width="20" height="20" fill="currentColor" style="margin-right:12px; flex-shrink:0" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                </svg>
                <span><?= e($err) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" id="loginForm">
            <input type="hidden" name="csrf" value="<?= csrf() ?>">
            
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" name="username" id="username" 
                       value="<?= e($_POST['username'] ?? '') ?>" 
                       required autofocus placeholder="Enter your username">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="pass-wrapper">
                    <input type="password" name="password" id="password" required placeholder="••••••••">
                    <button type="button" class="toggle-pass" id="passToggle">Show</button>
                </div>
            </div>

            <button type="submit" class="btn-login" id="submitBtn">Sign In</button>
        </form>

        <div class="footer-note">
            Secure Administrator Access Only<br>
            Default: <strong>admin</strong> / <strong>admin123</strong>
        </div>
    </div>
</div>

<script>
    // Password Toggle Logic
    const passInput = document.getElementById('password');
    const toggleBtn = document.getElementById('passToggle');

    toggleBtn.addEventListener('click', () => {
        const isPass = passInput.type === 'password';
        passInput.type = isPass ? 'text' : 'password';
        toggleBtn.textContent = isPass ? 'Hide' : 'Show';
    });

    // Handle Button Loading State
    document.getElementById('loginForm').onsubmit = function() {
        const btn = document.getElementById('submitBtn');
        btn.innerHTML = 'Verifying...';
        btn.style.opacity = '0.8';
        btn.style.pointerEvents = 'none';
    };
</script>

</body>
</html>