<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Ambil data user
$query = "SELECT * FROM users WHERE user_id = '$user_id'";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

// Hitung statistik user
$stats_products = mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE user_id = '$user_id'");
$total_products = mysqli_fetch_assoc($stats_products)['total'];

$stats_sold = mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE user_id = '$user_id' AND status = 'sold'");
$total_sold = mysqli_fetch_assoc($stats_sold)['total'];

$stats_purchases = mysqli_query($conn, "SELECT COUNT(*) as total FROM transactions WHERE buyer_id = '$user_id'");
$total_purchases = mysqli_fetch_assoc($stats_purchases)['total'];

$stats_sales = mysqli_query($conn, "SELECT COUNT(*) as total FROM transactions WHERE seller_id = '$user_id'");
$total_sales = mysqli_fetch_assoc($stats_sales)['total'];

$stats_revenue = mysqli_query($conn, "SELECT SUM(amount) as total FROM transactions WHERE seller_id = '$user_id' AND payment_status = 'completed'");
$total_revenue = mysqli_fetch_assoc($stats_revenue)['total'] ?? 0;

$error = '';
$success = '';

// Update profil
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    
    $update_query = "UPDATE users SET 
                     email = '$email',
                     full_name = '$full_name',
                     phone = '$phone'
                     WHERE user_id = '$user_id'";
    
    if (mysqli_query($conn, $update_query)) {
        $_SESSION['full_name'] = $full_name;
        $success = 'Profil berhasil diupdate!';
        // Refresh data
        $result = mysqli_query($conn, "SELECT * FROM users WHERE user_id = '$user_id'");
        $user = mysqli_fetch_assoc($result);
    } else {
        $error = 'Gagal mengupdate profil: ' . mysqli_error($conn);
    }
}

// Ganti password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $old_password = MD5($_POST['old_password']);
    $new_password = MD5($_POST['new_password']);
    $confirm_password = MD5($_POST['confirm_password']);
    
    if ($old_password != $user['password']) {
        $error = 'Password lama tidak sesuai!';
    } elseif ($new_password != $confirm_password) {
        $error = 'Password baru dan konfirmasi tidak cocok!';
    } else {
        $update_pass = "UPDATE users SET password = '$new_password' WHERE user_id = '$user_id'";
        if (mysqli_query($conn, $update_pass)) {
            $success = 'Password berhasil diubah!';
            $user['password'] = $new_password;
        } else {
            $error = 'Gagal mengubah password!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - ML Account Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-4">
        <!-- Profile Header -->
        <div class="profile-header text-center">
            <div class="mb-3">
                <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center" 
                     style="width: 100px; height: 100px;">
                    <i class="bi bi-person-circle text-primary" style="font-size: 5rem;"></i>
                </div>
            </div>
            <h2><?php echo htmlspecialchars($user['full_name']); ?></h2>
            <p class="mb-1">@<?php echo htmlspecialchars($user['username']); ?></p>
            <span class="badge bg-light text-dark">
                <?php echo $user['role'] == 'admin' ? 'Administrator' : 'Member'; ?>
            </span>
            <p class="mt-2 mb-0">
                <i class="bi bi-calendar"></i> Bergabung sejak <?php echo date('d F Y', strtotime($user['created_at'])); ?>
            </p>
        </div>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted3 mb-1">Total Produk</h6>
                                <h3 class="mb-0"><?php echo $total_products; ?></h3>
                            </div>
                            <i class="bi bi-bag-fill text-primary" style="font-size: 2.5rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted3 mb-1">Terjual</h6>
                                <h3 class="mb-0"><?php echo $total_sold; ?></h3>
                            </div>
                            <i class="bi bi-check-circle-fill text-success" style="font-size: 2.5rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted3 mb-1">Pembelian</h6>
                                <h3 class="mb-0"><?php echo $total_purchases; ?></h3>
                            </div>
                            <i class="bi bi-cart-fill text-info" style="font-size: 2.5rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted3 mb-1">Pendapatan</h6>
                                <h3 class="mb-0 small">Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></h3>
                            </div>
                            <i class="bi bi-cash-stack text-warning" style="font-size: 2.5rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Tabs -->
        <ul class="nav nav-tabs mb-4" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#profile-info" type="button">
                    <i class="bi bi-person"></i> Informasi Profil
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#change-password" type="button">
                    <i class="bi bi-shield-lock"></i> Ganti Password
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#activity" type="button">
                    <i class="bi bi-clock-history"></i> Aktivitas Terakhir
                </button>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content">
            <!-- Informasi Profil -->
            <div class="tab-pane fade show active" id="profile-info">
                <div class="row">
                    <div class="col-md-8">
                        <div class="card shadow-sm">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-pencil-square"></i> Edit Profil</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Username</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                        <small class="text-muted">Username tidak dapat diubah</small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Email *</label>
                                        <input type="email" name="email" class="form-control" 
                                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Nama Lengkap *</label>
                                        <input type="text" name="full_name" class="form-control" 
                                               value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">No. Telepon</label>
                                        <input type="text" name="phone" class="form-control" 
                                               value="<?php echo htmlspecialchars($user['phone']); ?>">
                                    </div>
                                    <button type="submit" name="update_profile" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Simpan Perubahan
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card shadow-sm">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Info Akun</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-borderless mb-0">
                                    <tr>
                                        <td><i class="bi bi-person-badge"></i> Role</td>
                                        <td><strong><?php echo ucfirst($user['role']); ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td><i class="bi bi-calendar-check"></i> Terdaftar</td>
                                        <td><strong><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td><i class="bi bi-envelope"></i> Email</td>
                                        <td><small><?php echo htmlspecialchars($user['email']); ?></small></td>
                                    </tr>
                                    <tr>
                                        <td><i class="bi bi-telephone"></i> Phone</td>
                                        <td><small><?php echo htmlspecialchars($user['phone']); ?></small></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ganti Password -->
            <div class="tab-pane fade" id="change-password">
                <div class="row justify-content-center">
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-warning">
                                <h5 class="mb-0"><i class="bi bi-shield-lock"></i> Ganti Password</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Password Lama *</label>
                                        <input type="password" name="old_password" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Password Baru *</label>
                                        <input type="password" name="new_password" class="form-control" required>
                                        <small class="text-muted">Minimal 6 karakter</small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Konfirmasi Password Baru *</label>
                                        <input type="password" name="confirm_password" class="form-control" required>
                                    </div>
                                    <div class="alert alert-info">
                                        <i class="bi bi-info-circle"></i> Pastikan password baru Anda kuat dan mudah diingat
                                    </div>
                                    <button type="submit" name="change_password" class="btn btn-warning">
                                        <i class="bi bi-key"></i> Ubah Password
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aktivitas Terakhir -->
            <div class="tab-pane fade" id="activity">
                <div class="card shadow-sm">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="bi bi-clock-history"></i> Aktivitas Terakhir</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        // Ambil aktivitas produk terbaru
                        $activity_query = "SELECT 'product' as type, product_id as id, title, created_at as date 
                                          FROM products WHERE user_id = '$user_id' 
                                          UNION ALL
                                          SELECT 'purchase' as type, transaction_id as id, 
                                          CONCAT('Pembelian #', transaction_id) as title, transaction_date as date 
                                          FROM transactions WHERE buyer_id = '$user_id'
                                          UNION ALL
                                          SELECT 'sale' as type, transaction_id as id, 
                                          CONCAT('Penjualan #', transaction_id) as title, transaction_date as date 
                                          FROM transactions WHERE seller_id = '$user_id'
                                          ORDER BY date DESC LIMIT 10";
                        $activities = mysqli_query($conn, $activity_query);
                        ?>
                        
                        <div class="list-group">
                            <?php while ($activity = mysqli_fetch_assoc($activities)): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <?php if ($activity['type'] == 'product'): ?>
                                            <i class="bi bi-box text-primary"></i> 
                                            <strong>Produk ditambahkan:</strong> <?php echo htmlspecialchars($activity['title']); ?>
                                        <?php elseif ($activity['type'] == 'purchase'): ?>
                                            <i class="bi bi-cart-check text-success"></i> 
                                            <strong><?php echo htmlspecialchars($activity['title']); ?></strong>
                                        <?php else: ?>
                                            <i class="bi bi-cash-coin text-warning"></i> 
                                            <strong><?php echo htmlspecialchars($activity['title']); ?></strong>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted">
                                        <i class="bi bi-clock"></i> <?php echo date('d/m/Y H:i', strtotime($activity['date'])); ?>
                                    </small>
                                </div>
                            </div>
                            <?php endwhile; ?>
                            
                            <?php if (mysqli_num_rows($activities) == 0): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                <p class="text-muted mt-2">Belum ada aktivitas</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>