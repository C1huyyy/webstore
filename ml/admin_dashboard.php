<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

// Statistik Umum
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'user'"))['total'];
$total_admins = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'admin'"))['total'];
$total_products = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM products"))['total'];
$total_available = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE status = 'available'"))['total'];
$total_sold = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE status = 'sold'"))['total'];
$total_transactions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM transactions"))['total'];
$total_revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM transactions WHERE payment_status = 'completed'"))['total'] ?? 0;

// Data untuk charts
$products_by_rank = mysqli_query($conn, "SELECT rank_tier, COUNT(*) as total FROM products GROUP BY rank_tier ORDER BY total DESC LIMIT 5");
$monthly_transactions = mysqli_query($conn, "SELECT DATE_FORMAT(transaction_date, '%Y-%m') as month, COUNT(*) as total, SUM(amount) as revenue FROM transactions GROUP BY month ORDER BY month DESC LIMIT 6");

// User terbaru
$new_users = mysqli_query($conn, "SELECT * FROM users ORDER BY created_at DESC LIMIT 5");

// Produk terbaru
$new_products = mysqli_query($conn, "SELECT p.*, u.username FROM products p JOIN users u ON p.user_id = u.user_id ORDER BY p.created_at DESC LIMIT 5");

// Transaksi terbaru
$recent_transactions = mysqli_query($conn, "SELECT t.*, p.title, buyer.username as buyer, seller.username as seller 
          FROM transactions t 
          JOIN products p ON t.product_id = p.product_id 
          JOIN users buyer ON t.buyer_id = buyer.user_id 
          JOIN users seller ON t.seller_id = seller.user_id 
          ORDER BY t.transaction_date DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ML Account Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css"> 
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="admin-header">
        <div class="container">
            <h1><i class="bi bi-speedometer2"></i> Admin Dashboard</h1>
            <p class="mb-0">Selamat datang, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
        </div>
    </div>
    
    <div class="container">
        <!-- Statistik Cards -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stat-card card-users">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1">Total Users</h6>
                            <h2 class="mb-0"><?php echo $total_users; ?></h2>
                            <small>+<?php echo $total_admins; ?> Admin</small>
                        </div>
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card card-products">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1">Total Produk</h6>
                            <h2 class="mb-0"><?php echo $total_products; ?></h2>
                            <small><?php echo $total_available; ?> Tersedia | <?php echo $total_sold; ?> Terjual</small>
                        </div>
                        <i class="bi bi-box-seam-fill"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card card-transactions">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1">Transaksi</h6>
                            <h2 class="mb-0"><?php echo $total_transactions; ?></h2>
                            <small>Total Transaksi</small>
                        </div>
                        <i class="bi bi-receipt-cutoff"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card card-revenue">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1">Total Revenue</h6>
                            <h2 class="mb-0 small">Rp <?php echo number_format($total_revenue/1000, 0); ?>K</h2>
                            <small>Pendapatan Platform</small>
                        </div>
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts & Stats -->
        <div class="row mb-4">
            <div class="col-md-6 mb-3">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-bar-chart-fill"></i> Produk Berdasarkan Rank</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Jumlah</th>
                                    <th>Persentase</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($rank = mysqli_fetch_assoc($products_by_rank)): ?>
                                <tr>
                                    <td><span class="badge bg-primary"><?php echo $rank['rank_tier']; ?></span></td>
                                    <td><strong><?php echo $rank['total']; ?></strong></td>
                                    <td>
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar bg-success" style="width: <?php echo ($rank['total']/$total_products)*100; ?>%">
                                                <?php echo round(($rank['total']/$total_products)*100, 1); ?>%
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 mb-3">
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-graph-up"></i> Transaksi Bulanan</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Bulan</th>
                                    <th>Transaksi</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($month = mysqli_fetch_assoc($monthly_transactions)): ?>
                                <tr>
                                    <td><?php echo date('F Y', strtotime($month['month'] . '-01')); ?></td>
                                    <td><span class="badge bg-info"><?php echo $month['total']; ?></span></td>
                                    <td><strong class="text-success">Rp <?php echo number_format($month['revenue'], 0, ',', '.'); ?></strong></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs untuk Data Detail -->
        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#users-tab">
                    <i class="bi bi-people"></i> Manage Users
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#products-tab">
                    <i class="bi bi-box"></i> Manage Products
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#transactions-tab">
                    <i class="bi bi-receipt"></i> Transaksi Terbaru
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- Users Tab -->
            <div class="tab-pane fade show active" id="users-tab">
                <div class="card shadow">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-people"></i> Daftar User</h5>
                        <a href="admin_users.php" class="btn btn-sm btn-primary">
                            <i class="bi bi-eye"></i> Lihat Semua
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Username</th>
                                        <th>Nama Lengkap</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Terdaftar</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    mysqli_data_seek($new_users, 0);
                                    while ($user = mysqli_fetch_assoc($new_users)): 
                                    ?>
                                    <tr>
                                        <td><?php echo $user['user_id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <?php if ($user['role'] == 'admin'): ?>
                                                <span class="badge bg-danger">Admin</span>
                                            <?php else: ?>
                                                <span class="badge bg-primary">User</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <a href="admin_user_detail.php?id=<?php echo $user['user_id']; ?>" 
                                               class="btn btn-sm btn-info">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Products Tab -->
            <div class="tab-pane fade" id="products-tab">
                <div class="card shadow">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-box"></i> Daftar Produk</h5>
                        <a href="admin_products.php" class="btn btn-sm btn-primary">
                            <i class="bi bi-eye"></i> Lihat Semua
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Gambar</th>
                                        <th>Judul</th>
                                        <th>Penjual</th>
                                        <th>Rank</th>
                                        <th>Harga</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    mysqli_data_seek($new_products, 0);
                                    while ($product = mysqli_fetch_assoc($new_products)): 
                                    ?>
                                    <tr>
                                        <td><?php echo $product['product_id']; ?></td>
                                        <td>
                                            <?php if ($product['image']): ?>
                                                <img src="uploads/<?php echo $product['image']; ?>" 
                                                     style="width: 40px; height: 40px; object-fit: cover; border-radius: 5px;">
                                            <?php else: ?>
                                                <div class="bg-secondary" style="width: 40px; height: 40px; border-radius: 5px;"></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars(substr($product['title'], 0, 30)); ?>...</td>
                                        <td><?php echo htmlspecialchars($product['username']); ?></td>
                                        <td><span class="badge bg-primary"><?php echo $product['rank_tier']; ?></span></td>
                                        <td>Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></td>
                                        <td>
                                            <?php if ($product['status'] == 'available'): ?>
                                                <span class="badge bg-success">Tersedia</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Terjual</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="product_detail.php?id=<?php echo $product['product_id']; ?>" 
                                                   class="btn btn-info">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="admin_product_delete.php?id=<?php echo $product['product_id']; ?>" 
                                                   class="btn btn-danger"
                                                   onclick="return confirm('Yakin hapus produk ini?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Transactions Tab -->
            <div class="tab-pane fade" id="transactions-tab">
                <div class="card shadow">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-receipt"></i> Transaksi Terbaru</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Tanggal</th>
                                        <th>Produk</th>
                                        <th>Pembeli</th>
                                        <th>Penjual</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($trans = mysqli_fetch_assoc($recent_transactions)): ?>
                                    <tr>
                                        <td>#<?php echo $trans['transaction_id']; ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($trans['transaction_date'])); ?></td>
                                        <td><?php echo htmlspecialchars(substr($trans['title'], 0, 30)); ?>...</td>
                                        <td><?php echo htmlspecialchars($trans['buyer']); ?></td>
                                        <td><?php echo htmlspecialchars($trans['seller']); ?></td>
                                        <td><strong class="text-success">Rp <?php echo number_format($trans['amount'], 0, ',', '.'); ?></strong></td>
                                        <td>
                                            <?php if ($trans['payment_status'] == 'completed'): ?>
                                                <span class="badge bg-success">Selesai</span>
                                            <?php elseif ($trans['payment_status'] == 'pending'): ?>
                                                <span class="badge bg-warning">Pending</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Dibatalkan</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>