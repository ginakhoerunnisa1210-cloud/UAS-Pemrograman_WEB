<?php
require_once 'config/database.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// ===== CEK LOGIN =====
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$nama_lengkap = $_SESSION['nama_lengkap'];
$role = $_SESSION['role'] ?? 'pelanggan';

// ===== REDIRECT PELANGGAN =====
if ($role != 'admin') {
    header('Location: products.php');
    exit();
}

// ===== PROSES AJAX ADMIN =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $response = ['success' => false, 'message' => ''];

    switch ($_POST['action']) {
        case 'delete_user':
            if (isset($_POST['user_id'])) {
                $delete_user_id = intval($_POST['user_id']);
                if ($delete_user_id != $user_id) {
                    $sql = "UPDATE users SET deleted_at = NOW() WHERE id = $delete_user_id";
                    $response['success'] = $conn->query($sql);
                    $response['message'] = $response['success'] ? 'User berhasil dihapus' : 'Gagal menghapus user';
                } else {
                    $response['message'] = 'Tidak dapat menghapus akun sendiri';
                }
            }
            break;

        case 'update_order_status':
            if (isset($_POST['order_id']) && isset($_POST['new_status'])) {
                $order_id = intval($_POST['order_id']);
                $new_status = $conn->real_escape_string($_POST['new_status']);
                $sql = "UPDATE orders SET status = '$new_status' WHERE id = $order_id";
                $response['success'] = $conn->query($sql);
                $response['message'] = $response['success'] ? 'Status pesanan berhasil diupdate' : 'Gagal mengupdate status pesanan';
            }
            break;

        default:
            $response['message'] = 'Aksi tidak valid';
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// ===== AMBIL STATISTIK =====
$total_products = $conn->query("SELECT COUNT(*) as total FROM products WHERE deleted_at IS NULL")->fetch_assoc()['total'] ?? 0;
$total_users = $conn->query("SELECT COUNT(*) as total FROM users WHERE deleted_at IS NULL")->fetch_assoc()['total'] ?? 0;
$total_all_orders = $conn->query("SELECT COUNT(*) as total FROM orders WHERE deleted_at IS NULL")->fetch_assoc()['total'] ?? 0;

// Ambil semua user
$all_users = [];
$users_result = $conn->query("SELECT id, username, nama_lengkap, email, role, created_at FROM users WHERE deleted_at IS NULL ORDER BY created_at DESC");
while ($row = $users_result->fetch_assoc()) {
    $all_users[] = $row;
}

// Ambil semua pesanan terbaru
$all_orders = [];
$orders_result = $conn->query("SELECT o.*, u.nama_lengkap FROM orders o JOIN users u ON o.user_id = u.id WHERE o.deleted_at IS NULL ORDER BY o.created_at DESC LIMIT 10");
while ($row = $orders_result->fetch_assoc()) {
    $all_orders[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - ATK Online Store</title>
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<header>
    <div class="container header-container">
        <div class="logo">ATK<span>Store</span></div>
        <nav>
            <ul>
                <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="products.php"><i class="fas fa-box"></i> Produk</a></li>
                <li><a href="cart.php"><i class="fas fa-shopping-cart"></i> Keranjang</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </div>
</header>

<div class="container">

<div class="welcome-section">
    <h1>Selamat Datang, <?php echo htmlspecialchars($nama_lengkap); ?>! 
        <span class="admin-badge">ADMIN</span>
    </h1>
    <p>Anda login sebagai <strong>Administrator</strong></p>

    <div class="admin-controls" style="margin-top: 20px;">
        <button class="btn btn-secondary" onclick="openTab('userManagement', this)">
            <i class="fas fa-users"></i> Kelola User
        </button>
        <button class="btn btn-secondary" onclick="openTab('orderManagement', this)">
            <i class="fas fa-clipboard-list"></i> Kelola Pesanan
        </button>
    </div>
</div>

<div class="stats-container">
    <div class="stat-card">
        <h3>Total Produk</h3>
        <div class="number"><?php echo $total_products; ?></div>
    </div>
    <div class="stat-card">
        <h3>Total Pesanan</h3>
        <div class="number"><?php echo $total_all_orders; ?></div>
    </div>
    <div class="stat-card">
        <h3>Total User</h3>
        <div class="number"><?php echo $total_users; ?></div>
    </div>
</div>

<!-- Admin Tabs -->
<div class="tabs">
    <div class="tab active" data-tab="dashboardTab">Dashboard</div>
    <div class="tab" data-tab="userManagement">Manajemen User</div>
    <div class="tab" data-tab="orderManagement">Manajemen Pesanan</div>
</div>

<div id="dashboardTab" class="tab-content active">
    <h2>Pesanan Terbaru</h2>
    <?php if (!empty($all_orders)): ?>
    <table class="cart-table">
        <thead>
            <tr>
                <th>Kode Pesanan</th>
                <th>Pelanggan</th>
                <th>Total</th>
                <th>Status</th>
                <th>Tanggal</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($all_orders as $order): ?>
            <tr>
                <td><?php echo htmlspecialchars($order['order_code']); ?></td>
                <td><?php echo htmlspecialchars($order['nama_lengkap']); ?></td>
                <td>Rp <?php echo number_format($order['total_harga'],0,',','.'); ?></td>
                <td><?php echo ucfirst($order['status']); ?></td>
                <td><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></td>
                <td>
                    <button class="btn btn-small update-status-btn" data-id="<?php echo $order['id']; ?>" data-status="<?php echo $order['status']; ?>">Update Status</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>Tidak ada pesanan.</p>
    <?php endif; ?>
</div>

<div id="userManagement" class="tab-content">
    <h2>Manajemen User</h2>
    <?php if (!empty($all_users)): ?>
    <table class="user-table">
        <thead>
            <tr>
                <th>Username</th>
                <th>Nama Lengkap</th>
                <th>Email</th>
                <th>Role</th>
                <th>Tanggal Daftar</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($all_users as $user): ?>
            <tr>
                <td><?php echo htmlspecialchars($user['username']); ?></td>
                <td><?php echo htmlspecialchars($user['nama_lengkap']); ?></td>
                <td><?php echo htmlspecialchars($user['email']); ?></td>
                <td><?php echo ucfirst($user['role']); ?></td>
                <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                <td>
                    <button class="btn btn-small delete-user-btn" data-id="<?php echo $user['id']; ?>" data-name="<?php echo htmlspecialchars($user['nama_lengkap']); ?>">Hapus</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>Tidak ada user terdaftar.</p>
    <?php endif; ?>
</div>

<div id="orderManagement" class="tab-content">
    <h2>Manajemen Pesanan</h2>
    <?php if (!empty($all_orders)): ?>
    <table class="cart-table">
        <thead>
            <tr>
                <th>Kode Pesanan</th>
                <th>Pelanggan</th>
                <th>Total</th>
                <th>Status</th>
                <th>Tanggal</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($all_orders as $order): ?>
            <tr>
                <td><?php echo htmlspecialchars($order['order_code']); ?></td>
                <td><?php echo htmlspecialchars($order['nama_lengkap']); ?></td>
                <td>Rp <?php echo number_format($order['total_harga'],0,',','.'); ?></td>
                <td><?php echo ucfirst($order['status']); ?></td>
                <td><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></td>
                <td>
                    <button class="btn btn-small update-status-btn" data-id="<?php echo $order['id']; ?>" data-status="<?php echo $order['status']; ?>">Update Status</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>Tidak ada pesanan.</p>
    <?php endif; ?>
</div>

<footer>
    <div class="container">
        <p>&copy; 2026 ATK Online Store.</p>
    </div>
</footer>

<script src="js/script.js"></script>
</body>
</html>
