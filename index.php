<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'classes/Auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$auth = new Auth();
if ($auth->isLoggedIn()) {
    header('Location: pages/dashboard.php');
    exit;
}

$error   = '';
$success = '';
$activeTab = 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'login') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if (empty($username) || empty($password)) {
            $error = 'Fadlan buuxi dhammaan goobaha!';
        } else {
            $result = $auth->login($username, $password);
            if ($result['success']) {
                header('Location: pages/dashboard.php');
                exit;
            } else {
                $error = $result['message'];
            }
        }
    } elseif ($action === 'register') {
        $activeTab   = 'register';
        $fullName    = trim($_POST['full_name']    ?? '');
        $regUsername = trim($_POST['reg_username'] ?? '');
        $regEmail    = trim($_POST['reg_email']    ?? '');
        $regPhone    = trim($_POST['reg_phone']    ?? '');
        $regPassword = $_POST['reg_password']      ?? '';
        $regConfirm  = $_POST['reg_confirm']       ?? '';

        if (empty($fullName) || empty($regUsername) || empty($regEmail) || empty($regPhone) || empty($regPassword)) {
            $error = 'Fadlan buuxi dhammaan goobaha!';
        } elseif ($regPassword !== $regConfirm) {
            $error = 'Furaha iyo xaqiijintuba is waa u dhigmi!';
        } elseif (strlen($regPassword) < 6) {
            $error = 'Furaha waa inuu ka badan yahay 6 xaraf!';
        } else {
            try {
                $db = Database::getInstance();
                $exists = $db->fetchOne(
                    "SELECT id FROM users WHERE username = ? OR email = ?",
                    [$regUsername, $regEmail]
                );
                if ($exists) {
                    $error = 'Magaca isticmaalaha ama email-ka horey ayaa loo diiwaan-geliyey!';
                } else {
                    $hashed = password_hash($regPassword, PASSWORD_DEFAULT);
                    $db->query(
                        "INSERT INTO users (full_name, username, email, phone, password, role, status) VALUES (?,?,?,?,?,'operator','active')",
                        [$fullName, $regUsername, $regEmail, $regPhone, $hashed]
                    );
                    $success   = 'Xisaabta waa la sameeyey! Hadda gal nidaamka.';
                    $activeTab = 'login';
                }
            } catch(Exception $e) {
                $error = 'Khalad: ' . $e->getMessage();
            }
        }
    }
}

// Get some stats for display
try {
    $db = Database::getInstance();
    $totalCustomers = $db->count('customers');
    $activeTankers  = $db->count('tankers', "status = 'available'");
    $totalDeliveries= $db->count('deliveries');
} catch(Exception $e) {
    $totalCustomers  = 150;
    $activeTankers   = 8;
    $totalDeliveries = 1240;
}
?>
<!DOCTYPE html>
<html lang="so">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Biyo-Hell Water Management System - Nidaamka Maareynta Biyaha">
    <title>Biyo-Hell | Galitaanka Nidaamka</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --primary: #0ea5e9;
            --primary-dark: #0284c7;
            --primary-glow: rgba(14, 165, 233, 0.4);
            --accent: #06b6d4;
            --accent2: #38bdf8;
            --dark: #020d1a;
            --dark2: #041628;
            --dark3: #0a2540;
            --card: rgba(10, 37, 64, 0.85);
            --glass: rgba(14, 165, 233, 0.08);
            --border: rgba(56, 189, 248, 0.2);
            --text: #e0f2fe;
            --text2: #7ec8e3;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--dark);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            overflow-y: auto;
        }

        /* ─── Animated Background ─── */
        .bg-scene {
            position: fixed;
            inset: 0;
            z-index: 0;
            background: radial-gradient(ellipse at 20% 50%, #0a2540 0%, #020d1a 60%, #000510 100%);
            overflow: hidden;
        }
        .water-wave {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 200%;
            height: 300px;
            background: linear-gradient(180deg, transparent 0%, rgba(14,165,233,0.08) 100%);
            border-radius: 50% 50% 0 0 / 60px 60px 0 0;
            animation: wave 8s ease-in-out infinite alternate;
        }
        .water-wave:nth-child(2) {
            animation-delay: -2s;
            opacity: 0.5;
            height: 250px;
        }
        .water-wave:nth-child(3) {
            animation-delay: -4s;
            opacity: 0.3;
            height: 200px;
        }
        @keyframes wave {
            0% { transform: translateX(-10%) scaleY(1); }
            100% { transform: translateX(5%) scaleY(1.1); }
        }

        .bubble {
            position: absolute;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(14,165,233,0.3) 0%, transparent 70%);
            animation: float-up linear infinite;
        }
        @keyframes float-up {
            0% { transform: translateY(100vh) scale(0); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 0.5; }
            100% { transform: translateY(-100px) scale(1); opacity: 0; }
        }

        /* ─── Left Panel ─── */
        .left-panel {
            position: relative;
            z-index: 10;
            width: 55%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 60px;
        }
        .brand-logo {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 50px;
        }
        .logo-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border-radius: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            box-shadow: 0 0 40px var(--primary-glow), 0 0 80px rgba(14,165,233,0.2);
            animation: pulse-glow 3s ease-in-out infinite;
        }
        @keyframes pulse-glow {
            0%, 100% { box-shadow: 0 0 40px var(--primary-glow); }
            50% { box-shadow: 0 0 60px var(--primary-glow), 0 0 100px rgba(14,165,233,0.3); }
        }
        .brand-text h1 {
            font-size: 2.8rem;
            font-weight: 900;
            background: linear-gradient(135deg, #fff 0%, var(--accent2) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -1px;
        }
        .brand-text p {
            color: var(--text2);
            font-size: 1rem;
            font-weight: 400;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .hero-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            width: 100%;
            max-width: 580px;
        }
        .stat-card {
            background: var(--glass);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 24px 20px;
            text-align: center;
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            border-color: var(--primary);
            background: rgba(14,165,233,0.12);
            transform: translateY(-4px);
        }
        .stat-icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        .stat-num {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--accent2);
        }
        .stat-label {
            font-size: 0.75rem;
            color: var(--text2);
            margin-top: 4px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .feature-list {
            margin-top: 40px;
            width: 100%;
            max-width: 580px;
        }
        .feature-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 14px 20px;
            margin-bottom: 12px;
            background: var(--glass);
            border: 1px solid var(--border);
            border-radius: 14px;
            backdrop-filter: blur(8px);
            transition: all 0.3s ease;
        }
        .feature-item:hover {
            border-color: var(--primary);
            transform: translateX(6px);
        }
        .feature-item i {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .feature-item span {
            font-size: 0.92rem;
            color: var(--text2);
            font-weight: 500;
        }

        /* ─── Right Panel (Login Form) ─── */
        .right-panel {
            position: relative;
            z-index: 10;
            width: 45%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 60px 50px;
            background: rgba(2, 13, 26, 0.7);
            border-left: 1px solid var(--border);
            backdrop-filter: blur(20px);
        }

        .login-box {
            width: 100%;
            max-width: 420px;
        }

        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }
        .login-header h2 {
            font-size: 2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #fff, var(--accent2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .login-header p {
            color: var(--text2);
            margin-top: 8px;
            font-size: 0.9rem;
        }

        .form-group {
            margin-bottom: 22px;
        }
        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text2);
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .input-wrapper {
            position: relative;
        }
        .input-wrapper i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text2);
            font-size: 1rem;
            transition: color 0.3s;
        }
        .form-control {
            width: 100%;
            padding: 16px 18px 16px 48px;
            background: var(--glass);
            border: 1px solid var(--border);
            border-radius: 14px;
            color: var(--text);
            font-size: 1rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            outline: none;
            backdrop-filter: blur(8px);
        }
        .form-control:focus {
            border-color: var(--primary);
            background: rgba(14,165,233,0.1);
            box-shadow: 0 0 0 3px rgba(14,165,233,0.15);
        }
        .form-control:focus + i,
        .input-wrapper:focus-within i {
            color: var(--primary);
        }
        .form-control::placeholder { color: rgba(126,200,227,0.4); }

        .show-pass {
            position: absolute;
            right: 18px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--text2);
            font-size: 1rem;
            transition: color 0.3s;
        }
        .show-pass:hover { color: var(--primary); }

        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border: none;
            border-radius: 14px;
            color: #fff;
            font-size: 1.05rem;
            font-weight: 700;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            margin-top: 10px;
            letter-spacing: 0.5px;
        }
        .btn-login::before {
            content: '';
            position: absolute;
            top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.15), transparent);
            transition: left 0.5s ease;
        }
        .btn-login:hover::before { left: 100%; }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px var(--primary-glow);
        }
        .btn-login:active { transform: translateY(0); }

        .demo-creds {
            margin-top: 30px;
            padding: 18px;
            background: rgba(14,165,233,0.07);
            border: 1px solid var(--border);
            border-radius: 14px;
            text-align: center;
        }
        .demo-creds p {
            font-size: 0.78rem;
            color: var(--text2);
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .demo-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 6px 12px;
            background: rgba(14,165,233,0.05);
            border-radius: 8px;
            margin-top: 6px;
        }
        .demo-item span { font-size: 0.82rem; color: var(--text2); }
        .demo-item code { 
            font-size: 0.82rem; 
            color: var(--accent2); 
            background: rgba(14,165,233,0.1); 
            padding: 2px 8px; 
            border-radius: 6px;
        }

        .alert {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 0.88rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-danger { background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); color: #fca5a5; }
        .alert-success { background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.3); color: #6ee7b7; }

        .login-footer {
            margin-top: 24px;
            text-align: center;
            font-size: 0.78rem;
            color: rgba(126,200,227,0.4);
        }

        /* ─── Auth Tabs ─── */
        .auth-tabs {
            display: flex;
            gap: 6px;
            background: rgba(14,165,233,0.06);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 5px;
            margin-bottom: 24px;
        }
        .auth-tab {
            flex: 1;
            padding: 11px 10px;
            border: none;
            border-radius: 10px;
            background: transparent;
            color: var(--text2);
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
        }
        .auth-tab.active {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            color: #fff;
            box-shadow: 0 4px 16px rgba(14,165,233,0.3);
        }
        .auth-tab:not(.active):hover { background: rgba(14,165,233,0.1); color: var(--text); }

        .auth-panel { display: none; }
        .auth-panel.active { display: block; }

        /* Responsive */
        @media (max-width: 900px) {
            .left-panel { display: none; }
            .right-panel { width: 100%; padding: 40px 30px; border: none; }
        }
    </style>
</head>
<body>

<!-- Background -->
<div class="bg-scene">
    <div class="water-wave"></div>
    <div class="water-wave"></div>
    <div class="water-wave"></div>
    <?php for($i=0; $i<12; $i++): 
        $size = rand(20,80); $left = rand(0,100); $delay = rand(0,15); $dur = rand(8,20);
    ?>
    <div class="bubble" style="width:<?=$size?>px;height:<?=$size?>px;left:<?=$left?>%;animation-duration:<?=$dur?>s;animation-delay:<?=$delay?>s;"></div>
    <?php endfor; ?>
</div>

<!-- Left Panel -->
<div class="left-panel">
    <div class="brand-logo">
        <div class="logo-icon">💧</div>
        <div class="brand-text">
            <h1>Biyo-Hell</h1>
            <p>Water Management System</p>
        </div>
    </div>

    <div class="hero-stats">
        <div class="stat-card">
            <div class="stat-icon" style="color: #3b82f6;">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-num"><?= number_format($totalCustomers) ?></div>
            <div class="stat-label">Macaamiil</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="color: #10b981;">
                <i class="fas fa-truck"></i>
            </div>
            <div class="stat-num"><?= $activeTankers ?></div>
            <div class="stat-label">Gaadhiga</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="color: #f59e0b;">
                <i class="fas fa-box-open"></i>
            </div>
            <div class="stat-num"><?= number_format($totalDeliveries) ?></div>
            <div class="stat-label">Adeegga</div>
        </div>
    </div>

    <div class="feature-list">
        <div class="feature-item">
            <i class="fas fa-tint"></i>
            <span>Maamulka Ilaha Biyaha - Water Source Management</span>
        </div>
        <div class="feature-item">
            <i class="fas fa-truck"></i>
            <span>Raadraacidda Gaadiidka - Tanker Fleet Tracking</span>
        </div>
        <div class="feature-item">
            <i class="fas fa-users"></i>
            <span>Diiwaanka Macaamiisha - Customer Registry</span>
        </div>
        <div class="feature-item">
            <i class="fas fa-chart-line"></i>
            <span>Warbixinta & Xisaabta - Reports & Analytics</span>
        </div>
        <div class="feature-item">
            <i class="fas fa-bell"></i>
            <span>Digniimaha Degdegga - Real-time Alerts</span>
        </div>
    </div>
</div>

<!-- Right Panel - Login / Register Form -->
<div class="right-panel">
    <div class="login-box">

        <!-- Tabs -->
        <div class="auth-tabs">
            <button class="auth-tab <?= $activeTab === 'login' ? 'active' : '' ?>" onclick="switchTab('login')" type="button" id="tabLogin">
                <i class="fas fa-sign-in-alt"></i> Soo Gal
            </button>
            <button class="auth-tab <?= $activeTab === 'register' ? 'active' : '' ?>" onclick="switchTab('register')" type="button" id="tabRegister">
                <i class="fas fa-user-plus"></i> Diiwaan-geli
            </button>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- LOGIN FORM -->
        <div id="panelLogin" class="auth-panel <?= $activeTab === 'login' ? 'active' : '' ?>">
            <form method="POST" id="loginForm">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label>Magaca Isticmaalaha</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" name="username" id="username" class="form-control"
                               placeholder="Username-kaaga geli..."
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                               autocomplete="username" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Furaha Galitaanka</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" id="password" class="form-control"
                               placeholder="Password-kaaga geli..."
                               autocomplete="current-password" required>
                        <span class="show-pass" onclick="togglePassword('password','eyeIcon')"><i class="fas fa-eye" id="eyeIcon"></i></span>
                    </div>
                </div>
                <button type="submit" class="btn-login" id="loginBtn">
                    <i class="fas fa-sign-in-alt"></i> &nbsp; Gal Nidaamka
                </button>
            </form>
        </div>

        <!-- REGISTER FORM -->
        <div id="panelRegister" class="auth-panel <?= $activeTab === 'register' ? 'active' : '' ?>">
            <form method="POST" id="registerForm">
                <input type="hidden" name="action" value="register">
                <div class="form-group">
                    <label> Full Name </label>
                    <div class="input-wrapper">
                        <i class="fas fa-id-card"></i>
                        <input type="text" name="full_name" class="form-control"
                               placeholder="Magacaaga buuxa geli..."
                               value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" name="reg_username" class="form-control"
                               placeholder="Username cusub geli..."
                               value="<?= htmlspecialchars($_POST['reg_username'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="reg_email" class="form-control"
                               placeholder="Email-kaaga geli..."
                               value="<?= htmlspecialchars($_POST['reg_email'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <div class="input-wrapper">
                        <i class="fas fa-phone"></i>
                        <input type="tel" name="reg_phone" class="form-control"
                               placeholder="Lambar telefoonkaaga geli (eg: +25261xxxxxxx)"
                               value="<?= htmlspecialchars($_POST['reg_phone'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="reg_password" id="reg_password" class="form-control"
                               placeholder="Furaha cusub geli (min 6)..."
                               autocomplete="new-password" required>
                        <span class="show-pass" onclick="togglePassword('reg_password','eyeIcon2')"><i class="fas fa-eye" id="eyeIcon2"></i></span>
                    </div>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="reg_confirm" class="form-control"
                               placeholder="Furaha mar labaad geli..."
                               autocomplete="new-password" required>
                    </div>
                    <!-- <div class="form-group">
                <select name="role_id" required>
                    <option value="">Select Role</option>
                    <option value="1">Admin</option>
                    <option value="2">Manager</option>
                    <option value="3">Customer</option>
                </select>
               </div> -->
                <button type="submit" class="btn-login" style="background: linear-gradient(135deg, #10b981, #059669);">
                    <i class="fas fa-user-plus"></i> &nbsp; Diiwaan-geli
                </button>
            </form>
        </div>

        <div class="login-footer">
            <p>© 2024 Biyo-Hell Water Management System v1.0</p>
            <p>Ku qalin-jabinaye &nbsp;•&nbsp; Cusbooneysiinta u diyaar</p>
        </div>
    </div>
</div>

<script>
function togglePassword(fieldId, iconId) {
    const pwd  = document.getElementById(fieldId);
    const icon = document.getElementById(iconId);
    if (!pwd) return;
    if (pwd.type === 'password') {
        pwd.type = 'text';
        if (icon) icon.className = 'fas fa-eye-slash';
    } else {
        pwd.type = 'password';
        if (icon) icon.className = 'fas fa-eye';
    }
}

function switchTab(tab) {
    document.getElementById('panelLogin').classList.toggle('active',    tab === 'login');
    document.getElementById('panelRegister').classList.toggle('active', tab === 'register');
    document.getElementById('tabLogin').classList.toggle('active',      tab === 'login');
    document.getElementById('tabRegister').classList.toggle('active',   tab === 'register');
}

const loginForm = document.getElementById('loginForm');
if (loginForm) {
    loginForm.addEventListener('submit', function() {
        const btn = document.getElementById('loginBtn');
        if (btn) { btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> &nbsp; Loading...'; btn.disabled = true; }
    });
}
</script>
</body>
</html>