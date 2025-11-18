<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$product_id = (int)$_GET['product_id'];
$buyer_id = $_SESSION['user_id'];

// Ambil data produk
$query = "SELECT * FROM products WHERE product_id = '$product_id' AND status = 'available'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    redirect('index.php');
}

$product = mysqli_fetch_assoc($result);

// Cek jangan beli produk sendiri
if ($product['user_id'] == $buyer_id) {
    $_SESSION['error'] = 'Anda tidak bisa membeli produk sendiri!';
    redirect('product_detail.php?id=' . $product_id);
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $seller_id = $product['user_id'];
    $amount = $product['price'];
    
    // Mulai transaction
    mysqli_begin_transaction($conn);
    
    try {
        // Insert transaksi
        $query = "INSERT INTO transactions (product_id, buyer_id, seller_id, amount, payment_status) 
                  VALUES ('$product_id', '$buyer_id', '$seller_id', '$amount', 'completed')";
        mysqli_query($conn, $query);
        
        // Update status produk jadi sold
        $update = "UPDATE products SET status = 'sold' WHERE product_id = '$product_id'";
        mysqli_query($conn, $update);
        
        // Commit transaction
        mysqli_commit($conn);
        
        $success = 'Pembelian berhasil! Silakan hubungi penjual untuk detail login akun.';
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error = 'Transaksi gagal: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pembelian - ML Account Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4><i class="bi bi-cart-check"></i> Konfirmasi Pembelian</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <?php echo $success; ?>
                            </div>
                            <div class="d-grid gap-2">
                                <a href="my_transactions.php" class="btn btn-primary">
                                    <i class="bi bi-receipt"></i> Lihat Transaksi Saya
                                </a>
                                <a href="index.php" class="btn btn-secondary">
                                    <i class="bi bi-house"></i> Kembali ke Home
                                </a>
                            </div>
                        <?php else: ?>
                            <h5 class="mb-3">Detail Pembelian</h5>
                            
                            <table class="table table-borderless">
                                <tr>
                                    <td width="40%">Produk</td>
                                    <td><strong><?php echo htmlspecialchars($product['title']); ?></strong></td>
                                </tr>
                                <tr>
                                    <td>Rank</td>
                                    <td><?php echo $product['rank_tier']; ?></td>
                                </tr>
                                <tr>
                                    <td>Hero / Skin</td>
                                    <td><?php echo $product['total_hero']; ?> / <?php echo $product['total_skin']; ?></td>
                                </tr>
                                <tr>
                                    <td>Harga</td>
                                    <td class="text-primary fs-5"><strong>Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></strong></td>
                                </tr>
                            </table>
                            
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i> 
                                Dengan melakukan pembelian, Anda setuju bahwa transaksi ini bersifat final dan tidak dapat dibatalkan.
                            </div>
                            
                            <form method="POST">
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="bi bi-check-circle"></i> Konfirmasi Pembelian
                                    </button>
                                    <a href="product_detail.php?id=<?php echo $product_id; ?>" class="btn btn-secondary">
                                        <i class="bi bi-x-circle"></i> Batal
                                    </a>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>