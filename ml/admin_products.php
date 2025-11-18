<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

// Handle delete product
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    
    // Ambil data produk untuk hapus gambar
    $prod_query = mysqli_query($conn, "SELECT * FROM products WHERE product_id = '$delete_id'");
    if ($prod = mysqli_fetch_assoc($prod_query)) {
        if ($prod['image'] && file_exists('uploads/' . $prod['image'])) {
            unlink('uploads/' . $prod['image']);
        }
        mysqli_query($conn, "DELETE FROM products WHERE product_id = '$delete_id'");
        $_SESSION['success'] = 'Produk berhasil dihapus!';
    }
    redirect('admin_products.php');
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Filter
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$rank_filter = isset($_GET['rank']) ? mysqli_real_escape_string($conn, $_GET['rank']) : '';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

$where = "WHERE 1=1";
if ($status_filter) $where .= " AND p.status = '$status_filter'";
if ($rank_filter) $where .= " AND p.rank_tier = '$rank_filter'";
if ($search) $where .= " AND (p.title LIKE '%$search%' OR u.username LIKE '%$search%')";

// Total records
$total_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM products p JOIN users u ON p.user_id = u.user_id $where");
$total_records = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total_records / $limit);

// Get products
$query = "SELECT p.*, u.username, u.full_name 
          FROM products p 
          JOIN users u ON p.user_id = u.user_id 
          $where
          ORDER BY p.created_at DESC 
          LIMIT $limit OFFSET $offset";
$products = mysqli_query($conn, $query);

// Get unique ranks for filter
$ranks_query = mysqli_query($conn, "SELECT DISTINCT rank_tier FROM products ORDER BY rank_tier");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-box-seam-fill"></i> Kelola Produk</h2>
                <p class="text-muted">Total: <?php echo $total_records; ?> produk</p>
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

        <!-- Filter & Search -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Cari produk atau penjual..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-3">
                            <select name="status" class="form-select">
                                <option value="">Semua Status</option>
                                <option value="available" <?php echo $status_filter == 'available' ? 'selected' : ''; ?>>Tersedia</option>
                                <option value="sold" <?php echo $status_filter == 'sold' ? 'selected' : ''; ?>>Terjual</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="rank" class="form-select">
                                <option value="">Semua Rank</option>
                                <?php while ($rank = mysqli_fetch_assoc($ranks_query)): ?>
                                    <option value="<?php echo $rank['rank_tier']; ?>" 
                                            <?php echo $rank_filter == $rank['rank_tier'] ? 'selected' : ''; ?>>
                                        <?php echo $rank['rank_tier']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-filter"></i> Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Products Table -->
        <div class="card shadow">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Gambar</th>
                                <th>Judul</th>
                                <th>Penjual</th>
                                <th>Rank</th>
                                <th>Hero/Skin</th>
                                <th>WR</th>
                                <th>Harga</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($product = mysqli_fetch_assoc($products)): ?>
                            <tr>
                                <td><?php echo $product['product_id']; ?></td>
                                <td>
                                    <?php if ($product['image']): ?>
                                        <img src="uploads/<?php echo $product['image']; ?>" 
                                             style="width: 50px; height: 50px; object-fit: cover; border-radius: 5px;">
                                    <?php else: ?>
                                        <div class="bg-secondary text-white d-flex align-items-center justify-content-center" 
                                             style="width: 50px; height: 50px; border-radius: 5px;">
                                            <i class="bi bi-image"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars(substr($product['title'], 0, 40)); ?></strong>
                                    <?php if (strlen($product['title']) > 40) echo '...'; ?>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars($product['username']); ?></small>
                                </td>
                                <td><span class="badge bg-primary"><?php echo $product['rank_tier']; ?></span></td>
                                <td><?php echo $product['total_hero']; ?> / <?php echo $product['total_skin']; ?></td>
                                <td><?php echo $product['winrate']; ?>%</td>
                                <td><strong>Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></strong></td>
                                <td>
                                    <?php if ($product['status'] == 'available'): ?>
                                        <span class="badge bg-success">Tersedia</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Terjual</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/y', strtotime($product['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="product_detail.php?id=<?php echo $product['product_id']; ?>" 
                                           class="btn btn-info" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="?delete=<?php echo $product['product_id']; ?>" 
                                           class="btn btn-danger" title="Hapus"
                                           onclick="return confirm('Yakin hapus produk ini?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            
                            <?php if (mysqli_num_rows($products) == 0): ?>
                            <tr>
                                <td colspan="11" class="text-center py-4">
                                    <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                    <p class="text-muted mt-2">Tidak ada produk ditemukan</p>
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
                    <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo $search; ?>&status=<?php echo $status_filter; ?>&rank=<?php echo $rank_filter; ?>">Previous</a>
                </li>
                
                <?php for ($i = 1; $i <= min($total_pages, 10); $i++): ?>
                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo $search; ?>&status=<?php echo $status_filter; ?>&rank=<?php echo $rank_filter; ?>"><?php echo $i; ?></a>
                </li>
                <?php endfor; ?>
                
                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo $search; ?>&status=<?php echo $status_filter; ?>&rank=<?php echo $rank_filter; ?>">Next</a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
