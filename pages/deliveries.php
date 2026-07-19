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

// Fetch settings for default price
$priceSetting = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'water_price_per_liter'");
$defaultPricePerLiter = $priceSetting ? (float)$priceSetting['setting_value'] : 0.05;

// Handle Actions (Add/Edit/Delete/Update Status)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            try {
                $count = $db->count('deliveries') + 1;
                $delCode = 'DEL-' . str_pad($count, 5, '0', STR_PAD_LEFT);
                
                $quantity = (float)$_POST['quantity_liters'];
                $unitPrice = (float)($_POST['unit_price'] ?? $defaultPricePerLiter);
                $totalAmount = $quantity * $unitPrice;
                
                $customerId = $_POST['customer_id'];
                
                $db->insert('deliveries', [
                    'delivery_code' => $delCode,
                    'customer_id' => $customerId,
                    'tanker_id' => !empty($_POST['tanker_id']) ? $_POST['tanker_id'] : null,
                    'source_id' => !empty($_POST['source_id']) ? $_POST['source_id'] : null,
                    'zone_id' => !empty($_POST['zone_id']) ? $_POST['zone_id'] : null,
                    'quantity_liters' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_amount' => $totalAmount,
                    'delivery_date' => $_POST['delivery_date'] ?? date('Y-m-d'),
                    'delivery_time' => $_POST['delivery_time'] ?? date('H:i:s'),
                    'delivery_type' => $_POST['delivery_type'] ?? 'scheduled',
                    'payment_status' => $_POST['payment_status'] ?? 'pending',
                    'payment_method' => $_POST['payment_method'] ?? 'cash',
                    'delivery_status' => $_POST['delivery_status'] ?? 'pending',
                    'operator_id' => $currentUser['id'],
                    'notes' => trim($_POST['notes'] ?? '')
                ]);

                // Update customer balance if unpaid / credit
                if ($_POST['payment_status'] !== 'paid') {
                    $cust = $db->fetchOne("SELECT balance FROM customers WHERE id = ?", [$customerId]);
                    $newBalance = ($cust ? (float)$cust['balance'] : 0) - $totalAmount;
                    $db->update('customers', ['balance' => $newBalance], 'id = ?', [$customerId]);
                }
                
                // Deduct from water source if assigned and active
                if (!empty($_POST['source_id'])) {
                    $src = $db->fetchOne("SELECT current_level FROM water_sources WHERE id = ?", [$_POST['source_id']]);
                    if ($src) {
                        $newLevel = max(0, (float)$src['current_level'] - $quantity);
                        $db->update('water_sources', ['current_level' => $newLevel], 'id = ?', [$_POST['source_id']]);
                    }
                }

                $message = "Adeegga biyaha si guul leh ayaa loo diwaangeliyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa ka dhacay: " . $e->getMessage();
                $messageType = "error";
            }
        } elseif ($_POST['action'] === 'update_status') {
            try {
                $id = $_POST['id'];
                $status = $_POST['delivery_status'];
                $payment = $_POST['payment_status'];
                
                $delivery = $db->fetchOne("SELECT * FROM deliveries WHERE id = ?", [$id]);
                if ($delivery) {
                    $oldPayStatus = $delivery['payment_status'];
                    $totalAmount = (float)$delivery['total_amount'];
                    $customerId = $delivery['customer_id'];
                    
                    $db->update('deliveries', [
                        'delivery_status' => $status,
                        'payment_status' => $payment
                    ], 'id = ?', [$id]);

                    // Adjust customer balance if payment status changed to paid
                    if ($oldPayStatus !== 'paid' && $payment === 'paid') {
                        $cust = $db->fetchOne("SELECT balance FROM customers WHERE id = ?", [$customerId]);
                        $newBalance = ($cust ? (float)$cust['balance'] : 0) + $totalAmount;
                        $db->update('customers', ['balance' => $newBalance], 'id = ?', [$customerId]);
                        
                        // Insert a payment record
                        $payCount = $db->count('payments') + 1;
                        $payCode = 'PAY-' . str_pad($payCount, 5, '0', STR_PAD_LEFT);
                        $db->insert('payments', [
                            'payment_code' => $payCode,
                            'customer_id' => $customerId,
                            'delivery_id' => $id,
                            'amount' => $totalAmount,
                            'payment_method' => $delivery['payment_method'],
                            'reference_number' => 'AUTO-DEL-' . $delivery['delivery_code'],
                            'received_by' => $currentUser['id'],
                            'notes' => 'Automatic payment on delivery completion'
                        ]);
                    }
                }
                $message = "Xaaladda adeegga si guul leh ayaa loo cusbooneysiiyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa dhacay: " . $e->getMessage();
                $messageType = "error";
            }
        } elseif ($_POST['action'] === 'delete') {
            try {
                $id = $_POST['id'];
                $db->delete('deliveries', 'id = ?', [$id]);
                $message = "Adeegga waa la tirtiray!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Tirtiriddu ma suuroobin: " . $e->getMessage();
                $messageType = "error";
            }
        }
    }
}

// Search & Filter
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$type_filter = $_GET['type'] ?? '';

$where = "1=1";
$params = [];

if ($search) {
    $where .= " AND (d.delivery_code LIKE ? OR c.full_name LIKE ? OR t.plate_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status_filter) {
    $where .= " AND d.delivery_status = ?";
    $params[] = $status_filter;
}
if ($type_filter) {
    $where .= " AND d.delivery_type = ?";
    $params[] = $type_filter;
}

$deliveries = $db->fetchAll(
    "SELECT d.*, c.full_name as customer_name, c.phone as customer_phone, 
            t.plate_number, t.driver_name, ws.source_name, z.zone_name 
     FROM deliveries d 
     LEFT JOIN customers c ON d.customer_id = c.id 
     LEFT JOIN tankers t ON d.tanker_id = t.id 
     LEFT JOIN water_sources ws ON d.source_id = ws.id 
     LEFT JOIN zones z ON d.zone_id = z.id
     WHERE $where 
     ORDER BY d.created_at DESC", 
    $params
);

// Dropdowns data
$customers = $db->fetchAll("SELECT id, full_name, customer_code FROM customers WHERE status = 'active'");
$tankers = $db->fetchAll("SELECT id, plate_number, capacity_liters FROM tankers WHERE status = 'available'");
$sources = $db->fetchAll("SELECT id, source_name, current_level FROM water_sources WHERE status = 'active'");
$zones = $db->fetchAll("SELECT id, zone_name FROM zones WHERE status = 'active'");

// Stats
$totalLitresDelivered = $db->fetchOne("SELECT SUM(quantity_liters) as total FROM deliveries WHERE delivery_status = 'delivered'");
$litresText = $totalLitresDelivered ? number_format((float)$totalLitresDelivered['total']) : '0';
$pendingCount = $db->count('deliveries', "delivery_status = 'pending'");
$todayCount = $db->count('deliveries', "delivery_date = CURDATE()");
?>
<!DOCTYPE html>
<html lang="so">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adeegga Biyaha (Deliveries) - Biyo-Hell</title>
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
        <a href="deliveries.php" class="nav-item active">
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

<main class="main-content" id="mainContent">
    <header class="topbar">
        <div class="topbar-left">
            <button class="mobile-menu-btn" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="page-title">
                <h2>Dalabaadka & Adeegga Biyaha</h2>
                <span class="breadcrumb">Biyo-Hell &rsaquo; Adeegga Biyaha</span>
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

        <!-- Delivery Stats Panel -->
        <div class="stat-grid-3">
            <div class="stat-card-main blue">
                <div class="stat-card-icon"><i class="fas fa-truck-loading"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $pendingCount ?></div>
                    <div class="stat-card-label">Sugaya Adeeg (Pending)</div>
                </div>
            </div>
            <div class="stat-card-main green">
                <div class="stat-card-icon"><i class="fas fa-tint"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $litresText ?> L</div>
                    <div class="stat-card-label">Guud ahaan Biyaha La Geeyay</div>
                </div>
            </div>
            <div class="stat-card-main purple">
                <div class="stat-card-icon"><i class="fas fa-calendar-day"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $todayCount ?></div>
                    <div class="stat-card-label">Dalabaadka Maanta</div>
                </div>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-body" style="padding: 15px;">
                <form method="GET" class="filter-bar" style="margin-bottom: 0;">
                    <div class="search-input-wrap">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" class="search-input" placeholder="Ku raadi koodhka, macmiilka ama baabuurka..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    
                    <select name="status" class="form-control" style="width: 180px;" onchange="this.form.submit()">
                        <option value="">Xaaladda Dalabka</option>
                        <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending (Sugaya)</option>
                        <option value="in_progress" <?= $status_filter === 'in_progress' ? 'selected' : '' ?>>In Progress (Dariiqa ku jira)</option>
                        <option value="delivered" <?= $status_filter === 'delivered' ? 'selected' : '' ?>>Delivered (La geeyay)</option>
                        <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled (La baajiyay)</option>
                    </select>

                    <select name="type" class="form-control" style="width: 180px;" onchange="this.form.submit()">
                        <option value="">Nooca Adeegga</option>
                        <option value="scheduled" <?= $type_filter === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                        <option value="emergency" <?= $type_filter === 'emergency' ? 'selected' : '' ?>>Emergency</option>
                        <option value="bulk" <?= $type_filter === 'bulk' ? 'selected' : '' ?>>Bulk Supply</option>
                        <option value="subscription" <?= $type_filter === 'subscription' ? 'selected' : '' ?>>Subscription</option>
                    </select>

                    <a href="deliveries.php" class="btn btn-outline" style="padding: 10px 14px;"><i class="fas fa-sync"></i></a>
                    <button type="button" class="btn btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> Dalab Cusub</button>
                </form>
            </div>
        </div>

        <!-- Deliveries Table -->
        <div class="card">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Koodhka</th>
                            <th>Macmiilka</th>
                            <th>Nooca</th>
                            <th>Gaadhiga</th>
                            <th>Ceelka/Isha</th>
                            <th>Mugga (L)</th>
                            <th>Qiimaha</th>
                            <th>Xaaladda Adeegga</th>
                            <th>Lacagta</th>
                            <th>Taariikhda</th>
                            <th style="text-align: right;">Wax Ka Bedel</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($deliveries as $d): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($d['delivery_code']) ?></code></td>
                            <td>
                                <div style="font-weight: 600; color: #fff;"><?= htmlspecialchars($d['customer_name'] ?? 'N/A') ?></div>
                                <span style="font-size:0.75rem; color:var(--text3);"><?= htmlspecialchars($d['customer_phone'] ?? '') ?></span>
                            </td>
                            <td><span style="font-size: 0.8rem; text-transform: capitalize;"><?= $d['delivery_type'] ?></span></td>
                            <td>
                                <?php if($d['plate_number']): ?>
                                <span style="color:#38bdf8; font-weight:600;"><i class="fas fa-truck" style="font-size:0.8rem;"></i> <?= htmlspecialchars($d['plate_number']) ?></span>
                                <div style="font-size:0.7rem; color:var(--text3);"><?= htmlspecialchars($d['driver_name']) ?></div>
                                <?php else: ?>
                                <span style="color:var(--text3);">Not Assigned</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($d['source_name'] ?? 'Not Assigned') ?></td>
                            <td><b><?= number_format($d['quantity_liters']) ?> L</b></td>
                            <td>$<?= number_format($d['total_amount'], 2) ?></td>
                            <td>
                                <?php
                                $ds = $d['delivery_status'];
                                $sbadges = ['pending'=>'badge-warning','in_progress'=>'badge-info','delivered'=>'badge-success','cancelled'=>'badge-danger','returned'=>'badge-secondary'];
                                $labels = ['pending'=>'Sugaya','in_progress'=>'Socda','delivered'=>'La geeyay','cancelled'=>'Baajiyay','returned'=>'La celiyay'];
                                ?>
                                <span class="badge <?= $sbadges[$ds] ?? 'badge-secondary' ?>"><?= $labels[$ds] ?? $ds ?></span>
                            </td>
                            <td>
                                <span class="badge <?= $d['payment_status'] === 'paid' ? 'badge-success' : ($d['payment_status'] === 'partial' ? 'badge-warning' : 'badge-danger') ?>">
                                    <?= ucfirst($d['payment_status']) ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y', strtotime($d['delivery_date'])) ?></td>
                            <td style="text-align: right;">
                                <button class="btn btn-outline btn-sm" onclick='openStatusModal(<?= json_encode($d) ?>)' style="padding: 6px 10px;"><i class="fas fa-tasks"></i> Status</button>
                                <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?= $d['id'] ?>, '<?= htmlspecialchars($d['delivery_code']) ?>')" style="padding: 6px 10px; background: rgba(239,68,68,0.2); border: 1px solid rgba(239,68,68,0.3); color: #ef4444;"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($deliveries)): ?>
                        <tr><td colspan="11" class="empty-row"><i class="fas fa-box-open"></i> Ma jiraan wax dalabaad ah oo la helay</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal: Add Delivery -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h3><i class="fas fa-plus"></i> Samee Dalab / Adeeg Cusub</h3>
                <button type="button" class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Macmiilka <span style="color:red;">*</span></label>
                        <select name="customer_id" class="form-control" required>
                            <option value="">Dooro Macmiilka</option>
                            <?php foreach($customers as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['full_name']) ?> (<?= $c['customer_code'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gobolka uu Joogo</label>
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
                        <label class="form-label">Booyada loo xilsaarayo</label>
                        <select name="tanker_id" class="form-control">
                            <option value="">Dooro Booyad (Hadii la hayo)</option>
                            <?php foreach($tankers as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['plate_number']) ?> (<?= number_format($t['capacity_liters']) ?> L)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Isha biyaha laga soo dhaaminayo</label>
                        <select name="source_id" class="form-control">
                            <option value="">Dooro Isha Biyaha</option>
                            <?php foreach($sources as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['source_name']) ?> (<?= number_format($s['current_level']) ?> L)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row-3">
                    <div class="form-group">
                        <label class="form-label">Mugga Biyaha (Liters) <span style="color:red;">*</span></label>
                        <input type="number" name="quantity_liters" id="quantity_liters" class="form-control" placeholder="Tusaale: 5000" oninput="calculateTotal()" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Qiimaha / Liter ($)</label>
                        <input type="number" step="0.001" name="unit_price" id="unit_price" class="form-control" value="<?= $defaultPricePerLiter ?>" oninput="calculateTotal()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Guud ahaan ($)</label>
                        <input type="text" id="total_amount_display" class="form-control" style="font-weight: 700; color:#10b981;" readonly value="$0.00">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nooca Dalabka</label>
                        <select name="delivery_type" class="form-control">
                            <option value="scheduled">Scheduled (Caadi / Ballan)</option>
                            <option value="emergency">Emergency (Degdeg ah)</option>
                            <option value="bulk">Bulk Supply (Tirakoob badnaan)</option>
                            <option value="subscription">Subscription (Isdiiwaangeline)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Habka Bixinta Lacagta</label>
                        <select name="payment_method" class="form-control">
                            <option value="cash">Cash (Kaash)</option>
                            <option value="mobile_money" selected>Mobile Money (EVC Plus / Sahal)</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="credit">Credit (Deyn ku qaadasho)</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Xaalada Lacagta</label>
                        <select name="payment_status" class="form-control">
                            <option value="pending">Pending (Aan la bixin)</option>
                            <option value="paid">Paid (Waa la bixiyey)</option>
                            <option value="partial">Partial (Nus bixin)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Taariikhda la geynayo</label>
                        <input type="date" name="delivery_date" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Qoraal & Hagis dheeraad ah</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Halkee laga helayaa darawalku..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Ka Noqo</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Keydi Dalabka</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Update Status -->
<div class="modal-overlay" id="statusModal">
    <div class="modal" style="max-width: 450px;">
        <form method="POST">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="id" id="status_delivery_id">
            <div class="modal-header">
                <h3><i class="fas fa-tasks"></i> Cusbooneysii Xaaladda Adeegga</h3>
                <button type="button" class="modal-close" onclick="closeModal('statusModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p style="color: var(--text2); margin-bottom: 15px;">Waxaad cusbooneysiinaysaa dalabka: <code id="status_code_label" style="font-weight:700;"></code></p>
                
                <div class="form-group">
                    <label class="form-label">Xaaladda Adeegga</label>
                    <select name="delivery_status" id="status_delivery_status" class="form-control">
                        <option value="pending">Sugaya (Pending)</option>
                        <option value="in_progress">Jidka Kujira (In Progress)</option>
                        <option value="delivered">La Geeyay (Delivered)</option>
                        <option value="cancelled">La Baajiyay (Cancelled)</option>
                        <option value="returned">La Celiyay (Returned)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Xaaladda Bixinta Lacagta</label>
                    <select name="payment_status" id="status_payment_status" class="form-control">
                        <option value="pending">Pending (Aan la bixin)</option>
                        <option value="paid">Paid (Waa la bixiyey)</option>
                        <option value="partial">Partial</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('statusModal')">Ka Noqo</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Cusbooneysii</button>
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
                <p style="color:var(--text2); margin-bottom: 20px;">Ma hubtaa inaad rabto inaad nidaamka ka saarto dalabka <b id="delete_name" style="color:#fff;"></b>?</p>
                <div style="display:flex; gap:10px; justify-content:center;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('deleteModal')">Ka Noqo</button>
                    <button type="submit" class="btn btn-danger"><i class="fas fa-check"></i> Haa, Tirtir</button>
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

function openStatusModal(d) {
    document.getElementById('status_delivery_id').value = d.id;
    document.getElementById('status_code_label').textContent = d.delivery_code;
    document.getElementById('status_delivery_status').value = d.delivery_status;
    document.getElementById('status_payment_status').value = d.payment_status;
    document.getElementById('statusModal').classList.add('active');
}

function confirmDelete(id, code) {
    document.getElementById('delete_id').value = id;
    document.getElementById('delete_name').textContent = code;
    document.getElementById('deleteModal').classList.add('active');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
}

function calculateTotal() {
    const qty = parseFloat(document.getElementById('quantity_liters').value) || 0;
    const price = parseFloat(document.getElementById('unit_price').value) || 0;
    const total = qty * price;
    document.getElementById('total_amount_display').value = '$' + total.toFixed(2);
}
</script>
</body>
</html>
