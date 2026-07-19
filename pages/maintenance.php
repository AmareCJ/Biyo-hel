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
                $db->insert('maintenance_logs', [
                    'asset_type' => $_POST['asset_type'],
                    'asset_id' => $_POST['asset_id'],
                    'maintenance_type' => $_POST['maintenance_type'] ?? 'routine',
                    'description' => trim($_POST['description']),
                    'cost' => !empty($_POST['cost']) ? $_POST['cost'] : 0,
                    'technician_name' => trim($_POST['technician_name'] ?? ''),
                    'start_date' => $_POST['start_date'] ?? date('Y-m-d'),
                    'end_date' => !empty($_POST['end_date']) ? $_POST['end_date'] : null,
                    'status' => $_POST['status'] ?? 'scheduled',
                    'performed_by' => $currentUser['id'],
                    'notes' => trim($_POST['notes'] ?? '')
                ]);
                
                // Update status of asset to maintenance
                if ($_POST['status'] === 'in_progress' || $_POST['status'] === 'scheduled') {
                    if ($_POST['asset_type'] === 'tanker') {
                        $db->update('tankers', ['status' => 'maintenance'], 'id = ?', [$_POST['asset_id']]);
                    } elseif ($_POST['asset_type'] === 'source') {
                        $db->update('water_sources', ['status' => 'maintenance'], 'id = ?', [$_POST['asset_id']]);
                    } elseif ($_POST['asset_type'] === 'pump') {
                        $db->update('water_sources', ['status' => 'maintenance', 'pump_status' => 'maintenance'], 'id = ?', [$_POST['asset_id']]);
                    }
                }
                
                $message = "Dayactirka si guul leh ayaa loo diwaangeliyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa dhacay: " . $e->getMessage();
                $messageType = "error";
            }
        } elseif ($_POST['action'] === 'edit') {
            try {
                $id = $_POST['id'];
                $status = $_POST['status'];
                
                $db->update('maintenance_logs', [
                    'maintenance_type' => $_POST['maintenance_type'] ?? 'routine',
                    'description' => trim($_POST['description']),
                    'cost' => !empty($_POST['cost']) ? $_POST['cost'] : 0,
                    'technician_name' => trim($_POST['technician_name'] ?? ''),
                    'start_date' => $_POST['start_date'],
                    'end_date' => !empty($_POST['end_date']) ? $_POST['end_date'] : null,
                    'status' => $status,
                    'notes' => trim($_POST['notes'] ?? '')
                ], 'id = ?', [$id]);

                // Sync status of asset when completed or set back to maintenance
                $log = $db->fetchOne("SELECT * FROM maintenance_logs WHERE id = ?", [$id]);
                if ($log) {
                    if ($status === 'completed') {
                        $endDate = !empty($_POST['end_date']) ? $_POST['end_date'] : date('Y-m-d');
                        if ($log['asset_type'] === 'tanker') {
                            $nextService = date('Y-m-d', strtotime('+3 months', strtotime($endDate)));
                            $db->update('tankers', [
                                'status' => 'available',
                                'last_service' => $endDate,
                                'next_service' => $nextService
                            ], 'id = ?', [$log['asset_id']]);
                        } elseif ($log['asset_type'] === 'source') {
                            $db->update('water_sources', [
                                'status' => 'active',
                                'last_maintenance' => $endDate
                            ], 'id = ?', [$log['asset_id']]);
                        } elseif ($log['asset_type'] === 'pump') {
                            $db->update('water_sources', [
                                'status' => 'active',
                                'pump_status' => 'running',
                                'last_maintenance' => $endDate
                            ], 'id = ?', [$log['asset_id']]);
                        }
                    } elseif ($status === 'in_progress' || $status === 'scheduled') {
                        if ($log['asset_type'] === 'tanker') {
                            $db->update('tankers', ['status' => 'maintenance'], 'id = ?', [$log['asset_id']]);
                        } elseif ($log['asset_type'] === 'source') {
                            $db->update('water_sources', ['status' => 'maintenance'], 'id = ?', [$log['asset_id']]);
                        } elseif ($log['asset_type'] === 'pump') {
                            $db->update('water_sources', ['status' => 'maintenance', 'pump_status' => 'maintenance'], 'id = ?', [$log['asset_id']]);
                        }
                    }
                }

                $message = "Macluumaadka dayactirka waa la cusbooneysiiyey!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa dhacay: " . $e->getMessage();
                $messageType = "error";
            }
        } elseif ($_POST['action'] === 'delete') {
            try {
                $id = $_POST['id'];
                $db->delete('maintenance_logs', 'id = ?', [$id]);
                $message = "Diiwaanka dayactirka waa la tirtiray!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Khalad baa ka dhacay: " . $e->getMessage();
                $messageType = "error";
            }
        }
    }
}

// GET Filtering Parameters
$filterAssetType = $_GET['asset_type'] ?? '';
$filterAssetId = $_GET['asset_id'] ?? '';

$where = "1=1";
$params = [];

if (!empty($filterAssetType)) {
    $where .= " AND m.asset_type = ?";
    $params[] = $filterAssetType;
}
if (!empty($filterAssetId)) {
    $where .= " AND m.asset_id = ?";
    $params[] = $filterAssetId;
}

// Fetch maintenance logs
$logs = $db->fetchAll(
    "SELECT m.*, u.full_name as operator_name 
     FROM maintenance_logs m 
     LEFT JOIN users u ON m.performed_by = u.id 
     WHERE $where
     ORDER BY m.created_at DESC",
    $params
);

$filterBannerText = '';
if (!empty($filterAssetType) && !empty($filterAssetId)) {
    if ($filterAssetType === 'tanker') {
        $t = $db->fetchOne("SELECT plate_number FROM tankers WHERE id = ?", [$filterAssetId]);
        $filterBannerText = "Diiwaanka Dayactirka Booyada: <b>" . ($t ? htmlspecialchars($t['plate_number']) : 'Unknown') . "</b>";
    } elseif ($filterAssetType === 'source') {
        $s = $db->fetchOne("SELECT source_name FROM water_sources WHERE id = ?", [$filterAssetId]);
        $filterBannerText = "Diiwaanka Dayactirka Isha Biyaha: <b>" . ($s ? htmlspecialchars($s['source_name']) : 'Unknown') . "</b>";
    } elseif ($filterAssetType === 'pump') {
        $s = $db->fetchOne("SELECT source_name FROM water_sources WHERE id = ?", [$filterAssetId]);
        $filterBannerText = "Diiwaanka Dayactirka Mashiinka Ceelka: <b>" . ($s ? htmlspecialchars($s['source_name']) : 'Unknown') . "</b>";
    } elseif ($filterAssetType === 'pipe') {
        $z = $db->fetchOne("SELECT zone_name FROM zones WHERE id = ?", [$filterAssetId]);
        $filterBannerText = "Diiwaanka Dayactirka Dhuumaha Gobolka: <b>" . ($z ? htmlspecialchars($z['zone_name']) : 'Unknown') . "</b>";
    }
}

// Map asset name helper
$formattedLogs = [];
foreach ($logs as $l) {
    $assetName = 'Unknown Asset';
    if ($l['asset_type'] === 'tanker') {
        $tanker = $db->fetchOne("SELECT plate_number FROM tankers WHERE id = ?", [$l['asset_id']]);
        $assetName = $tanker ? 'Booyad: ' . $tanker['plate_number'] : 'Booyad (Tirtiray)';
    } elseif ($l['asset_type'] === 'source') {
        $source = $db->fetchOne("SELECT source_name FROM water_sources WHERE id = ?", [$l['asset_id']]);
        $assetName = $source ? 'Isha Biyaha: ' . $source['source_name'] : 'Isha Biyaha (Tirtiray)';
    } elseif ($l['asset_type'] === 'pump') {
        $source = $db->fetchOne("SELECT source_name FROM water_sources WHERE id = ?", [$l['asset_id']]);
        $assetName = $source ? 'Mashiin: ' . $source['source_name'] : 'Mashiin (Ceel Tirtiray)';
    } elseif ($l['asset_type'] === 'pipe') {
        $zone = $db->fetchOne("SELECT zone_name FROM zones WHERE id = ?", [$l['asset_id']]);
        $assetName = $zone ? 'Dhuumo: ' . $zone['zone_name'] : 'Dhuumo (Gobol Tirtiray)';
    } else {
        $assetName = ucfirst($l['asset_type']) . ' #' . $l['asset_id'];
    }
    $l['asset_name'] = $assetName;
    $formattedLogs[] = $l;
}

// Dropdowns data
$tankers = $db->fetchAll("SELECT id, plate_number FROM tankers");
$sources = $db->fetchAll("SELECT id, source_name FROM water_sources");
$zones = $db->fetchAll("SELECT id, zone_name FROM zones WHERE status = 'active'");

// Stats
$totalCost = array_sum(array_column($formattedLogs, 'cost'));
$completedCount = $db->count('maintenance_logs', "status = 'completed'" . (!empty($filterAssetType) ? " AND asset_type = '$filterAssetType'" : '') . (!empty($filterAssetId) ? " AND asset_id = '$filterAssetId'" : ''));
$activeCount = $db->count('maintenance_logs', "(status = 'in_progress' OR status = 'scheduled')" . (!empty($filterAssetType) ? " AND asset_type = '$filterAssetType'" : '') . (!empty($filterAssetId) ? " AND asset_id = '$filterAssetId'" : ''));
?>
<!DOCTYPE html>
<html lang="so">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dayactirka Gaadiidka & Ilaha - Biyo-Hell</title>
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
        <a href="maintenance.php" class="nav-item active">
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
                <h2>Dayactirka Hantida (Maintenance)</h2>
                <span class="breadcrumb">Biyo-Hell &rsaquo; Dayactirka</span>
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

        <!-- Maintenance Stats -->
        <div class="stat-grid-3">
            <div class="stat-card-main orange">
                <div class="stat-card-icon"><i class="fas fa-wrench"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $activeCount ?></div>
                    <div class="stat-card-label">Dayactirada Socda / Loo Qorsheeyay</div>
                </div>
            </div>
            <div class="stat-card-main green">
                <div class="stat-card-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num"><?= $completedCount ?></div>
                    <div class="stat-card-label">Dhammaystirmay</div>
                </div>
            </div>
            <div class="stat-card-main red">
                <div class="stat-card-icon"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-card-body">
                    <div class="stat-card-num">$<?= number_format($totalCost, 2) ?></div>
                    <div class="stat-card-label">Guud ahaan Kharashka Dayactirka</div>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-body" style="padding: 15px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <h3 style="color:var(--text2); font-size:1rem;"><i class="fas fa-list"></i> Liiska Dayactirka Hantida</h3>
                    <?php if (!empty($filterBannerText)): ?>
                        <span class="badge badge-warning" style="font-size: 0.85rem; padding: 6px 14px; text-transform: none; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-filter"></i> <?= $filterBannerText ?>
                            <a href="maintenance.php" style="color: #020d1a; text-decoration: none; margin-left: 6px; font-weight: 800; background: rgba(255,255,255,0.7); padding: 2px 8px; border-radius: 4px; font-size: 0.75rem;" title="Ka saar shaandhada"><i class="fas fa-times-circle"></i> Arag Dhamaan</a>
                        </span>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> Qor Dayactir Cusub</button>
            </div>
        </div>

        <!-- Maintenance Table -->
        <div class="card">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Hantida</th>
                            <th>Nooca Hantida</th>
                            <th>Nooca Dayactirka</th>
                            <th>Faahfaahin</th>
                            <th>Farsamoyaqaanka</th>
                            <th>Kharashka ($)</th>
                            <th>Bilowga</th>
                            <th>Dhamaadka</th>
                            <th>Xaaladda</th>
                            <th style="text-align: right;">Wax Ka Bedel</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($formattedLogs as $l): ?>
                        <tr>
                            <td style="font-weight: 600; color:#fff;"><?= htmlspecialchars($l['asset_name']) ?></td>
                            <td><span style="font-size: 0.8rem; text-transform: uppercase;"><?= htmlspecialchars($l['asset_type']) ?></span></td>
                            <td><span class="badge badge-primary"><?= ucfirst($l['maintenance_type']) ?></span></td>
                            <td><?= htmlspecialchars($l['description']) ?></td>
                            <td><?= htmlspecialchars($l['technician_name'] ?? 'N/A') ?></td>
                            <td><b style="color: #ef4444;">$<?= number_format($l['cost'], 2) ?></b></td>
                            <td><?= date('d/m/Y', strtotime($l['start_date'])) ?></td>
                            <td><?= $l['end_date'] ? date('d/m/Y', strtotime($l['end_date'])) : '<span style="color:var(--text3);">Socda</span>' ?></td>
                            <td>
                                <?php
                                $mstatus = $l['status'];
                                $mbadges = ['scheduled'=>'badge-warning','in_progress'=>'badge-info','completed'=>'badge-success','cancelled'=>'badge-secondary'];
                                ?>
                                <span class="badge <?= $mbadges[$mstatus] ?? 'badge-secondary' ?>"><?= ucfirst($mstatus) ?></span>
                            </td>
                            <td style="text-align: right;">
                                <button class="btn btn-outline btn-sm" onclick='openEditModal(<?= json_encode($l) ?>)' style="padding: 6px 10px;"><i class="fas fa-edit"></i> Bedel</button>
                                <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?= $l['id'] ?>, '<?= htmlspecialchars($l['asset_name']) ?>')" style="padding: 6px 10px; background: rgba(239,68,68,0.2); border: 1px solid rgba(239,68,68,0.3); color: #ef4444;"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($formattedLogs)): ?>
                        <tr><td colspan="10" class="empty-row"><i class="fas fa-tools"></i> Ma jiraan wax dayactir ah oo diwaangashan</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal: Add Maintenance -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h3><i class="fas fa-plus"></i> Diiwaangeli Dayactir Cusub</h3>
                <button type="button" class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nooca Hantida <span style="color:red;">*</span></label>
                        <select name="asset_type" id="add_asset_type" class="form-control" onchange="toggleAssetSelects()" required>
                            <option value="tanker">Booyad / Gaadhi (Tanker)</option>
                            <option value="source">Isha Biyaha / Ceel (Water Source)</option>
                            <option value="pump">Mashiin (Pump)</option>
                            <option value="pipe">Dhuumo (Pipe / Network)</option>
                        </select>
                    </div>
                    <div class="form-group" id="tanker_select_group">
                        <label class="form-label">Dooro Booyadda <span style="color:red;">*</span></label>
                        <select name="asset_id" id="add_tanker_id" class="form-control">
                            <?php foreach($tankers as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['plate_number']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" id="source_select_group" style="display:none;">
                        <label class="form-label">Dooro Isha Biyaha <span style="color:red;">*</span></label>
                        <select name="asset_id_source" id="add_source_id" class="form-control" disabled>
                            <?php foreach($sources as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['source_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" id="pump_select_group" style="display:none;">
                        <label class="form-label">Dooro Ceelka (Mashiinka) <span style="color:red;">*</span></label>
                        <select name="asset_id_pump" id="add_pump_id" class="form-control" disabled>
                            <?php foreach($sources as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['source_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" id="pipe_select_group" style="display:none;">
                        <label class="form-label">Dooro Gobolka (Dhuumaha) <span style="color:red;">*</span></label>
                        <select name="asset_id_pipe" id="add_pipe_id" class="form-control" disabled>
                            <?php foreach($zones as $z): ?>
                            <option value="<?= $z['id'] ?>"><?= htmlspecialchars($z['zone_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nooca Dayactirka</label>
                        <select name="maintenance_type" class="form-control">
                            <option value="routine">Routine (Joogto ah)</option>
                            <option value="repair">Repair (Hagaajin degdeg ah)</option>
                            <option value="emergency">Emergency (Aad u daran)</option>
                            <option value="inspection">Inspection (Kormeer)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kharashka Baxaya ($)</label>
                        <input type="number" step="0.01" name="cost" class="form-control" placeholder="0.00">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Farsamoyaqaanka / Mechanic</label>
                    <input type="text" name="technician_name" class="form-control" placeholder="Magaca qofka samaynaya">
                </div>

                <div class="form-group">
                    <label class="form-label">Faahfaahinta Dayactirka <span style="color:red;">*</span></label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Maxaa ka hallaabay? Maxaa la bedelayaa?" required></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Taariikhda Bilowga</label>
                        <input type="date" name="start_date" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Xaalada Dayactirka</label>
                        <select name="status" class="form-control">
                            <option value="scheduled">Scheduled (Loo qorsheeyey)</option>
                            <option value="in_progress">In Progress (Socda)</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Ka Noqo</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Keydi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Maintenance -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Cusbooneysii Diiwaanka Dayactirka</h3>
                <button type="button" class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nooca Dayactirka</label>
                        <select name="maintenance_type" id="edit_maintenance_type" class="form-control">
                            <option value="routine">Routine</option>
                            <option value="repair">Repair</option>
                            <option value="emergency">Emergency</option>
                            <option value="inspection">Inspection</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kharashka Baxaya ($)</label>
                        <input type="number" step="0.01" name="cost" id="edit_cost" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Farsamoyaqaanka</label>
                    <input type="text" name="technician_name" id="edit_technician_name" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">Faahfaahinta</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="2" required></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Taariikhda Bilowga</label>
                        <input type="date" name="start_date" id="edit_start_date" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Taariikhda Dhamaadka</label>
                        <input type="date" name="end_date" id="edit_end_date" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Xaalada Dayactirka</label>
                    <select name="status" id="edit_status" class="form-control">
                        <option value="scheduled">Scheduled</option>
                        <option value="in_progress">In Progress</option>
                        <option value="completed">Completed (Waa dhamaaday)</option>
                        <option value="cancelled">Cancelled (La baajiyay)</option>
                    </select>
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
                <p style="color:var(--text2); margin-bottom: 20px;">Ma hubtaa inaad rabto inaad nidaamka ka saarto diiwaankaan dayactir ee <b id="delete_name" style="color:#fff;"></b>?</p>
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

function toggleAssetSelects() {
    const type = document.getElementById('add_asset_type').value;
    
    const groups = {
        tanker: document.getElementById('tanker_select_group'),
        source: document.getElementById('source_select_group'),
        pump: document.getElementById('pump_select_group'),
        pipe: document.getElementById('pipe_select_group')
    };
    
    const selects = {
        tanker: document.getElementById('add_tanker_id'),
        source: document.getElementById('add_source_id'),
        pump: document.getElementById('add_pump_id'),
        pipe: document.getElementById('add_pipe_id')
    };
    
    for (const key in groups) {
        if (key === type) {
            groups[key].style.display = 'block';
            selects[key].disabled = false;
            selects[key].name = 'asset_id';
        } else {
            groups[key].style.display = 'none';
            selects[key].disabled = true;
            selects[key].name = 'asset_id_' + key;
        }
    }
}

// Prefill and auto-open modal if GET params are present
window.addEventListener('DOMContentLoaded', (event) => {
    const urlParams = new URLSearchParams(window.location.search);
    const getAssetType = urlParams.get('asset_type');
    const getAssetId = urlParams.get('asset_id');
    
    if (getAssetType && getAssetId) {
        const typeSelect = document.getElementById('add_asset_type');
        if (typeSelect) {
            typeSelect.value = getAssetType;
            toggleAssetSelects();
            
            // Set value for the specific select box
            const activeSelect = document.getElementById('add_' + getAssetType + '_id');
            if (activeSelect) {
                activeSelect.value = getAssetId;
            }
            
            // Open modal
            openAddModal();
        }
    }
});

function openEditModal(l) {
    document.getElementById('edit_id').value = l.id;
    document.getElementById('edit_maintenance_type').value = l.maintenance_type;
    document.getElementById('edit_cost').value = l.cost;
    document.getElementById('edit_technician_name').value = l.technician_name;
    document.getElementById('edit_description').value = l.description;
    document.getElementById('edit_start_date').value = l.start_date;
    document.getElementById('edit_end_date').value = l.end_date ? l.end_date : '';
    document.getElementById('edit_status').value = l.status;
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
