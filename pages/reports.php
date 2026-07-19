<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../classes/Auth.php';

$auth = new Auth();
$auth->requireLogin();
$currentUser = $auth->getCurrentUser();
$db = Database::getInstance();

// ─── Fetch Reporting Data ───
try {
    // Total income
    $totalIncomeResult = $db->fetchOne("SELECT SUM(amount) as total FROM payments");
    $totalIncome = $totalIncomeResult ? (float)$totalIncomeResult['total'] : 0.0;
    
    // Total water delivered
    $totalWaterResult = $db->fetchOne("SELECT SUM(quantity_liters) as total FROM deliveries WHERE delivery_status = 'delivered'");
    $totalWater = $totalWaterResult ? (float)$totalWaterResult['total'] : 0.0;

    // Financial performance by method
    $methodBreakdown = $db->fetchAll(
        "SELECT payment_method, SUM(amount) as total, COUNT(*) as cnt FROM payments GROUP BY payment_method"
    );

    // Delivery counts by status
    $statusBreakdown = $db->fetchAll(
        "SELECT delivery_status, COUNT(*) as cnt, SUM(quantity_liters) as total_qty FROM deliveries GROUP BY delivery_status"
    );

    // Distribution by zones
    $zoneBreakdown = $db->fetchAll(
        "SELECT z.zone_name, COUNT(d.id) as delivery_count, SUM(d.quantity_liters) as total_liters
         FROM zones z
         LEFT JOIN deliveries d ON z.id = d.zone_id
         GROUP BY z.id"
    );

    // Customers type breakdown
    $customerTypeBreakdown = $db->fetchAll(
        "SELECT customer_type, COUNT(*) as cnt, SUM(balance) as total_balance FROM customers GROUP BY customer_type"
    );

} catch (Exception $e) {
    $totalIncome = $totalWater = 0;
    $methodBreakdown = $statusBreakdown = $zoneBreakdown = $customerTypeBreakdown = [];
}
?>
<!DOCTYPE html>
<html lang="so">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warbixinnada & Analytics - Biyo-Hell</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        @media print {
            body { background: #white; color: #000; }
            .sidebar, .topbar, .btn, .filter-bar { display: none !important; }
            .main-content { margin-left: 0 !important; padding: 0 !important; }
            .card { border: 1px solid #ccc !important; box-shadow: none !important; background: #fff !important; color:#000 !important; }
            h2, h3, p, td, th { color: #000 !important; }
        }
    </style>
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
        <a href="reports.php" class="nav-item active">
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
                <h2>Warbixinnada Maamulka</h2>
                <span class="breadcrumb">Biyo-Hell &rsaquo; Warbixinta</span>
            </div>
        </div>
        <div class="topbar-right">
            <button class="btn btn-outline" onclick="window.print()"><i class="fas fa-print"></i> Daabac Warbixinta (Print)</button>
        </div>
    </header>

    <div class="content-area">
        <!-- Highlights -->
        <div class="stat-grid" style="grid-template-columns: repeat(2, 1fr); margin-bottom: 24px;">
            <div class="stat-card-main blue">
                <div class="stat-card-icon"><i class="fas fa-hand-holding-usd"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num">$<?= number_format($totalIncome, 2) ?></div>
                    <div class="stat-card-label">Guud ahaan Dakhliga la ururiyey (Total Revenue)</div>
                </div>
            </div>
            <div class="stat-card-main cyan">
                <div class="stat-card-icon"><i class="fas fa-water"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= number_format($totalWater) ?> Liters</div>
                    <div class="stat-card-label">Guud ahaan Mugga Biyaha ee la qaybiyey (Water Supplied)</div>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <!-- Zone Breakdown Card -->
            <div class="dash-card">
                <div class="dash-card-header">
                    <h3><i class="fas fa-map-pin"></i> Biyo Qaybinta Gobollada (Zones Distribution)</h3>
                </div>
                <div class="card-body">
                    <div class="chart-wrapper">
                        <canvas id="zoneChart" height="220"></canvas>
                    </div>
                </div>
            </div>

            <!-- Customer Breakdown Card -->
            <div class="dash-card">
                <div class="dash-card-header">
                    <h3><i class="fas fa-pie-chart"></i> Qaybaha Macaamiisha (Client Demographics)</h3>
                </div>
                <div class="card-body">
                    <div class="chart-wrapper">
                        <canvas id="customerChart" height="220"></canvas>
                    </div>
                </div>
            </div>

            <!-- Payment Methods Card -->
            <div class="dash-card full-width">
                <div class="dash-card-header">
                    <h3><i class="fas fa-wallet"></i> Macluumaadka Dakhliga (Revenue Channels)</h3>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Habka Lacag-bixinta</th>
                                <th>Tirada Rasiidhada</th>
                                <th>Guud ahaan Lacagta ($)</th>
                                <th>Boqolkiiba (%)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($methodBreakdown as $m): 
                                $pct = $totalIncome > 0 ? ($m['total'] / $totalIncome) * 100 : 0;
                            ?>
                            <tr>
                                <td style="text-transform: capitalize; font-weight:600; color:#fff;"><?= str_replace('_', ' ', $m['payment_method']) ?></td>
                                <td><?= $m['cnt'] ?> transaction(s)</td>
                                <td><b style="color: #10b981;">$<?= number_format($m['total'], 2) ?></b></td>
                                <td><?= round($pct, 1) ?> %</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Zone Summary Table -->
            <div class="dash-card full-width">
                <div class="dash-card-header">
                    <h3><i class="fas fa-table"></i> Sifada Dalabaadka & Biyo-qaybinta</h3>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Gobolka / Zone</th>
                                <th>Tirada Qaybinta (Deliveries)</th>
                                <th>Baaxada Biyaha La Geeyay (Liters)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($zoneBreakdown as $zb): ?>
                            <tr>
                                <td style="font-weight: 600; color:#fff;"><?= htmlspecialchars($zb['zone_name']) ?></td>
                                <td><?= number_format($zb['delivery_count']) ?> times</td>
                                <td><b><?= number_format((float)$zb['total_liters']) ?> L</b></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</main>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('collapsed');
    document.getElementById('mainContent').classList.toggle('expanded');
}

// ─── Charts Implementation ───

// Zone Distribution Chart (Bar)
const zoneData = <?= json_encode($zoneBreakdown) ?>;
const zoneLabels = zoneData.map(z => z.zone_name);
const zoneLiters = zoneData.map(z => parseFloat(z.total_liters || 0));

const ctxZone = document.getElementById('zoneChart').getContext('2d');
new Chart(ctxZone, {
    type: 'bar',
    data: {
        labels: zoneLabels.length ? zoneLabels : ['Wadajir', 'Hawlwadaag', 'Yaaqshiid', 'Afgooye'],
        datasets: [{
            label: 'Mugga Biyaha (L)',
            data: zoneLiters.length ? zoneLiters : [150000, 120000, 80000, 200000],
            backgroundColor: 'rgba(14,165,233,0.6)',
            borderColor: '#0ea5e9',
            borderWidth: 1.5,
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            x: { ticks: { color: '#7ec8e3' }, grid: { color: 'rgba(56,189,248,0.1)' } },
            y: { ticks: { color: '#7ec8e3' }, grid: { color: 'rgba(56,189,248,0.1)' } }
        }
    }
});

// Customer Type Chart (Doughnut)
const customerData = <?= json_encode($customerTypeBreakdown) ?>;
const custLabels = customerData.map(c => c.customer_type);
const custCounts = customerData.map(c => parseInt(c.cnt));

const ctxCust = document.getElementById('customerChart').getContext('2d');
new Chart(ctxCust, {
    type: 'doughnut',
    data: {
        labels: custLabels.length ? custLabels : ['household', 'commercial', 'industrial', 'ngo'],
        datasets: [{
            data: custCounts.length ? custCounts : [45, 12, 5, 8],
            backgroundColor: [
                '#0ea5e9',
                '#10b981',
                '#f59e0b',
                '#8b5cf6'
            ],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'right',
                labels: { color: '#7ec8e3' }
            }
        }
    }
});
</script>
</body>
</html>
