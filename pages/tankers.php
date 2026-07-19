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

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            try {
                $count = $db->count('tankers') + 1;
                $tankerCode = 'TK-' . str_pad($count, 3, '0', STR_PAD_LEFT);
                
                $db->insert('tankers', [
                    'tanker_code' => $tankerCode,
                    'plate_number' => trim($_POST['plate_number']),
                    'tanker_name' => trim($_POST['tanker_name']),
                    'capacity_liters' => !empty($_POST['capacity_liters']) ? $_POST['capacity_liters'] : 0,
                    'current_load' => 0,
                    'driver_name' => trim($_POST['driver_name']),
                    'driver_phone' => trim($_POST['driver_phone']),
                    'vehicle_type' => trim($_POST['vehicle_type'] ?? 'Truck'),
                    'fuel_type' => $_POST['fuel_type'] ?? 'diesel',
                    'status' => 'available',
                    'zone_id' => !empty($_POST['zone_id']) ? $_POST['zone_id'] : null
                ]);
                $message = "Booyada biyaha cusub si guul leh ayaa loo diwaangeliyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa ka dhacay diwaangelinta booyada: " . $e->getMessage();
                $messageType = "error";
            }
        } elseif ($_POST['action'] === 'edit') {
            try {
                $id = $_POST['id'];
                $db->update('tankers', [
                    'plate_number' => trim($_POST['plate_number']),
                    'tanker_name' => trim($_POST['tanker_name']),
                    'capacity_liters' => !empty($_POST['capacity_liters']) ? $_POST['capacity_liters'] : 0,
                    'current_load' => !empty($_POST['current_load']) ? $_POST['current_load'] : 0,
                    'driver_name' => trim($_POST['driver_name']),
                    'driver_phone' => trim($_POST['driver_phone']),
                    'vehicle_type' => trim($_POST['vehicle_type'] ?? 'Truck'),
                    'fuel_type' => $_POST['fuel_type'] ?? 'diesel',
                    'status' => $_POST['status'] ?? 'available',
                    'zone_id' => !empty($_POST['zone_id']) ? $_POST['zone_id'] : null
                ], 'id = ?', [$id]);
                $message = "Macluumaadka booyada waa la cusbooneysiiyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa ka dhacay cusbooneysiinta: " . $e->getMessage();
                $messageType = "error";
            }
        } elseif ($_POST['action'] === 'delete') {
            try {
                $id = $_POST['id'];
                $db->delete('tankers', 'id = ?', [$id]);
                $message = "Booyada waa laga saaray nidaamka!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa ka dhacay saaridda: " . $e->getMessage();
                $messageType = "error";
            }
        }
    }
}

// Search and filter
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

$where = "1=1";
$params = [];

if ($search) {
    $where .= " AND (plate_number LIKE ? OR driver_name LIKE ? OR tanker_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status_filter) {
    $where .= " AND t.status = ?";
    $params[] = $status_filter;
}

$tankers = $db->fetchAll(
    "SELECT t.*, z.zone_name 
     FROM tankers t 
     LEFT JOIN zones z ON t.zone_id = z.id 
     WHERE $where 
     ORDER BY t.created_at DESC", 
    $params
);

$zones = $db->fetchAll("SELECT id, zone_name FROM zones WHERE status = 'active'");

// Stats
$totalTankers = count($tankers);
$availableCount = $db->count('tankers', "status = 'available'");
$maintenanceCount = $db->count('tankers', "status = 'maintenance'");
?>
<!DOCTYPE html>
<html lang="so">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gaadiidka Booyadaha - Biyo-Hell</title>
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
        <a href="tankers.php" class="nav-item active">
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
                <h2>Gaadiidka Booyadaha</h2>
                <span class="breadcrumb">Biyo-Hell &rsaquo; Gaadiidka</span>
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

        <!-- Tanker Stats Panel -->
        <div class="stat-grid-3">
            <div class="stat-card-main blue">
                <div class="stat-card-icon"><i class="fas fa-truck"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $totalTankers ?></div>
                    <div class="stat-card-label">Guud Booyadaha</div>
                </div>
            </div>
            <div class="stat-card-main green">
                <div class="stat-card-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $availableCount ?></div>
                    <div class="stat-card-label">Booyadaha Diyaarka ah</div>
                </div>
            </div>
            <div class="stat-card-main orange">
                <div class="stat-card-icon"><i class="fas fa-tools"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $maintenanceCount ?></div>
                    <div class="stat-card-label">Dayactir Kujira</div>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-body" style="padding: 15px;">
                <form method="GET" class="filter-bar" style="margin-bottom: 0;">
                    <div class="search-input-wrap">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" class="search-input" placeholder="Ku raadi saxan, booyad ama darawal..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    
                    <select name="status" class="form-control" style="width: 180px;" onchange="this.form.submit()">
                        <option value="">Xaaladda Booyada</option>
                        <option value="available" <?= $status_filter === 'available' ? 'selected' : '' ?>>Available (La heli karo)</option>
                        <option value="delivering" <?= $status_filter === 'delivering' ? 'selected' : '' ?>>Delivering (Rar xambaarsan)</option>
                        <option value="maintenance" <?= $status_filter === 'maintenance' ? 'selected' : '' ?>>Maintenance (Dayactir)</option>
                        <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : '' ?>>Inactive (Hawl gab)</option>
                    </select>

                    <a href="tankers.php" class="btn btn-outline" style="padding: 10px 14px;"><i class="fas fa-sync"></i></a>
                    <button type="button" class="btn btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> Booyad Cusub</button>
                </form>
            </div>
        </div>

        <!-- Tankers List -->
        <div class="card">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Koodhka</th>
                            <th>Nambarka Saxanka</th>
                            <th>Magaca Booyada</th>
                            <th>Mugga Baaxadda (L)</th>
                            <th>Darawalka</th>
                            <th>Telefoonka</th>
                            <th>Shidaalka</th>
                            <th>Gobolka Heeganka</th>
                            <th>Xaaladda</th>
                            <th style="text-align: right;">Wax ka bedel</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($tankers as $t): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($t['tanker_code']) ?></code></td>
                            <td style="font-weight: 700; color: #fff;"><?= htmlspecialchars($t['plate_number']) ?></td>
                            <td><?= htmlspecialchars($t['tanker_name'] ?? 'N/A') ?></td>
                            <td><b><?= number_format($t['capacity_liters']) ?> L</b></td>
                            <td><?= htmlspecialchars($t['driver_name'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($t['driver_phone'] ?? 'N/A') ?></td>
                            <td><?= ucfirst($t['fuel_type']) ?></td>
                            <td><?= htmlspecialchars($t['zone_name'] ?? 'Mogadishu General') ?></td>
                            <td>
                                <?php
                                $tstatus = $t['status'];
                                $tbadges = ['available'=>'badge-success','delivering'=>'badge-info','maintenance'=>'badge-warning','inactive'=>'badge-secondary'];
                                $labels = ['available'=>'Available','delivering'=>'Delivering','maintenance'=>'Maintenance','inactive'=>'Inactive'];
                                ?>
                                <span class="badge <?= $tbadges[$tstatus] ?? 'badge-secondary' ?>"><?= $labels[$tstatus] ?? $tstatus ?></span>
                            </td>
                            <td style="text-align: right;">
                                <a href="maintenance.php?asset_type=tanker&asset_id=<?= $t['id'] ?>" class="btn btn-outline btn-sm" style="padding: 6px 10px; color: var(--warning); border-color: rgba(245,158,11,0.3); background: rgba(245,158,11,0.08);" title="Diiwaanka Dayactirka"><i class="fas fa-tools"></i></a>
                                <button class="btn btn-outline btn-sm" onclick='openEditModal(<?= json_encode($t) ?>)' style="padding: 6px 10px;"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?= $t['id'] ?>, '<?= htmlspecialchars($t['plate_number']) ?>')" style="padding: 6px 10px; background: rgba(239,68,68,0.2); border: 1px solid rgba(239,68,68,0.3); color: #ef4444;"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($tankers)): ?>
                        <tr><td colspan="10" class="empty-row"><i class="fas fa-truck"></i> Wax baabuur ama booyad ah nidaamka kuma jiraan</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal: Add Tanker -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h3><i class="fas fa-plus"></i> Diwaangeli Booyad Cusub</h3>
                <button type="button" class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nambarka Saxanka <span style="color:red;">*</span></label>
                        <input type="text" name="plate_number" class="form-control" placeholder="Tusaale: SM-1234" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Magaca Gaadhiga / Booyada</label>
                        <input type="text" name="tanker_name" class="form-control" placeholder="Tusaale: Booyad Weyn 1">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Mugga Baaxadda (Liters) <span style="color:red;">*</span></label>
                        <input type="number" name="capacity_liters" class="form-control" placeholder="Tusaale: 10000" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gobolka uu ka hawlgalo</label>
                        <select name="zone_id" class="form-control">
                            <option value="">Dooro Gobolka</option>
                            <?php foreach($zones as $z): ?>
                            <option value="<?= $z['id'] ?>"><?= htmlspecialchars($z['zone_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nooca Gaadhiga</label>
                        <input type="text" name="vehicle_type" class="form-control" value="Truck" placeholder="Truck, Tractor...">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nooca Shidaalka</label>
                        <select name="fuel_type" class="form-control">
                            <option value="diesel">Diesel (Naafto)</option>
                            <option value="petrol">Petrol (Baasiin)</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Magaca Darawalka</label>
                        <input type="text" name="driver_name" class="form-control" placeholder="Darawalka booyada">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Telefoonka Darawalka</label>
                        <input type="text" name="driver_phone" class="form-control" placeholder="+25261xxxxxxx">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Ka Noqo</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Keydi Booyada</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Tanker -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Cusbooneysii Booyada</h3>
                <button type="button" class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nambarka Saxanka <span style="color:red;">*</span></label>
                        <input type="text" name="plate_number" id="edit_plate_number" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Magaca Gaadhiga</label>
                        <input type="text" name="tanker_name" id="edit_tanker_name" class="form-control">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Mugga Baaxadda (Liters) <span style="color:red;">*</span></label>
                        <input type="number" name="capacity_liters" id="edit_capacity_liters" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mugga Hadda saaran (Liters)</label>
                        <input type="number" name="current_load" id="edit_current_load" class="form-control">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Gobolka uu ka hawlgalo</label>
                        <select name="zone_id" id="edit_zone_id" class="form-control">
                            <option value="">Dooro Gobolka</option>
                            <?php foreach($zones as $z): ?>
                            <option value="<?= $z['id'] ?>"><?= htmlspecialchars($z['zone_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nooca Shidaalka</label>
                        <select name="fuel_type" id="edit_fuel_type" class="form-control">
                            <option value="diesel">Diesel</option>
                            <option value="petrol">Petrol</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Xaaladda Booyada</label>
                        <select name="status" id="edit_status" class="form-control">
                            <option value="available">Available (La heli karo)</option>
                            <option value="delivering">Delivering (Kala guurka ku jira)</option>
                            <option value="maintenance">Maintenance (Dayactir ku jira)</option>
                            <option value="inactive">Inactive (Aan shaqaynayn)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nooca Baabuurka</label>
                        <input type="text" name="vehicle_type" id="edit_vehicle_type" class="form-control">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Magaca Darawalka</label>
                        <input type="text" name="driver_name" id="edit_driver_name" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Telefoonka Darawalka</label>
                        <input type="text" name="driver_phone" id="edit_driver_phone" class="form-control">
                    </div>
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
                <p style="color:var(--text2); margin-bottom: 20px;">Ma hubtaa inaad rabto inaad nidaamka ka saarto booyada saxankeedu yahay <b id="delete_name" style="color:#fff;"></b>?</p>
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

function openEditModal(t) {
    document.getElementById('edit_id').value = t.id;
    document.getElementById('edit_plate_number').value = t.plate_number;
    document.getElementById('edit_tanker_name').value = t.tanker_name;
    document.getElementById('edit_capacity_liters').value = t.capacity_liters;
    document.getElementById('edit_current_load').value = t.current_load;
    document.getElementById('edit_zone_id').value = t.zone_id ? t.zone_id : '';
    document.getElementById('edit_fuel_type').value = t.fuel_type;
    document.getElementById('edit_status').value = t.status;
    document.getElementById('edit_vehicle_type').value = t.vehicle_type;
    document.getElementById('edit_driver_name').value = t.driver_name;
    document.getElementById('edit_driver_phone').value = t.driver_phone;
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
