<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$product_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Ambil data produk
$query = "SELECT * FROM products WHERE product_id = '$product_id' AND user_id = '$user_id'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    redirect('my_products.php');
}

$product = mysqli_fetch_assoc($result);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $rank_tier = mysqli_real_escape_string($conn, $_POST['rank_tier']);
    $total_hero = (int)$_POST['total_hero'];
    $total_skin = (int)$_POST['total_skin'];
    $winrate = (float)$_POST['winrate'];
    $price = (float)$_POST['price'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    // Upload gambar baru jika ada
    $image_update = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $image_name = uniqid() . '.' . $ext;
            $upload_path = 'uploads/' . $image_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                // Hapus gambar lama
                if ($product['image'] && file_exists('uploads/' . $product['image'])) {
                    unlink('uploads/' . $product['image']);
                }
                $image_update = ", image = '$image_name'";
            }
        }
    }
    
    $query = "UPDATE products SET 
              title = '$title',
              description = '$description',
              rank_tier = '$rank_tier',
              total_hero = '$total_hero',
              total_skin = '$total_skin',
              winrate = '$winrate',
              price = '$price',
              status = '$status'
              $image_update
              WHERE product_id = '$product_id' AND user_id = '$user_id'";
    
    if (mysqli_query($conn, $query)) {
        $success = 'Produk berhasil diupdate!';
        // Refresh data
        $result = mysqli_query($conn, "SELECT * FROM products WHERE product_id = '$product_id'");
        $product = mysqli_fetch_assoc($result);
    } else {
        $error = 'Gagal mengupdate produk: ' . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - ML Account Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-warning text-dark">
                        <h4><i class="bi bi-pencil"></i> Edit Akun Mobile Legends</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label">Judul Iklan *</label>
                                <input type="text" name="title" class="form-control" required 
                                       value="<?php echo htmlspecialchars($product['title']); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Deskripsi</label>
                                <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($product['description']); ?></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Rank/Tier *</label>
                                    <select name="rank_tier" class="form-select" required>
                                        <?php 
                                        $ranks = ['Warrior', 'Elite', 'Master', 'Grandmaster', 'Epic', 'Legend', 'Mythic', 'Mythic Glory', 'Mythical Glory'];
                                        foreach ($ranks as $rank): 
                                        ?>
                                            <option value="<?php echo $rank; ?>" 
                                                <?php echo ($product['rank_tier'] == $rank) ? 'selected' : ''; ?>>
                                                <?php echo $rank; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Winrate (%) *</label>
                                    <input type="number" name="winrate" class="form-control" 
                                           step="0.01" min="0" max="100" required 
                                           value="<?php echo $product['winrate']; ?>">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Total Hero *</label>
                                    <input type="number" name="total_hero" class="form-control" required 
                                           value="<?php echo $product['total_hero']; ?>">
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Total Skin *</label>
                                    <input type="number" name="total_skin" class="form-control" required 
                                           value="<?php echo $product['total_skin']; ?>">
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Harga (Rp) *</label>
                                    <input type="number" name="price" class="form-control" required 
                                           value="<?php echo $product['price']; ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="available" <?php echo ($product['status'] == 'available') ? 'selected' : ''; ?>>Tersedia</option>
                                    <option value="sold" <?php echo ($product['status'] == 'sold') ? 'selected' : ''; ?>>Terjual</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Gambar Saat Ini</label>
                                <?php if ($product['image']): ?>
                                    <div class="mb-2">
                                        <img src="uploads/<?php echo $product['image']; ?>" 
                                             style="max-width: 200px; border-radius: 5px;">
                                    </div>
                                <?php endif; ?>
                                <label class="form-label">Upload Gambar Baru (opsional)</label>
                                <input type="file" name="image" class="form-control" accept="image/*">
                            </div>
                            
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-warning">
                                    <i class="bi bi-check-circle"></i> Update
                                </button>
                                <a href="my_products.php" class="btn btn-secondary">
                                    <i class="bi bi-x-circle"></i> Batal
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>