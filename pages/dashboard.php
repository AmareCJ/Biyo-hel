<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../classes/Auth.php';

$auth = new Auth();
$auth->requireLogin();
$currentUser = $auth->getCurrentUser();
$db = Database::getInstance();

// ─── Dashboard Stats ───
try {
    $stats = [
        'total_customers' => $db->count('customers', "status = 'active'"),
        'total_tankers' => $db->count('tankers'),
        'available_tankers' => $db->count('tankers', "status = 'available'"),
        'total_sources' => $db->count('water_sources', "status = 'active'"),
        'today_deliveries' => $db->count('deliveries', "delivery_date = CURDATE()"),
        'pending_deliveries' => $db->count('deliveries', "delivery_status = 'pending'"),
        'total_zones' => $db->count('zones', "status = 'active'"),
        'unread_alerts' => $db->count('alerts', "is_read = 0"),
    ];

    // Revenue this month
    $revenue = $db->fetchOne(
        "SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())"
    );
    $stats['monthly_revenue'] = $revenue['total'];

    // Water sources levels
    $sources = $db->fetchAll(
        "SELECT ws.source_name, ws.source_type, ws.capacity_liters, ws.current_level, ws.water_quality, ws.pump_status, z.zone_name
         FROM water_sources ws LEFT JOIN zones z ON ws.zone_id = z.id WHERE ws.status = 'active' ORDER BY ws.id LIMIT 5"
    );

    // Recent deliveries
    $recentDeliveries = $db->fetchAll(
        "SELECT d.*, c.full_name as customer_name, t.plate_number, z.zone_name
         FROM deliveries d 
         LEFT JOIN customers c ON d.customer_id = c.id
         LEFT JOIN tankers t ON d.tanker_id = t.id
         LEFT JOIN zones z ON d.zone_id = z.id
         ORDER BY d.created_at DESC LIMIT 8"
    );

    // Recent alerts
    $alerts = $db->fetchAll(
        "SELECT * FROM alerts WHERE is_read = 0 ORDER BY created_at DESC LIMIT 5"
    );

    // Tanker status
    $tankers = $db->fetchAll(
        "SELECT t.*, z.zone_name FROM tankers t LEFT JOIN zones z ON t.zone_id = z.id ORDER BY t.status LIMIT 6"
    );

    // Monthly delivery chart data
    $chartData = $db->fetchAll(
        "SELECT DATE_FORMAT(delivery_date, '%d') as day, COUNT(*) as cnt, COALESCE(SUM(quantity_liters),0) as liters
         FROM deliveries WHERE MONTH(delivery_date) = MONTH(CURDATE()) 
         GROUP BY DAY(delivery_date) ORDER BY DAY(delivery_date)"
    );

} catch(Exception $e) {
    $stats = array_fill_keys(['total_customers','total_tankers','available_tankers','total_sources','today_deliveries','pending_deliveries','total_zones','unread_alerts','monthly_revenue'], 0);
    $sources = $recentDeliveries = $alerts = $tankers = $chartData = [];
}
?>
<!DOCTYPE html>
<html lang="so">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Biyo-Hell Water Management</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<!-- ─── Sidebar ─── -->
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
        <div class="user-avatar-sm">
            <?= strtoupper(substr($currentUser['full_name'], 0, 1)) ?>
        </div>
        <div class="user-details-sm">
            <span class="u-name"><?= htmlspecialchars($currentUser['full_name']) ?></span>
            <span class="u-role"><?= ucfirst($currentUser['role']) ?></span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-title">Maamulka</div>
        <a href="dashboard.php" class="nav-item active">
            <i class="fas fa-th-large"></i><span>Dashboard</span>
        </a>
        <a href="customers.php" class="nav-item">
            <i class="fas fa-users"></i><span>Macaamiisha</span>
            <span class="nav-badge"><?= $stats['total_customers'] ?></span>
        </a>
        <a href="deliveries.php" class="nav-item">
            <i class="fas fa-box-open"></i><span>Adeegga Biyaha</span>
            <?php if($stats['pending_deliveries'] > 0): ?>
            <span class="nav-badge warning"><?= $stats['pending_deliveries'] ?></span>
            <?php endif; ?>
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
        <a href="alerts.php" class="nav-item">
            <i class="fas fa-bell"></i><span>Digniimaha</span>
            <?php if($stats['unread_alerts'] > 0): ?>
            <span class="nav-badge danger"><?= $stats['unread_alerts'] ?></span>
            <?php endif; ?>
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

<!-- ─── Main Content ─── -->
<main class="main-content" id="mainContent">

    <!-- Top Bar -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="mobile-menu-btn" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="page-title">
                <h2>Dashboard</h2>
                <span class="breadcrumb">Biyo-Hell &rsaquo; Guriga</span>
            </div>
        </div>
        <div class="topbar-right">
            <div class="topbar-date">
                <i class="fas fa-calendar-alt"></i>
                <span><?= date('d M Y') ?></span>
            </div>
            <?php if($stats['unread_alerts'] > 0): ?>
            <a href="alerts.php" class="topbar-alert-btn">
                <i class="fas fa-bell"></i>
                <span class="alert-dot"><?= $stats['unread_alerts'] ?></span>
            </a>
            <?php endif; ?>
            <div class="topbar-user">
                <div class="topbar-avatar"><?= strtoupper(substr($currentUser['full_name'],0,1)) ?></div>
                <span><?= htmlspecialchars(explode(' ', $currentUser['full_name'])[0]) ?></span>
            </div>
        </div>
    </header>

    <!-- ─── Stat Cards ─── -->
    <div class="content-area">
        <div class="stat-grid">
            <div class="stat-card-main blue">
                <div class="stat-card-icon"><i class="fas fa-users"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= number_format($stats['total_customers']) ?></div>
                    <div class="stat-card-label">Macaamiil Firfircoon</div>
                    <div class="stat-card-sub"><i class="fas fa-arrow-up"></i> Active Customers</div>
                </div>
            </div>
            <div class="stat-card-main cyan">
                <div class="stat-card-icon"><i class="fas fa-truck"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $stats['available_tankers'] ?> / <?= $stats['total_tankers'] ?></div>
                    <div class="stat-card-label">Gaadiid La Heli Karo</div>
                    <div class="stat-card-sub"><i class="fas fa-check-circle"></i> Available Tankers</div>
                </div>
            </div>
            <div class="stat-card-main teal">
                <div class="stat-card-icon"><i class="fas fa-water"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $stats['total_sources'] ?></div>
                    <div class="stat-card-label">Ilaha Biyaha</div>
                    <div class="stat-card-sub"><i class="fas fa-tint"></i> Active Sources</div>
                </div>
            </div>
            <div class="stat-card-main green">
                <div class="stat-card-icon"><i class="fas fa-box-open"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $stats['today_deliveries'] ?></div>
                    <div class="stat-card-label">Adeegga Maanta</div>
                    <div class="stat-card-sub"><i class="fas fa-calendar-day"></i> Today's Deliveries</div>
                </div>
            </div>
            <div class="stat-card-main orange">
                <div class="stat-card-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $stats['pending_deliveries'] ?></div>
                    <div class="stat-card-label">Sugaya Adeeg</div>
                    <div class="stat-card-sub"><i class="fas fa-hourglass-half"></i> Pending</div>
                </div>
            </div>
            <div class="stat-card-main purple">
                <div class="stat-card-icon"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num">$<?= number_format($stats['monthly_revenue'], 0) ?></div>
                    <div class="stat-card-label">Dakhliga Bishaan</div>
                    <div class="stat-card-sub"><i class="fas fa-chart-line"></i> Monthly Revenue</div>
                </div>
            </div>
        </div>

        <!-- ─── Charts & Tables Row ─── -->
        <div class="dashboard-grid">

            <!-- Delivery Chart -->
            <div class="dash-card chart-card">
                <div class="dash-card-header">
                    <h3><i class="fas fa-chart-area"></i> Adeegga Bishaan</h3>
                    <span class="card-badge"><?= date('F Y') ?></span>
                </div>
                <div class="chart-wrapper">
                    <canvas id="deliveryChart" height="200"></canvas>
                </div>
            </div>

            <!-- Water Sources Status -->
            <div class="dash-card">
                <div class="dash-card-header">
                    <h3><i class="fas fa-water"></i> Ilaha Biyaha</h3>
                    <a href="sources.php" class="view-all-link">Dhamaan <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="sources-list">
                    <?php foreach($sources as $src): 
                        $pct = $src['capacity_liters'] > 0 ? ($src['current_level'] / $src['capacity_liters']) * 100 : 0;
                        $cls = $pct < 20 ? 'danger' : ($pct < 50 ? 'warning' : 'good');
                    ?>
                    <div class="source-item">
                        <div class="source-info">
                            <span class="source-name"><?= htmlspecialchars($src['source_name']) ?></span>
                            <span class="source-type-badge"><?= ucfirst($src['source_type']) ?></span>
                        </div>
                        <div class="water-bar-wrap">
                            <div class="water-bar">
                                <div class="water-fill <?= $cls ?>" style="width:<?= round($pct) ?>%"></div>
                            </div>
                            <span class="water-pct"><?= round($pct) ?>%</span>
                        </div>
                        <div class="source-meta">
                            <span class="pump-dot <?= $src['pump_status'] ?>"></span>
                            <?= ucfirst($src['pump_status']) ?>
                            &bull; Quality: <b><?= ucfirst($src['water_quality']) ?></b>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if(empty($sources)): ?>
                    <div class="empty-state"><i class="fas fa-water"></i><p>Ma jiro xog</p></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Deliveries -->
            <div class="dash-card full-width">
                <div class="dash-card-header">
                    <h3><i class="fas fa-list-alt"></i> Adeegga Ugu Dambeeyay</h3>
                    <a href="deliveries.php" class="view-all-link">Dhamaan <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Macmiil</th>
                                <th>Mugga (L)</th>
                                <th>Lacagta</th>
                                <th>Gaadiidka</th>
                                <th>Gobolka</th>
                                <th>Xaalada</th>
                                <th>Taariikhda</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recentDeliveries as $d): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($d['delivery_code']) ?></code></td>
                                <td><?= htmlspecialchars($d['customer_name'] ?? 'N/A') ?></td>
                                <td><b><?= number_format($d['quantity_liters']) ?> L</b></td>
                                <td>$<?= number_format($d['total_amount'], 2) ?></td>
                                <td><?= htmlspecialchars($d['plate_number'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($d['zone_name'] ?? 'N/A') ?></td>
                                <td>
                                    <?php
                                    $sc = $d['delivery_status'];
                                    $sbadge = ['pending'=>'badge-warning','in_progress'=>'badge-info','delivered'=>'badge-success','cancelled'=>'badge-danger','returned'=>'badge-secondary'];
                                    $slabel = ['pending'=>'Sugaya','in_progress'=>'Socda','delivered'=>'La Geeyay','cancelled'=>'Baajiyay','returned'=>'La Celiyay'];
                                    ?>
                                    <span class="badge <?= $sbadge[$sc] ?? 'badge-secondary' ?>"><?= $slabel[$sc] ?? $sc ?></span>
                                </td>
                                <td><?= date('d/m/Y', strtotime($d['delivery_date'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($recentDeliveries)): ?>
                            <tr><td colspan="8" class="empty-row"><i class="fas fa-inbox"></i> Ma jiro wax xog ah</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tankers Status -->
            <div class="dash-card">
                <div class="dash-card-header">
                    <h3><i class="fas fa-truck"></i> Xaaladda Gaadiidka</h3>
                    <a href="tankers.php" class="view-all-link">Dhamaan <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="tankers-list">
                    <?php foreach($tankers as $tk): ?>
                    <div class="tanker-item">
                        <div class="tanker-icon <?= $tk['status'] ?>">
                            <i class="fas fa-truck"></i>
                        </div>
                        <div class="tanker-details">
                            <span class="tanker-plate"><?= htmlspecialchars($tk['plate_number']) ?></span>
                            <span class="tanker-driver"><i class="fas fa-user"></i> <?= htmlspecialchars($tk['driver_name'] ?? 'N/A') ?></span>
                            <div class="tanker-load">
                                <?php $lp = $tk['capacity_liters'] > 0 ? ($tk['current_load']/$tk['capacity_liters'])*100 : 0; ?>
                                <div class="mini-bar"><div class="mini-fill" style="width:<?= round($lp) ?>%"></div></div>
                                <span><?= round($lp) ?>%</span>
                            </div>
                        </div>
                        <span class="status-pill <?= $tk['status'] ?>">
                            <?= ['available'=>'La heli karo','delivering'=>'Wuu kala gurguraa','maintenance'=>'Dayactir','inactive'=>'Shaqaynaya'][($tk['status'])] ?? $tk['status'] ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Alerts -->
            <div class="dash-card">
                <div class="dash-card-header">
                    <h3><i class="fas fa-bell"></i> Digniimaha Ugu Dambe</h3>
                    <a href="alerts.php" class="view-all-link">Dhamaan <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="alerts-list">
                    <?php foreach($alerts as $al): ?>
                    <div class="alert-item <?= $al['severity'] ?>">
                        <div class="alert-icon">
                            <?php
                            $icons = ['low_water'=>'fa-tint','pump_failure'=>'fa-plug','quality_issue'=>'fa-flask','payment_due'=>'fa-dollar-sign','maintenance_due'=>'fa-tools'];
                            ?>
                            <i class="fas <?= $icons[$al['alert_type']] ?? 'fa-bell' ?>"></i>
                        </div>
                        <div class="alert-body">
                            <span class="alert-title"><?= htmlspecialchars($al['title']) ?></span>
                            <span class="alert-msg"><?= htmlspecialchars(substr($al['message'],0,60)) ?>...</span>
                            <span class="alert-time"><i class="fas fa-clock"></i> <?= date('d/m H:i', strtotime($al['created_at'])) ?></span>
                        </div>
                        <span class="severity-badge <?= $al['severity'] ?>"><?= ucfirst($al['severity']) ?></span>
                    </div>
                    <?php endforeach; ?>
                    <?php if(empty($alerts)): ?>
                    <div class="empty-state"><i class="fas fa-check-circle" style="color:#10b981"></i><p>Digniimo ma jiraan</p></div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</main>

<script>
// Chart.js - Delivery Chart
const chartData = <?= json_encode($chartData) ?>;
const labels = chartData.map(d => 'Day ' + d.day);
const counts = chartData.map(d => parseInt(d.cnt));
const liters = chartData.map(d => parseFloat(d.liters)/1000);

// Generate sample data if empty
const finalLabels = labels.length ? labels : ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
const finalCounts = counts.length ? counts : [12,19,8,15,22,14,18];
const finalLiters = liters.length ? liters : [45,72,31,58,84,52,67];

const ctx = document.getElementById('deliveryChart').getContext('2d');
const gradient = ctx.createLinearGradient(0, 0, 0, 300);
gradient.addColorStop(0, 'rgba(14,165,233,0.4)');
gradient.addColorStop(1, 'rgba(14,165,233,0.0)');

new Chart(ctx, {
    type: 'line',
    data: {
        labels: finalLabels,
        datasets: [{
            label: 'Adeegga (Tirada)',
            data: finalCounts,
            borderColor: '#0ea5e9',
            backgroundColor: gradient,
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#0ea5e9',
            pointRadius: 5,
            pointHoverRadius: 8,
        }, {
            label: 'Biyaha (1000L)',
            data: finalLiters,
            borderColor: '#06b6d4',
            backgroundColor: 'transparent',
            borderWidth: 2,
            borderDash: [6,3],
            fill: false,
            tension: 0.4,
            pointBackgroundColor: '#06b6d4',
            pointRadius: 4,
            yAxisID: 'y2',
        }]
    },
    options: {
        responsive: true,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: {
                labels: { color: '#7ec8e3', font: { family: 'Inter', size: 12 } }
            }
        },
        scales: {
            x: { 
                grid: { color: 'rgba(56,189,248,0.1)' },
                ticks: { color: '#7ec8e3', font: { family: 'Inter' } }
            },
            y: {
                grid: { color: 'rgba(56,189,248,0.1)' },
                ticks: { color: '#7ec8e3', font: { family: 'Inter' } }
            },
            y2: {
                position: 'right',
                grid: { drawOnChartArea: false },
                ticks: { color: '#06b6d4', font: { family: 'Inter' } }
            }
        }
    }
});

function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('collapsed');
    document.getElementById('mainContent').classList.toggle('expanded');
}
</script>
</body>
</html>
