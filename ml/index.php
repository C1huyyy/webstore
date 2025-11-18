<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

// Ambil semua produk yang available
$query = "SELECT p.*, u.username, u.full_name 
          FROM products p 
          JOIN users u ON p.user_id = u.user_id 
          WHERE p.status = 'available' 
          ORDER BY p.created_at DESC";
$products = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ML Account Store - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2><i class="bi bi-shop"></i> Akun Mobile Legends Tersedia</h2>
                        <p class="text-muted3">Temukan akun ML impianmu</p>
                    </div>
                    <a href="product_create.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Jual Akun
                    </a>
                </div>
            </div>
        </div>

        <div class="row">
            <?php while ($product = mysqli_fetch_assoc($products)): ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100 shadow-sm">
                    <?php if ($product['image']): ?>
                        <img src="uploads/<?php echo $product['image']; ?>" class="card-img-top" style="height: 200px; object-fit: cover;">
                    <?php else: ?>
                        <div class="bg-secondary text-white d-flex align-items-center justify-content-center" style="height: 200px;">
                            <i class="bi bi-image" style="font-size: 3rem;"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($product['title']); ?></h5>
                        <p class="card-text small"><?php echo substr(htmlspecialchars($product['description']), 0, 80); ?>...</p>
                        
                        <div class="mb-2">
                            <span class="badge bg-primary"><?php echo $product['rank_tier']; ?></span>
                            <span class="badge bg-success"><?php echo $product['total_hero']; ?> Hero</span>
                            <span class="badge bg-info"><?php echo $product['total_skin']; ?> Skin</span>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <strong class="text-primary fs-5">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></strong>
                            <small class="text-muted3">WR: <?php echo $product['winrate']; ?>%</small>
                        </div>
                        
                        <small class=" d-block mt-2">
                            <i class="bi bi-person"></i> <?php echo htmlspecialchars($product['full_name']); ?>
                        </small>
                    </div>
                    
                    <div class="card-footer">
                        <a href="product_detail.php?id=<?php echo $product['product_id']; ?>" class="btn btn-sm btn-outline-primary w-100">
                            <i class="bi bi-eye"></i> Lihat Detail
                        </a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
            
            <?php if (mysqli_num_rows($products) == 0): ?>
            <div class="col-12">
                <div class="alert alert-info text-center">
                    <i class="bi bi-info-circle"></i> Belum ada akun yang dijual saat ini.
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>