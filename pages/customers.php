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
                // Generate Customer Code
                $count = $db->count('customers') + 1;
                $custCode = 'CUS-' . str_pad($count, 4, '0', STR_PAD_LEFT);
                
                $db->insert('customers', [
                    'customer_code' => $custCode,
                    'full_name' => trim($_POST['full_name']),
                    'phone' => trim($_POST['phone']),
                    'phone2' => trim($_POST['phone2'] ?? ''),
                    'email' => trim($_POST['email'] ?? ''),
                    'address' => trim($_POST['address'] ?? ''),
                    'zone_id' => !empty($_POST['zone_id']) ? $_POST['zone_id'] : null,
                    'customer_type' => $_POST['customer_type'] ?? 'household',
                    'monthly_quota_liters' => !empty($_POST['monthly_quota_liters']) ? $_POST['monthly_quota_liters'] : 5000,
                    'balance' => 0.00,
                    'status' => 'active',
                    'registration_date' => date('Y-m-d'),
                    'notes' => trim($_POST['notes'] ?? '')
                ]);
                $message = "Macmiil cusub si guul leh ayaa loo diwaangeliyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa ka dhacay diwaangelinta: " . $e->getMessage();
                $messageType = "error";
            }
        } elseif ($_POST['action'] === 'edit') {
            try {
                $id = $_POST['id'];
                $db->update('customers', [
                    'full_name' => trim($_POST['full_name']),
                    'phone' => trim($_POST['phone']),
                    'phone2' => trim($_POST['phone2'] ?? ''),
                    'email' => trim($_POST['email'] ?? ''),
                    'address' => trim($_POST['address'] ?? ''),
                    'zone_id' => !empty($_POST['zone_id']) ? $_POST['zone_id'] : null,
                    'customer_type' => $_POST['customer_type'] ?? 'household',
                    'monthly_quota_liters' => !empty($_POST['monthly_quota_liters']) ? $_POST['monthly_quota_liters'] : 5000,
                    'status' => $_POST['status'] ?? 'active',
                    'notes' => trim($_POST['notes'] ?? '')
                ], 'id = ?', [$id]);
                $message = "Macluumaadka macmiilka waa la cusbooneysiiyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa ka dhacay cusbooneysiinta: " . $e->getMessage();
                $messageType = "error";
            }
        } elseif ($_POST['action'] === 'delete') {
            try {
                $id = $_POST['id'];
                $db->delete('customers', 'id = ?', [$id]);
                $message = "Macmiilka waa laga saaray nidaamka!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa ka dhacay saaridda macmiilka: " . $e->getMessage();
                $messageType = "error";
            }
        }
    }
}

// Search and filters
$search = $_GET['search'] ?? '';
$type_filter = $_GET['type'] ?? '';
$zone_filter = $_GET['zone'] ?? '';
$status_filter = $_GET['status'] ?? '';

$where = "1=1";
$params = [];

if ($search) {
    $where .= " AND (full_name LIKE ? OR customer_code LIKE ? OR phone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($type_filter) {
    $where .= " AND customer_type = ?";
    $params[] = $type_filter;
}
if ($zone_filter) {
    $where .= " AND zone_id = ?";
    $params[] = $zone_filter;
}
if ($status_filter) {
    $where .= " AND c.status = ?";
    $params[] = $status_filter;
}

// Fetch Customers
$customers = $db->fetchAll(
    "SELECT c.*, z.zone_name 
     FROM customers c 
     LEFT JOIN zones z ON c.zone_id = z.id 
     WHERE $where 
     ORDER BY c.created_at DESC", 
    $params
);

// Fetch Zones for dropdown
$zones = $db->fetchAll("SELECT id, zone_name FROM zones WHERE status = 'active'");

// Stats
$totalCustomers = $db->count('customers');
$activeCustomers = $db->count('customers', "status = 'active'");
$debtorCount = $db->count('customers', "balance < 0");
?>
<!DOCTYPE html>
<html lang="so">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Macaamiisha - Biyo-Hell Water Management</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<!-- Sidebar -->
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
        <a href="customers.php" class="nav-item active">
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

<!-- Main Content -->
<main class="main-content" id="mainContent">
    <header class="topbar">
        <div class="topbar-left">
            <button class="mobile-menu-btn" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="page-title">
                <h2>Macaamiisha</h2>
                <span class="breadcrumb">Biyo-Hell &rsaquo; Macaamiisha</span>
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
        <!-- Toast Notification -->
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

        <!-- Customer Stats Panel -->
        <div class="stat-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 24px;">
            <div class="stat-card-main blue">
                <div class="stat-card-icon"><i class="fas fa-users"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $totalCustomers ?></div>
                    <div class="stat-card-label">Guud Macaamiisha</div>
                </div>
            </div>
            <div class="stat-card-main green">
                <div class="stat-card-icon"><i class="fas fa-user-check"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $activeCustomers ?></div>
                    <div class="stat-card-label">Firfircoon (Active)</div>
                </div>
            </div>
            <div class="stat-card-main orange">
                <div class="stat-card-icon"><i class="fas fa-file-invoice-dollar"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $debtorCount ?></div>
                    <div class="stat-card-label">Macaamiisha Daynta Leh</div>
                </div>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-body" style="padding: 15px;">
                <form method="GET" class="filter-bar" style="margin-bottom: 0;">
                    <div class="search-input-wrap">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" class="search-input" placeholder="Ku raadi magac, koodh ama talefon..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    
                    <select name="type" class="form-control" style="width: 180px;" onchange="this.form.submit()">
                        <option value="">Nooca Macmiilka</option>
                        <option value="household" <?= $type_filter === 'household' ? 'selected' : '' ?>>Household</option>
                        <option value="commercial" <?= $type_filter === 'commercial' ? 'selected' : '' ?>>Commercial</option>
                        <option value="industrial" <?= $type_filter === 'industrial' ? 'selected' : '' ?>>Industrial</option>
                        <option value="government" <?= $type_filter === 'government' ? 'selected' : '' ?>>Government</option>
                        <option value="ngo" <?= $type_filter === 'ngo' ? 'selected' : '' ?>>NGO</option>
                    </select>

                    <select name="zone" class="form-control" style="width: 180px;" onchange="this.form.submit()">
                        <option value="">Gobolka / Degmada</option>
                        <?php foreach($zones as $z): ?>
                        <option value="<?= $z['id'] ?>" <?= $zone_filter == $z['id'] ? 'selected' : '' ?>><?= htmlspecialchars($z['zone_name']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select name="status" class="form-control" style="width: 150px;" onchange="this.form.submit()">
                        <option value="">Xaaladda</option>
                        <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        <option value="suspended" <?= $status_filter === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                        <option value="blacklisted" <?= $status_filter === 'blacklisted' ? 'selected' : '' ?>>Blacklisted</option>
                    </select>

                    <a href="customers.php" class="btn btn-outline" style="padding: 10px 14px;"><i class="fas fa-sync"></i></a>
                    <button type="button" class="btn btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> Macmiil Cusub</button>
                </form>
            </div>
        </div>

        <!-- Customers Table -->
        <div class="card">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Koodhka</th>
                            <th>Magaca Macmiilka</th>
                            <th>Telefoonka</th>
                            <th>Gobolka</th>
                            <th>Nooca</th>
                            <th>Quota (L)</th>
                            <th>Haraaga ($)</th>
                            <th>Xaaladda</th>
                            <th>Taariikhda</th>
                            <th style="text-align: right;">Wax ka bedel</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($customers as $c): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($c['customer_code']) ?></code></td>
                            <td style="font-weight: 600; color: #fff;"><?= htmlspecialchars($c['full_name']) ?></td>
                            <td><?= htmlspecialchars($c['phone']) ?></td>
                            <td><?= htmlspecialchars($c['zone_name'] ?? 'N/A') ?></td>
                            <td>
                                <?php
                                $types = ['household'=>'Household','commercial'=>'Commercial','industrial'=>'Industrial','government'=>'Government','ngo'=>'NGO'];
                                echo $types[$c['customer_type']] ?? $c['customer_type'];
                                ?>
                            </td>
                            <td><?= number_format($c['monthly_quota_liters']) ?> L</td>
                            <td>
                                <span style="font-weight: 700; color: <?= $c['balance'] >= 0 ? '#10b981' : '#ef4444' ?>;">
                                    $<?= number_format($c['balance'], 2) ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $cstatus = $c['status'];
                                $sbadges = ['active'=>'badge-success','inactive'=>'badge-secondary','suspended'=>'badge-warning','blacklisted'=>'badge-danger'];
                                ?>
                                <span class="badge <?= $sbadges[$cstatus] ?? 'badge-secondary' ?>"><?= ucfirst($cstatus) ?></span>
                            </td>
                            <td><?= date('d/m/Y', strtotime($c['registration_date'])) ?></td>
                            <td style="text-align: right;">
                                <button class="btn btn-outline btn-sm" onclick='openEditModal(<?= json_encode($c) ?>)' style="padding: 6px 10px;"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?= $c['id'] ?>, '<?= htmlspecialchars($c['full_name']) ?>')" style="padding: 6px 10px; background: rgba(239,68,68,0.2); border: 1px solid rgba(239,68,68,0.3); color: #ef4444;"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($customers)): ?>
                        <tr><td colspan="10" class="empty-row"><i class="fas fa-users"></i> Macaamiil heegan ku ah nidaamka lama helin</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal: Add Customer -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> Diiwaangeli Macmiil Cusub</h3>
                <button type="button" class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Magaca Buuxa <span style="color:red;">*</span></label>
                    <input type="text" name="full_name" class="form-control" placeholder="Tusaale: Cali Maxamed Geedi" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Telefoonka 1 <span style="color:red;">*</span></label>
                        <input type="text" name="phone" class="form-control" placeholder="+25261xxxxxxx" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Telefoonka 2</label>
                        <input type="text" name="phone2" class="form-control" placeholder="+25261xxxxxxx">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Emailka</label>
                        <input type="email" name="email" class="form-control" placeholder="cali@email.com">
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
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nooca Macmiilka</label>
                        <select name="customer_type" class="form-control">
                            <option value="household">Household</option>
                            <option value="commercial">Commercial</option>
                            <option value="industrial">Industrial</option>
                            <option value="government">Government</option>
                            <option value="ngo">NGO</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mugga Quota bishii (Liters)</label>
                        <input type="number" name="monthly_quota_liters" class="form-control" value="5000">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Ciwaanka / Address</label>
                    <input type="text" name="address" class="form-control" placeholder="Degmada Wadajir, Xaafada...") >
                </div>
                <div class="form-group">
                    <label class="form-label">Faahfaahin dheeri ah</label>
                    <textarea name="notes" class="form-control" placeholder="Qoraal kale oo muhiim ah..." rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Ka Noqo</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Diiwaangeli</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Customer -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-header">
                <h3><i class="fas fa-user-edit"></i> Cusbooneysii Macmiilka</h3>
                <button type="button" class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Magaca Buuxa <span style="color:red;">*</span></label>
                    <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Telefoonka 1 <span style="color:red;">*</span></label>
                        <input type="text" name="phone" id="edit_phone" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Telefoonka 2</label>
                        <input type="text" name="phone2" id="edit_phone2" class="form-control">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Emailka</label>
                        <input type="email" name="email" id="edit_email" class="form-control">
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
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nooca Macmiilka</label>
                        <select name="customer_type" id="edit_customer_type" class="form-control">
                            <option value="household">Household</option>
                            <option value="commercial">Commercial</option>
                            <option value="industrial">Industrial</option>
                            <option value="government">Government</option>
                            <option value="ngo">NGO</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mugga Quota bishii (Liters)</label>
                        <input type="number" name="monthly_quota_liters" id="edit_monthly_quota_liters" class="form-control">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Xaaladda Macmiilka</label>
                        <select name="status" id="edit_status" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                            <option value="blacklisted">Blacklisted</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ciwaanka / Address</label>
                        <input type="text" name="address" id="edit_address" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Faahfaahin dheeri ah</label>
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
                <p style="color:var(--text2); margin-bottom: 20px;">Ma hubtaa inaad rabto inaad nidaamka ka saarto macmiilka <b id="delete_name" style="color:#fff;"></b>?</p>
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

function openEditModal(c) {
    document.getElementById('edit_id').value = c.id;
    document.getElementById('edit_full_name').value = c.full_name;
    document.getElementById('edit_phone').value = c.phone;
    document.getElementById('edit_phone2').value = c.phone2;
    document.getElementById('edit_email').value = c.email;
    document.getElementById('edit_zone_id').value = c.zone_id ? c.zone_id : '';
    document.getElementById('edit_customer_type').value = c.customer_type;
    document.getElementById('edit_monthly_quota_liters').value = c.monthly_quota_liters;
    document.getElementById('edit_status').value = c.status;
    document.getElementById('edit_address').value = c.address;
    document.getElementById('edit_notes').value = c.notes;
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
