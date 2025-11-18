<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Ambil transaksi sebagai pembeli
$query_buy = "SELECT t.*, p.title, p.rank_tier, p.image, u.full_name as seller_name, u.phone as seller_phone
              FROM transactions t
              JOIN products p ON t.product_id = p.product_id
              JOIN users u ON t.seller_id = u.user_id
              WHERE t.buyer_id = '$user_id'
              ORDER BY t.transaction_date DESC";
$purchases = mysqli_query($conn, $query_buy);

// Ambil transaksi sebagai penjual
$query_sell = "SELECT t.*, p.title, p.rank_tier, p.image, u.full_name as buyer_name, u.phone as buyer_phone
               FROM transactions t
               JOIN products p ON t.product_id = p.product_id
               JOIN users u ON t.buyer_id = u.user_id
               WHERE t.seller_id = '$user_id'
               ORDER BY t.transaction_date DESC";
$sales = mysqli_query($conn, $query_sell);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Saya - ML Account Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-4">
        <h2><i class="bi bi-receipt"></i> Riwayat Transaksi</h2>
        <p class="text-muted3">Kelola pembelian dan penjualan Anda</p>
        
        <!-- Tab Navigation -->
        <ul class="nav nav-tabs mb-4" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#purchases" type="button">
                    <i class="bi bi-cart"></i> Pembelian Saya
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#sales" type="button">
                    <i class="bi bi-cash-stack"></i> Penjualan Saya
                </button>
            </li>
        </ul>
        
        <!-- Tab Content -->
        <div class="tab-content">
            <!-- Pembelian Tab -->
            <div class="tab-pane fade show active" id="purchases">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Tanggal</th>
                                <th>Produk</th>
                                <th>Penjual</th>
                                <th>Harga</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($purchase = mysqli_fetch_assoc($purchases)): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($purchase['transaction_date'])); ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if ($purchase['image']): ?>
                                            <img src="uploads/<?php echo $purchase['image']; ?>" 
                                                 style="width: 50px; height: 50px; object-fit: cover; border-radius: 5px;" class="me-2">
                                        <?php endif; ?>
                                        <div>
                                            <strong><?php echo htmlspecialchars($purchase['title']); ?></strong><br>
                                            <small class="text-muted"><?php echo $purchase['rank_tier']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($purchase['seller_name']); ?><br>
                                    <small class="text-muted"><i class="bi bi-telephone"></i> <?php echo $purchase['seller_phone']; ?></small>
                                </td>
                                <td>Rp <?php echo number_format($purchase['amount'], 0, ',', '.'); ?></td>
                                <td>
                                    <?php if ($purchase['payment_status'] == 'completed'): ?>
                                        <span class="badge bg-success">Selesai</span>
                                    <?php elseif ($purchase['payment_status'] == 'pending'): ?>
                                        <span class="badge bg-warning">Pending</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Dibatalkan</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="product_detail.php?id=<?php echo $purchase['product_id']; ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            
                            <?php if (mysqli_num_rows($purchases) == 0): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                    <p class="text-muted mt-2">Belum ada transaksi pembelian</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Penjualan Tab -->
            <div class="tab-pane fade" id="sales">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Tanggal</th>
                                <th>Produk</th>
                                <th>Pembeli</th>
                                <th>Harga</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($sale = mysqli_fetch_assoc($sales)): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($sale['transaction_date'])); ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if ($sale['image']): ?>
                                            <img src="uploads/<?php echo $sale['image']; ?>" 
                                                 style="width: 50px; height: 50px; object-fit: cover; border-radius: 5px;" class="me-2">
                                        <?php endif; ?>
                                        <div>
                                            <strong><?php echo htmlspecialchars($sale['title']); ?></strong><br>
                                            <small class="text-muted"><?php echo $sale['rank_tier']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($sale['buyer_name']); ?><br>
                                    <small class="text-muted"><i class="bi bi-telephone"></i> <?php echo $sale['buyer_phone']; ?></small>
                                </td>
                                <td class="text-success fw-bold">Rp <?php echo number_format($sale['amount'], 0, ',', '.'); ?></td>
                                <td>
                                    <?php if ($sale['payment_status'] == 'completed'): ?>
                                        <span class="badge bg-success">Selesai</span>
                                    <?php elseif ($sale['payment_status'] == 'pending'): ?>
                                        <span class="badge bg-warning">Pending</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Dibatalkan</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="product_detail.php?id=<?php echo $sale['product_id']; ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            
                            <?php if (mysqli_num_rows($sales) == 0): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                    <p class="text-muted mt-2">Belum ada transaksi penjualan</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>