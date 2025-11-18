<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

// Handle delete user
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    
    // Jangan hapus diri sendiri
    if ($delete_id != $_SESSION['user_id']) {
        // Hapus semua produk user
        $products = mysqli_query($conn, "SELECT image FROM products WHERE user_id = '$delete_id'");
        while ($prod = mysqli_fetch_assoc($products)) {
            if ($prod['image'] && file_exists('uploads/' . $prod['image'])) {
                unlink('uploads/' . $prod['image']);
            }
        }
        
        // Hapus user (cascade akan hapus produk & transaksi)
        mysqli_query($conn, "DELETE FROM products WHERE user_id = '$delete_id'");
        mysqli_query($conn, "DELETE FROM users WHERE user_id = '$delete_id'");
        
        $_SESSION['success'] = 'User berhasil dihapus!';
    } else {
        $_SESSION['error'] = 'Anda tidak bisa menghapus akun sendiri!';
    }
    redirect('admin_users.php');
}

// Handle change role
if (isset($_GET['change_role'])) {
    $user_id = (int)$_GET['change_role'];
    $new_role = $_GET['role'];
    
    if ($user_id != $_SESSION['user_id']) {
        mysqli_query($conn, "UPDATE users SET role = '$new_role' WHERE user_id = '$user_id'");
        $_SESSION['success'] = 'Role user berhasil diubah!';
    }
    redirect('admin_users.php');
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$where = $search ? "WHERE username LIKE '%$search%' OR full_name LIKE '%$search%' OR email LIKE '%$search%'" : '';

// Total records
$total_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM users $where");
$total_records = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total_records / $limit);

// Get users
$query = "SELECT u.*, 
          (SELECT COUNT(*) FROM products WHERE user_id = u.user_id) as total_products,
          (SELECT COUNT(*) FROM transactions WHERE buyer_id = u.user_id) as total_purchases,
          (SELECT COUNT(*) FROM transactions WHERE seller_id = u.user_id) as total_sales
          FROM users u 
          $where
          ORDER BY u.created_at DESC 
          LIMIT $limit OFFSET $offset";
$users = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Users - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-people-fill"></i> Kelola Users</h2>
                <p class="text-muted">Total: <?php echo $total_records; ?> users</p>
            </div>
            <a href="admin_dashboard.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Search -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-10">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Cari username, nama, atau email..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> Cari
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Users Table -->
        <div class="card shadow">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Role</th>
                                <th>Statistik</th>
                                <th>Terdaftar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($user = mysqli_fetch_assoc($users)): ?>
                            <tr>
                                <td><?php echo $user['user_id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['phone']); ?></td>
                                <td>
                                    <?php if ($user['role'] == 'admin'): ?>
                                        <span class="badge bg-danger">Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary">User</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small>
                                        <i class="bi bi-box"></i> <?php echo $user['total_products']; ?> |
                                        <i class="bi bi-cart"></i> <?php echo $user['total_purchases']; ?> |
                                        <i class="bi bi-cash"></i> <?php echo $user['total_sales']; ?>
                                    </small>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="admin_user_detail.php?id=<?php echo $user['user_id']; ?>" 
                                           class="btn btn-info" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        
                                        <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                            <div class="dropdown">
                                                <button class="btn btn-warning dropdown-toggle" type="button" 
                                                        data-bs-toggle="dropdown">
                                                    <i class="bi bi-gear"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li>
                                                        <a class="dropdown-item" 
                                                           href="?change_role=<?php echo $user['user_id']; ?>&role=<?php echo $user['role'] == 'admin' ? 'user' : 'admin'; ?>">
                                                            <i class="bi bi-arrow-repeat"></i> 
                                                            Ubah ke <?php echo $user['role'] == 'admin' ? 'User' : 'Admin'; ?>
                                                        </a>
                                                    </li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <a class="dropdown-item text-danger" 
                                                           href="?delete=<?php echo $user['user_id']; ?>"
                                                           onclick="return confirm('Yakin hapus user ini? Semua data terkait akan terhapus!')">
                                                            <i class="bi bi-trash"></i> Hapus User
                                                        </a>
                                                    </li>
                                                </ul>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            
                            <?php if (mysqli_num_rows($users) == 0): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                    <p class="text-muted mt-2">Tidak ada user ditemukan</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo $search; ?>">Previous</a>
                </li>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo $search; ?>"><?php echo $i; ?></a>
                </li>
                <?php endfor; ?>
                
                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo $search; ?>">Next</a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>