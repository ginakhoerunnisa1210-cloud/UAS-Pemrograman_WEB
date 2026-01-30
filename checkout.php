<?php
require_once 'config/database.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Ambil data user
$user_sql = "SELECT * FROM users WHERE id = $user_id";
$user_result = $conn->query($user_sql);
$user = $user_result->fetch_assoc();

// Ambil data keranjang user
$cart_sql = "SELECT c.id as cart_id, c.quantity, p.id as product_id, p.nama_produk, p.harga, p.stok 
             FROM carts c 
             JOIN products p ON c.product_id = p.id 
             WHERE c.user_id = $user_id";
$cart_result = $conn->query($cart_sql);

$cart_items = [];
$total_harga = 0;

while ($item = $cart_result->fetch_assoc()) {
    // Cek stok
    if ($item['quantity'] > $item['stok']) {
        $error = "Stok untuk produk '{$item['nama_produk']}' tidak mencukupi. Stok tersedia: {$item['stok']}";
        header('Location: cart.php?error=' . urlencode($error));
        exit();
    }
    
    $subtotal = $item['harga'] * $item['quantity'];
    $total_harga += $subtotal;
    $cart_items[] = $item;
}

// Proses checkout jika form dikirim
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_checkout'])) {
    $metode_pembayaran = $conn->real_escape_string($_POST['metode_pembayaran']);
    $alamat_pengiriman = $conn->real_escape_string($_POST['alamat_pengiriman']);
    
    // Generate order code
    $order_code = 'ORD' . date('Ymd') . strtoupper(substr(uniqid(), 7, 6));
    
    // Mulai transaksi
    $conn->begin_transaction();
    
    try {
        // Insert ke tabel orders
        $order_sql = "INSERT INTO orders (order_code, user_id, total_harga, metode_pembayaran, alamat_pengiriman) 
                      VALUES ('$order_code', $user_id, $total_harga, '$metode_pembayaran', '$alamat_pengiriman')";
        $conn->query($order_sql);
        $order_id = $conn->insert_id;
        
        // Insert ke tabel order_details dan update stok
        foreach ($cart_items as $item) {
            $subtotal = $item['harga'] * $item['quantity'];
            
            $detail_sql = "INSERT INTO order_details (order_id, product_id, quantity, harga_satuan, subtotal) 
                           VALUES ($order_id, {$item['product_id']}, {$item['quantity']}, {$item['harga']}, $subtotal)";
            $conn->query($detail_sql);
            
            // Update stok produk
            $update_stock_sql = "UPDATE products SET stok = stok - {$item['quantity']} WHERE id = {$item['product_id']}";
            $conn->query($update_stock_sql);
        }
        
        // Hapus semua item dari keranjang user
        $clear_cart_sql = "DELETE FROM carts WHERE user_id = $user_id";
        $conn->query($clear_cart_sql);
        
        // Commit transaksi
        $conn->commit();
        
        // Redirect ke dashboard dengan pesan sukses
        $_SESSION['checkout_success'] = true;
        $_SESSION['order_code'] = $order_code;
        header('Location: dashboard.php');
        exit();
        
    } catch (Exception $e) {
        // Rollback transaksi jika ada error
        $conn->rollback();
        $error = "Terjadi kesalahan saat memproses pesanan: " . $e->getMessage();
    }
}

// Jika keranjang kosong, redirect ke halaman keranjang
if (empty($cart_items)) {
    header('Location: cart.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - ATK Online Store</title>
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
                    <li><a href="products.php"><i class="fas fa-box"></i> Produk</a></li>
                    <li><a href="cart.php"><i class="fas fa-shopping-cart"></i> Keranjang</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>
    
    <div class="container">
        <h1 class="page-title">Checkout</h1>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="checkout-container">
            <div>
                <div class="welcome-section">
                    <h2>Informasi Pengiriman</h2>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="nama_lengkap">Nama Lengkap</label>
                            <input type="text" id="nama_lengkap" value="<?php echo htmlspecialchars($user['nama_lengkap']); ?>" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label for="alamat_pengiriman">Alamat Pengiriman *</label>
                            <textarea id="alamat_pengiriman" name="alamat_pengiriman" rows="4" required><?php 
                                echo htmlspecialchars($user['alamat'] ?? ''); 
                            ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="metode_pembayaran">Metode Pembayaran *</label>
                            <select id="metode_pembayaran" name="metode_pembayaran" required>
                                <option value="">Pilih metode pembayaran</option>
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="E-Wallet">E-Wallet (Dana, OVO, Gopay)</option>
                                <option value="COD">COD (Bayar di Tempat)</option>
                                <option value="Kartu Kredit">Kartu Kredit</option>
                            </select>
                        </div>
                        
                        <div style="margin-top: 30px;">
                            <button type="submit" name="process_checkout" class="btn btn-success btn-block">
                                <i class="fas fa-check-circle"></i> Konfirmasi Pembayaran
                            </button>
                            <a href="cart.php" class="btn btn-secondary" style="margin-top: 10px; display: inline-block;">
                                <i class="fas fa-arrow-left"></i> Kembali ke Keranjang
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <div>
                <div class="checkout-summary">
                    <h3>Ringkasan Pesanan</h3>
                    
                    <?php foreach ($cart_items as $item): ?>
                    <?php $subtotal = $item['harga'] * $item['quantity']; ?>
                    <div class="summary-item">
                        <div>
                            <strong><?php echo htmlspecialchars($item['nama_produk']); ?></strong>
                            <div style="font-size: 0.9rem; color: #7f8c8d;">
                                <?php echo $item['quantity']; ?> x Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div>Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></div>
                    </div>
                    <?php endforeach; ?>
                    
                    <div class="summary-item summary-total">
                        <div>Total</div>
                        <div>Rp <?php echo number_format($total_harga, 0, ',', '.'); ?></div>
                    </div>
                    
                    <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
                        <p><strong>Catatan:</strong></p>
                        <p style="font-size: 0.9rem; color: #7f8c8d;">
                            Pesanan akan diproses dalam 1x24 jam setelah pembayaran dikonfirmasi.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <footer>
        <div class="container">
            <p>&copy; 2026 ATK Online Store.</p>
        </div>
    </footer>
    
    <script src="js/script.js"></script>
</body>
</html>