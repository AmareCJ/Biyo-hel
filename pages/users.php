<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../classes/Auth.php';

$auth = new Auth();
$auth->requireRole(['admin']);
$currentUser = $auth->getCurrentUser();
$db = Database::getInstance();

$message = '';
$messageType = '';

// Handle actions (Add/Edit/Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            try {
                $pwd = password_hash($_POST['password'], PASSWORD_BCRYPT);
                $db->insert('users', [
                    'username' => trim($_POST['username']),
                    'full_name' => trim($_POST['full_name']),
                    'email' => trim($_POST['email'] ?? ''),
                    'phone' => trim($_POST['phone'] ?? ''),
                    'password' => $pwd,
                    'role' => $_POST['role'] ?? 'operator',
                    'status' => 'active'
                ]);
                $message = "Isticmaale cusub si guul leh ayaa loo diwaangeliyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad: Magaca isticmaalaha waa inuu ahaadaa mid gaar ah. " . $e->getMessage();
                $messageType = "error";
            }
        } elseif ($_POST['action'] === 'edit') {
            try {
                $id = $_POST['id'];
                $data = [
                    'full_name' => trim($_POST['full_name']),
                    'email' => trim($_POST['email'] ?? ''),
                    'phone' => trim($_POST['phone'] ?? ''),
                    'role' => $_POST['role'],
                    'status' => $_POST['status']
                ];
                
                // If password is provided, update it
                if (!empty($_POST['password'])) {
                    $data['password'] = password_hash($_POST['password'], PASSWORD_BCRYPT);
                }
                
                $db->update('users', $data, 'id = ?', [$id]);
                $message = "Macluumaadka waa la cusbooneysiiyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Cusbooneysiinta ma suuroobin: " . $e->getMessage();
                $messageType = "error";
            }
        } elseif ($_POST['action'] === 'delete') {
            try {
                $id = $_POST['id'];
                if ($id == $currentUser['id']) {
                    throw new Exception("Ima suuroobin inaad iska tirtirto naftaada!");
                }
                $db->delete('users', 'id = ?', [$id]);
                $message = "Isticmaalaha waa laga saaray!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad: " . $e->getMessage();
                $messageType = "error";
            }
        }
    }
}

// Fetch users
$users = $db->fetchAll("SELECT * FROM users ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="so">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maamulka Isticmaalayaasha - Biyo-Hell</title>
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
        <a href="alerts.php" class="nav-item">
            <i class="fas fa-bell"></i><span>Digniimaha</span>
        </a>
        <?php if($auth->hasRole(['admin'])): ?>
        <a href="users.php" class="nav-item active">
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
                <h2>Isticmaalayaasha Nidaamka</h2>
                <span class="breadcrumb">Biyo-Hell &rsaquo; Users</span>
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

        <!-- Controls -->
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-body" style="padding: 15px; display:flex; justify-content:space-between; align-items:center;">
                <h3 style="color:var(--text2); font-size:1rem;"><i class="fas fa-users-cog"></i> Liiska Shaqaalaha & Maamulayaasha</h3>
                <button type="button" class="btn btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> Isticmaale Cusub</button>
            </div>
        </div>

        <!-- Users Table -->
        <div class="card">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Magaca Buuxa</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Telefoonka</th>
                            <th>Kaalinta / Role</th>
                            <th>Xaaladda</th>
                            <th>Gelitaankii Ugu Dambeeyay</th>
                            <th style="text-align: right;">Wax Ka Bedel</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $u): ?>
                        <tr>
                            <td style="font-weight: 600; color: #fff;">
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <div class="topbar-avatar" style="width:32px; height:32px; font-size:0.85rem;"><?= strtoupper(substr($u['full_name'],0,1)) ?></div>
                                    <?= htmlspecialchars($u['full_name']) ?>
                                </div>
                            </td>
                            <td><code><?= htmlspecialchars($u['username']) ?></code></td>
                            <td><?= htmlspecialchars($u['email'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($u['phone'] ?? '-') ?></td>
                            <td>
                                <?php
                                $rcolors = ['admin'=>'badge-danger','manager'=>'badge-warning','operator'=>'badge-primary','viewer'=>'badge-secondary'];
                                ?>
                                <span class="badge <?= $rcolors[$u['role']] ?? 'badge-secondary' ?>"><?= ucfirst($u['role']) ?></span>
                            </td>
                            <td>
                                <span class="badge <?= $u['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= ucfirst($u['status']) ?>
                                </span>
                            </td>
                            <td><?= $u['last_login'] ? date('d/m/Y H:i', strtotime($u['last_login'])) : 'Never' ?></td>
                            <td style="text-align: right;">
                                <button class="btn btn-outline btn-sm" onclick='openEditModal(<?= json_encode($u) ?>)' style="padding: 6px 10px;"><i class="fas fa-edit"></i> Edit</button>
                                <?php if($u['id'] != $currentUser['id']): ?>
                                <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?= $u['id'] ?>, '<?= htmlspecialchars($u['full_name']) ?>')" style="padding: 6px 10px; background: rgba(239,68,68,0.2); border: 1px solid rgba(239,68,68,0.3); color: #ef4444;"><i class="fas fa-trash"></i></button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal: Add User -->
<div class="modal-overlay" id="addModal">
    <div class="modal" style="max-width: 480px;">
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> Diiwaangeli Isticmaale Cusub</h3>
                <button type="button" class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Magaca Buuxa <span style="color:red;">*</span></label>
                    <input type="text" name="full_name" class="form-control" placeholder="Tusaale: Axmed Cali" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Username <span style="color:red;">*</span></label>
                        <input type="text" name="username" class="form-control" placeholder="Tusaale: axmed12" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password <span style="color:red;">*</span></label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Emailka</label>
                        <input type="email" name="email" class="form-control" placeholder="axmed@email.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Telefoonka</label>
                        <input type="text" name="phone" class="form-control" placeholder="+25261xxxxxxx">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Kaalinta (Role)</label>
                    <select name="role" class="form-control">
                        <option value="operator" selected>Operator (Dhaamiye / Hawlgeliye)</option>
                        <option value="manager">Manager (Maareeye)</option>
                        <option value="admin">Admin (Maamule Guud)</option>
                        <option value="viewer">Viewer (Kormeeraha)</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Ka Noqo</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Keydi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit User -->
<div class="modal-overlay" id="editModal">
    <div class="modal" style="max-width: 480px;">
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-header">
                <h3><i class="fas fa-user-edit"></i> Cusbooneysii Isticmaalaha</h3>
                <button type="button" class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Magaca Buuxa <span style="color:red;">*</span></label>
                    <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Password Cusub (Hadii aad rabto inaad bedesho kaliya)</label>
                    <input type="password" name="password" class="form-control" placeholder="Ku dhaaf maran si aan loo bedelin">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Emailka</label>
                        <input type="email" name="email" id="edit_email" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Telefoonka</label>
                        <input type="text" name="phone" id="edit_phone" class="form-control">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kaalinta (Role)</label>
                        <select name="role" id="edit_role" class="form-control">
                            <option value="operator">Operator</option>
                            <option value="manager">Manager</option>
                            <option value="admin">Admin</option>
                            <option value="viewer">Viewer</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Xaaladda</label>
                        <select name="status" id="edit_status" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                        </select>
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
                <p style="color:var(--text2); margin-bottom: 20px;">Ma hubtaa inaad rabto inaad nidaamka ka saarto isticmaalaha <b id="delete_name" style="color:#fff;"></b>?</p>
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

function openEditModal(u) {
    document.getElementById('edit_id').value = u.id;
    document.getElementById('edit_full_name').value = u.full_name;
    document.getElementById('edit_email').value = u.email;
    document.getElementById('edit_phone').value = u.phone;
    document.getElementById('edit_role').value = u.role;
    document.getElementById('edit_status').value = u.status;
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
