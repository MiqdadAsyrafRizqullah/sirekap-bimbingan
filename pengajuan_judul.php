<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$success = "";
$error = "";

// KAPRODI: Handle Approval/Rejection
if ($role == 'kaprodi' && $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $mhs_id = $_POST['mahasiswa_id'];
    $action = $_POST['action'];
    
    if ($action == 'approve') {
        $stmt = $conn->prepare("UPDATE mahasiswa SET status_judul = 'disetujui' WHERE id = ?");
        $stmt->bind_param("i", $mhs_id);
        $stmt->execute();
        $success = "Judul berhasil disetujui! Silakan tetapkan pembimbing.";
    } elseif ($action == 'reject') {
        $stmt = $conn->prepare("UPDATE mahasiswa SET status_judul = 'ditolak' WHERE id = ?");
        $stmt->bind_param("i", $mhs_id);
        $stmt->execute();
        $success = "Judul ditolak. Mahasiswa akan diminta mengajukan ulang.";
    }
}

// MAHASISWA: Handle Submission
if ($role == 'mahasiswa' && $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_judul'])) {
    $judul = $_POST['judul'];
    $deskripsi = $_POST['deskripsi'];
    $bidang = $_POST['bidang'];

    // Get mahasiswa ID
    $stmt = $conn->prepare("SELECT id FROM mahasiswa WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $mhs = $stmt->get_result()->fetch_assoc();
    
    // AUTO-CREATE mahasiswa record if not exists (critical fix!)
    if (!$mhs) {
        // Get user data
        $user_data = $conn->query("SELECT nama_lengkap, username FROM users WHERE id = $user_id")->fetch_assoc();
        $nama = $user_data['nama_lengkap'] ?? $user_data['username'];
        $nim = 'TBD_' . $user_id; // Temporary NIM, should be updated in profile
        
        $stmt = $conn->prepare("INSERT INTO mahasiswa (user_id, nim, nama, jurusan, status_judul, status_skripsi) VALUES (?, ?, ?, 'Teknik Informatika', 'belum', 'belum')");
        $stmt->bind_param("iss", $user_id, $nim, $nama);
        $stmt->execute();
        $mahasiswa_id = $conn->insert_id;
    } else {
        $mahasiswa_id = $mhs['id'];
    }

    // Update Data
    $stmt = $conn->prepare("UPDATE mahasiswa SET judul_skripsi = ?, deskripsi_judul = ?, bidang_penelitian = ?, status_judul = 'pengajuan', status_skripsi = 'pengajuan_judul' WHERE id = ?");
    $stmt->bind_param("sssi", $judul, $deskripsi, $bidang, $mahasiswa_id);
    
    if ($stmt->execute()) {
        $success = "Pengajuan judul berhasil dikirim! Menunggu persetujuan Kaprodi.";
    } else {
        $error = "Terjadi kesalahan: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Pengajuan Judul - SI Rekap Bimbingan</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="hero-section">
            <h1 class="hero-title"><?= $role == 'kaprodi' ? 'Persetujuan Judul Skripsi' : 'Pengajuan Judul Skripsi' ?></h1>
            <p style="color: var(--text-muted);">
                <?= $role == 'kaprodi' ? 'Tinjau dan setujui pengajuan judul mahasiswa.' : 'Ajukan judul dan topik penelitian skripsi Anda.' ?>
            </p>
        </div>

        <div class="content-wrapper">
            <?php if($success): ?>
                <div style="background-color: var(--success-bg); color: var(--success-text); padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem;">
                    <i class="fas fa-check-circle" style="margin-right: 0.5rem;"></i><?= $success ?>
                </div>
            <?php endif; ?>
            <?php if($error): ?>
                <div style="background-color: var(--danger-bg); color: var(--danger-text); padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem;">
                    <i class="fas fa-exclamation-circle" style="margin-right: 0.5rem;"></i><?= $error ?>
                </div>
            <?php endif; ?>

            <?php if ($role == 'kaprodi'): ?>
                <!-- KAPRODI VIEW: List pending titles -->
                <div class="table-container">
                    <div class="section-header">
                        <h3>Daftar Pengajuan Judul</h3>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Judul Skripsi</th>
                                <th>Bidang</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $pending = $conn->query("SELECT * FROM mahasiswa WHERE status_judul IN ('pengajuan', 'disetujui', 'ditolak') ORDER BY FIELD(status_judul, 'pengajuan', 'disetujui', 'ditolak'), created_at DESC");
                            while($row = $pending->fetch_assoc()): 
                                $status_class = 'status-pending';
                                if($row['status_judul'] == 'disetujui') $status_class = 'status-active';
                                if($row['status_judul'] == 'ditolak') $status_class = '';
                            ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 600;"><?= $row['nama'] ?></div>
                                    <div style="font-size: 0.8rem; color: var(--text-muted);"><?= $row['nim'] ?></div>
                                </td>
                                <td>
                                    <div style="font-weight: 500;"><?= $row['judul_skripsi'] ?></div>
                                    <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;"><?= substr($row['deskripsi_judul'], 0, 100) ?>...</div>
                                </td>
                                <td><?= $row['bidang_penelitian'] ?></td>
                                <td><span class="status-badge <?= $status_class ?>"><?= ucfirst($row['status_judul']) ?></span></td>
                                <td>
                                    <?php if($row['status_judul'] == 'pengajuan'): ?>
                                    <form method="POST" style="display: flex; gap: 0.5rem;">
                                        <input type="hidden" name="mahasiswa_id" value="<?= $row['id'] ?>">
                                        <button type="submit" name="action" value="approve" class="btn" style="padding: 0.4rem 0.8rem; background: var(--success-bg); color: var(--success-text);">
                                            <i class="fas fa-check"></i> Setujui
                                        </button>
                                        <button type="submit" name="action" value="reject" class="btn" style="padding: 0.4rem 0.8rem; background: var(--danger-bg); color: var(--danger-text);">
                                            <i class="fas fa-times"></i> Tolak
                                        </button>
                                    </form>
                                    <?php elseif($row['status_judul'] == 'disetujui' && !$row['dosen_pembimbing_1_id']): ?>
                                        <a href="penetapan_pembimbing.php" class="btn btn-primary" style="padding: 0.4rem 0.8rem; font-size: 0.85rem;">
                                            <i class="fas fa-user-plus"></i> Tetapkan Pembimbing
                                        </a>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-size: 0.85rem;">Selesai</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($role == 'mahasiswa'): ?>
                <!-- MAHASISWA VIEW: Submit form -->
                <?php
                $stmt = $conn->prepare("SELECT * FROM mahasiswa WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $mhs = $stmt->get_result()->fetch_assoc();
                
                // Provide defaults if no mahasiswa record yet
                if (!$mhs) {
                    $mhs = [
                        'status_judul' => 'belum',
                        'judul_skripsi' => '',
                        'bidang_penelitian' => '',
                        'deskripsi_judul' => '',
                        'dosen_pembimbing_1_id' => null
                    ];
                }
                ?>
                <div class="card" style="max-width: 800px; margin: 0 auto;">
                    <div style="margin-bottom: 2rem; display: flex; align-items: center; gap: 1rem;">
                        <span style="font-weight: 600; color: var(--text-muted);">Status:</span>
                        <?php 
                            $status_colors = [
                                'belum' => '#64748b',
                                'pengajuan' => 'var(--warning-text)',
                                'disetujui' => 'var(--success-text)',
                                'ditolak' => 'var(--danger-text)'
                            ];
                            $color = $status_colors[$mhs['status_judul']] ?? 'var(--text-main)';
                        ?>
                        <span class="status-badge" style="background-color: <?= $color ?>20; color: <?= $color ?>;">
                            <?= strtoupper($mhs['status_judul']) ?>
                        </span>
                        
                        <?php if($mhs['status_judul'] == 'disetujui' && $mhs['dosen_pembimbing_1_id']): ?>
                            <span style="margin-left: auto; color: var(--success-text); font-size: 0.9rem;">
                                <i class="fas fa-check-circle"></i> Pembimbing sudah ditetapkan
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if($mhs['status_judul'] == 'ditolak'): ?>
                        <div style="background-color: var(--danger-bg); color: var(--danger-text); padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem;">
                            <i class="fas fa-info-circle" style="margin-right: 0.5rem;"></i>
                            Judul Anda ditolak. Silakan ajukan judul baru.
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <input type="hidden" name="submit_judul" value="1">
                        
                        <div class="form-group">
                            <label class="form-label">Judul Skripsi</label>
                            <input type="text" name="judul" class="form-control" required 
                                value="<?= htmlspecialchars($mhs['judul_skripsi'] ?? '') ?>" 
                                <?= $mhs['status_judul'] == 'disetujui' ? 'readonly' : '' ?>>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Bidang Penelitian</label>
                            <input type="text" name="bidang" class="form-control" placeholder="Contoh: AI, Web Development, IoT" 
                                value="<?= htmlspecialchars($mhs['bidang_penelitian'] ?? '') ?>" 
                                <?= $mhs['status_judul'] == 'disetujui' ? 'readonly' : '' ?>>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Deskripsi Singkat / Abstrak</label>
                            <textarea name="deskripsi" class="form-control" rows="6" required 
                                <?= $mhs['status_judul'] == 'disetujui' ? 'readonly' : '' ?>><?= htmlspecialchars($mhs['deskripsi_judul'] ?? '') ?></textarea>
                        </div>

                        <?php if($mhs['status_judul'] != 'disetujui'): ?>
                        <div style="text-align: right;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane" style="margin-right: 0.5rem;"></i> 
                                <?= $mhs['status_judul'] == 'pengajuan' ? 'Update Pengajuan' : 'Ajukan Judul' ?>
                            </button>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
