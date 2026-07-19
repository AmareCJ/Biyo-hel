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

// Handle actions (Add/Record Payment)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'record') {
            try {
                $customerId = $_POST['customer_id'];
                $amount = (float)$_POST['amount'];
                
                if ($amount <= 0) {
                    throw new Exception("Lacagtu waa inay ka badnaato 0!");
                }
                
                $count = $db->count('payments') + 1;
                $payCode = 'PAY-' . str_pad($count, 5, '0', STR_PAD_LEFT);
                
                $db->insert('payments', [
                    'payment_code' => $payCode,
                    'customer_id' => $customerId,
                    'delivery_id' => !empty($_POST['delivery_id']) ? $_POST['delivery_id'] : null,
                    'amount' => $amount,
                    'payment_method' => $_POST['payment_method'] ?? 'cash',
                    'reference_number' => trim($_POST['reference_number'] ?? ''),
                    'payment_date' => date('Y-m-d H:i:s'),
                    'received_by' => $currentUser['id'],
                    'notes' => trim($_POST['notes'] ?? '')
                ]);
                
                // Adjust customer balance
                $cust = $db->fetchOne("SELECT balance FROM customers WHERE id = ?", [$customerId]);
                if ($cust) {
                    $newBalance = (float)$cust['balance'] + $amount;
                    $db->update('customers', ['balance' => $newBalance], 'id = ?', [$customerId]);
                }
                
                $message = "Lacag bixinta si guul leh ayaa loo diwaangeliyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa dhacay: " . $e->getMessage();
                $messageType = "error";
            }
        } elseif ($_POST['action'] === 'delete') {
            try {
                $id = $_POST['id'];
                $payment = $db->fetchOne("SELECT * FROM payments WHERE id = ?", [$id]);
                if ($payment) {
                    // Deduct balance back
                    $customerId = $payment['customer_id'];
                    $amount = (float)$payment['amount'];
                    
                    $cust = $db->fetchOne("SELECT balance FROM customers WHERE id = ?", [$customerId]);
                    if ($cust) {
                        $newBalance = (float)$cust['balance'] - $amount;
                        $db->update('customers', ['balance' => $newBalance], 'id = ?', [$customerId]);
                    }
                    
                    $db->delete('payments', 'id = ?', [$id]);
                }
                $message = "Diwaanka lacag-bixinta waa la tirtiray!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Tirtiriddu ma suuroobin: " . $e->getMessage();
                $messageType = "error";
            }
        }
    }
}

// Search and filter
$search = $_GET['search'] ?? '';
$method_filter = $_GET['method'] ?? '';

$where = "1=1";
$params = [];

if ($search) {
    $where .= " AND (p.payment_code LIKE ? OR c.full_name LIKE ? OR p.reference_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($method_filter) {
    $where .= " AND p.payment_method = ?";
    $params[] = $method_filter;
}

$payments = $db->fetchAll(
    "SELECT p.*, c.full_name as customer_name, c.customer_code, u.full_name as receiver_name 
     FROM payments p 
     LEFT JOIN customers c ON p.customer_id = c.id 
     LEFT JOIN users u ON p.received_by = u.id 
     WHERE $where 
     ORDER BY p.payment_date DESC", 
    $params
);

$customers = $db->fetchAll("SELECT id, full_name, customer_code, balance FROM customers WHERE status = 'active'");

// Stats
$totalReceived = $db->fetchOne("SELECT SUM(amount) as total FROM payments");
$totalReceivedAmount = $totalReceived ? (float)$totalReceived['total'] : 0.0;
$todayReceived = $db->fetchOne("SELECT SUM(amount) as total FROM payments WHERE DATE(payment_date) = CURDATE()");
$todayReceivedAmount = $todayReceived ? (float)$todayReceived['total'] : 0.0;
?>
<!DOCTYPE html>
<html lang="so">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xisaabta & Lacag-bixinta - Biyo-Hell</title>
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
        <a href="payments.php" class="nav-item active">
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
                <h2>Lacag-bixinta (Payments)</h2>
                <span class="breadcrumb">Biyo-Hell &rsaquo; Lacag-bixinta</span>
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

        <!-- Payments Stats Panel -->
        <div class="stat-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 24px;">
            <div class="stat-card-main green">
                <div class="stat-card-icon"><i class="fas fa-wallet"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num">$<?= number_format($totalReceivedAmount, 2) ?></div>
                    <div class="stat-card-label">Guud Dakhliga La Helay</div>
                </div>
            </div>
            <div class="stat-card-main blue">
                <div class="stat-card-icon"><i class="fas fa-calendar-day"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num">$<?= number_format($todayReceivedAmount, 2) ?></div>
                    <div class="stat-card-label">Dakhliga Maanta</div>
                </div>
            </div>
            <div class="stat-card-main purple">
                <div class="stat-card-icon"><i class="fas fa-receipt"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= count($payments) ?></div>
                    <div class="stat-card-label">Tirada Rasiidhada</div>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-body" style="padding: 15px;">
                <form method="GET" class="filter-bar" style="margin-bottom: 0;">
                    <div class="search-input-wrap">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" class="search-input" placeholder="Ku raadi rasiidh, macmiil ama tixraac..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    
                    <select name="method" class="form-control" style="width: 200px;" onchange="this.form.submit()">
                        <option value="">Habka Lacag-bixinta</option>
                        <option value="cash" <?= $method_filter === 'cash' ? 'selected' : '' ?>>Cash (Kaash)</option>
                        <option value="mobile_money" <?= $method_filter === 'mobile_money' ? 'selected' : '' ?>>Mobile Money</option>
                        <option value="bank" <?= $method_filter === 'bank' ? 'selected' : '' ?>>Bank Transfer</option>
                    </select>

                    <a href="payments.php" class="btn btn-outline" style="padding: 10px 14px;"><i class="fas fa-sync"></i></a>
                    <button type="button" class="btn btn-success" onclick="openAddModal()"><i class="fas fa-plus"></i> Qabso Lacag</button>
                </form>
            </div>
        </div>

        <!-- Payments Table -->
        <div class="card">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Koodhka</th>
                            <th>Macmiilka</th>
                            <th>Nooca Code</th>
                            <th>Cadadka ($)</th>
                            <th>Habka Bixinta</th>
                            <th>Tixraaca (Ref)</th>
                            <th>Waxaa Qabtay</th>
                            <th>Taariikhda</th>
                            <th>Faahfaahin</th>
                            <?php if($auth->hasRole(['admin'])): ?>
                            <th style="text-align: right;">Tirtir</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($payments as $p): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($p['payment_code']) ?></code></td>
                            <td style="font-weight: 600; color:#fff;">
                                <?= htmlspecialchars($p['customer_name'] ?? 'N/A') ?>
                                <span style="display:block; font-size:0.75rem; color:var(--text3); font-weight:normal;"><?= htmlspecialchars($p['customer_code']) ?></span>
                            </td>
                            <td><?= $p['delivery_id'] ? '<code>DEL-' . str_pad($p['delivery_id'], 5, '0', STR_PAD_LEFT) . '</code>' : '<span style="color:var(--text3);">Direct</span>' ?></td>
                            <td><b style="color: #10b981; font-size:1rem;">$<?= number_format($p['amount'], 2) ?></b></td>
                            <td>
                                <span style="text-transform: capitalize; font-weight:500;">
                                    <?= str_replace('_', ' ', $p['payment_method']) ?>
                                </span>
                            </td>
                            <td><code><?= htmlspecialchars($p['reference_number'] ?? 'N/A') ?></code></td>
                            <td><?= htmlspecialchars($p['receiver_name'] ?? 'System') ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($p['payment_date'])) ?></td>
                            <td><span style="font-size:0.8rem; color:var(--text2);"><?= htmlspecialchars($p['notes'] ?? '-') ?></span></td>
                            <?php if($auth->hasRole(['admin'])): ?>
                            <td style="text-align: right;">
                                <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?= $p['id'] ?>, '<?= htmlspecialchars($p['payment_code']) ?>')" style="padding: 6px 10px; background: rgba(239,68,68,0.2); border: 1px solid rgba(239,68,68,0.3); color: #ef4444;"><i class="fas fa-trash"></i></button>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($payments)): ?>
                        <tr><td colspan="10" class="empty-row"><i class="fas fa-receipt"></i> Wax lacag-bixino ah lama helin</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal: Record Payment -->
<div class="modal-overlay" id="addModal">
    <div class="modal" style="max-width: 500px;">
        <form method="POST">
            <input type="hidden" name="action" value="record">
            <div class="modal-header">
                <h3><i class="fas fa-file-invoice-dollar"></i> Qabso Lacag-bixinta Macmiilka</h3>
                <button type="button" class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Macaamiilka <span style="color:red;">*</span></label>
                    <select name="customer_id" id="customer_id_select" class="form-control" onchange="showBalance()" required>
                        <option value="">Dooro Macmiilka</option>
                        <?php foreach($customers as $c): ?>
                        <option value="<?= $c['id'] ?>" data-balance="<?= $c['balance'] ?>"><?= htmlspecialchars($c['full_name']) ?> (Haraaga: $<?= number_format($c['balance'], 2) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" id="balance_warning_wrap" style="display:none; padding:10px; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.2); border-radius:8px; margin-bottom:15px;">
                    <span style="font-size:0.85rem; color:#ef4444;"><i class="fas fa-exclamation-circle"></i> Macmiilku wuxuu leeyahay deyn gaaraysa: <b id="debt_balance_val"></b></span>
                </div>

                <div class="form-group">
                    <label class="form-label">Lacagta La Qabanayo ($) <span style="color:red;">*</span></label>
                    <input type="number" step="0.01" name="amount" class="form-control" placeholder="0.00" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Habka Lacagta</label>
                        <select name="payment_method" class="form-control">
                            <option value="mobile_money">Mobile Money (EVC/Sahal/E-Dahab)</option>
                            <option value="cash">Cash (Kaash)</option>
                            <option value="bank">Bank Transfer</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nambarka Tixraaca / Trans ID</label>
                        <input type="text" name="reference_number" class="form-control" placeholder="Tusaale: TXN-8276182">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Faahfaahin dheeri ah / Notes</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Tusaale: Bixinta bishaan kowaad..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Ka Noqo</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Xaqiiji Lacagta</button>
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
                <p style="color:var(--text2); margin-bottom: 20px;">Ma hubtaa inaad rabto inaad nidaamka ka saarto rasiidhka <b id="delete_name" style="color:#fff;"></b>? Xasuuso: Tani waxay dib u dhimi doontaa haraaga macmiilka.</p>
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

function showBalance() {
    const select = document.getElementById('customer_id_select');
    const option = select.options[select.selectedIndex];
    const bal = parseFloat(option.getAttribute('data-balance')) || 0;
    const warning = document.getElementById('balance_warning_wrap');
    
    if (bal < 0) {
        warning.style.display = 'block';
        document.getElementById('debt_balance_val').textContent = '$' + Math.abs(bal).toFixed(2);
    } else {
        warning.style.display = 'none';
    }
}

function confirmDelete(id, code) {
    document.getElementById('delete_id').value = id;
    document.getElementById('delete_name').textContent = code;
    document.getElementById('deleteModal').classList.add('active');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
}
</script>
</body>
</html>
