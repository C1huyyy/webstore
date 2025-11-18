<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$product_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Ambil data produk untuk hapus gambar
$query = "SELECT * FROM products WHERE product_id = '$product_id' AND user_id = '$user_id'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) > 0) {
    $product = mysqli_fetch_assoc($result);
    
    // Hapus gambar jika ada
    if ($product['image'] && file_exists('uploads/' . $product['image'])) {
        unlink('uploads/' . $product['image']);
    }
    
    // Hapus produk dari database
    $delete_query = "DELETE FROM products WHERE product_id = '$product_id' AND user_id = '$user_id'";
    
    if (mysqli_query($conn, $delete_query)) {
        $_SESSION['message'] = 'Produk berhasil dihapus!';
    } else {
        $_SESSION['error'] = 'Gagal menghapus produk!';
    }
}

redirect('my_products.php');
?>