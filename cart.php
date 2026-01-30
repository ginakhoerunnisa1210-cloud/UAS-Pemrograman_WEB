<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Ambil data keranjang
function getCartItems($conn, $user_id) {
    $cart_sql = "SELECT c.id as cart_id, c.quantity, p.id as product_id, p.nama_produk, p.harga, p.stok 
                 FROM carts c 
                 JOIN products p ON c.product_id = p.id 
                 WHERE c.user_id = $user_id 
                 ORDER BY c.created_at DESC";
    $cart_result = $conn->query($cart_sql);
    
    $cart_items = [];
    $total_harga = 0;
    
    while ($item = $cart_result->fetch_assoc()) {
        $item['subtotal'] = $item['harga'] * $item['quantity'];
        $total_harga += $item['subtotal'];
        $cart_items[] = $item;
    }
    
    return ['items' => $cart_items, 'total' => $total_harga];
}

$cart_data = getCartItems($conn, $user_id);
$cart_items = $cart_data['items'];
$total_harga = $cart_data['total'];

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Keranjang - ATK Online Store</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #333;
            color: #fff;
            padding: 12px 20px;
            border-radius: 5px;
            display: none;
            z-index: 9999;
        }
        .toast.success { background: #28a745; }
        .toast.error { background: #dc3545; }
    </style>
</head>
<body>
<header>
    <div class="container header-container">
        <div class="logo">ATK<span>Store</span></div>
        <nav>
            <ul>
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="products.php"><i class="fas fa-box"></i> Produk</a></li>
                <li><a href="cart.php" class="active"><i class="fas fa-shopping-cart"></i> Keranjang</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </div>
</header>

<div class="container">
    <h1 class="page-title">Keranjang Belanja</h1>

    <?php if (empty($cart_items)): ?>
        <div class="welcome-section" style="text-align:center;">
            <h3>Keranjang belanja Anda kosong</h3>
            <a href="products.php" class="btn"><i class="fas fa-shopping-bag"></i> Belanja Sekarang</a>
        </div>
    <?php else: ?>
        <table class="cart-table" id="cart-table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Harga</th>
                    <th>Jumlah</th>
                    <th>Subtotal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cart_items as $item): ?>
                <tr data-cart-id="<?php echo $item['cart_id']; ?>">
                    <td><?php echo htmlspecialchars($item['nama_produk']); ?></td>
                    <td>Rp <?php echo number_format($item['harga'],0,',','.'); ?></td>
                    <td>
                        <input type="number" class="quantity-input" min="1" 
                               max="<?php echo $item['stok']; ?>" value="<?php echo $item['quantity']; ?>" 
                               style="width:60px;">
                    </td>
                    <td class="subtotal">Rp <?php echo number_format($item['subtotal'],0,',','.'); ?></td>
                    <td>
                        <button class="btn btn-danger remove-btn"><i class="fas fa-trash"></i> Hapus</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="cart-total" style="margin-top:15px;">
            <h3>Total: Rp <span id="total-harga"><?php echo number_format($total_harga,0,',','.'); ?></span></h3>
        </div>

        <div style="margin-top:20px;">
            <a href="checkout.php" class="btn btn-success"><i class="fas fa-credit-card"></i> Proses Checkout</a>
            <a href="products.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Lanjutkan Belanja</a>
        </div>
    <?php endif; ?>
</div>

<div class="toast" id="toast"></div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const toast = document.getElementById('toast');

    function showToast(message, type='success') {
        toast.textContent = message;
        toast.className = 'toast ' + type;
        toast.style.display = 'block';
        setTimeout(() => { toast.style.display = 'none'; }, 3000);
    }

    // Update quantity
    document.querySelectorAll('.quantity-input').forEach(input => {
        input.addEventListener('change', () => {
            const tr = input.closest('tr');
            const cartId = tr.dataset.cartId;
            let quantity = parseInt(input.value);

            if (quantity < 1) quantity = 1;
            input.value = quantity;

            fetch('cart_actions.php', {
                method: 'POST',
                headers: {'Content-Type':'application/x-www-form-urlencoded'},
                body: new URLSearchParams({
                    action: 'update_quantity',
                    cart_id: cartId,
                    quantity: quantity
                })
            }).then(res => res.json()).then(data => {
                if (data.success) {
                    // Update subtotal & total
                    tr.querySelector('.subtotal').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(data.new_subtotal);
                    document.getElementById('total-harga').textContent = new Intl.NumberFormat('id-ID').format(data.total || 0);
                    showToast(data.message, 'success');
                } else {
                    showToast(data.message, 'error');
                }
            });
        });
    });

    // Remove item
    document.querySelectorAll('.remove-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const tr = btn.closest('tr');
            const cartId = tr.dataset.cartId;

            fetch('cart_actions.php', {
                method: 'POST',
                headers: {'Content-Type':'application/x-www-form-urlencoded'},
                body: new URLSearchParams({
                    action: 'remove',
                    cart_id: cartId
                })
            }).then(res => res.json()).then(data => {
                if (data.success) {
                    tr.remove();
                    showToast(data.message, 'success');
                    // Recalculate total
                    let total = 0;
                    document.querySelectorAll('.subtotal').forEach(sub => {
                        total += parseInt(sub.textContent.replace(/\D/g,''));
                    });
                    document.getElementById('total-harga').textContent = new Intl.NumberFormat('id-ID').format(total);
                } else {
                    showToast(data.message, 'error');
                }
            });
        });
    });
});
</script>

</body>
</html>
