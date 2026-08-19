<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'mahasiswa') {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$user_id = $_SESSION['user_id'];
$success = "";
$error = "";

// Fetch Mahasiswa Data
$stmt = $conn->prepare("SELECT * FROM mahasiswa WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$mhs = $stmt->get_result()->fetch_assoc();

if (!$mhs) {
    $error = "Data mahasiswa tidak ditemukan. Silakan ajukan judul terlebih dahulu.";
    $mahasiswa_id = null;
} else {
    $mahasiswa_id = $mhs['id'];
}

// Determine Bimbingan ID (Current Active Thesis)
$bimbingan_id = null;
if ($mahasiswa_id) {
    $stmt = $conn->prepare("SELECT id FROM bimbingan WHERE mahasiswa_id = ? AND status = 'disetujui'");
    $stmt->bind_param("i", $mahasiswa_id);
    $stmt->execute();
    $bimbingan_res = $stmt->get_result();

    if ($bimbingan_res->num_rows == 0) {
        // User needs approved bimbingan first.
        $error = "Anda belum memiliki data bimbingan aktif. Pastikan judul disetujui, pembimbing ditetapkan, dan bimbingan telah disetujui Kaprodi.";
    } else {
        $bimbingan_id = $bimbingan_res->fetch_assoc()['id'];
    }
}

// Fetch Pembimbing Names
$pembimbing_list = [];
if ($mahasiswa_id) {
    $p_stmt = $conn->prepare("SELECT m.dosen_pembimbing_1_id, d1.nama as nama1, m.dosen_pembimbing_2_id, d2.nama as nama2 
                              FROM mahasiswa m 
                              LEFT JOIN dosen d1 ON m.dosen_pembimbing_1_id = d1.id 
                              LEFT JOIN dosen d2 ON m.dosen_pembimbing_2_id = d2.id 
                              WHERE m.id = ?");
    $p_stmt->bind_param("i", $mahasiswa_id);
    $p_stmt->execute();
    $p_data = $p_stmt->get_result()->fetch_assoc();
    if ($p_data['dosen_pembimbing_1_id']) $pembimbing_list[] = ['id' => $p_data['dosen_pembimbing_1_id'], 'nama' => $p_data['nama1'], 'label' => 'Pembimbing 1'];
    if ($p_data['dosen_pembimbing_2_id']) $pembimbing_list[] = ['id' => $p_data['dosen_pembimbing_2_id'], 'nama' => $p_data['nama2'], 'label' => 'Pembimbing 2'];
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && $bimbingan_id) {
    $tanggal = $_POST['tanggal'];
    $catatan = $_POST['catatan'];
    $target_dosen_id = $_POST['target_dosen_id'];
    
    // File Upload
    $file_path = NULL;
    if (isset($_FILES['file_skripsi']) && $_FILES['file_skripsi']['error'] == 0) {
        $target_dir = "assets/uploads/skripsi/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        
        $filename = "skripsi_" . $mahasiswa_id . "_" . time() . ".pdf"; // Simple rename
        move_uploaded_file($_FILES['file_skripsi']['tmp_name'], $target_dir . $filename);
        $file_path = $filename;
    }

    $stmt = $conn->prepare("INSERT INTO riwayat_bimbingan (bimbingan_id, dosen_id, tanggal, catatan, status, file_path) VALUES (?, ?, ?, ?, 'menunggu', ?)");
    $stmt->bind_param("iisss", $bimbingan_id, $target_dosen_id, $tanggal, $catatan, $file_path);
    
    if($stmt->execute()) {
        $success = "Pengajuan bimbingan berhasil dikirim.";
    } else {
        $error = "Gagal mengirim: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Pengajuan Bimbingan - SI Rekap Bimbingan</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <?php include 'includes/header.php'; ?>
        
        <div class="hero-section">
            <h1 class="hero-title">Pengajuan Bimbingan</h1>
            <p style="color: var(--text-muted);">Ajukan progress skripsi Anda kepada dosen pembimbing.</p>
        </div>

        <div class="content-wrapper">
             <?php if($success): ?>
                <div style="background-color: var(--success-bg); color: var(--success-text); padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem;">
                    <?= $success ?>
                </div>
            <?php endif; ?>
             <?php if($error): ?>
                <div style="background-color: var(--danger-bg); color: var(--danger-text); padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem;">
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <div class="card" style="max-width: 800px; margin: 0 auto;">
                <?php if($bimbingan_id): ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label class="form-label">Tujuan Dosen Pembimbing</label>
                        <select name="target_dosen_id" class="form-control" required>
                            <option value="">Pilih Pembimbing...</option>
                            <?php foreach($pembimbing_list as $p): ?>
                                <option value="<?= $p['id'] ?>"><?= $p['label'] ?> - <?= $p['nama'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tanggal Pengajuan</label>
                        <input type="date" name="tanggal" class="form-control" required value="<?= date('Y-m-d') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Catatan / Progress</label>
                        <textarea name="catatan" class="form-control" rows="5" placeholder="Jelaskan progress bab atau revisi yang telah dibuat..." required></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Upload File Skripsi (PDF)</label>
                        <div style="border: 2px dashed var(--border-color); padding: 2rem; text-align: center; border-radius: var(--radius-md); background-color: var(--secondary-bg);">
                            <i class="fas fa-cloud-upload-alt" style="font-size: 2rem; color: var(--text-muted); margin-bottom: 1rem;"></i>
                            <input type="file" name="file_skripsi" class="form-control" accept=".pdf" style="margin-bottom: 0.5rem;">
                            <div style="font-size: 0.85rem; color: var(--text-muted);">Maksimal 5MB. Format PDF.</div>
                        </div>
                    </div>

                    <div style="text-align: right; margin-top: 1rem;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane" style="margin-right: 0.5rem;"></i> Kirim
                        </button>
                    </div>
                </form>
                <?php else: ?>
                    <div style="text-align: center; padding: 2rem; color: var(--text-muted);">
                        <i class="fas fa-lock" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                        <p>Fitur ini terkunci sampai Anda memiliki Dosen Pembimbing yang ditetapkan.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
