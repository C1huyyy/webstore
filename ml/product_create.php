<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $rank_tier = mysqli_real_escape_string($conn, $_POST['rank_tier']);
    $total_hero = (int)$_POST['total_hero'];
    $total_skin = (int)$_POST['total_skin'];
    $winrate = (float)$_POST['winrate'];
    $price = (float)$_POST['price'];
    
    // Upload gambar
    $image_name = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $image_name = uniqid() . '.' . $ext;
            $upload_path = 'uploads/' . $image_name;
            
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $error = 'Gagal upload gambar!';
            }
        } else {
            $error = 'Format gambar tidak diizinkan!';
        }
    }
    
    if (!$error) {
        $query = "INSERT INTO products (user_id, title, description, rank_tier, total_hero, total_skin, winrate, price, image) 
                  VALUES ('$user_id', '$title', '$description', '$rank_tier', '$total_hero', '$total_skin', '$winrate', '$price', '$image_name')";
        
        if (mysqli_query($conn, $query)) {
            $success = 'Produk berhasil ditambahkan!';
        } else {
            $error = 'Gagal menambahkan produk: ' . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jual Akun ML - ML Account Store</title>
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
                    <div class="card-header bg-primary text-white">
                        <h4><i class="bi bi-plus-circle"></i> Jual Akun Mobile Legends</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <?php echo $success; ?>
                                <a href="my_products.php">Lihat akun saya</a>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label">Judul Akun *</label>
                                <input type="text" name="title" class="form-control" required 
                                       placeholder="Contoh: Akun ML Mythic Glory 600 Hero">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Deskripsi Akun</label>
                                <textarea name="description" class="form-control" rows="4" 
                                          placeholder="Jelaskan detail akun Anda..."></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Rank/Tier *</label>
                                    <select name="rank_tier" class="form-select" required>
                                        <option value="">Pilih Rank</option>
                                        <option value="Warrior">Warrior</option>
                                        <option value="Elite">Elite</option>
                                        <option value="Master">Master</option>
                                        <option value="Grandmaster">Grandmaster</option>
                                        <option value="Epic">Epic</option>
                                        <option value="Legend">Legend</option>
                                        <option value="Mythic">Mythic</option>
                                        <option value="Mythic Honor">Mythic Honor</option>
                                        <option value="Mythical Glory">Mythical Glory</option>
                                        <option value="Mythical Imortal">Mythical Imortal</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Winrate (%) *</label>
                                    <input type="number" name="winrate" class="form-control" 
                                           step="0.01" min="0" max="100" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Total Hero *</label>
                                    <input type="number" name="total_hero" class="form-control" required>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Total Skin *</label>
                                    <input type="number" name="total_skin" class="form-control" required>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Harga (Rp) *</label>
                                    <input type="number" name="price" class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Upload Gambar Screenshot</label>
                                <input type="file" name="image" class="form-control" accept="image/*">
                                <small class="text-muted4">Format: JPG, PNG, GIF (Max 5MB)</small>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle"></i> Simpan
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