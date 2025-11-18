<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$product_id = (int)$_GET['id'];

// Ambil data produk untuk hapus gambar
$query = "SELECT * FROM products WHERE product_id = '$product_id'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) > 0) {
    $product = mysqli_fetch_assoc($result);
    
    // Hapus gambar jika ada
    if ($product['image'] && file_exists('uploads/' . $product['image'])) {
        unlink('uploads/' . $product['image']);
    }
    
    // Hapus produk dari database
    $delete_query = "DELETE FROM products WHERE product_id = '$product_id'";
    
    if (mysqli_query($conn, $delete_query)) {
        $_SESSION['success'] = 'Produk berhasil dihapus oleh admin!';
    } else {
        $_SESSION['error'] = 'Gagal menghapus produk!';
    }
}

// Redirect kembali
if (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'admin_products.php') !== false) {
    redirect('admin_products.php');
} else {
    redirect('admin_dashboard.php');
}
?>