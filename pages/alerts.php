<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../classes/Auth.php';

$auth = new Auth();
$auth->requireLogin();
$currentUser = $auth->getCurrentUser();
$db = Database::getInstance();

$message = '';
$messageType = '';

// Trigger demo alerts for graduation display if requested
if (isset($_GET['trigger_demo'])) {
    try {
        $db->insert('alerts', [
            'alert_type' => 'low_water',
            'severity' => 'critical',
            'title' => 'Heerka Biyaha Ceelka Dhexe oo aad u Hooseeya',
            'message' => 'Kaydka biyaha ee Ceelka Dhexe (WS-001) wuxuu hoos uga dhacay 15%, fadlan jooji dhaaminta ilaa uu ka buuxsamo.',
            'related_table' => 'water_sources',
            'related_id' => 1
        ]);
        $db->insert('alerts', [
            'alert_type' => 'pump_failure',
            'severity' => 'high',
            'title' => 'Mashiinka Borehole Koonfur wuu istaagay',
            'message' => 'Koronto la\'aan darteed mashiinka biyaha soo saarayay ee WS-003 wuxuu ku jiraa heegan.',
            'related_table' => 'water_sources',
            'related_id' => 3
        ]);
        $message = "Digniimo cusub oo tijaabo ah ayaa lagu soo daray nidaamka!";
        $messageType = "success";
    } catch(Exception $e) {
        $message = "Khalad: " . $e->getMessage();
        $messageType = "error";
    }
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'read_all') {
            try {
                $db->update('alerts', ['is_read' => 1], 'is_read = 0');
                $message = "Dhamaan digniimaha waa la akhriyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad: " . $e->getMessage();
                $messageType = "error";
            }
        } elseif ($_POST['action'] === 'resolve') {
            try {
                $id = $_POST['id'];
                $db->update('alerts', [
                    'is_read' => 1,
                    'is_resolved' => 1,
                    'resolved_by' => $currentUser['id'],
                    'resolved_at' => date('Y-m-d H:i:s')
                ], 'id = ?', [$id]);
                $message = "Digniinta waa la xaliyey oo la kaydiyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad: " . $e->getMessage();
                $messageType = "error";
            }
        }
    }
}

// Fetch Alerts
$alerts = $db->fetchAll(
    "SELECT a.*, u.full_name as resolver_name 
     FROM alerts a 
     LEFT JOIN users u ON a.resolved_by = u.id 
     ORDER BY a.is_read ASC, a.created_at DESC"
);

$unreadCount = $db->count('alerts', "is_read = 0");
$criticalCount = $db->count('alerts', "severity = 'critical' AND is_read = 0");
?>
<!DOCTYPE html>
<html lang="so">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digniimaha Nidaamka (Alerts) - Biyo-Hell</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <span class="logo-drop">💧</span>
            <div>
                <span class="logo-name">Biyo-Hell</span>
                <span class="logo-sub">Water Management</span>
            </div>
        </div>
        <button class="sidebar-toggle-btn" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="user-info-sidebar">
        <div class="user-avatar-sm"><?= strtoupper(substr($currentUser['full_name'], 0, 1)) ?></div>
        <div class="user-details-sm">
            <span class="u-name"><?= htmlspecialchars($currentUser['full_name']) ?></span>
            <span class="u-role"><?= ucfirst($currentUser['role']) ?></span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-title">Maamulka</div>
        <a href="dashboard.php" class="nav-item">
            <i class="fas fa-th-large"></i><span>Dashboard</span>
        </a>
        <a href="customers.php" class="nav-item">
            <i class="fas fa-users"></i><span>Macaamiisha</span>
        </a>
        <a href="deliveries.php" class="nav-item">
            <i class="fas fa-box-open"></i><span>Adeegga Biyaha</span>
        </a>
        <a href="tankers.php" class="nav-item">
            <i class="fas fa-truck"></i><span>Gaadiidka</span>
        </a>
        <a href="sources.php" class="nav-item">
            <i class="fas fa-water"></i><span>Ilaha Biyaha</span>
        </a>

        <div class="nav-section-title">Xisaabta</div>
        <a href="payments.php" class="nav-item">
            <i class="fas fa-dollar-sign"></i><span>Lacag-bixinta</span>
        </a>
        <a href="reports.php" class="nav-item">
            <i class="fas fa-chart-bar"></i><span>Warbixinta</span>
        </a>

        <div class="nav-section-title">Nidaamka</div>
        <a href="zones.php" class="nav-item">
            <i class="fas fa-map-marked-alt"></i><span>Gobollada</span>
        </a>
        <a href="maintenance.php" class="nav-item">
            <i class="fas fa-tools"></i><span>Dayactirka</span>
        </a>
        <a href="alerts.php" class="nav-item active">
            <i class="fas fa-bell"></i><span>Digniimaha</span>
        </a>
        <?php if($auth->hasRole(['admin'])): ?>
        <a href="users.php" class="nav-item">
            <i class="fas fa-user-shield"></i><span>Isticmaalayaasha</span>
        </a>
        <a href="settings.php" class="nav-item">
            <i class="fas fa-cog"></i><span>Dejinta</span>
        </a>
        <?php endif; ?>

        <div class="nav-divider"></div>
        <a href="../actions/logout.php" class="nav-item logout-item">
            <i class="fas fa-sign-out-alt"></i><span>Ka Bax</span>
        </a>
    </nav>
</aside>

<main class="main-content" id="mainContent">
    <header class="topbar">
        <div class="topbar-left">
            <button class="mobile-menu-btn" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="page-title">
                <h2>Digniimaha Nidaamka (Alerts)</h2>
                <span class="breadcrumb">Biyo-Hell &rsaquo; Digniimaha</span>
            </div>
        </div>
        <div class="topbar-right">
            <div class="topbar-date">
                <i class="fas fa-calendar-alt"></i>
                <span><?= date('d M Y') ?></span>
            </div>
            <div class="topbar-user">
                <div class="topbar-avatar"><?= strtoupper(substr($currentUser['full_name'],0,1)) ?></div>
                <span><?= htmlspecialchars(explode(' ', $currentUser['full_name'])[0]) ?></span>
            </div>
        </div>
    </header>

    <div class="content-area">
        <?php if ($message): ?>
        <div class="toast-container" id="toastContainer">
            <div class="toast <?= $messageType ?>">
                <div class="toast-icon">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>"></i>
                </div>
                <div class="toast-msg"><?= htmlspecialchars($message) ?></div>
            </div>
        </div>
        <script>
            setTimeout(() => {
                document.getElementById('toastContainer').style.display = 'none';
            }, 4000);
        </script>
        <?php endif; ?>

        <!-- Alerts Stats Panel -->
        <div class="stat-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 24px;">
            <div class="stat-card-main orange">
                <div class="stat-card-icon"><i class="fas fa-bell"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $unreadCount ?></div>
                    <div class="stat-card-label">Digniimaha Cusub (Unread)</div>
                </div>
            </div>
            <div class="stat-card-main red">
                <div class="stat-card-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $criticalCount ?></div>
                    <div class="stat-card-label">Heerka Critical</div>
                </div>
            </div>
            <div class="stat-card-main blue">
                <div class="stat-card-icon"><i class="fas fa-history"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= count($alerts) ?></div>
                    <div class="stat-card-label">Guud ahaan Digniimaha</div>
                </div>
            </div>
        </div>

        <!-- Filter Bar / Controls -->
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-body" style="padding: 15px; display:flex; justify-content:space-between; align-items:center;">
                <div style="display:flex; gap:10px;">
                    <form method="POST" style="margin:0;">
                        <input type="hidden" name="action" value="read_all">
                        <button type="submit" class="btn btn-outline"><i class="fas fa-check-double"></i> Mark All as Read</button>
                    </form>
                    <a href="alerts.php?trigger_demo=1" class="btn btn-outline" style="border-color:var(--warning); color:var(--warning);"><i class="fas fa-bolt"></i> Run Simulation Alerts (Demo)</a>
                </div>
                <span style="font-size:0.85rem; color:var(--text3);">Cusbooneysiinta tooska ah waa shaqaynaysaa</span>
            </div>
        </div>

        <!-- Alerts List -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-exclamation-circle"></i> Digniimaha Nidaamka ee Biyo-Hell</h3>
            </div>
            <div class="alerts-list">
                <?php foreach($alerts as $a): 
                    $severityClass = $a['severity']; // 'low', 'medium', 'high', 'critical'
                    $alertIcon = 'fa-bell';
                    if($a['alert_type'] === 'low_water') $alertIcon = 'fa-tint';
                    elseif($a['alert_type'] === 'pump_failure') $alertIcon = 'fa-plug';
                    elseif($a['alert_type'] === 'quality_issue') $alertIcon = 'fa-flask';
                    elseif($a['alert_type'] === 'payment_due') $alertIcon = 'fa-dollar-sign';
                    elseif($a['alert_type'] === 'maintenance_due') $alertIcon = 'fa-tools';
                ?>
                <div class="alert-item <?= $severityClass ?>" style="padding: 20px 22px; background: <?= $a['is_read'] ? 'transparent' : 'rgba(14,165,233,0.05)' ?>;">
                    <div class="alert-icon" style="width: 46px; height: 46px; font-size:1.3rem;">
                        <i class="fas <?= $alertIcon ?>"></i>
                    </div>
                    <div class="alert-body">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <span class="alert-title" style="font-size: 1rem; font-weight:700; color:#fff;"><?= htmlspecialchars($a['title']) ?></span>
                            <?php if(!$a['is_read']): ?>
                            <span style="font-size: 0.65rem; background: var(--primary); color:#fff; padding:2px 6px; border-radius:4px; font-weight:700;">NEW</span>
                            <?php endif; ?>
                        </div>
                        <p class="alert-msg" style="font-size:0.85rem; color:var(--text2); margin-top:4px;"><?= htmlspecialchars($a['message']) ?></p>
                        
                        <div style="display:flex; gap:15px; margin-top:8px; font-size:0.75rem; color:var(--text3);">
                            <span><i class="fas fa-clock"></i> <?= date('d M Y H:i:s', strtotime($a['created_at'])) ?></span>
                            <?php if($a['is_resolved']): ?>
                            <span style="color:#10b981;"><i class="fas fa-check-circle"></i> Resolved by: <?= htmlspecialchars($a['resolver_name']) ?> (<?= date('d/m H:i', strtotime($a['resolved_at'])) ?>)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div style="display:flex; flex-direction:column; align-items:flex-end; gap:8px;">
                        <span class="severity-badge <?= $severityClass ?>"><?= ucfirst($a['severity']) ?></span>
                        
                        <?php if(!$a['is_resolved']): ?>
                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="action" value="resolve">
                            <input type="hidden" name="id" value="<?= $a['id'] ?>">
                            <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> Xalli (Resolve)</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if(empty($alerts)): ?>
                <div class="empty-state">
                    <i class="fas fa-shield-alt" style="color:#10b981; font-size:4rem;"></i>
                    <p>Nidaamku wuu wada Nadiif yahay! Wax digniino ah hadda ma jiraan.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('collapsed');
    document.getElementById('mainContent').classList.toggle('expanded');
}
</script>
</body>
</html>
