<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    exit();
}

$user_id = $_SESSION['user_id'];
$response = ['success'=>false,'message'=>''];

if ($_SERVER['REQUEST_METHOD']=='POST') {
    $action = $_POST['action'] ?? '';

    switch($action){
        case 'update_quantity':
            $cart_id = intval($_POST['cart_id']);
            $quantity = intval($_POST['quantity']);
            
            $cart_sql = "SELECT c.product_id, c.quantity, p.stok, p.harga FROM carts c 
                         JOIN products p ON c.product_id=p.id 
                         WHERE c.id=$cart_id AND c.user_id=$user_id";
            $cart_result = $conn->query($cart_sql);
            if($cart_result->num_rows==0){
                $response = ['success'=>false,'message'=>'Item tidak ditemukan'];
                break;
            }
            $cart_item = $cart_result->fetch_assoc();
            if($quantity > $cart_item['stok']){
                $quantity = $cart_item['stok'];
                $response = ['success'=>false,'message'=>'Stok tidak mencukupi. Stok tersedia: '.$cart_item['stok']];
                break;
            }
            if($quantity<1){
                $conn->query("DELETE FROM carts WHERE id=$cart_id AND user_id=$user_id");
                $response = ['success'=>true,'message'=>'Produk dihapus dari keranjang'];
            } else {
                $conn->query("UPDATE carts SET quantity=$quantity WHERE id=$cart_id AND user_id=$user_id");
                $response = ['success'=>true,'message'=>'Jumlah produk berhasil diupdate'];
            }
            break;

        case 'remove':
            $cart_id = intval($_POST['cart_id']);
            if($conn->query("DELETE FROM carts WHERE id=$cart_id AND user_id=$user_id")){
                $response = ['success'=>true,'message'=>'Produk berhasil dihapus'];
            } else {
                $response = ['success'=>false,'message'=>'Gagal menghapus produk'];
            }
            break;

        default:
            $response = ['success'=>false,'message'=>'Aksi tidak valid'];
    }

    // Hitung total terbaru
    $total = 0;
    $cart_sql = "SELECT c.quantity, p.harga FROM carts c JOIN products p ON c.product_id=p.id WHERE c.user_id=$user_id";
    $res = $conn->query($cart_sql);
    while($row=$res->fetch_assoc()){
        $total += $row['quantity']*$row['harga'];
    }
    $response['total'] = $total;
    $response['new_subtotal'] = $cart_item['harga']*$quantity ?? 0;

    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}
