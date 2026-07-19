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

// Handle actions (Add/Edit/Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            try {
                $count = $db->count('water_sources') + 1;
                $srcCode = 'WS-' . str_pad($count, 3, '0', STR_PAD_LEFT);
                
                $db->insert('water_sources', [
                    'source_code' => $srcCode,
                    'source_name' => trim($_POST['source_name']),
                    'source_type' => $_POST['source_type'] ?? 'well',
                    'zone_id' => !empty($_POST['zone_id']) ? $_POST['zone_id'] : null,
                    'capacity_liters' => !empty($_POST['capacity_liters']) ? $_POST['capacity_liters'] : 0,
                    'current_level' => !empty($_POST['current_level']) ? $_POST['current_level'] : 0,
                    'depth_meters' => !empty($_POST['depth_meters']) ? $_POST['depth_meters'] : null,
                    'pump_status' => $_POST['pump_status'] ?? 'stopped',
                    'water_quality' => $_POST['water_quality'] ?? 'good',
                    'status' => 'active',
                    'notes' => trim($_POST['notes'] ?? '')
                ]);
                $message = "Isha Biyaha cusub si guul leh ayaa loo diwaangeliyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa ka dhacay diwaangelinta: " . $e->getMessage();
                $messageType = "error";
            }
        } elseif ($_POST['action'] === 'edit') {
            try {
                $id = $_POST['id'];
                $db->update('water_sources', [
                    'source_name' => trim($_POST['source_name']),
                    'source_type' => $_POST['source_type'] ?? 'well',
                    'zone_id' => !empty($_POST['zone_id']) ? $_POST['zone_id'] : null,
                    'capacity_liters' => !empty($_POST['capacity_liters']) ? $_POST['capacity_liters'] : 0,
                    'current_level' => !empty($_POST['current_level']) ? $_POST['current_level'] : 0,
                    'depth_meters' => !empty($_POST['depth_meters']) ? $_POST['depth_meters'] : null,
                    'pump_status' => $_POST['pump_status'] ?? 'stopped',
                    'water_quality' => $_POST['water_quality'] ?? 'good',
                    'status' => $_POST['status'] ?? 'active',
                    'notes' => trim($_POST['notes'] ?? '')
                ], 'id = ?', [$id]);
                $message = "Macluumaadka isha biyaha waa la cusbooneysiiyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa ka dhacay cusbooneysiinta: " . $e->getMessage();
                $messageType = "error";
            }
        } elseif ($_POST['action'] === 'delete') {
            try {
                $id = $_POST['id'];
                $db->delete('water_sources', 'id = ?', [$id]);
                $message = "Isha biyaha waa laga saaray nidaamka!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa ka dhacay saaridda: " . $e->getMessage();
                $messageType = "error";
            }
        }
    }
}

// Filters
$search = $_GET['search'] ?? '';
$type_filter = $_GET['type'] ?? '';
$status_filter = $_GET['status'] ?? '';

$where = "1=1";
$params = [];

if ($search) {
    $where .= " AND (source_name LIKE ? OR source_code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($type_filter) {
    $where .= " AND source_type = ?";
    $params[] = $type_filter;
}
if ($status_filter) {
    $where .= " AND ws.status = ?";
    $params[] = $status_filter;
}

// Fetch Water Sources
$sources = $db->fetchAll(
    "SELECT ws.*, z.zone_name 
     FROM water_sources ws 
     LEFT JOIN zones z ON ws.zone_id = z.id 
     WHERE $where 
     ORDER BY ws.created_at DESC", 
    $params
);

$zones = $db->fetchAll("SELECT id, zone_name FROM zones WHERE status = 'active'");

// Stats
$totalCapacity = 0;
$currentTotalLevel = 0;
foreach ($sources as $s) {
    $totalCapacity += $s['capacity_liters'];
    $currentTotalLevel += $s['current_level'];
}
$averagePercentage = $totalCapacity > 0 ? ($currentTotalLevel / $totalCapacity) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="so">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ilaha Biyaha - Biyo-Hell Water Management</title>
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
        <a href="sources.php" class="nav-item active">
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
                <h2>Ilaha Biyaha</h2>
                <span class="breadcrumb">Biyo-Hell &rsaquo; Ilaha Biyaha</span>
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

        <!-- Sources Stats Panel -->
        <div class="stat-grid-3">
            <div class="stat-card-main blue">
                <div class="stat-card-icon"><i class="fas fa-water"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= count($sources) ?></div>
                    <div class="stat-card-label">Guud Ilaha Biyaha</div>
                </div>
            </div>
            <div class="stat-card-main teal">
                <div class="stat-card-icon"><i class="fas fa-box"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= number_format($currentTotalLevel) ?> / <?= number_format($totalCapacity) ?> L</div>
                    <div class="stat-card-label">Kaydka Guud ee Hada</div>
                </div>
            </div>
            <div class="stat-card-main green">
                <div class="stat-card-icon"><i class="fas fa-percentage"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= round($averagePercentage, 1) ?>%</div>
                    <div class="stat-card-label">Mugga Kaydka Guud</div>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-body" style="padding: 15px;">
                <form method="GET" class="filter-bar" style="margin-bottom: 0;">
                    <div class="search-input-wrap">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" class="search-input" placeholder="Ku raadi magac ama koodh..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    
                    <select name="type" class="form-control" style="width: 180px;" onchange="this.form.submit()">
                        <option value="">Nooca Ilaha</option>
                        <option value="well" <?= $type_filter === 'well' ? 'selected' : '' ?>>Well (Ceel biyood)</option>
                        <option value="borehole" <?= $type_filter === 'borehole' ? 'selected' : '' ?>>Borehole</option>
                        <option value="river" <?= $type_filter === 'river' ? 'selected' : '' ?>>River</option>
                        <option value="reservoir" <?= $type_filter === 'reservoir' ? 'selected' : '' ?>>Reservoir</option>
                        <option value="rainwater" <?= $type_filter === 'rainwater' ? 'selected' : '' ?>>Rainwater Harvest</option>
                        <option value="tanker" <?= $type_filter === 'tanker' ? 'selected' : '' ?>>Tanker Depot</option>
                    </select>

                    <select name="status" class="form-control" style="width: 150px;" onchange="this.form.submit()">
                        <option value="">Xaaladda</option>
                        <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        <option value="maintenance" <?= $status_filter === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                    </select>

                    <a href="sources.php" class="btn btn-outline" style="padding: 10px 14px;"><i class="fas fa-sync"></i></a>
                    <button type="button" class="btn btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> Il cusub</button>
                </form>
            </div>
        </div>

        <!-- Sources Grid / Table -->
        <div class="card">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Koodhka</th>
                            <th>Magaca Ilaha</th>
                            <th>Nooca</th>
                            <th>Gobolka</th>
                            <th>Joog / Depth (m)</th>
                            <th>Guud ahaan Mugga</th>
                            <th>Kaydka Hadda</th>
                            <th>Boqolkiiba</th>
                            <th>Mashiinka</th>
                            <th>Nadiifnimada</th>
                            <th>Xaaladda</th>
                            <th style="text-align: right;">Wax ka bedel</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($sources as $s): 
                            $pct = $s['capacity_liters'] > 0 ? ($s['current_level'] / $s['capacity_liters']) * 100 : 0;
                            $barClass = $pct < 20 ? 'danger' : ($pct < 50 ? 'warning' : 'good');
                        ?>
                        <tr>
                            <td><code><?= htmlspecialchars($s['source_code']) ?></code></td>
                            <td style="font-weight: 600; color: #fff;"><?= htmlspecialchars($s['source_name']) ?></td>
                            <td><?= ucfirst($s['source_type']) ?></td>
                            <td><?= htmlspecialchars($s['zone_name'] ?? 'N/A') ?></td>
                            <td><?= $s['depth_meters'] ? htmlspecialchars($s['depth_meters']) . ' m' : 'N/A' ?></td>
                            <td><?= number_format($s['capacity_liters']) ?> L</td>
                            <td><?= number_format($s['current_level']) ?> L</td>
                            <td>
                                <div class="water-bar-wrap" style="margin-bottom: 0; min-width: 100px;">
                                    <div class="water-bar" style="height: 6px;">
                                        <div class="water-fill <?= $barClass ?>" style="width: <?= round($pct) ?>%"></div>
                                    </div>
                                    <span class="water-pct" style="font-size: 0.72rem;"><?= round($pct) ?>%</span>
                                </div>
                            </td>
                            <td>
                                <span class="pump-dot <?= $s['pump_status'] ?>"></span>
                                <span style="font-size: 0.8rem; margin-left: 4px;"><?= ucfirst($s['pump_status']) ?></span>
                            </td>
                            <td>
                                <?php
                                $qclass = ['excellent'=>'badge-success','good'=>'badge-primary','fair'=>'badge-warning','poor'=>'badge-danger','contaminated'=>'badge-danger'];
                                ?>
                                <span class="badge <?= $qclass[$s['water_quality']] ?? 'badge-secondary' ?>"><?= ucfirst($s['water_quality']) ?></span>
                            </td>
                            <td>
                                <span class="badge <?= $s['status'] === 'active' ? 'badge-success' : ($s['status'] === 'maintenance' ? 'badge-warning' : 'badge-secondary') ?>">
                                    <?= ucfirst($s['status']) ?>
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <a href="maintenance.php?asset_type=source&asset_id=<?= $s['id'] ?>" class="btn btn-outline btn-sm" style="padding: 6px 10px; color: var(--warning); border-color: rgba(245,158,11,0.3); background: rgba(245,158,11,0.08);" title="Diiwaanka Dayactirka"><i class="fas fa-tools"></i></a>
                                <button class="btn btn-outline btn-sm" onclick='openEditModal(<?= json_encode($s) ?>)' style="padding: 6px 10px;"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?= $s['id'] ?>, '<?= htmlspecialchars($s['source_name']) ?>')" style="padding: 6px 10px; background: rgba(239,68,68,0.2); border: 1px solid rgba(239,68,68,0.3); color: #ef4444;"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($sources)): ?>
                        <tr><td colspan="12" class="empty-row"><i class="fas fa-water"></i> Wax ilo biyo ah oo diwaangashan lama helin</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal: Add Source -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h3><i class="fas fa-plus"></i> Diwaangeli Ilo Biyo Cusub</h3>
                <button type="button" class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Magaca Isha <span style="color:red;">*</span></label>
                    <input type="text" name="source_name" class="form-control" placeholder="Tusaale: Ceelka Wadajir 2" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nooca Isha Biyaha</label>
                        <select name="source_type" class="form-control">
                            <option value="well">Well (Ceel biyood caadi ah)</option>
                            <option value="borehole">Borehole (Ceel dheer)</option>
                            <option value="river">River (Wabi)</option>
                            <option value="reservoir">Reservoir (Barkad / Boza)</option>
                            <option value="rainwater">Rainwater Harvest</option>
                            <option value="tanker">Tanker Depot</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gobolka / Zone</label>
                        <select name="zone_id" class="form-control">
                            <option value="">Dooro Gobolka</option>
                            <?php foreach($zones as $z): ?>
                            <option value="<?= $z['id'] ?>"><?= htmlspecialchars($z['zone_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row-3">
                    <div class="form-group">
                        <label class="form-label">Guud ahaan Mugga (L)</label>
                        <input type="number" name="capacity_liters" class="form-control" placeholder="Mugga ugu badan" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kaydka Hadda (L)</label>
                        <input type="number" name="current_level" class="form-control" placeholder="Heerka hadda ku jira" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jooga / Depth (m)</label>
                        <input type="number" step="0.1" name="depth_meters" class="form-control" placeholder="Jooga mitir ahaan">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Xaaladda Mashiinka / Pump</label>
                        <select name="pump_status" class="form-control">
                            <option value="stopped">Stopped (Wuu taagan yahay)</option>
                            <option value="running">Running (Wuu shaqaynayaa)</option>
                            <option value="maintenance">Maintenance (Dayactir)</option>
                            <option value="broken">Broken (Wuu haysaa)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nadiifnimada / Quality</label>
                        <select name="water_quality" class="form-control">
                            <option value="excellent">Excellent (Aad u nadiif ah)</option>
                            <option value="good" selected>Good (Nadiif ah)</option>
                            <option value="fair">Fair (Dhexdhexaad)</option>
                            <option value="poor">Poor (Aad u liidata)</option>
                            <option value="contaminated">Contaminated (Wasakhaysan)</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Qoraal dheeraad ah</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="Qoraal kooban..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Ka Noqo</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Diiwaangeli</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Source -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Wax ka bedel Isha Biyaha</h3>
                <button type="button" class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Magaca Isha <span style="color:red;">*</span></label>
                    <input type="text" name="source_name" id="edit_source_name" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nooca Isha Biyaha</label>
                        <select name="source_type" id="edit_source_type" class="form-control">
                            <option value="well">Well</option>
                            <option value="borehole">Borehole</option>
                            <option value="river">River</option>
                            <option value="reservoir">Reservoir</option>
                            <option value="rainwater">Rainwater Harvest</option>
                            <option value="tanker">Tanker Depot</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gobolka / Zone</label>
                        <select name="zone_id" id="edit_zone_id" class="form-control">
                            <option value="">Dooro Gobolka</option>
                            <?php foreach($zones as $z): ?>
                            <option value="<?= $z['id'] ?>"><?= htmlspecialchars($z['zone_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row-3">
                    <div class="form-group">
                        <label class="form-label">Guud ahaan Mugga (L)</label>
                        <input type="number" name="capacity_liters" id="edit_capacity_liters" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kaydka Hadda (L)</label>
                        <input type="number" name="current_level" id="edit_current_level" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jooga / Depth (m)</label>
                        <input type="number" step="0.1" name="depth_meters" id="edit_depth_meters" class="form-control">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Xaaladda Mashiinka</label>
                        <select name="pump_status" id="edit_pump_status" class="form-control">
                            <option value="stopped">Stopped</option>
                            <option value="running">Running</option>
                            <option value="maintenance">Maintenance</option>
                            <option value="broken">Broken</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nadiifnimada</label>
                        <select name="water_quality" id="edit_water_quality" class="form-control">
                            <option value="excellent">Excellent</option>
                            <option value="good">Good</option>
                            <option value="fair">Fair</option>
                            <option value="poor">Poor</option>
                            <option value="contaminated">Contaminated</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Xaaladda Kaydka</label>
                        <select name="status" id="edit_status" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="maintenance">Maintenance</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Qoraal dheeraad ah</label>
                    <textarea name="notes" id="edit_notes" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editModal')">Ka Noqo</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Cusbooneysii</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Confirm Delete -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal" style="max-width: 400px;">
        <form method="POST">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="delete_id">
            <div class="modal-header" style="border-bottom:none;">
                <h3><i class="fas fa-trash-alt" style="color:#ef4444;"></i> Ma hubtaa?</h3>
                <button type="button" class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
            </div>
            <div class="modal-body" style="text-align: center; padding-top: 0;">
                <p style="color:var(--text2); margin-bottom: 20px;">Ma hubtaa inaad rabto inaad nidaamka ka saarto isha biyaha <b id="delete_name" style="color:#fff;"></b>?</p>
                <div style="display:flex; gap:10px; justify-content:center;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('deleteModal')">Ka Noqo</button>
                    <button type="submit" class="btn btn-danger"><i class="fas fa-check"></i> Haa, Ka Saar</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('collapsed');
    document.getElementById('mainContent').classList.toggle('expanded');
}

function openAddModal() {
    document.getElementById('addModal').classList.add('active');
}

function openEditModal(s) {
    document.getElementById('edit_id').value = s.id;
    document.getElementById('edit_source_name').value = s.source_name;
    document.getElementById('edit_source_type').value = s.source_type;
    document.getElementById('edit_zone_id').value = s.zone_id ? s.zone_id : '';
    document.getElementById('edit_capacity_liters').value = s.capacity_liters;
    document.getElementById('edit_current_level').value = s.current_level;
    document.getElementById('edit_depth_meters').value = s.depth_meters;
    document.getElementById('edit_pump_status').value = s.pump_status;
    document.getElementById('edit_water_quality').value = s.water_quality;
    document.getElementById('edit_status').value = s.status;
    document.getElementById('edit_notes').value = s.notes;
    document.getElementById('editModal').classList.add('active');
}

function confirmDelete(id, name) {
    document.getElementById('delete_id').value = id;
    document.getElementById('delete_name').textContent = name;
    document.getElementById('deleteModal').classList.add('active');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
}
</script>
</body>
</html>
