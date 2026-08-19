<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$extra_data = [];
$edit_mode = isset($_GET['edit']) && $_GET['edit'] == '1';

// Handle Profile Edit
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_profile'])) {
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $jenis_kelamin = $_POST['jenis_kelamin'];
    
    // Update users table
    $stmt = $conn->prepare("UPDATE users SET nama_lengkap = ?, jenis_kelamin = ? WHERE id = ?");
    $stmt->bind_param("ssi", $nama_lengkap, $jenis_kelamin, $user_id);
    $stmt->execute();
    
    // Update role-specific table
    if ($role == 'mahasiswa') {
        $jurusan = trim($_POST['jurusan']);
        $stmt = $conn->prepare("UPDATE mahasiswa SET nama = ?, jurusan = ? WHERE user_id = ?");
        $stmt->bind_param("ssi", $nama_lengkap, $jurusan, $user_id);
    } elseif ($role == 'dosen') {
        $peminatan = trim($_POST['peminatan']);
        $stmt = $conn->prepare("UPDATE dosen SET nama = ?, peminatan = ? WHERE user_id = ?");
        $stmt->bind_param("ssi", $nama_lengkap, $peminatan, $user_id);
    }
    
    if (isset($stmt)) $stmt->execute();
    
    // Update session
    $_SESSION['nama_lengkap'] = $nama_lengkap;
    $_SESSION['jenis_kelamin'] = $jenis_kelamin;
    $success = "Profil berhasil diperbarui!";
    $edit_mode = false;
}

// Handle File Upload
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["avatar"]) && $_FILES["avatar"]["error"] == 0) {
    $target_dir = "assets/uploads/";
    $file_extension = strtolower(pathinfo($_FILES["avatar"]["name"], PATHINFO_EXTENSION));
    $new_filename = "avatar_" . $user_id . "_" . time() . "." . $file_extension;
    $target_file = $target_dir . $new_filename;
    $uploadOk = 1;

    // Check if image file is a actual image or fake image
    $check = getimagesize($_FILES["avatar"]["tmp_name"]);
    if($check === false) {
        $error = "File is not an image.";
        $uploadOk = 0;
    }

    // Check file size (max 2MB)
    if ($_FILES["avatar"]["size"] > 2000000) {
        $error = "Sorry, your file is too large.";
        $uploadOk = 0;
    }

    // Allow certain file formats
    if($file_extension != "jpg" && $file_extension != "png" && $file_extension != "jpeg") {
        $error = "Sorry, only JPG, JPEG, PNG files are allowed.";
        $uploadOk = 0;
    }

    if ($uploadOk == 1) {
        if (move_uploaded_file($_FILES["avatar"]["tmp_name"], $target_file)) {
            // Update database
            $stmt = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
            $stmt->bind_param("si", $new_filename, $user_id);
            if($stmt->execute()){
                 $success = "Profile picture updated successfully.";
            } else {
                 $error = "Database error: " . $stmt->error;
            }
        } else {
            $error = "Sorry, there was an error uploading your file.";
        }
    }
}

// Fetch user basic data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch role specific data
if ($role == 'dosen') {
    $stmt = $conn->prepare("SELECT * FROM dosen WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $extra_data = $stmt->get_result()->fetch_assoc();
} elseif ($role == 'mahasiswa') {
    $stmt = $conn->prepare("SELECT * FROM mahasiswa WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $extra_data = $stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Profil Pengguna - Sistem Informasi Rekap Bimbingan</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include 'includes/header.php'; ?>

        <div class="content-wrapper">
            <div class="card" style="max-width: 800px; margin: 0 auto;">
                <?php if(isset($error)): ?>
                    <div style="background-color: var(--danger-bg); color: var(--danger-text); padding: 0.75rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; text-align: center; font-weight: 500;">
                        <?= $error ?>
                    </div>
                <?php endif; ?>
                 <?php if(isset($success)): ?>
                    <div style="background-color: var(--success-bg); color: var(--success-text); padding: 0.75rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; text-align: center; font-weight: 500;">
                        <?= $success ?>
                    </div>
                <?php endif; ?>

                <div style="text-align: center; margin-bottom: 3rem; margin-top: 2.5rem;">
                    <!-- Editable Profile Image -->
                    <form method="POST" enctype="multipart/form-data" style="display: inline-block;">
                        <input type="file" name="avatar" id="profile-upload" style="display: none;" accept="image/*" onchange="this.form.submit()">
                        <div class="profile-image-container" onclick="document.getElementById('profile-upload').click()">
                            <?php if (!empty($user['avatar']) && file_exists('assets/uploads/' . $user['avatar'])): ?>
                                <img src="assets/uploads/<?= $user['avatar'] ?>?v=<?= time() ?>" alt="Profile">
                            <?php else: ?>
                                <div style="width: 100%; height: 100%; border-radius: 50%; background-color: var(--primary-color); display: flex; align-items: center; justify-content: center; color: white; font-size: 2.5rem; font-weight: 700; border: 4px solid var(--white); box-shadow: var(--shadow-md);">
                                    <?= substr($user['username'], 0, 1) ?>
                                </div>
                            <?php endif; ?>
                            <div class="profile-edit-overlay">
                                <i class="fas fa-camera"></i>
                            </div>
                        </div>
                    </form>

                    <h3 style="font-size: 1.5rem; font-weight: 700; color: var(--text-main); margin-bottom: 0.5rem;"><?= $user['nama_lengkap'] ?></h3>
                    <div class="status-badge status-active"><?= ucfirst($role) ?></div>
                </div>

                <form method="POST">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                        <!-- Akun Info -->
                        <div style="grid-column: 1 / -1; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; margin-bottom: 1rem;">
                            <h4 style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin: 0;">Informasi Akun</h4>
                            <?php if (!$edit_mode): ?>
                                <a href="?edit=1" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.85rem;">
                                    <i class="fas fa-edit"></i> Edit Profil
                                </a>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" value="<?= $user['username'] ?>" readonly style="background-color: var(--secondary-bg);">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Nama Lengkap</label>
                            <?php if ($edit_mode): ?>
                                <input type="text" name="nama_lengkap" class="form-control" value="<?= $user['nama_lengkap'] ?>" required>
                            <?php else: ?>
                                <input type="text" class="form-control" value="<?= $user['nama_lengkap'] ?>" readonly style="background-color: var(--secondary-bg);">
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Jenis Kelamin</label>
                            <?php if ($edit_mode): ?>
                                <select name="jenis_kelamin" class="form-control" required>
                                    <option value="L" <?= $user['jenis_kelamin'] == 'L' ? 'selected' : '' ?>>Laki-laki</option>
                                    <option value="P" <?= $user['jenis_kelamin'] == 'P' ? 'selected' : '' ?>>Perempuan</option>
                                </select>
                            <?php else: ?>
                                <input type="text" class="form-control" value="<?= $user['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan' ?>" readonly style="background-color: var(--secondary-bg);">
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Role</label>
                            <input type="text" class="form-control" value="<?= ucfirst($role) ?>" readonly style="background-color: var(--secondary-bg);">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Bergabung Sejak</label>
                            <input type="text" class="form-control" value="<?= date('d F Y', strtotime($user['created_at'])) ?>" readonly style="background-color: var(--secondary-bg);">
                        </div>

                        <!-- Role Specific Info -->
                        <?php if ($role == 'dosen' && $extra_data): ?>
                            <div style="grid-column: 1 / -1; margin-top: 1rem;">
                                <h4 style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; margin-bottom: 1rem;">Data Dosen</h4>
                            </div>
                            <div class="form-group">
                                <label class="form-label">NIP</label>
                                <input type="text" class="form-control" value="<?= $extra_data['nip'] ?>" readonly style="background-color: var(--secondary-bg);">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Peminatan</label>
                                <?php if ($edit_mode): ?>
                                    <input type="text" name="peminatan" class="form-control" value="<?= $extra_data['peminatan'] ?>">
                                <?php else: ?>
                                    <input type="text" class="form-control" value="<?= $extra_data['peminatan'] ?>" readonly style="background-color: var(--secondary-bg);">
                                <?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Kuota Bimbingan</label>
                                <input type="text" class="form-control" value="<?= $extra_data['kuota_bimbingan'] ?> Mahasiswa" readonly style="background-color: var(--secondary-bg);">
                            </div>

                        <?php elseif ($role == 'mahasiswa' && $extra_data): ?>
                            <div style="grid-column: 1 / -1; margin-top: 1rem;">
                                <h4 style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; margin-bottom: 1rem;">Data Mahasiswa</h4>
                            </div>
                            <div class="form-group">
                                <label class="form-label">NIM</label>
                                <input type="text" class="form-control" value="<?= $extra_data['nim'] ?>" readonly style="background-color: var(--secondary-bg);">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Jurusan</label>
                                <?php if ($edit_mode): ?>
                                    <input type="text" name="jurusan" class="form-control" value="<?= $extra_data['jurusan'] ?>">
                                <?php else: ?>
                                    <input type="text" class="form-control" value="<?= $extra_data['jurusan'] ?>" readonly style="background-color: var(--secondary-bg);">
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($extra_data['judul_skripsi'])): ?>
                            <div class="form-group" style="grid-column: 1 / -1;">
                                <label class="form-label">Judul Skripsi</label>
                                <textarea class="form-control" rows="3" readonly style="background-color: var(--secondary-bg);"><?= $extra_data['judul_skripsi'] ?></textarea>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($extra_data['bidang_penelitian'])): ?>
                            <div class="form-group">
                                <label class="form-label">Bidang Penelitian</label>
                                <input type="text" class="form-control" value="<?= $extra_data['bidang_penelitian'] ?>" readonly style="background-color: var(--secondary-bg);">
                            </div>
                            <?php endif; ?>
                            <div class="form-group">
                                <label class="form-label">Status Skripsi</label>
                                <?php
                                $status_labels = [
                                    'belum' => ['Belum Mulai', 'status-inactive'],
                                    'pengajuan_judul' => ['Pengajuan Judul', 'status-pending'],
                                    'bimbingan' => ['Bimbingan', 'status-active'],
                                    'sidang' => ['Sidang', 'status-pending'],
                                    'lulus' => ['Lulus', 'status-active']
                                ];
                                $status = $extra_data['status_skripsi'] ?? 'belum';
                                $label = $status_labels[$status] ?? ['Unknown', 'status-inactive'];
                                ?>
                                <div><span class="status-badge <?= $label[1] ?>"><?= $label[0] ?></span></div>
                            </div>

                        <?php elseif ($role == 'kaprodi' || $role == 'admin'): ?>
                            <div style="grid-column: 1 / -1; margin-top: 1rem;">
                                <h4 style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; margin-bottom: 1rem;">Informasi <?= ucfirst($role) ?></h4>
                            </div>
                            <div class="form-group" style="grid-column: 1 / -1;">
                                <label class="form-label">Deskripsi Peran</label>
                                <div style="padding: 1rem; background: var(--secondary-bg); border-radius: var(--radius-sm); color: var(--text-muted);">
                                    <?php if ($role == 'kaprodi'): ?>
                                        <i class="fas fa-user-tie" style="margin-right: 0.5rem; color: var(--primary-color);"></i>
                                        Sebagai <strong>Ketua Program Studi</strong>, Anda memiliki akses untuk:
                                        <ul style="margin: 0.5rem 0 0 1rem; padding: 0;">
                                            <li>Menyetujui/menolak pengajuan judul skripsi</li>
                                            <li>Menetapkan dosen pembimbing untuk mahasiswa</li>
                                            <li>Menetapkan dosen penguji untuk sidang</li>
                                            <li>Memonitor progres bimbingan seluruh mahasiswa</li>
                                        </ul>
                                    <?php else: ?>
                                        <i class="fas fa-user-shield" style="margin-right: 0.5rem; color: var(--primary-color);"></i>
                                        Sebagai <strong>Administrator</strong>, Anda memiliki akses untuk:
                                        <ul style="margin: 0.5rem 0 0 1rem; padding: 0;">
                                            <li>Mengelola jadwal sidang mahasiswa</li>
                                            <li>Mencetak dan mengarsip dokumen</li>
                                            <li>Mengelola data pengguna sistem</li>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Save/Cancel Buttons -->
                        <?php if ($edit_mode): ?>
                        <div style="grid-column: 1 / -1; display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--border-color);">
                            <a href="profil.php" class="btn" style="background: var(--secondary-bg); color: var(--text-main);">
                                <i class="fas fa-times"></i> Batal
                            </a>
                            <button type="submit" name="save_profile" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan Perubahan
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
