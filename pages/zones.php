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
                $count = $db->count('zones') + 1;
                $zoneCode = 'ZN-' . str_pad($count, 3, '0', STR_PAD_LEFT);
                
                $db->insert('zones', [
                    'zone_code' => $zoneCode,
                    'zone_name' => trim($_POST['zone_name']),
                    'district' => trim($_POST['district'] ?? ''),
                    'region' => trim($_POST['region'] ?? ''),
                    'population' => !empty($_POST['population']) ? $_POST['population'] : 0,
                    'area_km2' => !empty($_POST['area_km2']) ? $_POST['area_km2'] : null,
                    'status' => 'active',
                    'notes' => trim($_POST['notes'] ?? '')
                ]);
                $message = "Gobolka/Degmada cusub si guul leh ayaa loo diwaangeliyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa ka dhacay: " . $e->getMessage();
                $messageType = "error";
            }
        } elseif ($_POST['action'] === 'edit') {
            try {
                $id = $_POST['id'];
                $db->update('zones', [
                    'zone_name' => trim($_POST['zone_name']),
                    'district' => trim($_POST['district'] ?? ''),
                    'region' => trim($_POST['region'] ?? ''),
                    'population' => !empty($_POST['population']) ? $_POST['population'] : 0,
                    'area_km2' => !empty($_POST['area_km2']) ? $_POST['area_km2'] : null,
                    'status' => $_POST['status'] ?? 'active',
                    'notes' => trim($_POST['notes'] ?? '')
                ], 'id = ?', [$id]);
                $message = "Macluumaadka gobolka waa la cusbooneysiiyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa ka dhacay: " . $e->getMessage();
                $messageType = "error";
            }
        } elseif ($_POST['action'] === 'delete') {
            try {
                $id = $_POST['id'];
                $db->delete('zones', 'id = ?', [$id]);
                $message = "Gobolka waa laga saaray nidaamka!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa ka dhacay saaridda gobolka: " . $e->getMessage();
                $messageType = "error";
            }
        }
    }
}

// Search and filter
$search = $_GET['search'] ?? '';
$where = "1=1";
$params = [];

if ($search) {
    $where .= " AND (zone_name LIKE ? OR district LIKE ? OR zone_code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$zones = $db->fetchAll(
    "SELECT z.*, 
            (SELECT COUNT(*) FROM customers WHERE zone_id = z.id) as customer_count,
            (SELECT COUNT(*) FROM water_sources WHERE zone_id = z.id) as source_count
     FROM zones z 
     WHERE $where 
     ORDER BY z.created_at DESC", 
    $params
);

$totalZones = count($zones);
$totalPopulation = array_sum(array_column($zones, 'population'));
?>
<!DOCTYPE html>
<html lang="so">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gobollada & Degmooyinka - Biyo-Hell</title>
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
        <a href="zones.php" class="nav-item active">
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
                <h2>Gobollada & Degmooyinka</h2>
                <span class="breadcrumb">Biyo-Hell &rsaquo; Gobollada</span>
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

        <!-- Zones Stats Panel -->
        <div class="stat-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 24px;">
            <div class="stat-card-main blue">
                <div class="stat-card-icon"><i class="fas fa-map-marked-alt"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $totalZones ?></div>
                    <div class="stat-card-label">Gobollada & Degmooyinka</div>
                </div>
            </div>
            <div class="stat-card-main green">
                <div class="stat-card-icon"><i class="fas fa-users"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= number_format($totalPopulation) ?></div>
                    <div class="stat-card-label">Guud ahaan Dadka Deggan</div>
                </div>
            </div>
            <div class="stat-card-main purple">
                <div class="stat-card-icon"><i class="fas fa-hand-holding-water"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= array_sum(array_column($zones, 'customer_count')) ?></div>
                    <div class="stat-card-label">Macaamiisha Ku Xiran</div>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-body" style="padding: 15px;">
                <form method="GET" class="filter-bar" style="margin-bottom: 0;">
                    <div class="search-input-wrap">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" class="search-input" placeholder="Ku raadi magaca gobolka, degmada ama code-ka..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <a href="zones.php" class="btn btn-outline" style="padding: 10px 14px;"><i class="fas fa-sync"></i></a>
                    <button type="button" class="btn btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> Gobol Cusub</button>
                </form>
            </div>
        </div>

        <!-- Zones Table -->
        <div class="card">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Koodhka</th>
                            <th>Magaca Gobolka</th>
                            <th>Degmada</th>
                            <th>Gobolka Guud</th>
                            <th>Tirada Dadka</th>
                            <th>Bedka (Km²)</th>
                            <th>Macaamiil</th>
                            <th>Ilo Biyo</th>
                            <th>Xaaladda</th>
                            <th style="text-align: right;">Wax Ka Bedel</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($zones as $z): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($z['zone_code']) ?></code></td>
                            <td style="font-weight: 600; color: #fff;"><?= htmlspecialchars($z['zone_name']) ?></td>
                            <td><?= htmlspecialchars($z['district'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($z['region'] ?? 'N/A') ?></td>
                            <td><?= number_format($z['population']) ?></td>
                            <td><?= $z['area_km2'] ? htmlspecialchars($z['area_km2']) . ' Km²' : 'N/A' ?></td>
                            <td><span class="badge badge-primary"><?= $z['customer_count'] ?> active</span></td>
                            <td><span class="badge badge-info"><?= $z['source_count'] ?> active</span></td>
                            <td>
                                <span class="badge <?= $z['status'] === 'active' ? 'badge-success' : 'badge-secondary' ?>">
                                    <?= ucfirst($z['status']) ?>
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <button class="btn btn-outline btn-sm" onclick='openEditModal(<?= json_encode($z) ?>)' style="padding: 6px 10px;"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?= $z['id'] ?>, '<?= htmlspecialchars($z['zone_name']) ?>')" style="padding: 6px 10px; background: rgba(239,68,68,0.2); border: 1px solid rgba(239,68,68,0.3); color: #ef4444;"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($zones)): ?>
                        <tr><td colspan="10" class="empty-row"><i class="fas fa-map-marked-alt"></i> Wax gobollo ah oo diwaangashan lama helin</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal: Add Zone -->
<div class="modal-overlay" id="addModal">
    <div class="modal" style="max-width: 480px;">
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h3><i class="fas fa-plus"></i> Diwaangeli Gobol/Degmo Cusub</h3>
                <button type="button" class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Magaca Xaafada / Gobolka <span style="color:red;">*</span></label>
                    <input type="text" name="zone_name" class="form-control" placeholder="Tusaale: Hodan Dhexe" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Degmada</label>
                        <input type="text" name="district" class="form-control" placeholder="Tusaale: Hodan">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gobolka Guud</label>
                        <input type="text" name="region" class="form-control" placeholder="Tusaale: Banaadir">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Dadka Deggan (Est.)</label>
                        <input type="number" name="population" class="form-control" placeholder="Tirada dadka deggan">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Bedka Gobolka (Km²)</label>
                        <input type="number" step="0.01" name="area_km2" class="form-control" placeholder="Bedka gobolka">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Qoraal dheeraad ah</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Xogo kale oo muhiim ah..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Ka Noqo</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Keydi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Zone -->
<div class="modal-overlay" id="editModal">
    <div class="modal" style="max-width: 480px;">
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Wax ka bedel Gobolka</h3>
                <button type="button" class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Magaca Xaafada / Gobolka <span style="color:red;">*</span></label>
                    <input type="text" name="zone_name" id="edit_zone_name" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Degmada</label>
                        <input type="text" name="district" id="edit_district" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gobolka Guud</label>
                        <input type="text" name="region" id="edit_region" class="form-control">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Dadka Deggan</label>
                        <input type="number" name="population" id="edit_population" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Bedka Gobolka (Km²)</label>
                        <input type="number" step="0.01" name="area_km2" id="edit_area_km2" class="form-control">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Xaaladda Gobolka</label>
                        <select name="status" id="edit_status" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Qoraal dheeraad ah</label>
                    <textarea name="notes" id="edit_notes" class="form-control" rows="2"></textarea>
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
                <p style="color:var(--text2); margin-bottom: 20px;">Ma hubtaa inaad rabto inaad nidaamka ka saarto gobolka <b id="delete_name" style="color:#fff;"></b>?</p>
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

function openEditModal(z) {
    document.getElementById('edit_id').value = z.id;
    document.getElementById('edit_zone_name').value = z.zone_name;
    document.getElementById('edit_district').value = z.district;
    document.getElementById('edit_region').value = z.region;
    document.getElementById('edit_population').value = z.population;
    document.getElementById('edit_area_km2').value = z.area_km2;
    document.getElementById('edit_status').value = z.status;
    document.getElementById('edit_notes').value = z.notes;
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
