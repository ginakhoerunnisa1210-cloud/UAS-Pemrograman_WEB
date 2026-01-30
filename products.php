<?php
require_once 'config/database.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Proses tambah ke keranjang
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['product_id'])) {
    $product_id = (int)$_POST['product_id'];

    // Cek apakah produk sudah ada di keranjang
    $check_sql = "SELECT * FROM carts WHERE user_id=$user_id AND product_id=$product_id";
    $check_result = $conn->query($check_sql);

    if ($check_result->num_rows > 0) {
        // Jika ada, tambah quantity
        $conn->query("UPDATE carts SET quantity = quantity + 1 WHERE user_id=$user_id AND product_id=$product_id");
    } else {
        // Jika belum ada, insert baru
        $conn->query("INSERT INTO carts (user_id, product_id, quantity) VALUES ($user_id, $product_id, 1)");
    }

    // Redirect biar refresh halaman dan mencegah duplikat submit
    header("Location: products.php");
    exit();
}

// Ambil data produk
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$category = isset($_GET['category']) ? $conn->real_escape_string($_GET['category']) : '';

$sql = "SELECT * FROM products WHERE 1=1";

if (!empty($search)) {
    $sql .= " AND (nama_produk LIKE '%$search%' OR deskripsi LIKE '%$search%')";
}

if (!empty($category) && $category != 'all') {
    $sql .= " AND kategori = '$category'";
}

$sql .= " ORDER BY nama_produk ASC";
$result = $conn->query($sql);

// Ambil kategori unik untuk filter
$categories_result = $conn->query("SELECT DISTINCT kategori FROM products WHERE kategori IS NOT NULL");
$categories = [];
while ($row = $categories_result->fetch_assoc()) {
    $categories[] = $row['kategori'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Produk - ATK Online Store</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<header>
    <div class="container header-container">
        <div class="logo">ATK<span>Store</span></div>
        <nav>
            <ul>
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="products.php" class="active"><i class="fas fa-box"></i> Produk</a></li>
                <li><a href="cart.php"><i class="fas fa-shopping-cart"></i> Keranjang</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </div>
</header>

<div class="container">
    <h1 class="page-title">Daftar Produk ATK</h1>

    <!-- Filter -->
    <div class="welcome-section" style="margin-bottom: 30px;">
        <form method="GET">
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 250px;">
                    <input type="text" name="search" placeholder="Cari produk..." 
                           value="<?php echo htmlspecialchars($search); ?>" class="form-group">
                </div>

                <div>
                    <select name="category" class="form-group">
                        <option value="all">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>" 
                                <?php echo ($category == $cat) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <button type="submit" class="btn"><i class="fas fa-search"></i> Cari</button>
                    <a href="products.php" class="btn btn-secondary"><i class="fas fa-redo"></i> Reset</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Produk Grid -->
    <?php if ($result->num_rows > 0): ?>
        <div class="products-grid">
            <?php while ($product = $result->fetch_assoc()): ?>
                <div class="product-card">
                    <div class="product-image">
                        <?php if (!empty($product['gambar']) && file_exists('assets/images/' . $product['gambar'])): ?>
                            <img src="assets/images/<?php echo htmlspecialchars($product['gambar']); ?>" 
                                 alt="<?php echo htmlspecialchars($product['nama_produk']); ?>" 
                                 style="width:100%; height:100%; object-fit:cover;">
                        <?php else: ?>
                            <i class="fas fa-image"></i>
                        <?php endif; ?>
                    </div>

                    <div class="product-info">
                        <h3><?php echo htmlspecialchars($product['nama_produk']); ?></h3>
                        <p><?php echo htmlspecialchars(substr($product['deskripsi'], 0, 80)); ?>...</p>
                        <div class="product-price">
                            Rp <?php echo number_format($product['harga'], 0, ',', '.'); ?>
                        </div>
                        <div class="product-stock">
                            Stok: <?php echo $product['stok']; ?> | Kategori: <?php echo htmlspecialchars($product['kategori']); ?>
                        </div>

                        <div class="product-actions">
                            <!-- FORM TAMBAH KE KERANJANG -->
                            <form method="POST" action="">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <button type="submit" class="btn">
                                    <i class="fas fa-cart-plus"></i> Tambah
                                </button>
                            </form>
                            <a href="cart.php" class="btn btn-secondary">
                                <i class="fas fa-shopping-cart"></i> Beli
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="welcome-section" style="text-align:center;">
            <h3>Tidak ada produk ditemukan</h3>
            <p>Coba gunakan kata kunci lain.</p>
        </div>
    <?php endif; ?>
</div>

<footer>
    <div class="container">
        <p>&copy; 2026 ATK Online Store.</p>
    </div>
</footer>
</body>
</html>
