<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$user_id = (int)$_GET['id'];

// Get user data
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = '$user_id'");
if (mysqli_num_rows($user_query) == 0) {
    redirect('admin_users.php');
}
$user = mysqli_fetch_assoc($user_query);

// Statistics
$stats = [
    'products' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE user_id = '$user_id'"))['total'],
    'available' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE user_id = '$user_id' AND status = 'available'"))['total'],
    'sold' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE user_id = '$user_id' AND status = 'sold'"))['total'],
    'purchases' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM transactions WHERE buyer_id = '$user_id'"))['total'],
    'sales' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM transactions WHERE seller_id = '$user_id'"))['total'],
    'revenue' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM transactions WHERE seller_id = '$user_id' AND payment_status = 'completed'"))['total'] ?? 0,
    'spending' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM transactions WHERE buyer_id = '$user_id' AND payment_status = 'completed'"))['total'] ?? 0,
];

// User products
$products = mysqli_query($conn, "SELECT * FROM products WHERE user_id = '$user_id' ORDER BY created_at DESC LIMIT 5");

// User transactions
$transactions = mysqli_query($conn, "SELECT t.*, p.title, 
                              CASE 
                                WHEN t.buyer_id = '$user_id' THEN 'buy'
                                ELSE 'sell'
                              END as type
                              FROM transactions t 
                              JOIN products p ON t.product_id = p.product_id
                              WHERE t.buyer_id = '$user_id' OR t.seller_id = '$user_id'
                              ORDER BY t.transaction_date DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail User - <?php echo htmlspecialchars($user['username']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="admin_dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="admin_users.php">Users</a></li>
                <li class="breadcrumb-item active">Detail User</li>
            </ol>
        </nav>

        <!-- User Profile Header -->
        <div class="card mb-4 shadow">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-2 text-center">
                        <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" 
                             style="width: 100px; height: 100px;">
                            <i class="bi bi-person-fill" style="font-size: 3rem;"></i>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <h2><?php echo htmlspecialchars($user['full_name']); ?>
                            <?php if ($user['role'] == 'admin'): ?>
                                <span class="badge bg-danger">Admin</span>
                            <?php else: ?>
                                <span class="badge bg-primary">User</span>
                            <?php endif; ?>
                        </h2>
                        <p class="text-muted mb-2">@<?php echo htmlspecialchars($user['username']); ?></p>
                        <p class="mb-1"><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></p>
                        <p class="mb-1"><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($user['phone']); ?></p>
                        <p class="mb-0"><i class="bi bi-calendar"></i> Bergabung sejak <?php echo date('d F Y', strtotime($user['created_at'])); ?></p>
                    </div>
                    <div class="col-md-3 text-end">
                        <?php if ($user_id != $_SESSION['user_id']): ?>
                            <div class="btn-group-vertical w-100 gap-2">
                                <a href="admin_users.php?change_role=<?php echo $user_id; ?>&role=<?php echo $user['role'] == 'admin' ? 'user' : 'admin'; ?>" 
                                   class="btn btn-warning">
                                    <i class="bi bi-arrow-repeat"></i> Ubah ke <?php echo $user['role'] == 'admin' ? 'User' : 'Admin'; ?>
                                </a>
                                <a href="admin_users.php?delete=<?php echo $user_id; ?>" 
                                   class="btn btn-danger"
                                   onclick="return confirm('Yakin hapus user ini?')">
                                    <i class="bi bi-trash"></i> Hapus User
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h6>Total Produk</h6>
                        <h3><?php echo $stats['products']; ?></h3>
                        <small><?php echo $stats['available']; ?> tersedia | <?php echo $stats['sold']; ?> terjual</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h6>Total Penjualan</h6>
                        <h3><?php echo $stats['sales']; ?></h3>
                        <small>Transaksi penjualan</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h6>Total Pembelian</h6>
                        <h3><?php echo $stats['purchases']; ?></h3>
                        <small>Transaksi pembelian</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-warning text-dark">
                    <div class="card-body">
                        <h6>Revenue</h6>
                        <h3 class="small">Rp <?php echo number_format($stats['revenue'], 0, ',', '.'); ?></h3>
                        <small>Total pendapatan</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#products-tab">
                    <i class="bi bi-box"></i> Produk (<?php echo $stats['products']; ?>)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#transactions-tab">
                    <i class="bi bi-receipt"></i> Transaksi
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- Products Tab -->
            <div class="tab-pane fade show active" id="products-tab">
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Gambar</th>
                                        <th>Judul</th>
                                        <th>Rank</th>
                                        <th>Harga</th>
                                        <th>Status</th>
                                        <th>Tanggal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($prod = mysqli_fetch_assoc($products)): ?>
                                    <tr>
                                        <td>
                                            <?php if ($prod['image']): ?>
                                                <img src="uploads/<?php echo $prod['image']; ?>" 
                                                     style="width: 50px; height: 50px; object-fit: cover; border-radius: 5px;">
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($prod['title']); ?></td>
                                        <td><span class="badge bg-primary"><?php echo $prod['rank_tier']; ?></span></td>
                                        <td>Rp <?php echo number_format($prod['price'], 0, ',', '.'); ?></td>
                                        <td>
                                            <?php if ($prod['status'] == 'available'): ?>
                                                <span class="badge bg-success">Tersedia</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Terjual</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($prod['created_at'])); ?></td>
                                        <td>
                                            <a href="product_detail.php?id=<?php echo $prod['product_id']; ?>" 
                                               class="btn btn-sm btn-info">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                    
                                    <?php if (mysqli_num_rows($products) == 0): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-3">Tidak ada produk</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Transactions Tab -->
            <div class="tab-pane fade" id="transactions-tab">
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Tanggal</th>
                                        <th>Produk</th>
                                        <th>Tipe</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($trans = mysqli_fetch_assoc($transactions)): ?>
                                    <tr>
                                        <td>#<?php echo $trans['transaction_id']; ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($trans['transaction_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($trans['title']); ?></td>
                                        <td>
                                            <?php if ($trans['type'] == 'buy'): ?>
                                                <span class="badge bg-info">Pembelian</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Penjualan</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>Rp <?php echo number_format($trans['amount'], 0, ',', '.'); ?></td>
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
                                    
                                    <?php if (mysqli_num_rows($transactions) == 0): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-3">Tidak ada transaksi</td>
                                    </tr>
                                    <?php endif; ?>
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