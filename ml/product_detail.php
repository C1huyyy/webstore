<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$product_id = (int)$_GET['id'];

// Ambil data produk dengan info seller
$query = "SELECT p.*, u.username, u.full_name, u.phone, u.email 
          FROM products p 
          JOIN users u ON p.user_id = u.user_id 
          WHERE p.product_id = '$product_id'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    redirect('index.php');
}

$product = mysqli_fetch_assoc($result);
$is_owner = ($product['user_id'] == $_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['title']); ?> - ML Account Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
    
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active">Detail Produk</li>
            </ol>
        </nav>

        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <?php if ($product['image']): ?>
                        <img src="uploads/<?php echo $product['image']; ?>" class="card-img-top">
                    <?php else: ?>
                        <div class="text-muted4 bg-secondary text-white d-flex align-items-center justify-content-center" style="height: 400px;">
                            <i class="bi bi-image" style="font-size: 5rem;"></i>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h2 class="card-title"><?php echo htmlspecialchars($product['title']); ?></h2>
                        
                        <div class="mb-3">
                            <?php if ($product['status'] == 'available'): ?>
                                <span class="badge bg-success fs-6">
                                    <i class="bi bi-check-circle"></i> Tersedia
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger fs-6">
                                    <i class="bi bi-x-circle"></i> Terjual
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <h3 class="text-primary mb-3">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></h3>
                        
                        <hr>
                        
                        <h5>Spesifikasi Akun</h5>
                        <table class="table1 table-borderless">
                            <tr>
                                <td width="40%"><i class="bi bi-trophy"></i> Rank/Tier</td>
                                <td><strong><?php echo $product['rank_tier']; ?></strong></td>
                            </tr>
                            <tr>
                                <td><i class="bi bi-people"></i> Total Hero</td>
                                <td><strong><?php echo $product['total_hero']; ?></strong></td>
                            </tr>
                            <tr>
                                <td><i class="bi bi-stars"></i> Total Skin</td>
                                <td><strong><?php echo $product['total_skin']; ?></strong></td>
                            </tr>
                            <tr>
                                <td><i class="bi bi-graph-up"></i> Winrate</td>
                                <td><strong><?php echo $product['winrate']; ?>%</strong></td>
                            </tr>
                        </table>
                        
                        <hr>
                        
                        <h5>Deskripsi</h5>
                        <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                        
                        <hr>
                        
                        <h5>Info Penjual</h5>
                        <p>
                            <i class="bi bi-person"></i> <strong><?php echo htmlspecialchars($product['full_name']); ?></strong><br>
                            <i class="bi bi-telephone"></i> <?php echo htmlspecialchars($product['phone']); ?><br>
                            <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($product['email']); ?>
                        </p>
                        
                        <hr>
                        
                        <?php if ($is_owner): ?>
                            <div class="d-grid gap-2">
                                <a href="product_edit.php?id=<?php echo $product['product_id']; ?>" 
                                   class="btn btn-warning btn-lg">
                                    <i class="bi bi-pencil"></i> Edit Produk
                                </a>
                            </div>
                        <?php else: ?>
                            <?php if ($product['status'] == 'available'): ?>
                                <div class="d-grid gap-2">
                                    <a href="transaction_create.php?product_id=<?php echo $product['product_id']; ?>" 
                                       class="btn btn-primary btn-lg">
                                        <i class="bi bi-cart-check"></i> Beli Sekarang
                                    </a>
                                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $product['phone']); ?>?text=Halo, saya tertarik dengan akun ML: <?php echo urlencode($product['title']); ?>" 
                                       class="btn btn-success btn-lg" target="_blank">
                                        <i class="bi bi-whatsapp"></i> Hubungi Penjual
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-warning">
                                    <i class="bi bi-info-circle"></i> Akun ini sudah terjual
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>