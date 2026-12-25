<?php
session_start();
include 'db.php';

// Admin ආරක්ෂාව
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Search සහ Filter දත්ත ලබා ගැනීම
$search = isset($_GET['search']) ? $_GET['search'] : '';
$location_filter = isset($_GET['location']) ? $_GET['location'] : '';

$params = ["%$search%", "%$search%", "%$search%"];

$query = "SELECT 
            MAX(id) as id, 
            MAX(name) as name, 
            nic, 
            MAX(location) as location, 
            MAX(contact_number) as contact_number, 
            MAX(plr_no) as plr_no, 
            MAX(is_active) as is_active,
            GROUP_CONCAT(land_area_hectare SEPARATOR ' + ') AS land_segments,
            SUM(CAST(land_area_hectare AS DECIMAL(10,3))) AS total_land
          FROM farmers 
          WHERE (name LIKE ? OR nic LIKE ? OR plr_no LIKE ?)";

if ($location_filter != '') {
    $query .= " AND location = ?";
    $params[] = $location_filter;
}

$query .= " GROUP BY nic ORDER BY total_land DESC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $farmers = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

$locations = $pdo->query("SELECT DISTINCT location FROM farmers WHERE location IS NOT NULL AND location != ''")->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ගොවීන් කළමනාකරණය | Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { --agro-green: #1a5928; --soft-green: #e8f5e9; }
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .navbar-custom { background-color: var(--agro-green); color: white; }
        .table-container { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        .badge-active { background-color: #c8e6c9; color: #1b5e20; border: 1px solid #a5d6a7; }
        .badge-pending { background-color: #fff9c4; color: #f57f17; border: 1px solid #fff59d; }
        .btn-action { border-radius: 8px; transition: 0.3s; }
        .search-bar { background: white; border-radius: 10px; padding: 20px; margin-bottom: 25px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-custom mb-4 shadow-sm">
    <div class="container">
        <a class="navbar-brand text-white fw-bold" href="admin_dashboard.php">ROY NOVA AGRO</a>
        <div class="ms-auto text-white"><i class="fas fa-user-circle"></i> Admin Panel</div>
    </div>
</nav>

<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold"><i class="fas fa-users-cog text-success me-2"></i> Manage Farmers</h2>
        <div>
            <a href="admin_dashboard.php" class="btn btn-outline-secondary me-2 btn-action"><i class="fas fa-chevron-left"></i> Back</a>
            <button onclick="exportToExcel()" class="btn btn-success btn-action"><i class="fas fa-file-excel"></i> Export Excel</button>
            <a href="add_farmer.php" class="btn btn-outline-primary me-2 btn-action"><i class="fas fa-plus"></i> Add Farmer</a>
        </div>
    </div>

    <div class="search-bar shadow-sm">
        <form method="GET" class="row g-3">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="සෙවුම..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="location" class="form-select">
                    <option value="">සියලුම ප්‍රදේශ</option>
                    <?php foreach($locations as $loc): ?>
                        <option value="<?php echo $loc; ?>" <?php if($location_filter == $loc) echo 'selected'; ?>><?php echo $loc; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-primary w-100 btn-action">Filter</button></div>
            <div class="col-md-2"><a href="manage_farmers.php" class="btn btn-light w-100 btn-action border">Reset</a></div>
        </form>
    </div>

    <div class="table-container shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle" id="farmerTable">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">ගොවි විස්තර</th>
                        <th>NIC අංකය</th>
                        <th>වගා බිම් (Total)</th>
                        <th>ප්‍රදේශය</th>
                        <th>තත්ත්වය</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($farmers) > 0): ?>
                        <?php foreach ($farmers as $farmer): ?>
                        <tr>
                            <td class="ps-3">
                                <div class="fw-bold text-dark"><?php echo $farmer['name']; ?></div>
                                <small class="text-muted"><?php echo $farmer['contact_number']; ?></small>
                            </td>
                            <td><code><?php echo $farmer['nic']; ?></code></td>
                            <td>
                                <div class="fw-bold text-success"><?php echo number_format($farmer['total_land'], 2); ?> Ha</div>
                                <small class="text-muted" style="font-size: 0.75rem;">(<?php echo $farmer['land_segments']; ?>)</small>
                            </td>
                            <td><i class="fas fa-map-marker-alt text-danger fa-xs"></i> <?php echo $farmer['location']; ?></td>
                            <td>
                                <span class="badge <?php echo $farmer['is_active'] == 1 ? 'badge-active' : 'badge-pending'; ?>">
                                    <?php echo $farmer['is_active'] == 1 ? 'Active' : 'Pending'; ?>
                                </span>
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group shadow-sm">
                                    <?php if ($farmer['is_active'] == 0): ?>
                                        <a href="approve_farmer.php?id=<?php echo $farmer['id']; ?>&status=1" class="btn btn-sm btn-success px-3" onclick="return confirm('මෙම ගොවියා Approve කිරීමට අවශ්‍යද?')">
                                            <i class="fas fa-check"></i> Approve
                                        </a>
                                    <?php else: ?>
                                        <a href="generate_id.php?id=<?php echo $farmer['id']; ?>" class="btn btn-sm btn-outline-primary" title="ID Card">
                                            <i class="fas fa-id-card"></i> ID
                                        </a>
                                        <a href="toggle_status.php?id=<?php echo $farmer['id']; ?>&status=0" class="btn btn-sm btn-light border" title="Deactivate" onclick="return confirm('මෙම ගොවියා අත්හිටුවීමට (Deactivate) අවශ්‍යද?')">
                                            <i class="fas fa-user-slash text-warning"></i>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <a href="edit_farmer.php?id=<?php echo $farmer['id']; ?>" class="btn btn-sm btn-light border"><i class="fas fa-edit text-primary"></i></a>
                                    <button onclick="confirmDelete(<?php echo $farmer['id']; ?>)" class="btn btn-sm btn-light border"><i class="fas fa-trash text-danger"></i></button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted">No data found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function confirmDelete(id) {
        Swal.fire({
            title: 'Record එක මකන්නද?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'ඔව්, මකන්න'
        }).then((result) => {
            if (result.isConfirmed) { window.location.href = 'delete_farmer.php?id=' + id; }
        });
    }

    function exportToExcel() {
        let table = document.getElementById("farmerTable");
        let html = table.outerHTML;
        let url = 'data:application/vnd.ms-excel,' + encodeURIComponent(html);
        let link = document.createElement("a");
        link.download = "Farmer_List.xls";
        link.href = url;
        link.click();
    }
</script>
</body>
</html>